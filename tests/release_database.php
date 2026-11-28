<?php
// Run every DB regression against a disposable database, not application records.
require dirname(__DIR__).'/storage/dependencies/autoload.php';
require dirname(__DIR__).'/classes/database.php';
$config=snt_database_config(dirname(__DIR__));
$admin=new SafeMySQL($config);
$name='snt_release_test_'.bin2hex(random_bytes(6));
try {
    $admin->query('CREATE DATABASE ?n',$name);
    $config['db']=$name;
    $db=new SafeMySQL($config);
    (new \Snt\Database\Migrator($db,dirname(__DIR__).'/database/migrations'))->migrate();
    foreach (['host'=>'SNT_DB_HOST','user'=>'SNT_DB_USER','pass'=>'SNT_DB_PASSWORD','db'=>'SNT_DB_NAME'] as $key=>$env) putenv($env.'='.$config[$key]);
    putenv('SNT_ENABLE_EXTERNAL=0');
    foreach (['migrations','domain_services','finance_mysql','batches_registration','finance_concurrency','batches_registration_concurrency','user_search'] as $test) {
        passthru(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/'.$test.'.php'),$status);
        if ($status!==0) throw new RuntimeException('Database test failed: '.$test);
    }
    echo "PASS: complete database suite in disposable schema.\n";
} finally {
    if (preg_match('/^snt_release_test_[a-f0-9]{12}$/D',$name)) $admin->query('DROP DATABASE IF EXISTS ?n',$name);
}
