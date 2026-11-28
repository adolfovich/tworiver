<?php
require dirname(__DIR__).'/storage/dependencies/autoload.php';
require dirname(__DIR__).'/classes/database.php';
function migrationCheck($ok,$message) { if (!$ok) throw new RuntimeException($message); }
$config=snt_database_config(dirname(__DIR__));
$admin=new SafeMySQL($config);
$name='snt_migration_test_'.bin2hex(random_bytes(6));
$directory=dirname(__DIR__).'/temp/'.$name;
mkdir($directory);
try {
    $admin->query('CREATE DATABASE ?n',$name);
    $config['db']=$name; $db=new SafeMySQL($config);
    $source=dirname(__DIR__).'/database/migrations';
    foreach (glob($source.'/*') as $file) copy($file,$directory.'/'.basename($file));
    $runner=new \Snt\Database\Migrator($db,$directory);
    migrationCheck(in_array('pending',$runner->status(),true),'empty schema pending');
    $status=$runner->migrate();
    migrationCheck(!in_array('pending',$status,true),'fresh schema applied');
    migrationCheck($runner->migrate()===$status,'repeat migration no-op');
    migrationCheck((int)$db->getOne('SELECT COUNT(*) FROM import_mutex WHERE id=1')===1,'mutex seed');
    // Simulate pre-migration installation with existing data and no journal.
    $db->query('DROP TABLE schema_migrations');
    $db->query("INSERT INTO contacts (id,name,post,phone,email) VALUES (1,'fixture','fixture','123','fixture@example.test')");
    $db->query('ALTER TABLE contacts ADD unexpected INT NULL');
    try { $runner->migrate(); throw new LogicException('drift accepted'); } catch (RuntimeException $e) { migrationCheck(strpos($e->getMessage(),'Baseline schema differs')!==false,'drift diagnostic'); }
    $db->query('ALTER TABLE contacts DROP COLUMN unexpected');
    $runner->migrate();
    migrationCheck((int)$db->getOne('SELECT COUNT(*) FROM contacts')===1,'adoption preserves data');
    file_put_contents($directory.'/0002_import_mutex.sql',"\n",FILE_APPEND);
    try { $runner->status(); throw new LogicException('checksum accepted'); } catch (RuntimeException $e) { migrationCheck(strpos($e->getMessage(),'checksum')!==false,'checksum diagnostic'); }
    copy($source.'/0002_import_mutex.sql',$directory.'/0002_import_mutex.sql');
    $lock='snt_migrate_'.substr(hash('sha256',$name),0,40);
    $other=new SafeMySQL($config); $other->getOne('SELECT GET_LOCK(?s,0)',$lock);
    try { $runner->migrate(); throw new LogicException('parallel lock accepted'); } catch (RuntimeException $e) { migrationCheck(strpos($e->getMessage(),'lock')!==false,'lock diagnostic'); }
    $other->getOne('SELECT RELEASE_LOCK(?s)',$lock);
    file_put_contents($directory.'/0003_failure.sql','ALTER TABLE absent_table ADD test INT');
    try { $runner->migrate(); throw new LogicException('failure accepted'); } catch (Exception $e) { if ($e instanceof LogicException) throw $e; }
    try { $runner->migrate(); throw new LogicException('dirty state accepted'); } catch (RuntimeException $e) { migrationCheck(strpos($e->getMessage(),'Incomplete migration')!==false,'dirty diagnostic'); }
    echo "PASS: fresh schema, adoption with data, repeat, schema drift, checksum, concurrent lock and interrupted migration. Isolated database only.\n";
} finally {
    // Name is generated above; never accept a supplied database name for deletion.
    if (preg_match('/^snt_migration_test_[a-f0-9]{12}$/D',$name)) $admin->query('DROP DATABASE IF EXISTS ?n',$name);
    foreach (glob($directory.'/*') as $file) unlink($file);
    rmdir($directory);
}
