<?php
namespace Snt\Repository;

final class IndicationRepository
{
    private $db;
    public function __construct($db) { $this->db = $db; }

    public function lockImport()
    {
        return $this->db->getRow('SELECT id FROM import_mutex WHERE id=1 FOR UPDATE');
    }

    public function findBatch($key)
    {
        return $this->db->getRow('SELECT result_json FROM indication_batches WHERE batch_key=?s', $key);
    }

    public function lockCounters($modem)
    {
        return $this->db->getAll('SELECT c.* FROM counters c JOIN users u ON u.id=c.user_id WHERE c.modem_num=?s AND c.dismantling_date IS NULL AND u.is_del=0 FOR UPDATE', $modem);
    }

    public function lockTariffs($channel)
    {
        return $this->db->getAll('SELECT * FROM tarifs WHERE id_waviot=?s FOR UPDATE', $channel);
    }

    public function lockSameDayReadings($counter, $tariff, $from, $day)
    {
        return $this->db->getAll('SELECT Indications FROM Indications WHERE counter_id=?i AND tarif=?i AND date >= ?s AND date < DATE_ADD(?s, INTERVAL 1 DAY) FOR UPDATE', $counter, $tariff, $from, $day);
    }

    public function lockLatestReading($counter, $tariff)
    {
        return $this->db->getRow('SELECT date, Indications FROM Indications WHERE counter_id=?i AND tarif=?i ORDER BY date DESC,id DESC LIMIT 1 FOR UPDATE', $counter, $tariff);
    }

    public function addReading($reading)
    {
        return $this->db->query('INSERT INTO Indications SET ?u', $reading);
    }

    public function insertId()
    {
        return $this->db->insertId();
    }

    public function updateLastDate($comparedDate, $date, $counter)
    {
        return $this->db->query('UPDATE counters SET last_ind_date = IF(last_ind_date IS NULL OR last_ind_date < ?s, ?s, last_ind_date) WHERE id=?i', $comparedDate, $date, $counter);
    }

    public function saveBatch($batch)
    {
        return $this->db->query('INSERT INTO indication_batches SET ?u', $batch);
    }

    public function addImportLog($period, $log)
    {
        return $this->db->query('INSERT INTO Indications_log SET period=?s, log=?s', $period, $log);
    }

    public function lockSince($counter, $date) { return $this->db->getAll('SELECT * FROM Indications WHERE counter_id = ?i AND date >= ?s ORDER BY id FOR UPDATE', $counter, $date); }
    public function deleteReading($id) { $this->db->query('DELETE FROM Indications WHERE id = ?i', $id); }
    public function refreshLastDate($counter) { $this->db->query('UPDATE counters SET last_ind_date=(SELECT MAX(date) FROM Indications WHERE counter_id=?i) WHERE id=?i', $counter, $counter); }
}
