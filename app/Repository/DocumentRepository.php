<?php
namespace Snt\Repository;

final class DocumentRepository
{
    private $db;
    public function __construct($db) { $this->db = $db; }
    public function act($id) { return $this->db->getRow('SELECT * FROM acts WHERE id = ?i', $id); }
    public function report($id) { return $this->db->getRow('SELECT * FROM reports_fhd WHERE id = ?i', $id); }

    public function activeContract($user) { return $this->db->getRow('SELECT * FROM users_contracts WHERE user = ?i AND date_end IS NULL', $user); }
    public function counter($contract) { return $this->db->getRow('SELECT * FROM counters WHERE contract_id = ?i', $contract); }
    public function monthlyReadings($user, $tariff, $from, $to) { return $this->db->getAll('SELECT * FROM Indications i WHERE i.Indications != i.prev_indications AND i.user = ?i AND i.tarif = ?i AND i.date BETWEEN ?s AND ?s ORDER BY i.date, i.id', $user, $tariff, $from, $to); }
    public function payments($user, $from, $to) { return $this->db->getAll('SELECT * FROM operations_jornal WHERE balance_type = 1 AND (op_type = 4 OR op_type = 1) AND user_id = ?i AND date BETWEEN ?s AND ?s ORDER BY date', $user, $from, $to); }
}
