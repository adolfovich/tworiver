<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require dirname(__DIR__).'/storage/dependencies/autoload.php';
require dirname(__DIR__).'/classes/database.php';
$db = new SafeMySQL(snt_database_config(dirname(__DIR__)));
// DDL commits implicitly. Each index is independently restartable.
foreach ([
    ['users_contracts','idx_contracts_user_end',['user','date_end']],
    ['counters','idx_counters_user_dismantling',['user_id','dismantling_date','contract_id']],
    ['counters','idx_counters_contract_dismantling',['contract_id','dismantling_date']]
] as $definition) {
    list($table,$name,$columns)=$definition;
    $existing=[];
    foreach ($db->getAll('SHOW INDEX FROM ?n',$table) as $row) $existing[$row['Key_name']][(int)$row['Seq_in_index']]=$row['Column_name'];
    $found=false;
    foreach ($existing as $parts) { ksort($parts); if (array_slice(array_values($parts),0,count($columns))===$columns) $found=true; }
    if ($found) { echo $name." already covered\n"; continue; }
    if (isset($existing[$name])) throw new RuntimeException('Index name exists with different columns: '.$name);
    $quoted=array_map(function ($column) use ($db) { return $db->parse('?n',$column); },$columns);
    $db->query('ALTER TABLE ?n ADD INDEX ?n ('.implode(',',$quoted).')',$table,$name);
    echo $name." created\n";
}
