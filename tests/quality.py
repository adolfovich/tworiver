"""Fail-fast quality gate. release requires MySQL and both Apache root modes."""
import argparse
import hashlib
import json
import os
import shutil
from pathlib import Path
import subprocess
import sys
import time
from release_inputs import sources

root = Path(__file__).resolve().parents[1]
parser = argparse.ArgumentParser()
parser.add_argument('--profile', choices=['fast', 'ci', 'release'], default='fast')
parser.add_argument('--php', default='php')
parser.add_argument('--node', default='node')
parser.add_argument('--composer', help='Path to composer.phar; otherwise composer from PATH')
parser.add_argument('--apache', type=Path)
args = parser.parse_args()
if args.profile == 'release' and not args.apache:
    parser.error('--apache is mandatory for release')
env = dict(os.environ, SNT_ENABLE_EXTERNAL='0')
report = root/'temp/release-check.json'
report.parent.mkdir(exist_ok=True)
if report.exists():
    report.unlink()  # Never leave an earlier PASS after a failed run.
checks = []

def run(label, command, quiet=False):
    start = time.monotonic()
    result = subprocess.run([str(x) for x in command], cwd=root, env=env,
                            stdout=subprocess.PIPE if quiet else None,
                            stderr=subprocess.STDOUT if quiet else None)
    if result.returncode:
        if quiet:
            print(result.stdout.decode('utf-8', errors='replace'))
        raise RuntimeError(f'{label} failed ({result.returncode})')
    checks.append({'check': label, 'seconds': round(time.monotonic()-start, 3)})

try:
    files = sources(root)
    # Save input hashes before execution, so concurrent edits invalidate the report.
    hashes = {p.relative_to(root).as_posix(): hashlib.sha256(p.read_bytes()).hexdigest() for p in files}
    exclusions = json.loads((root/'config/lint-exclusions.json').read_text(encoding='utf-8'))
    for name, reason in exclusions.items():
        if not (root/name).is_file() or not reason:
            raise RuntimeError('Stale or unexplained lint exclusion: '+name)
    php_files = [p for p in files if p.suffix in ['.php','.tpl'] and p.relative_to(root).as_posix() not in exclusions]
    for path in php_files:
        run('lint:'+path.relative_to(root).as_posix(), [args.php,'-n','-l',path], quiet=True)
    print(f'PASS: PHP syntax ({len(php_files)} files)', flush=True)
    composer = [args.php,args.composer] if args.composer else ['composer']
    run('composer validate', composer+['validate','--no-check-publish'])
    run('platform requirements', composer+['check-platform-reqs','--no-dev'])
    for test in ['bootstrap','architecture','static_analysis','receipts','structure','migration_normalization']:
        run(test, [args.php, 'tests/'+test+'.php'])
    for script in ['assets/js/security.js','assets/js/admin-users.js']:
        run('JS syntax:'+script,[args.node,'--check',script])
    run('browser logic',[args.node,'tests/admin_users.js'])
    if args.profile in ['ci','release']:
        run('isolated MySQL suite',[args.php,'tests/release_database.php'])
    if args.profile == 'release':
        run('assets',[args.php,'bin/console.php','assets:build'])
        for suffix in [[],['--legacy-root']]:
            run('HTTP '+('legacy' if suffix else 'public'), [sys.executable,'tests/security_smoke.py','--apache',args.apache,'--php',Path(shutil.which(args.php) or args.php).resolve().parent]+suffix)
    if files != sources(root) or any(hashlib.sha256((root/name).read_bytes()).hexdigest()!=digest for name,digest in hashes.items()):
        raise RuntimeError('Sources changed during checks; rerun on a frozen release')
    report.write_text(json.dumps({'passed':True,'profile':args.profile,'release_ready':args.profile=='release',
                                 'utc':time.strftime('%Y-%m-%dT%H:%M:%SZ',time.gmtime()),
                                 'runtimes':{'python':sys.version,'php':subprocess.check_output([args.php,'--version'],env=env).decode(errors='replace'),'node':subprocess.check_output([args.node,'--version'],env=env).decode().strip()},
                                 'checks':checks,'lint_exclusions':exclusions,'sha256':hashes},ensure_ascii=False,indent=2),encoding='utf-8')
    print(f'PASS: {args.profile}; report: {report}')
except Exception as error:
    print(f'FAIL: {error}',file=sys.stderr)
    sys.exit(1)
