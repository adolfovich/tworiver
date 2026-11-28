<?php
require_once dirname(__DIR__, 3).'/bootstrap.php';
if (array_intersect(['pay_electric','pay_membership','pay_target'],array_keys($get))) {
    try { $receipt=(new \Snt\Service\ReceiptService($db))->prepare($auth_user['id'],$get); }
    catch (InvalidArgumentException $error) { snt_fail(422,$error->getMessage()); }
    include SNT_ROOT.'/tpl/documents/receipt_page.tpl';
    exit;
}
if (($get['act'] ?? '') !== 'electric') snt_fail(422,'Не указан вид документа');
foreach (['datefrom','dateto'] as $key) {
    $value=$get[$key] ?? '';
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value) || date('Y-m-d',strtotime($value))!==$value) snt_fail(422,'Некорректный период');
}
if ($get['datefrom']>$get['dateto']) snt_fail(422,'Некорректный период');
$counter=$get['counter'] ?? '';
if (!is_string($counter) || !ctype_digit($counter)) snt_fail(422,'Некорректный счётчик');
$user_id=$auth_user['id'];
$date_from=$get['datefrom']; $date_to=$get['dateto'];
$user_data=$db->getRow('SELECT * FROM users WHERE id=?i',$user_id);
$counter_data=$db->getRow('SELECT * FROM counters WHERE id=?i AND user_id=?i',$counter,$user_id);
if (!$counter_data) snt_fail(404,'Счётчик не найден');
$user_contract=$db->getRow('SELECT * FROM users_contracts WHERE id=?i',$counter_data['contract_id']);
$user_uchastok=$user_data['uchastok']; $user_name=$user_data['name'];
$user_sch_model=$counter_data['model']; $user_sch_num=$counter_data['num']; $user_sch_plomb_num=$counter_data['plomb'];
$contract_num=$user_contract['num'] ?? ''; $contract_date=$user_contract['date_start'] ?? '';
include SNT_ROOT.'/legacy/documents/counter_reconciliation.php';