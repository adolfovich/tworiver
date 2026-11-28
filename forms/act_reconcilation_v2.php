<?php
require_once dirname(__DIR__) . '/bootstrap.php';
try {
    extract((new \Snt\Service\ReconciliationService($db))->prepare($get['user'] ?? '', $get['datefrom'] ?? '', $get['dateto'] ?? ''), EXTR_SKIP);
} catch (InvalidArgumentException $error) { snt_fail(422, $error->getMessage()); }
include SNT_ROOT . '/tpl/documents/reconciliation_v2.tpl';
