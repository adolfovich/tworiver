<?php
namespace Snt\Repository;

final class FinanceRepository
{
    private $db;
    public function __construct($db) { $this->db = $db; }

    public function claimCommand($key, $fingerprint)
    {
        return $this->db->query('INSERT INTO financial_commands (command_key, fingerprint) VALUES (?s, ?s) ON DUPLICATE KEY UPDATE command_key = command_key', $key, $fingerprint);
    }

    public function lockCommand($key)
    {
        return $this->db->getRow('SELECT * FROM financial_commands WHERE command_key = ?s FOR UPDATE', $key);
    }

    public function completeCommand($key)
    {
        return $this->db->query('UPDATE financial_commands SET completed = 1 WHERE command_key = ?s', $key);
    }

    public function operationType($operation)
    {
        return $this->db->getOne('SELECT type FROM operations_jornal_types WHERE id = ?i', $operation);
    }

    public function lockWallets($user, $type)
    {
        return $this->db->getAll('SELECT id FROM purses WHERE user_id = ?i AND type = ?i FOR UPDATE', $user, $type);
    }

    public function updateBalance($symbol, $amount, $walletId, $limitAmount)
    {
        if (!in_array($symbol, ['+', '-'], true)) throw new \InvalidArgumentException('Invalid balance operator');
        return $this->db->query('UPDATE purses SET balance = balance ' . $symbol . ' ?s WHERE id = ?i AND balance ' . $symbol . ' ?s BETWEEN -99999999.99 AND 99999999.99', $amount, $walletId, $limitAmount);
    }

    public function affectedRows()
    {
        return $this->db->affectedRows();
    }

    public function addJournalEntry($entry)
    {
        return $this->db->query('INSERT INTO operations_jornal SET ?u', $entry);
    }

    public function lockOrder($id)
    {
        return $this->db->getRow('SELECT * FROM pre_payments WHERE id = ?i FOR UPDATE', $id);
    }

    public function addPayment($payment)
    {
        return $this->db->query('INSERT INTO payments SET ?u', $payment);
    }

    public function completeOrder($id)
    {
        return $this->db->query('UPDATE pre_payments SET status = 1 WHERE id = ?i', $id);
    }
}
