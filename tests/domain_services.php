<?php
// Standalone services: no HTTP/session and no real API calls.
require dirname(__DIR__) . '/storage/dependencies/autoload.php';
require dirname(__DIR__) . '/classes/database.php';
require dirname(__DIR__) . '/classes/finance.php';
$db = new SafeMySQL(snt_database_config(dirname(__DIR__)));
function ensure($condition, $label) { if (!$condition) throw new RuntimeException($label); }
foreach (['users','purses','operations_jornal','operations_jornal_types','financial_commands'] as $table) {
    $schema = $db->getRow('SHOW CREATE TABLE ?n', $table);
    $db->query(str_replace('CREATE TABLE', 'CREATE TEMPORARY TABLE', $schema['Create Table']));
}
$users = new \Snt\Service\UserService($db);
$input = ['name'=>'Fixture','email'=>'fixture@example.test','phone'=>'123','uchastok'=>'test-7','pass'=>'test-password','repass'=>'test-password'];
$id = $users->create($input);
$user = $db->getRow('SELECT * FROM users WHERE id=?i', $id);
ensure(password_verify('test-password', $user['pass']), 'bcrypt password');
ensure((int)$user['send_monthly_sms'] === 0, 'unchecked SMS');
ensure((int)$db->getOne('SELECT COUNT(*) FROM purses WHERE user_id=?i', $id) === 3, 'three wallets');
try { $users->create(array_replace($input, ['pass'=>'short','repass'=>'short'])); throw new LogicException('short password accepted'); } catch (InvalidArgumentException $expected) {}
try { $users->updateSettings($user, ['setting_email'=>'changed@example.test','setting_new_pass'=>'new-password','setting_new_pass2'=>'wrong']); throw new LogicException('password mismatch accepted'); } catch (InvalidArgumentException $expected) {}
ensure($db->getOne('SELECT email FROM users WHERE id=?i', $id) === $input['email'], 'no partial email update');
$result = $users->updateSettings($user, ['setting_email'=>'changed@example.test','setting_new_pass'=>'new-password','setting_new_pass2'=>'new-password']);
$hash = $db->getOne('SELECT pass FROM users WHERE id=?i', $id);
ensure(password_verify('new-password', $hash) && $result['auth_hash'] === hash('sha256', $hash), 'password/session result');
$users->updateProfile($id, ['name'=>'Updated','is_admin'=>1,'pass'=>'']);
ensure((int)$db->getOne('SELECT is_admin FROM users WHERE id=?i', $id) === 0, 'profile mass assignment blocked');
$db->query("INSERT INTO operations_jornal_types (id,name,type) VALUES (2,'membership','credit'),(3,'target','credit'),(4,'payment','debit')");
$charges = new \Snt\Service\ContributionService($db);
$charge = ['command_key'=>str_repeat('c',64),'contribution_user'=>(string)$id,'contribution_type'=>'2','contribution_amount'=>'12,34','contribution_comment'=>'test'];
ensure($charges->charge(1,$charge), 'first contribution');
ensure(!$charges->charge(1,$charge), 'contribution replay');
ensure($db->getOne('SELECT balance FROM purses WHERE user_id=?i AND type=2',$id) === '-12.34', 'contribution charged once');
try { $charges->charge(1,array_replace($charge,['contribution_amount'=>'15'])); throw new LogicException('changed command accepted'); } catch (InvalidArgumentException $expected) {}
$ops = new \Snt\Service\OperationService($db);
$operation = ['command_key'=>str_repeat('d',64),'balance_type'=>'1','operation_type'=>'4','area_number'=>'test-7','operation_date'=>'2026-01-01','operation_amount'=>'2,50'];
ensure($ops->add(1,$operation) && !$ops->add(1,$operation), 'manual operation replay');
ensure($db->getOne('SELECT balance FROM purses WHERE user_id=?i AND type=1',$id) === '2.50','manual credit');
// Force a failure after INSERT users and before completion of three wallets.
$db->query('ALTER TABLE purses RENAME COLUMN type TO broken_type');
try { $users->create(array_replace($input,['email'=>'second@example.test'])); throw new LogicException('wallet failure expected'); } catch (Exception $error) { if ($error instanceof LogicException) throw $error; }
ensure((int)$db->getOne('SELECT COUNT(*) FROM users') === 1,'user creation rolls back with wallets');
echo "PASS: standalone user creation/settings, wallet rollback, SMS preference, profile allowlist, contribution and operation replay; temporary MySQL tables only.\n";

class DomainFixture
{
    public $order = ['id'=>7,'variant'=>1,'amount'=>'12.34','destanation_order_id'=>'bank-7'];
    public $document = ['user'=>2,'visible'=>1,'path'=>'uploads/fixture.txt'];
    public function getRow($sql, ...$args) {
        if (strpos($sql,'FROM pre_payments') !== false) return $this->order;
        if (strpos($sql,'FROM acts') !== false || strpos($sql,'FROM reports_fhd') !== false) return $this->document;
        if (strpos($sql,'FROM users WHERE') !== false) return ['name'=>'Fixture','uchastok'=>'2'];
        if (strpos($sql,'FROM users_contracts') !== false) return ['id'=>1,'num'=>'test','date_start'=>'2020-01-01'];
        if (strpos($sql,'FROM counters') !== false) return ['model'=>'test','num'=>'2','plomb'=>'3'];
        throw new RuntimeException('Unexpected query');
    }
    public function getAll($sql, ...$args) {
        if (strpos($sql,'FROM operations_jornal') !== false) return [['amount'=>'50.00']];
        if ($args[1] === 3) return [];
        return [['prev_indications'=>'10','Indications'=>'12','additional'=>'2','additional_sum'=>'4'],['prev_indications'=>'12','Indications'=>'20','additional'=>'2','additional_sum'=>'16']];
    }
}
$fixture = new DomainFixture();
$status = ['errorCode'=>0,'orderStatus'=>2,'orderNumber'=>'7','currency'=>643,'amount'=>1234];
$bank = function () use (&$status) { return $status; };
$verification = new \Snt\Service\PaymentVerificationService($fixture, $bank);
$callback = ['status'=>'1','orderNumber'=>'7','mdOrder'=>'bank-7'];
ensure($verification->verify($callback,true)['id'] === 7,'verified payment');
foreach (['amount'=>1235,'currency'=>840,'orderStatus'=>0,'orderNumber'=>'8'] as $field=>$wrong) {
    $saved=$status[$field]; $status[$field]=$wrong;
    try { $verification->verify($callback,true); throw new LogicException('forged bank status accepted'); } catch (DomainException $e) { ensure($e->getCode()===403,'bank status rejection'); }
    $status[$field]=$saved;
}
try { $verification->verify(array_replace($callback,['mdOrder'=>'forged']),true); throw new LogicException('provider mismatch accepted'); } catch (DomainException $expected) {}
$work = dirname(__DIR__).'/temp/domain-services-'.bin2hex(random_bytes(4));
mkdir($work.'/uploads',0775,true); file_put_contents($work.'/uploads/fixture.txt','fixture'); file_put_contents($work.'/outside.txt','private');
$documents = new \Snt\Service\DocumentService($fixture,$work);
ensure($documents->download(['id'=>2],'act','1')['size']===7,'owner document');
try { $documents->download(['id'=>3],'act','1'); throw new LogicException('other owner accepted'); } catch (DomainException $e) { ensure($e->getCode()===403,'owner denied'); }
$fixture->document['path']='outside.txt';
try { $documents->download(['id'=>2],'act','1'); throw new LogicException('outside upload accepted'); } catch (DomainException $e) { ensure($e->getCode()===404,'outside upload denied'); }
$reconciliation = new \Snt\Service\ReconciliationService($fixture);
$view = $reconciliation->prepare(2,'2026-01-01','2026-01-31');
ensure((float)$view['count_sum_ind1']===20.0 && (float)$view['count_sum_ind2']===0.0 && (float)$view['saldo']===30.0,'act totals, empty tariff and saldo');
try { $reconciliation->prepare(2,'2026-02-30','2026-03-01'); throw new LogicException('bad date accepted'); } catch (InvalidArgumentException $expected) {}
unlink($work.'/uploads/fixture.txt');unlink($work.'/outside.txt');rmdir($work.'/uploads');rmdir($work);
echo "PASS: bank verification mismatches, document ownership/path boundary, reconciliation totals/date validation; no external calls.\n";
