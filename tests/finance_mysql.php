<?php
// Real MySQL semantics, connection-local temporary tables shadow application tables.
require dirname(__DIR__).'/classes/database.php';
require dirname(__DIR__).'/classes/safemysql.class.php';
require dirname(__DIR__).'/classes/finance.php';
$db = new SafeMySQL(snt_database_config(dirname(__DIR__)));
function check($condition, $label) { if (!$condition) throw new RuntimeException($label); }
foreach (['purses','operations_jornal','operations_jornal_types','pre_payments','payments','financial_commands'] as $table) {
    $schema = $db->getRow('SHOW CREATE TABLE ?n', $table);
    $db->query(str_replace('CREATE TABLE', 'CREATE TEMPORARY TABLE', $schema['Create Table']));
}
$db->query("INSERT INTO operations_jornal_types (id,name,type) VALUES (4,'test','debit'),(5,'test','credit')");
$db->query('INSERT INTO purses (user_id,type,balance) VALUES (1,1,0)');
$db->query("INSERT INTO pre_payments (id,user_id,variant,amount,status,destanation_order_id) VALUES (1,1,1,12.34,0,'fixture')");
$order = $db->getRow('SELECT * FROM pre_payments WHERE id=1');
check(snt_settle_payment($db,$order) === true, 'first payment');
check(snt_settle_payment($db,$order) === false, 'duplicate payment');
check($db->getOne('SELECT balance FROM purses') === '12.34', 'balance once');
check((int)$db->getOne('SELECT COUNT(*) FROM payments') === 1, 'payment once');
check((int)$db->getOne('SELECT COUNT(*) FROM operations_jornal') === 1, 'journal once');
$key=str_repeat('a',64);
$work=function () use ($db) { snt_change_balance($db,1,1,4,'1.23'); };
check(snt_financial_command($db,$key,['test'], $work), 'first command');
check(!snt_financial_command($db,$key,['test'], $work), 'duplicate command');
try { snt_financial_command($db,$key,['changed'],$work); throw new RuntimeException('accepted changed payload'); } catch (InvalidArgumentException $expected) {}
$before=$db->getOne('SELECT balance FROM purses');
try {
 snt_transaction($db,function () use ($db) { snt_change_balance($db,1,1,4,'3.00'); throw new LogicException('simulated failure'); });
} catch (LogicException $expected) {}
check($db->getOne('SELECT balance FROM purses') === $before, 'outer rollback');
// Force the journal insert to fail after the balance UPDATE.
$db->query('ALTER TABLE operations_jornal ADD UNIQUE KEY only_one_user (user_id, id)');
$db->query('DROP TEMPORARY TABLE operations_jornal');
$db->query('CREATE TEMPORARY TABLE operations_jornal (id INT NOT NULL PRIMARY KEY) ENGINE=InnoDB');
try { snt_change_balance($db,1,1,4,'4.00'); throw new LogicException('expected SQL failure'); } catch (Exception $expected) { if ($expected instanceof LogicException) throw $expected; }
check($db->getOne('SELECT balance FROM purses') === $before, 'journal failure rollback');
foreach (['-1','0','1e3','1.001', [], '100000000'] as $invalid) {
 try { snt_money($invalid); throw new RuntimeException('accepted invalid amount'); } catch (InvalidArgumentException $expected) {}
}
check(snt_money('12.34000000') === '12.34', 'decimal precision');
echo "PASS: payment/command replay, changed payload rejection, nested rollback, journal failure rollback, money validation; temporary tables only.\n";
