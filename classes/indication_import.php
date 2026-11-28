<?php
require_once __DIR__.'/finance.php';

function snt_import_date($value)
{
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) || strtotime($value) === false || date('Y-m-d', strtotime($value)) !== $value) throw new InvalidArgumentException('Некорректная дата');
    return $value;
}

// Fixed-point hundredths, including zero. Input is rounded once, without float math.
function snt_reading_units($value)
{
    if (!is_scalar($value) || !preg_match('/^(\d{1,8})(?:[.,](\d{1,8}))?$/D', trim((string)$value), $m)) throw new InvalidArgumentException('Некорректное показание или тариф');
    $fraction = str_pad($m[2] ?? '', 3, '0');
    $units = (int)$m[1] * 100 + (int)substr($fraction, 0, 2) + ((int)$fraction[2] >= 5 ? 1 : 0);
    if ($units > 9999999999) throw new InvalidArgumentException('Показание вне допустимого диапазона');
    return $units;
}
function snt_units_decimal($units) { return intdiv($units,100).'.'.str_pad((string)($units % 100),2,'0',STR_PAD_LEFT); }

function snt_csv_indications($path, $date)
{
    snt_import_date($date);
    $file = fopen($path, 'rb');
    if (!$file) throw new RuntimeException('Не удалось открыть CSV');
    $rows = []; $line = 0;
    try {
        while (($cells = fgetcsv($file, 0, ';', '"', '')) !== false) {
            $line++;
            if ($line < 10 || $cells === [null]) continue;
            if (count($cells) < 24) throw new InvalidArgumentException('Недостаточно столбцов CSV, строка '.$line);
            $modem = trim($cells[10]);
            if ($modem === '') continue; // report footers/empty devices
            foreach ([20=>'electro_ac_p_lsum_t1',23=>'electro_ac_p_lsum_t2'] as $column=>$channel) {
                $rows[] = ['modem'=>$modem, 'date'=>$date, 'channel'=>$channel, 'value'=>snt_units_decimal(snt_reading_units(trim($cells[$column])))];
            }
        }
    } finally { fclose($file); }
    if (!$rows) throw new InvalidArgumentException('CSV не содержит показаний');
    return $rows;
}

function snt_import_indications($db, array $rows, $source)
{
    return (new \Snt\Service\IndicationService($db))->importBatch($rows, $source);
}
