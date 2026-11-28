<?php
require 'connect.php';
require_once dirname(__DIR__,3).'/classes/indication_import.php';
try {
    $from=snt_import_date($_POST['startDate'] ?? null);
    $to=snt_import_date($_POST['endDate'] ?? null);
    if ($from>$to) throw new InvalidArgumentException('Дата начала больше даты окончания');
    $rows=snt_csv_indications($_FILES['csvFile']['tmp_name'],$to);
    $result=snt_import_indications($db,$rows,'csv');
    echo json_encode(['status'=>'OK','msg'=>'Пакет обработан. Добавлено показаний: '.$result['inserted'].', уже существовали: '.$result['skipped'].($result['replayed'] ? '. Повтор ранее завершённого пакета.' : ''),'result'=>$result],JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $error) { snt_fail(422,$error->getMessage()); }
