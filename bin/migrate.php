<?php
if (PHP_SAPI!=='cli') { http_response_code(403); exit; }
$command=$argv[1] ?? 'status';
if (!in_array($command,['status','up'],true)) { fwrite(STDERR,"Usage: php bin/migrate.php [status|up]\n"); exit(2); }
require dirname(__DIR__).'/storage/dependencies/autoload.php';
require dirname(__DIR__).'/classes/database.php';
try {
    $db=new SafeMySQL(snt_database_config(dirname(__DIR__)));
    $runner=new \Snt\Database\Migrator($db,dirname(__DIR__).'/database/migrations');
    $status=$command==='up' ? $runner->migrate() : $runner->status();
    foreach ($status as $version=>$state) echo $version.' '.$state.PHP_EOL;
    exit(in_array('pending',$status,true) ? 1 : 0);
} catch (Throwable $error) { fwrite(STDERR,'Migration failed: '.$error->getMessage().PHP_EOL); exit(2); }
