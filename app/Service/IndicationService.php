<?php
namespace Snt\Service;

require_once dirname(__DIR__, 2) . '/classes/indication_import.php';

use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class IndicationService
{
    private $db;
    private $repository;
    public function __construct($db)
    {
        $this->db = $db;
        $this->repository = new \Snt\Repository\IndicationRepository($db);
    }

    public function importBatch(array $rows, $source)
    {
        $db = $this->db;
        if (!$rows || count($rows) > 20000 || !in_array($source,['csv','waviot'],true)) throw new InvalidArgumentException('Некорректный пакет');
        $canonical = [];
        foreach ($rows as $row) {
            if (!isset($row['modem'],$row['date'],$row['channel'],$row['value']) || !is_string($row['modem']) || !preg_match('/^[a-zA-Z0-9_-]{1,64}$/D',$row['modem']) || !is_string($row['channel']) || !preg_match('/^electro_ac_p_lsum_t[1-9]$/D',$row['channel'])) throw new InvalidArgumentException('Некорректный модем или канал');
            $item=['modem'=>$row['modem'],'date'=>snt_import_date($row['date']),'channel'=>$row['channel'],'value'=>snt_units_decimal(snt_reading_units($row['value']))];
            $key=$item['modem'].'/'.$item['date'].'/'.$item['channel'];
            if (isset($canonical[$key]) && $canonical[$key] !== $item) throw new InvalidArgumentException('Разные показания для одного счётчика и даты');
            $canonical[$key]=$item;
    }
    ksort($canonical);
    $batchKey=hash('sha256',json_encode([$source,array_values($canonical)]));
    return snt_transaction($db,function () use ($db,$canonical,$batchKey,$source) {
        // Shared by CSV, WAVIOT and deletion. No external I/O while holding this lock.
        if (!$this->repository->lockImport()) throw new RuntimeException('Import migration required');
        $done=$this->repository->findBatch($batchKey);
        if ($done) { $result=json_decode($done['result_json'],true); $result['replayed']=true; return $result; }
        $result=['inserted'=>0,'skipped'=>0,'replayed'=>false];
        foreach ($canonical as $row) {
            $counters=$this->repository->lockCounters($row['modem']);
            if (count($counters)!==1) throw new InvalidArgumentException('Не найден единственный действующий счётчик: '.$row['modem']);
            $counter=$counters[0];
            $tariffs=$this->repository->lockTariffs($row['channel']);
            if (count($tariffs)!==1) throw new InvalidArgumentException('Не найден единственный тариф');
            $tariff=$tariffs[0];
            $same=$this->repository->lockSameDayReadings($counter['id'], $tariff['id'], $row['date'], $row['date']);
            if ($same) {
                if (count($same)!==1 || snt_reading_units($same[0]['Indications'])!==snt_reading_units($row['value'])) throw new InvalidArgumentException('Конфликт с сохранёнными показаниями: '.$row['modem'].' '.$row['date']);
                $result['skipped']++; continue;
            }
            $previous=$this->repository->lockLatestReading($counter['id'], $tariff['id']);
            if ($previous && substr($previous['date'],0,10)>=$row['date']) throw new InvalidArgumentException('Нельзя вставлять показание перед уже рассчитанными: '.$row['modem']);
            $prev=$previous ? snt_reading_units($previous['Indications']) : 0;
            $delta=snt_reading_units($row['value'])-$prev;
            if ($delta<0) throw new InvalidArgumentException('Показание меньше предыдущего: '.$row['modem']);
            $price=snt_reading_units($tariff['price']);
            if ($price && $delta>intdiv(PHP_INT_MAX-50,$price)) throw new InvalidArgumentException('Слишком большая стоимость');
            $amount=snt_units_decimal(intdiv($delta*$price+50,100));
            $this->repository->addReading(['date'=>$row['date'],'user'=>$counter['user_id'],'counter_id'=>$counter['id'],'tarif'=>$tariff['id'],'Indications'=>$row['value'],'prev_indications'=>snt_units_decimal($prev),'additional'=>$tariff['price'],'additional_sum'=>$amount,'auto'=>1]);
            if ($amount!=='0.00') snt_change_balance($db,$counter['user_id'],1,5,$amount,'Начисление по показанию #'.$this->repository->insertId());
            $this->repository->updateLastDate($row['date'], $row['date'], $counter['id']);
            $result['inserted']++;
        }
        $json=json_encode($result);
        $this->repository->saveBatch(['batch_key'=>$batchKey,'source'=>$source,'result_json'=>$json]);
        $this->repository->addImportLog('batch:'.$batchKey, $source.' '.$json);
        return $result;
    });
    }

    public function deleteSince($counter, $date)
    {
        if (!is_scalar($counter) || !ctype_digit((string)$counter) || (int)$counter < 1) throw new InvalidArgumentException('Некорректный счётчик');
        snt_import_date($date);
        return snt_transaction($this->db, function () use ($counter, $date) {
            if (!$this->repository->lockImport()) throw new RuntimeException('Import migration required');
            foreach ($this->repository->lockSince($counter, $date) as $row) {
                if ((float)$row['additional_sum'] !== 0.0) snt_change_balance($this->db, $row['user'], 1, 4, $row['additional_sum'], 'Отмена начисления по показанию #'.$row['id']);
                $this->repository->deleteReading($row['id']);
            }
            $this->repository->refreshLastDate($counter);
        });
    }
}
