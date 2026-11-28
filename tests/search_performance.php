<?php
// Read-only real database benchmark. Prints aggregates and plans, never personal data.
require dirname(__DIR__).'/storage/dependencies/autoload.php';
require dirname(__DIR__).'/classes/database.php';
class SearchMeasuredDatabase extends SafeMySQL
{
    public $queries = 0;
    protected function rawQuery($query) { ++$this->queries; return parent::rawQuery($query); }
}
$db = new SearchMeasuredDatabase(snt_database_config(dirname(__DIR__)));
$service = new \Snt\Service\UserSearchService($db);
$measure = function ($label, callable $run) use ($db) {
    $db->queries = 0; $start = microtime(true); $result = $run();
    echo $label.': '.json_encode(['queries'=>$db->queries,'ms'=>round((microtime(true)-$start)*1000,2),'rows'=>count($result)]).PHP_EOL;
    return $result;
};
$old = $measure('before/all', function () use ($db) {
    $users = $db->getAll("SELECT u.*, (SELECT SUM(balance) FROM purses WHERE user_id=u.id) AS balance FROM users u WHERE u.is_del=0 AND (u.name LIKE ?s OR u.email LIKE ?s OR u.phone LIKE ?s OR u.uchastok LIKE ?s)", '%','%','%','%');
    $keys=[]; foreach ($users as $u) $keys[$u['id']]=$u['uchastok']; natsort($keys);
    $rows=[];
    foreach ($keys as $id=>$key) {
        $u=$db->getRow('SELECT * FROM users WHERE id=?i',$id);
        $db->getOne('SELECT SUM(balance) FROM purses WHERE user_id=?i',$id);
        $u['contracts']=$db->getAll('SELECT * FROM users_contracts WHERE user=?i AND date_end IS NULL',$id);
        $sql='SELECT c.* FROM counters c WHERE c.user_id=?i AND (SELECT date_end FROM users_contracts WHERE id=c.contract_id) IS NULL AND dismantling_date IS NULL';
        $u['counters']=$db->getAll($sql,$id); $db->getAll($sql,$id);
        $u['balance']=$db->getOne('SELECT balance FROM purses WHERE user_id=?i AND type=1',$id);
        $db->getOne('SELECT last_ind_date FROM counters WHERE user_id=?i AND dismantling_date IS NULL AND last_ind_date IS NOT NULL',$id);
        $rows[]=$u;
    }
    return $rows;
});
$measure('after/page25', function () use ($service) { return $service->search([])['rows']; });
$new=$measure('after/all-pages100', function () use ($service) {
    $rows=[]; $page=1;
    do { $result=$service->search(['page'=>$page++,'page_size'=>100]); $rows=array_merge($rows,$result['rows']); } while ($page <= $result['pages']);
    return $rows;
});
$normalize=function ($rows) {
    return array_map(function ($u) {
        $contracts=array_column($u['contracts'],'id'); sort($contracts);
        $counters=array_column($u['counters'],'id'); sort($counters);
        return [$u['id'],$u['uchastok'],$u['name'],(string)$u['balance'],$contracts,$counters];
    },$rows);
};
if ($normalize($old)!==$normalize($new)) throw new RuntimeException('Old/new results differ');
echo "PASS: old/new users, order, balances, contracts and counters match.\n";
$ids=array_slice(array_column($old,'id'),0,25);
if (!$ids) { echo "No active users: EXPLAIN batch queries skipped.\n"; exit; }
foreach ([
    'contracts'=>$db->parse('SELECT id,user,num,date_start FROM users_contracts WHERE user IN (?a) AND date_end IS NULL ORDER BY id',$ids),
    'counters'=>$db->parse('SELECT c.id,c.user_id,c.model,c.num,c.modem_num FROM counters c LEFT JOIN users_contracts uc ON uc.id=c.contract_id WHERE c.user_id IN (?a) AND uc.date_end IS NULL AND c.dismantling_date IS NULL ORDER BY c.id',$ids),
    'cabinet'=>$db->parse('SELECT * FROM counters WHERE contract_id=?i AND dismantling_date IS NULL',1)
] as $label=>$sql) {
    echo 'EXPLAIN '.$label.': '.json_encode(array_map(function ($row) { return array_intersect_key($row,array_flip(['table','type','possible_keys','key','rows','Extra'])); },$db->getAll('EXPLAIN '.$sql))).PHP_EOL;
}
