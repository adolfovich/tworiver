<?php
// Dedicated random-prefixed tables only; no application rows are modified.
require dirname(__DIR__).'/classes/database.php';
require dirname(__DIR__).'/classes/safemysql.class.php';
require dirname(__DIR__).'/classes/indication_import.php';
require dirname(__DIR__).'/classes/payment_registration.php';
$tables=['purses','operations_jornal','operations_jornal_types','pre_payments','payments','users','counters','tarifs','Indications','Indications_log','import_mutex','indication_batches','payment_request_keys','payment_registration_slots','payment_registrations'];
$prefix=$argv[1] ?? ('snt_test_'.bin2hex(random_bytes(6)).'_');
if (!preg_match('/^snt_test_[a-f0-9]{12}_$/D',$prefix)) throw new RuntimeException('Invalid test prefix');
class FinanceTestDB extends SafeMySQL {
    public $prefix;
    protected function rawQuery($query) {
        global $tables;
        $query=preg_replace_callback('/\b(FROM|JOIN|INTO|UPDATE)\s+`?('.implode('|',$tables).')`?\b/i',function($m) {return $m[1].' '.$this->prefix.$m[2];},$query);
        return parent::rawQuery($query);
    }
}
$options=snt_database_config(dirname(__DIR__));
$db=new FinanceTestDB($options); $db->prefix=$prefix;
if (isset($argv[1])) {
    snt_import_indications($db,[['modem'=>'fixture','date'=>'2026-01-01','channel'=>'electro_ac_p_lsum_t1','value'=>'10.00']],'csv');
    snt_register_payment($db,1,1,'12.34',bin2hex(random_bytes(32)),function($v,$method,$params) use($db) {
        if ($method!=='register') throw new RuntimeException('Unexpected reconciliation');
        $db->query("INSERT INTO payments (user,sum,base) VALUES (1,0,'fake bank call')");
        usleep(100000);
        return ['orderId'=>'parallel-provider','formUrl'=>'https://bank.example.test/pay'];
    });
    exit(0);
}
$plain=new SafeMySQL($options);
$created=[]; $processes=[];
try {
    foreach ($tables as $table) {
        $plain->query('CREATE TABLE ?n LIKE ?n',$prefix.$table,$table); $created[]=$table;
    }
    $db->query("INSERT INTO operations_jornal_types (id,name,type) VALUES (5,'test','credit')");
    $db->query('INSERT INTO purses (user_id,type,balance) VALUES (1,1,0)');
    $db->query("INSERT INTO users (id,name,email,pass,phone,uchastok,paysystem) VALUES (1,'fixture','test@example.test','unused','','1','sberpay')");
    $db->query("INSERT INTO counters (id,user_id,contract_id,modem_num) VALUES (1,1,1,'fixture')");
    $db->query("INSERT INTO tarifs (id,id_waviot,name,unit,price) VALUES (2,'electro_ac_p_lsum_t1','T1',1,2.00)");
    $db->query('INSERT INTO import_mutex VALUES (1)');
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
    if ($db->getOne('SELECT balance FROM purses') !== '-20.00' || (int)$db->getOne('SELECT COUNT(*) FROM Indications') !== 1 || (int)$db->getOne('SELECT COUNT(*) FROM operations_jornal') !== 1 || (int)$db->getOne('SELECT COUNT(*) FROM pre_payments') !== 1 || (int)$db->getOne('SELECT COUNT(*) FROM payments') !== 1) throw new RuntimeException('Parallel duplicate batch/registration');
    echo "PASS: eight parallel workers, one indication charge, one order and one simulated bank call.\n";
} finally {
    foreach ($processes as $worker) if (is_resource($worker[0])) { proc_terminate($worker[0]); proc_close($worker[0]); }
    foreach (array_reverse($created) as $table) $plain->query('DROP TABLE ?n',$prefix.$table);
}
