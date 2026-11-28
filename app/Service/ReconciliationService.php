<?php
namespace Snt\Service;

use InvalidArgumentException;

final class ReconciliationService
{
    private $documents;
    private $users;
    public function __construct($db) { $this->documents = new \Snt\Repository\DocumentRepository($db); $this->users = new \Snt\Repository\UserRepository($db); }
    public function prepare($userId, $from, $to)
    {
        $date_from = $this->date($from);
        $date_to = $this->date($to);
        if ($date_from > $date_to) throw new InvalidArgumentException('Дата окончания раньше даты начала');
        $user = $this->users->find($userId);
        $contract = $this->documents->activeContract($userId);
        $counter = $contract ? $this->documents->counter($contract['id']) : false;
        if (!$user || !$contract || !$counter) throw new InvalidArgumentException('Нет пользователя, действующего договора или счётчика для акта');
        $user_name = $user['name']; $user_uchastok = $user['uchastok'];
        $contract_num = $contract['num']; $contract_date = $contract['date_start'];
        $user_sch_model = $counter['model']; $user_sch_num = $counter['num']; $user_sch_plomb_num = $counter['plomb'];
        $monthlyRows = []; $count_sum_ind1 = 0; $count_sum_ind2 = 0;
        for ($month = new \DateTimeImmutable(substr($date_from, 0, 7).'-01'); $month->format('Y-m-d') <= $date_to; $month = $month->modify('+1 month')) {
            // Preserve the historical calendar-month scope of the v2 act.
            $first = $month->format('Y-m-01'); $last = $month->format('Y-m-t');
            $t1 = $this->documents->monthlyReadings($userId, 2, $first, $last);
            $t2 = $this->documents->monthlyReadings($userId, 3, $first, $last);
            if (!$t1 && !$t2) continue;
            $row = ['monthNum'=>$month->format('m'), 'year'=>$month->format('Y'), 't1_ind'=>$this->summarize($t1), 't2_ind'=>$this->summarize($t2)];
            $count_sum_ind1 += $row['t1_ind']['additional_sum'];
            $count_sum_ind2 += $row['t2_ind']['additional_sum'];
            $monthlyRows[] = $row;
        }
        $result_user_payments = $this->documents->payments($userId, $date_from, $date_to);
        $sum_payments = array_sum(array_column($result_user_payments, 'amount'));
        $signedSaldo = $sum_payments - $count_sum_ind1 - $count_sum_ind2;
        $saldo_name = $signedSaldo > 0 ? 'Дебет' : ($signedSaldo < 0 ? 'Кредит' : '');
        $saldo = abs($signedSaldo);
        return compact('date_from','date_to','user_name','user_uchastok','contract_num','contract_date','user_sch_model','user_sch_num','user_sch_plomb_num','monthlyRows','count_sum_ind1','count_sum_ind2','result_user_payments','sum_payments','saldo_name','saldo');
    }
    private function date($value)
    {
        if (is_string($value)) foreach (['Y-m-d','d.m.Y'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!'.$format, $value);
            if ($date && $date->format($format) === $value) return $date->format('Y-m-d');
        }
        throw new InvalidArgumentException('Некорректная дата акта');
    }
    public function summarize(array $rows)
    {
        if (!$rows) return ['prev_indications'=>0,'Indications'=>0,'additional'=>0,'additional_sum'=>0];
        if (count($rows) === 1) return $rows[0];
        $first = reset($rows); $last = end($rows);
        // Keep the existing v2 calculation; tariff-change reconciliation is separate work.
        return ['prev_indications'=>$first['prev_indications'], 'Indications'=>$last['Indications'], 'additional'=>$first['additional'], 'additional_sum'=>($last['Indications']-$first['prev_indications'])*$first['additional']];
    }
}
