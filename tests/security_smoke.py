"""Run access-control regressions against an isolated Apache/PHP site, no real DB/API.

Usage: python tests/security_smoke.py --apache C:/OSPanel/modules/PHP-8.3/Apache --php C:/OSPanel/modules/PHP-8.3/PHP
"""
from pathlib import Path
import argparse, hashlib, http.cookiejar, json, os, re, shutil, socket, subprocess, tempfile, time
import urllib.request, urllib.parse, urllib.error

parser = argparse.ArgumentParser()
parser.add_argument('--apache', type=Path, required=True)
parser.add_argument('--php', type=Path, required=True)
parser.add_argument('--legacy-root', action='store_true')
args = parser.parse_args()
root = Path(__file__).resolve().parents[1]
work = Path(tempfile.mkdtemp(prefix='security-test-', dir=root/'temp'))
site = work/'site'; site.mkdir()
for d in ['pages','tpl','forms','core','assets','legacy','config','public','bin','app']:
    shutil.copytree(root/d, site/d, ignore=shutil.ignore_patterns('*.csv'))
(site/'classes').mkdir()
for name in ['core.class.php','security.php','payment_verification.php','finance.php','indication_import.php','payment_registration.php','waviot_import.php','database.php']:
    shutil.copy2(root/'classes'/name, site/'classes'/name)
shutil.copy2(root/'tests/fixtures/safemysql.php', site/'classes/safemysql.class.php')
shutil.copytree(root/'storage/dependencies', site/'storage/dependencies')
for name in ['bootstrap.php','index.php','download.php','online_payment.php','online_payment_contrib.php','.htaccess','changelog.txt']:
    shutil.copy2(root/name, site/name)
for name in ['composer.json','composer.lock']:
    shutil.copy2(root/name, site/name)
for d in ['temp','uploads','backups','sql','tests','.git']:
    (site/d).mkdir(exist_ok=True)
    (site/d/'probe.txt').write_text('PRIVATE', encoding='utf8')
(site/'uploads/fixture.txt').write_text('DOCUMENT', encoding='utf8')
(site/'_conf.php').write_text("<?php $db_host=$db_user=$db_pass=$db_name='fixture';", encoding='utf8')
(site/'_secrets.local.php').write_text("<?php return ['SNT_ENABLE_EXTERNAL'=>'0'];", encoding='utf8')
users=[]
for id, role, deleted in [(1,1,0),(2,0,0),(3,0,1),(4,0,0)]:
    users.append(dict(id=id,email=f'user{id}@example.test',pass_=hashlib.md5(b'test-password').hexdigest(),is_admin=role,is_del=deleted,name='Fixture',uchastok=str(id),phone='',paysystem='sberpay',cad_number='',p_area=0,send_monthly_sms=0))
    users[-1]['pass']=users[-1].pop('pass_')
(site/'fixture-users.json').write_text(json.dumps(users),encoding='utf8')
(work/'sessions').mkdir()
php_version='8' if (args.php/'php8apache2_4.dll').exists() else '7'
(work/'php.ini').write_text(f'''display_errors=Off
log_errors=On
error_log="{(work/'php.log').as_posix()}"
session.save_path="{(work/'sessions').as_posix()}"
extension_dir="{(args.php/'ext').as_posix()}"
extension=php_fileinfo.dll
''',encoding='utf8')
with socket.socket() as s:
    s.bind(('127.0.0.1',0)); port=s.getsockname()[1]
conf=f'''ServerRoot "{args.apache.as_posix()}"
Listen 127.0.0.1:{port}
ServerName localhost
PidFile "{(work/'httpd.pid').as_posix()}"
ErrorLog "{(work/'apache.log').as_posix()}"
LoadModule authz_core_module modules/mod_authz_core.so
LoadModule authz_host_module modules/mod_authz_host.so
LoadModule dir_module modules/mod_dir.so
LoadModule mime_module modules/mod_mime.so
LoadModule rewrite_module modules/mod_rewrite.so
LoadModule php_module "{(args.php/f'php{php_version}apache2_4.dll').as_posix()}"
PHPIniDir "{work.as_posix()}"
TypesConfig "{(args.apache/'conf/mime.types').as_posix()}"
DocumentRoot "{(site if args.legacy_root else site/'public').as_posix()}"
DirectoryIndex index.php
<Directory />
    AllowOverride None
    Require all denied
</Directory>
<Directory "{site.as_posix()}">
    AllowOverride All
    Options FollowSymLinks
    Require local
</Directory>
<FilesMatch "\\.php$">
    SetHandler application/x-httpd-php
</FilesMatch>
'''
(work/'apache.conf').write_text(conf,encoding='utf8')
env=os.environ.copy(); env['PATH']=str(args.php)+os.pathsep+str(args.apache/'bin')+os.pathsep+env.get('PATH','')
command=[str(args.apache/'bin/httpd.exe'),'-f',(work/'apache.conf').as_posix()]
flags=subprocess.CREATE_NO_WINDOW if os.name=='nt' else 0
check=subprocess.run(command+['-t'],env=env,capture_output=True,creationflags=flags)
if check.returncode:
    raise RuntimeError(check.stderr.decode(errors='replace'))
log=(work/'process.log').open('wb')
proc=subprocess.Popen(command+['-X'],env=env,stdout=log,stderr=log,creationflags=flags)
base=f'http://127.0.0.1:{port}'
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*args,**kwargs): return None
def client():
    jar=http.cookiejar.CookieJar()
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar),NoRedirect()),jar
def request(c,path,data=None,token=None,method=None):
    headers={}
    if token: headers['X-CSRF-Token']=token
    if data is not None: data=urllib.parse.urlencode(data).encode()
    req=urllib.request.Request(base+urllib.parse.quote(path,safe='/%?=&'),data=data,headers=headers,method=method)
    try: response=c.open(req,timeout=8)
    except urllib.error.HTTPError as error: response=error
    return response.status,response.read().decode('utf8',errors='replace'),response.headers
count=0
def expect(c,path,status,data=None,token=None,method=None):
    global count
    actual,body,headers=request(c,path,data,token,method)
    if actual != status:
        for diagnostic in [work/'apache.log', work/'php.log', site/'storage/logs/php-errors.log']:
            if diagnostic.exists(): print(diagnostic.name+': '+diagnostic.read_text(errors='replace')[-2500:])
    assert actual==status,(path,actual,status,body[:180])
    assert 'PRIVATE' not in body,(path,'private file leaked')
    count+=1
    return body,headers
def login(id):
    c,jar=client()
    html,_=expect(c,'/',200)
    token=re.search(r'name="csrf-token" content="([a-f0-9]+)"',html).group(1)
    before=[x.value for x in jar if x.name=='PHPSESSID'][0]
    expect(c,'/',303,{'auth':'1','login':f'user{id}@example.test','pass':'test-password','_csrf':token})
    after=[x.value for x in jar if x.name=='PHPSESSID'][0]
    assert before!=after,'session id not regenerated'
    # Public page exposes fresh token without requiring full dashboard fixtures.
    html,_=expect(c,'/',200)
    return c,re.search(r'name="csrf-token" content="([a-f0-9]+)"',html).group(1)
try:
    for _ in range(100):
        if proc.poll() is not None: raise RuntimeError('Apache exited; see '+str(work))
        try:
            with socket.create_connection(('127.0.0.1',port),timeout=.1): break
        except OSError: time.sleep(.1)
    guest,jar=client()
    for path in ['/missing', '/news/extra', '/cab/admin/extra', '/pages/cab/ajax/unknown.php', '/unexpected.php']:
        expect(guest,path,404)
    body,_=expect(guest,'/index.php',200)
    assert 'Версия 3.0.0 от 19.11.2026' in body, 'public footer must use database release'
    expect(guest,'/news/',200)
    expect(guest,'/cab/',401)
    (site/'public/unexpected.php').write_text('<?php echo "EXECUTED";',encoding='utf8')
    expect(guest,'/unexpected.php',404)
    expect(guest,'/app/Service/FinanceService.php',403)
    expect(guest,'/database/migrations/0001_baseline.json',403)
    expect(guest,'/assets/js/admin-users.js',403)
    expect(guest,'/legacy/core/ind_collect_test_driver5.php',403)
    expect(guest,'/config/routes.php',403)
    expect(guest,'/bin/console.php',403)
    expect(guest,'/js/chart.js',200)
    guest,jar=client()
    html,headers=expect(guest,'/',200)
    assert 'name="_csrf"' in html,'native login form missing token'
    assert 'HttpOnly' in headers.get('Set-Cookie','') and 'SameSite=Lax' in headers.get('Set-Cookie','')
    token=re.search(r'name="csrf-token" content="([a-f0-9]+)"',html).group(1)
    expect(guest,'/',403,{'auth':'1'})
    for path in ['/storage/dependencies/autoload.php','/composer.json','/composer.lock']:
        expect(guest,path,403)
    expect(guest,'/',403,{'auth':'1','_csrf':'wrong'})
    expect(guest,'/',200,{'auth':'1','login':'user3@example.test','pass':'test-password','_csrf':token})
    # Every protected AJAX must reject guests, including direct file access.
    for p in list((site/'pages/ajax').glob('*.php'))+list((site/'pages/cab/ajax').glob('*.php')):
        expect(guest,'/'+p.relative_to(site).as_posix(),403 if p.name=='connect.php' else 401)
    for path in ['/cab','/forms/act_reconciliation.php?user=2','/forms/act_reconcilation_v2.php?user=2','/pages/cab/forms/index.php','/download.php?kind=act&id=1']:
        expect(guest,path,401)
    for path in ['/_conf.php','/_conf_test.php','/_secrets.local.php','/bootstrap.php','/.git/probe.txt','/temp/probe.txt','/backups/probe.txt','/uploads/fixture.txt','/sql/probe.txt','/tests/probe.txt','/tpl/main/header.tpl','/pages/cab/admin.php','/pages/main/template.php']:
        expect(guest,path,403)
    for p in (site/'core').glob('*.php'): expect(guest,'/core/'+p.name,403)
    expect(guest,'/online_payment.php?status=1&orderNumber=1&mdOrder=fake',503)
    expect(guest,'/online_payment_contrib.php?status=1&orderNumber=1&mdOrder=fake',503)
    member,token=login(2)
    for path in ['/cab', '/cab/electricpower', '/cab/membership', '/cab/target', '/cab/settings']:
        expect(member,path,200)
    expect(member,'/cab/electricpower?datefrom=bad',422)
    for payment in ['pay_electric','pay_membership','pay_target']:
        body,_=expect(member,'/pages/cab/forms/index.php?'+payment+'=12.30&user=4',200)
        assert body.count('<table class="invoice">')==2
    expect(member,'/pages/cab/forms/index.php?pay_electric=bad',422)
    expect(member,'/pages/cab/forms/index.php?act=electric&datefrom=bad',422)
    body,_=expect(member,'/forms/act_reconcilation_v2.php?user=2&datefrom=2026-01-01&dateto=2026-01-31',200)
    assert 'FixtureContract' in body
    expect(member,'/forms/act_reconcilation_v2.php?user=2&datefrom=bad&dateto=2026-01-31',422)
    for path in ['/cab/admin','/cab/admin_fhd','/pages/ajax/searchUsers.php','/pages/ajax/searchLoans.php','/pages/cab/ajax/uploadIndications.php','/pages/cab/ajax/modal_fhd_upload.php','/pages/cab/ajax/modal_upload_indications.php']:
        expect(member,path,403)
    expect(member,'/pages/cab/ajax/payElectricOnline.php',403,{'user':'4','amount':'1'},token)
    expect(member,'/pages/cab/ajax/payElectricOnline.php',503,{'user':'2','amount':'1'},token)
    expect(member,'/pages/cab/ajax/payElectricOnline.php',405)
    expect(member,'/pages/cab/ajax/payElectricOnline.php',422,{'user':'2','amount':'1e4'},token)
    expect(member,'/forms/act_reconcilation_v2.php?user=4',403)
    body,_=expect(member,'/download.php?kind=act&id=1',200); assert body=='DOCUMENT'
    other,other_token=login(4)
    expect(other,'/download.php?kind=act&id=1',403)
    expect(member,'/pages/ajax/searchReport.php',200,{'type':'act','year':'2025','role':'admin'},token)
    admin,admin_token=login(1)
    expect(admin,'/cab/admin',200)
    expect(admin,'/cab/admin_user?id=2',200)
    expect(admin,'/cab/admin_new_user',200)
    body,_=expect(admin,'/cab/admin_users',200)
    assert '/js/admin-users.js' in body and 'usersNext' in body
    expect(admin,'/js/admin-users.js',200)
    body,headers=expect(admin,'/pages/ajax/searchUsers.php',200,{'page_size':'2'},admin_token)
    assert headers['X-Total-Count']=='3' and headers['X-Total-Pages']=='2'
    assert headers['X-Page']=='1' and body.count('<tr>')==2
    assert 'FixtureContract' in body and 'FixtureCounter' in body and 'name="_csrf"' in body
    body,headers=expect(admin,'/pages/ajax/searchUsers.php',200,{'page_size':'2','page':'2'},admin_token)
    assert headers['X-Page']=='2' and body.count('<tr>')==1
    expect(admin,'/pages/ajax/searchUsers.php',422,{'page_size':'101'},admin_token)
    body,_=expect(admin,'/pages/cab/ajax/add_contribution.php',200,{},admin_token)
    assert json.loads(body)['status']=='error'
    body,_=expect(admin,'/pages/cab/ajax/add_operation.php',200,{},admin_token)
    assert json.loads(body)['status']=='error'
    expect(admin,'/cab/admin_users?action=delete&id=2',405)
    expect(admin,'/pages/cab/ajax/add_operation.php',405)
    expect(admin,'/pages/cab/ajax/add_operation.php',403,{'operation_amount':'100'})
    expect(admin,'/pages/cab/ajax/uploadIndications.php',422,{},admin_token)
    writes=(site/'fixture-writes.log').read_text(encoding='utf8').splitlines()
    assert len(writes)==3 and all(x.startswith('UPDATE users SET pass =') for x in writes),writes
    hashes=json.loads((site/'fixture-users.json').read_text())
    assert all(u['pass'].startswith('$2y$') for u in hashes if u['id'] in [1,2,4]),'legacy hashes not migrated'
    expect(member,'/cab/logout',405)
    expect(member,'/cab/logout',303,{},token)
    expect(member,'/pages/cab/ajax/getIndications.php',401)
    # Blocking a user invalidates an existing session on the next request.
    for u in hashes:
        if u['id']==4: u['is_del']=1
    (site/'fixture-users.json').write_text(json.dumps(hashes),encoding='utf8')
    expect(other,'/pages/cab/ajax/getIndications.php',401)
    print(f'PASS: {count} HTTP checks; actual Apache .htaccess; isolated database fixture; no external calls.')
    print('Fixture/log directory: '+str(work))
finally:
    proc.terminate()
    try: proc.wait(timeout=10)
    except subprocess.TimeoutExpired: proc.kill(); proc.wait()
    log.close()
