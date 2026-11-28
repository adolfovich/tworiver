<?php
require 'connect.php';
require_once SNT_ROOT . '/classes/indication_import.php';
try {
    (new \Snt\Service\IndicationService($db))->deleteSince($form['counter'] ?? '', $form['date_from'] ?? '');
} catch (InvalidArgumentException $error) { snt_fail(422, $error->getMessage()); }
echo json_encode(['status'=>'success','text'=>'Показания удалены. Баланс и журнал обновлены']);
