<?php
require dirname(__DIR__).'/storage/dependencies/autoload.php';
require dirname(__DIR__).'/classes/database.php';
class SearchTestDatabase extends SafeMySQL {
    public $queries=0;
    protected function rawQuery($query) { ++$this->queries; return parent::rawQuery($query); }
}
function checkSearch($condition,$message) { if (!$condition) throw new RuntimeException($message); }
$db=new SearchTestDatabase(snt_database_config(dirname(__DIR__)));
// Temporary tables shadow real tables only for this connection; no persistent writes.
$db->query('CREATE TEMPORARY TABLE users (id INT PRIMARY KEY, name VARCHAR(255), email VARCHAR(255), phone VARCHAR(30), uchastok VARCHAR(50), cad_number VARCHAR(50), p_area DECIMAL(10,2), is_del INT)');
$db->query('CREATE TEMPORARY TABLE purses (user_id INT, type INT, balance DECIMAL(12,2), UNIQUE(user_id,type))');
$db->query('CREATE TEMPORARY TABLE users_contracts (id INT PRIMARY KEY, user INT, num VARCHAR(50), date_start DATE, date_end DATE)');
$db->query('CREATE TEMPORARY TABLE counters (id INT PRIMARY KEY, user_id INT, contract_id INT, model VARCHAR(50), num VARCHAR(50), modem_num VARCHAR(50), dismantling_date DATE)');
for ($id=1;$id<=105;$id++) {
    $db->query('INSERT INTO users SET ?u',['id'=>$id,'name'=>$id===2?'<script>evil</script>':'User '.($id%10),'email'=>'user'.$id.'@example.test','phone'=>'123'.$id,'uchastok'=>(string)$id,'cad_number'=>'test','p_area'=>'12.50','is_del'=>$id===105?1:0]);
    foreach ([1,2,3] as $type) $db->query('INSERT INTO purses VALUES (?i,?i,?s)',$id,$type,(string)($type===1?$id:-$id));
}
$db->query("INSERT INTO users_contracts VALUES (1,1,'A','2020-01-01',NULL),(2,1,'B','2020-01-01','2021-01-01'),(3,2,'C','2020-01-01',NULL)");
$db->query("INSERT INTO counters VALUES (1,1,1,'active','1','1',NULL),(2,1,2,'closed','2','2',NULL),(3,1,999,'orphan','3','3',NULL),(4,1,1,'dismantled','4','4','2020-01-01')");
$service=new \Snt\Service\UserSearchService($db);
foreach (['area','name','balance','id'] as $sort) {
    $users=$db->getAll('SELECT u.*, (SELECT SUM(balance) FROM purses WHERE user_id=u.id) AS total FROM users u WHERE is_del=0 ORDER BY id');
    $keys=[]; foreach ($users as $u) $keys[$u['id']]=$u[['area'=>'uchastok','name'=>'name','balance'=>'total','id'=>'id'][$sort]];
    if ($sort==='area'||$sort==='name') natsort($keys); else asort($keys);
    $actual=[];
    for ($page=1;$page<=5;$page++) {
        $db->queries=0; $r=$service->search(['sorting'=>$sort,'page'=>$page]);
        checkSearch($db->queries===4,'constant four queries');
        checkSearch($r['total']===104 && $r['pages']===5,'pagination totals');
        $actual=array_merge($actual,array_column($r['rows'],'id'));
    }
    checkSearch(array_map('intval',$actual)===array_keys($keys),'natural/total balance sort '.$sort);
}
foreach ([1,2,3] as $type) {
    $r=$service->search(['balance'=>$type,'string'=>'user1@example.test']);
    checkSearch(count($r['rows'])===1 && (float)$r['rows'][0]['balance']===($type===1?1.0:-1.0),'filter and selected wallet');
    checkSearch(array_map('intval',array_column($r['rows'][0]['contracts'],'id'))===[1],'active contracts');
    checkSearch(array_map('intval',array_column($r['rows'][0]['counters'],'id'))===[1,3],'closed/dismantled excluded, orphan preserved');
}
$db->queries=0; $empty=$service->search(['string'=>'absent-value']);
checkSearch($db->queries===1 && $empty['rows']===[] && $empty['page']===1,'empty results');
checkSearch($service->search(['page'=>999])['page']===5,'out-of-range clamp');
foreach ([['page'=>0],['page_size'=>101],['balance'=>4],['sorting'=>'SQL'],['string'=>[]],['page'=>[]]] as $input) {
    try { $service->search($input); throw new LogicException('invalid input accepted'); } catch (InvalidArgumentException $expected) {}
}
$repo=new \Snt\Repository\CabinetRepository($db);
$db->queries=0; $grouped=$repo->countersForContracts([1,3]);
checkSearch($db->queries===1 && count($grouped[1])===1 && $grouped[3]===[],'batch cabinet counters');
function snt_csrf_token() { return 'test-token'; }
$result=$service->search(['string'=>'user2@example.test']);
ob_start(); include dirname(__DIR__).'/tpl/cab/user_search_rows.tpl'; $html=ob_get_clean();
checkSearch(strpos($html,'<script>evil')===false && strpos($html,'&lt;script&gt;evil')!==false,'HTML escaping');
checkSearch(strpos($html,'name="_csrf" value="test-token"')!==false,'CSRF preserved');
echo "PASS: natural sorting, all wallets, pagination, constant query count, active/orphan counters, validation, escaping, cabinet batching. Temporary MySQL tables only.\n";
