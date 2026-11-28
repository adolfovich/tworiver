<?php
require_once __DIR__.'/indication_import.php';
function snt_waviot_request($url, $token = null, $credentials = null)
{
    $curl=curl_init($url);
    $headers=['Content-Type: application/json','X-Requested-With: XMLHttpRequest'];
    if ($token!==null) $headers[]='Authorization: bearer '.$token;
    curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>30,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>$headers]);
    if ($credentials!==null) curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($credentials)]);
    $body=curl_exec($curl); $status=curl_getinfo($curl,CURLINFO_HTTP_CODE); curl_close($curl);
    $data=is_string($body) ? json_decode($body,true) : null;
    if ($status!==200 || !is_array($data)) throw new RuntimeException('WAVIOT: нет корректного ответа');
    return $data;
}
function snt_waviot_day_rows($modem, $date, array $channels, callable $fetch)
{
    snt_import_date($date);
    $zone=new DateTimeZone('Europe/Moscow');
    $start=new DateTimeImmutable($date.' 00:00:00',$zone);
    $from=$start->getTimestamp(); $to=$start->modify('+1 day')->getTimestamp();
    $rows=[];
    foreach ($channels as $channel) {
        $response=$fetch(['modem_id'=>$modem,'from'=>$from,'to'=>$to-1,'channel'=>$channel]);
        if (!isset($response['values']) || !is_array($response['values'])) throw new RuntimeException('WAVIOT: неизвестный формат показаний');
        $latest=null; $stamp=-1;
        foreach ($response['values'] as $timestamp=>$value) {
            if (!ctype_digit((string)$timestamp)) throw new RuntimeException('WAVIOT: некорректное время показания');
            $timestamp=(int)$timestamp;
            if ($timestamp>=$from && $timestamp<$to && $timestamp>$stamp) { $latest=$value; $stamp=$timestamp; }
        }
        if ($latest===null) throw new RuntimeException('WAVIOT: нет данных за '.$date.' по каналу '.$channel);
        $rows[]=['modem'=>(string)$modem,'date'=>$date,'channel'=>$channel,'value'=>snt_units_decimal(snt_reading_units($latest))];
    }
    if (!$rows) throw new RuntimeException('WAVIOT: не настроены каналы');
    return $rows;
}
