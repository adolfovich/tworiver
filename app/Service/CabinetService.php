<?php
namespace Snt\Service;

use InvalidArgumentException;

final class CabinetService
{
    private $repository;
    private $users;
    public function __construct($db) { $this->repository = new \Snt\Repository\CabinetRepository($db); $this->users = new \Snt\Repository\UserRepository($db); }
    public function overview($user)
    {
        $electric_balance = $this->repository->balance($user, 1);
        $membership_balance = $this->repository->balance($user, 2);
        $target_balance = $this->repository->balance($user, 3);
        $total_balance = $electric_balance + $membership_balance + $target_balance;
        $loan_balance = $this->repository->loanTotal($user) - $this->repository->loanPayments($user);
        return compact('electric_balance','membership_balance','target_balance','total_balance','loan_balance');
    }
    public function electricity($user, array $query)
    {
        $opStartDate = $query['datefrom'] ?? date('Y-m-01');
        $opEndDate = $query['dateto'] ?? date('Y-m-d');
        foreach ([$opStartDate, $opEndDate] as $date) {
            if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) || date('Y-m-d', strtotime($date)) !== $date) throw new InvalidArgumentException('Некорректный период');
        }
        if ($opStartDate > $opEndDate) throw new InvalidArgumentException('Некорректный период');
        $showOperations = isset($query['datefrom']) || isset($query['dateto']);
        $electric_balance = $this->repository->balance($user, 1);
        $contracts = $this->repository->activeContracts($user);
        $countersByContract = $this->repository->countersForContracts(array_column($contracts, 'id'));
        $current_tarifs = $this->repository->tariffs();
        $tarifs_greed = $current_tarifs ? 12 / count($current_tarifs) : 12;
        $operations = $this->repository->electricOperations($user, $opStartDate, $opEndDate.' 23:59:59');
        $acts = $this->repository->electricActs($user);
        return compact('opStartDate','opEndDate','showOperations','electric_balance','contracts','countersByContract','current_tarifs','tarifs_greed','operations','acts');
    }
    public function userCard($id)
    {
        $curr_user_data = $this->users->find($id);
        if (!$curr_user_data) throw new InvalidArgumentException('Пользователь не найден');
        $curr_user_contracts = $this->repository->contracts($id);
        $countersByContract = $this->repository->countersForContracts(array_column($curr_user_contracts, 'id'));
        $curr_user_acts = $this->repository->acts($id);
        $curr_electric_balance = $this->repository->balance($id, 1);
        $curr_membership_balance = $this->repository->balance($id, 2);
        $curr_target_balance = $this->repository->balance($id, 3);
        $curr_count_balance = $curr_electric_balance + $curr_membership_balance + $curr_target_balance;
        return compact('curr_user_data','curr_user_contracts','countersByContract','curr_user_acts','curr_electric_balance','curr_membership_balance','curr_target_balance','curr_count_balance');
    }
}
