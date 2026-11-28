<?php
require_once dirname(__DIR__).'/bootstrap.php';
require_once dirname(__DIR__).'/classes/indication_import.php';
$options=getopt('', ['file:', 'from:', 'to:']);
try {
    $from=snt_import_date($options['from'] ?? null);
    $to=snt_import_date($options['to'] ?? null);
    if ($from>$to) throw new InvalidArgumentException('Дата начала больше даты окончания');
    $rows=snt_csv_indications($options['file'] ?? (SNT_ROOT.'/storage/imports/indications.csv'),$to);
    echo json_encode(snt_import_indications($db,$rows,'csv'),JSON_UNESCAPED_UNICODE).PHP_EOL;
} catch (Throwable $error) { fwrite(STDERR, 'Импорт не завершён: '.$error->getMessage().PHP_EOL); exit(1); }
