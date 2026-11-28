<?php
namespace Snt\Repository;

final class CabinetRepository
{
    private $db;
    public function __construct($db) { $this->db = $db; }
    public function balance($user, $type) { return $this->db->getOne('SELECT balance FROM purses WHERE user_id = ?i AND type = ?i', $user, $type); }
    public function contracts($user) { return $this->db->getAll('SELECT * FROM users_contracts WHERE user = ?i', $user); }
    public function activeContracts($user) { return $this->db->getAll('SELECT * FROM users_contracts WHERE user = ?i AND date_end IS NULL', $user); }
    public function counters($contract) { return $this->db->getAll('SELECT * FROM counters WHERE contract_id = ?i AND dismantling_date IS NULL', $contract); }
    public function countersForContracts(array $ids)
    {
        $grouped = array_fill_keys($ids, []);
        if ($ids) foreach ($this->db->getAll('SELECT * FROM counters WHERE contract_id IN (?a) AND dismantling_date IS NULL ORDER BY id', $ids) as $row) $grouped[$row['contract_id']][] = $row;
        return $grouped;
    }
    public function tariffs() { return $this->db->getAll('SELECT * FROM tarifs'); }
    public function acts($user) { return $this->db->getAll('SELECT * FROM acts WHERE user = ?i', $user); }
    public function electricActs($user) { return $this->db->getAll('SELECT * FROM acts WHERE user = ?i AND type = 1', $user); }
    public function operations($user, $type) { return $this->db->getAll('SELECT oj.*, (SELECT name FROM operations_jornal_types WHERE id = oj.op_type) as operation_name FROM operations_jornal oj WHERE oj.balance_type = ?i AND user_id = ?i ORDER BY oj.date DESC', $type, $user); }
    public function electricOperations($user, $from, $to) { return $this->db->getAll('SELECT oj.*, (SELECT name FROM operations_jornal_types WHERE id = oj.op_type) as operation_name FROM operations_jornal oj WHERE oj.user_id = ?i AND oj.balance_type = 1 AND oj.date BETWEEN ?s AND ?s ORDER BY date DESC', $user, $from, $to); }
    public function loanTotal($user) { return $this->db->getOne('SELECT SUM(amount) FROM loans WHERE user_id = ?i', $user); }
    public function loanPayments($user) { return $this->db->getOne('SELECT SUM(payment_amount) FROM loans_payments WHERE loan IN (SELECT id FROM loans WHERE user_id = ?i)', $user); }
}
