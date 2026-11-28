<?php
require dirname(__DIR__).'/classes/database.php';
require dirname(__DIR__).'/classes/safemysql.class.php';
require dirname(__DIR__).'/classes/indication_import.php';
require dirname(__DIR__).'/classes/payment_registration.php';
require dirname(__DIR__).'/classes/waviot_import.php';
$db=new SafeMySQL(snt_database_config(dirname(__DIR__)));
function verify($ok,$label) { if (!$ok) throw new RuntimeException($label); }
$tables=['users','counters','tarifs','Indications','Indications_log','purses','operations_jornal','operations_jornal_types','import_mutex','indication_batches','pre_payments','payments','payment_request_keys','payment_registration_slots','payment_registrations'];
foreach ($tables as $table) { $schema=$db->getRow('SHOW CREATE TABLE ?n',$table); $db->query(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$schema['Create Table'])); }
$db->query("INSERT INTO users (id,name,email,pass,phone,uchastok,paysystem) VALUES (1,'fixture','fixture@example.test','unused','','1','sberpay')");
$db->query("INSERT INTO counters (id,user_id,contract_id,modem_num) VALUES (1,1,1,'fixture')");
$db->query("INSERT INTO tarifs (id,id_waviot,name,unit,price) VALUES (2,'electro_ac_p_lsum_t1','T1',1,2.00),(3,'electro_ac_p_lsum_t2','T2',1,1.00)");
$db->query("INSERT INTO operations_jornal_types (id,name,type) VALUES (4,'payment','debit'),(5,'charge','credit')");
$db->query('INSERT INTO purses (user_id,type,balance) VALUES (1,1,0),(1,2,0),(1,3,0)');
$db->query('INSERT INTO import_mutex VALUES (1)');
$rows=[['modem'=>'fixture','date'=>'2026-01-01','channel'=>'electro_ac_p_lsum_t1','value'=>'10,50'],['modem'=>'fixture','date'=>'2026-01-01','channel'=>'electro_ac_p_lsum_t2','value'=>'5,25']];
verify(snt_import_indications($db,$rows,'csv')['inserted']===2,'batch inserted');
verify(snt_import_indications($db,array_reverse($rows),'csv')['replayed'],'canonical replay');
verify(snt_import_indications($db,$rows,'waviot')['skipped']===2,'cross-source duplicate');
verify($db->getOne('SELECT balance FROM purses WHERE type=1')==='-26.25','exact charge');
$bad=$rows; $bad[0]['date']=$bad[1]['date']='2026-01-02'; $bad[0]['value']='11.00'; $bad[1]['value']='4.00';
try { snt_import_indications($db,$bad,'csv'); throw new LogicException('negative reading accepted'); } catch (InvalidArgumentException $expected) {}
verify((int)$db->getOne('SELECT COUNT(*) FROM Indications')===2,'whole batch rollback');
verify($db->getOne('SELECT last_ind_date FROM counters')==='2026-01-01','counter date rollback');
verify($db->getOne('SELECT balance FROM purses WHERE type=1')==='-26.25','batch balance rollback');
$bad[1]['value']='6.00';
verify(snt_import_indications($db,$bad,'csv')['inserted']===2,'resume corrected batch');
$next=$bad; $next[0]['date']=$next[1]['date']='2026-01-03'; $next[0]['value']='12.00'; $next[1]['value']='7.00';
$balanceBefore=$db->getOne('SELECT balance FROM purses WHERE type=1');
$db->query('ALTER TABLE operations_jornal RENAME COLUMN comment TO broken_comment');
try { snt_import_indications($db,$next,'csv'); throw new LogicException('journal failure expected'); } catch (Exception $error) { if ($error instanceof LogicException) throw $error; }
$db->query('ALTER TABLE operations_jornal RENAME COLUMN broken_comment TO comment');
verify((int)$db->getOne('SELECT COUNT(*) FROM Indications')===4 && $db->getOne('SELECT balance FROM purses WHERE type=1')===$balanceBefore,'journal failure rolls back indication and balance');
verify(snt_import_indications($db,$next,'csv')['inserted']===2,'resume after journal failure');
$calls=[];
$bank=function($variant,$method,$params) use (&$calls) { $calls[]=$method; return ['orderId'=>'provider-'.$params['orderNumber'],'formUrl'=>'https://bank.example.test/pay/'.$params['orderNumber']]; };
$first=snt_register_payment($db,1,1,'10.00',str_repeat('a',64),$bank);
$again=snt_register_payment($db,1,1,'10.00',str_repeat('a',64),$bank);
$reopened=snt_register_payment($db,1,1,'10.00',str_repeat('b',64),$bank);
verify($first===$again && $first===$reopened && $calls===['register'],'one registration across repeats and new forms');
try { snt_register_payment($db,1,1,'11.00',str_repeat('a',64),$bank); throw new LogicException('changed amount accepted'); } catch (InvalidArgumentException $expected) {}
$lost=function($variant,$method,$params) use (&$calls) {
    $calls[]=$method;
    if ($method==='register') throw new RuntimeException('simulated response loss');
    return ['errorCode'=>'0','orderNumber'=>$params['orderNumber'],'orderId'=>'recovered-'.$params['orderNumber'],'currency'=>643,'amount'=>2000,'orderStatus'=>0,'formUrl'=>'https://bank.example.test/recovered'];
};
try { snt_register_payment($db,1,1,'20.00',str_repeat('c',64),$lost); throw new LogicException('expected timeout'); } catch (RuntimeException $expected) {}
$recovered=snt_register_payment($db,1,1,'20.00',str_repeat('d',64),$lost);
verify($recovered['url']==='https://bank.example.test/recovered' && $calls===['register','register','getOrderStatusExtended'],'timeout reconciled without registering again');
$unknown=function($v,$m,$p) { throw new RuntimeException('offline'); };
foreach (['e','f'] as $key) { try { snt_register_payment($db,1,1,'30.00',str_repeat($key,64),$unknown); } catch (RuntimeException $expected) {} }
verify((int)$db->getOne('SELECT COUNT(*) FROM pre_payments')===3,'unknown order retained');
$paid=function($v,$m,$p) { return ['errorCode'=>0,'orderNumber'=>$p['orderNumber'],'orderId'=>'paid-recovered','currency'=>643,'amount'=>3000,'orderStatus'=>2]; };
verify(snt_register_payment($db,1,1,'30.00',str_repeat('e',64),$paid)['status']==='PAID','recovered paid order settled');
verify(snt_register_payment($db,1,1,'30.00',str_repeat('e',64),$unknown)['status']==='PAID','paid request never registers again');
$noLink=function($v,$m,$p) {
 if ($m==='register') throw new RuntimeException('lost');
 return ['errorCode'=>0,'orderNumber'=>$p['orderNumber'],'orderId'=>'no-link','currency'=>643,'amount'=>4000,'orderStatus'=>0];
};
foreach (['1','2'] as $key) { try { snt_register_payment($db,1,1,'40.00',str_repeat($key,64),$noLink); throw new LogicException('missing URL accepted'); } catch (RuntimeException $expected) {} }
verify((int)$db->getOne('SELECT COUNT(*) FROM pre_payments')===4,'missing URL never creates replacement');
verify(snt_reading_units('1,235')===124,'comma rounding');
$day=snt_waviot_day_rows('fixture','2026-01-03',['electro_ac_p_lsum_t1'],function($p) { return ['values'=>[(string)$p['from']=>'1.00',(string)$p['to']=>'2.00']]; });
verify($day[0]['value']==='2.00','latest daily reading');
// CSV retains the decimal comma in both channels and handles quoted columns.
$path=dirname(__DIR__).'/temp/snt_csv_'.bin2hex(random_bytes(8)).'.csv';
try {
 $f=fopen($path,'wb'); for($i=0;$i<9;$i++) fwrite($f,"header\n");
 $cells=array_fill(0,24,''); $cells[10]='fixture'; $cells[20]='10,50'; $cells[23]='5,25'; fputcsv($f,$cells,';'); fclose($f);
 $parsed=snt_csv_indications($path,'2026-01-01'); verify($parsed[1]['value']==='5.25','CSV T2 precision');
} finally { unlink($path); }
// Deletion uses the same service and mutex as imports, with atomic reversal.
$service = new \Snt\Service\IndicationService($db);
$before = $db->getOne('SELECT balance FROM purses WHERE type=1');
$credit = $db->getOne("SELECT SUM(additional_sum) FROM Indications WHERE date >= '2026-01-03'");
$db->query('ALTER TABLE operations_jornal RENAME COLUMN comment TO broken_comment');
try { $service->deleteSince(1,'2026-01-03'); throw new LogicException('deletion journal failure expected'); } catch (Exception $error) { if ($error instanceof LogicException) throw $error; }
$db->query('ALTER TABLE operations_jornal RENAME COLUMN broken_comment TO comment');
verify((int)$db->getOne('SELECT COUNT(*) FROM Indications')===6 && $db->getOne('SELECT balance FROM purses WHERE type=1')===$before, 'deletion rollback');
$service->deleteSince(1,'2026-01-03');
verify((int)$db->getOne('SELECT COUNT(*) FROM Indications')===4, 'deleted latest readings');
verify(abs((float)$db->getOne('SELECT balance FROM purses WHERE type=1') - ((float)$before+(float)$credit))<0.001, 'reversed charge');
verify($db->getOne('SELECT last_ind_date FROM counters')==='2026-01-02', 'last date refreshed');
$after=$db->getOne('SELECT balance FROM purses WHERE type=1');
$service->deleteSince(1,'2026-01-03');
verify($db->getOne('SELECT balance FROM purses WHERE type=1')===$after,'deletion replay');
echo "PASS: atomic batch rollback/replay/resume/deletion, cross-source deduplication, CSV precision, WAVIOT daily selection, registration replay/new forms/timeout recovery; temporary tables only.\n";
