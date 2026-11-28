<?php
// Preserve historical URL and calculation; v2 is a different report.
require_once dirname(__DIR__).'/bootstrap.php';
foreach (['datefrom','dateto'] as $key) {
    $value=$get[$key] ?? '';
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value) || date('Y-m-d',strtotime($value))!==$value) snt_fail(422,'Некорректный период');
}
if ($get['datefrom']>$get['dateto']) snt_fail(422,'Некорректный период');
require SNT_ROOT.'/legacy/documents/act_reconciliation.php';
