<?php
// Dedicated random-prefixed tables only; no application rows are modified.
require dirname(__DIR__).'/classes/database.php';
require dirname(__DIR__).'/classes/safemysql.class.php';
require dirname(__DIR__).'/classes/finance.php';
$tables=['purses','operations_jornal','operations_jornal_types','pre_payments','payments','financial_commands'];
$prefix=$argv[1] ?? ('snt_test_'.bin2hex(random_bytes(6)).'_');
if (!preg_match('/^snt_test_[a-f0-9]{12}_$/D',$prefix)) throw new RuntimeException('Invalid test prefix');
class FinanceTestDB extends SafeMySQL {
    public $prefix;
    protected function rawQuery($query) {
        global $tables;
        $query=preg_replace_callback('/\b('.implode('|',$tables).')\b/',function($m) {return $this->prefix.$m[1];},$query);
        return parent::rawQuery($query);
    }
}
$options=snt_database_config(dirname(__DIR__));
$db=new FinanceTestDB($options); $db->prefix=$prefix;
if (isset($argv[1])) {
    $order=$db->getRow('SELECT * FROM pre_payments WHERE id=1');
    snt_settle_payment($db,$order);
    snt_financial_command($db,str_repeat('b',64),['parallel'],function() use($db) { snt_change_balance($db,1,1,4,'2.00'); });
    exit(0);
}
$plain=new SafeMySQL($options);
$created=[]; $processes=[];
try {
    foreach ($tables as $table) {
        $plain->query('CREATE TABLE ?n LIKE ?n',$prefix.$table,$table); $created[]=$table;
    }
    $db->query("INSERT INTO operations_jornal_types (id,name,type) VALUES (4,'test','debit')");
    $db->query('INSERT INTO purses (user_id,type,balance) VALUES (1,1,0)');
    $db->query("INSERT INTO pre_payments (id,user_id,variant,amount,status,destanation_order_id) VALUES (1,1,1,12.34,0,'fixture')");
    for ($i=0;$i<8;$i++) {
        $pipes=[];
        $process=proc_open('"'.PHP_BINARY.'" "'.__FILE__.'" '.$prefix,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        if (!is_resource($process)) throw new RuntimeException('Cannot start worker');
        fclose($pipes[0]); $processes[]=[$process,$pipes];
    }
    foreach ($processes as $worker) {
        $out=stream_get_contents($worker[1][1]); $err=stream_get_contents($worker[1][2]);
        fclose($worker[1][1]); fclose($worker[1][2]);
        if (proc_close($worker[0]) !== 0) throw new RuntimeException('Worker failed: '.$err.$out);
    }
    if ($db->getOne('SELECT balance FROM purses') !== '14.34' || (int)$db->getOne('SELECT COUNT(*) FROM operations_jornal') !== 2 || (int)$db->getOne('SELECT COUNT(*) FROM payments') !== 1) throw new RuntimeException('Parallel duplicate posting');
    echo "PASS: eight parallel workers, one payment and one command, exact balance 14.34.\n";
} finally {
    foreach ($processes as $worker) if (is_resource($worker[0])) { proc_terminate($worker[0]); proc_close($worker[0]); }
    foreach (array_reverse($created) as $table) $plain->query('DROP TABLE ?n',$prefix.$table);
}
