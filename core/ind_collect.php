<?php
require_once dirname(__DIR__).'/bootstrap.php';
snt_integration_enabled();
require_once dirname(__DIR__).'/classes/waviot_import.php';
$options=getopt('', ['from:','to:']);
try {
    $yesterday=(new DateTimeImmutable('yesterday',new DateTimeZone('Europe/Moscow')))->format('Y-m-d');
    $from=snt_import_date($options['from'] ?? $yesterday);
    $to=snt_import_date($options['to'] ?? $yesterday);
    if ($from>$to || $to>$yesterday) throw new InvalidArgumentException('Нужен завершённый диапазон дат, не позже вчерашнего дня');
    $auth=snt_waviot_request('https://auth.waviot.ru/?action=user-login',null,['login'=>snt_secret('SNT_WAVIOT_LOGIN'),'password'=>snt_secret('SNT_WAVIOT_PASSWORD')]);
    $token=$auth['WAVIOT_JWT'] ?? null;
    if (!is_string($token) || $token==='') throw new RuntimeException('WAVIOT: авторизация не подтверждена');
    $channels=$db->getCol("SELECT id_waviot FROM tarifs WHERE id_waviot REGEXP '^electro_ac_p_lsum_t[1-9]$' ORDER BY id_waviot");
    $counters=$db->getAll("SELECT c.* FROM counters c JOIN users u ON u.id=c.user_id WHERE u.is_del=0 AND c.modem_num IS NOT NULL AND c.modem_num<>'' AND c.dismantling_date IS NULL AND (SELECT date_end FROM users_contracts WHERE id=c.contract_id) IS NULL ORDER BY c.id");
    $failed=0; $batches=0;
    foreach ($counters as $counter) {
        for ($date=$from; $date<=$to; $date=date('Y-m-d',strtotime($date.' +1 day'))) {
            if (!empty($counter['install_date']) && $date<$counter['install_date']) continue;
            try {
                // Fetch all channels before entering the database transaction.
                $rows=snt_waviot_day_rows($counter['modem_num'],$date,$channels,function ($params) use ($token) {
                    return snt_waviot_request('https://lk.waviot.ru/api.data/get_modem_channel_values/?'.http_build_query($params),$token);
                });
                snt_import_indications($db,$rows,'waviot');
                $batches++;
            } catch (Throwable $error) {
                // Do not skip ahead after a missing day: rerun the same range to resume.
                fwrite(STDERR,'Счётчик #'.$counter['id'].', '.$date.': пакет не завершён; повторите диапазон после проверки.'.PHP_EOL);
                $failed++; break;
            }
        }
    }
    echo json_encode(['completed_batches'=>$batches,'failed_counters'=>$failed]).PHP_EOL;
    exit($failed ? 1 : 0);
} catch (Throwable $error) { fwrite(STDERR,'Сбор показаний не завершён: '.$error->getMessage().PHP_EOL); exit(1); }
