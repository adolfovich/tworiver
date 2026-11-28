<?php
namespace Snt\Repository;

final class PaymentRegistrationRepository
{
    private $db;
    public function __construct($db) { $this->db = $db; }

    public function databaseName()
    {
        return $this->db->getOne('SELECT DATABASE()');
    }

    public function acquireLock($name)
    {
        return $this->db->getOne('SELECT GET_LOCK(?s, 5)', $name);
    }

    public function lockRequestKey($key)
    {
        return $this->db->getRow('SELECT * FROM payment_request_keys WHERE request_key=?s FOR UPDATE', $key);
    }

    public function lockSlot($fingerprint)
    {
        return $this->db->getRow('SELECT order_id FROM payment_registration_slots WHERE slot_key=?s FOR UPDATE', $fingerprint);
    }

    public function lockOrder($id)
    {
        return $this->db->getRow('SELECT * FROM pre_payments WHERE id=?i FOR UPDATE', $id);
    }

    public function findActiveUser($id)
    {
        return $this->db->getRow('SELECT * FROM users WHERE id=?i AND is_del=0', $id);
    }

    public function defaultPaymentSystem()
    {
        return $this->db->getOne("SELECT data FROM settings WHERE cfgname='default_paysystem'");
    }

    public function createOrder($user, $variant, $amount)
    {
        return $this->db->query('INSERT INTO pre_payments SET user_id=?i,variant=?i,amount=?s', $user, $variant, $amount);
    }

    public function insertId()
    {
        return $this->db->insertId();
    }

    public function prepareRegistration($order, $state, $requestJson)
    {
        return $this->db->query('INSERT INTO payment_registrations SET order_id=?i,state=?s,request_json=?s', $order, $state, $requestJson);
    }

    public function saveSlot($fingerprint, $order)
    {
        return $this->db->query('INSERT INTO payment_registration_slots SET slot_key=?s,order_id=?i ON DUPLICATE KEY UPDATE order_id=VALUES(order_id)', $fingerprint, $order);
    }

    public function saveRequestKey($key, $fingerprint, $order)
    {
        return $this->db->query('INSERT INTO payment_request_keys SET request_key=?s,fingerprint=?s,order_id=?i', $key, $fingerprint, $order);
    }

    public function findOrder($id)
    {
        return $this->db->getRow('SELECT * FROM pre_payments WHERE id=?i', $id);
    }

    public function findRegistration($order)
    {
        return $this->db->getRow('SELECT * FROM payment_registrations WHERE order_id=?i', $order);
    }

    public function markDispatched($order)
    {
        return $this->db->query("UPDATE payment_registrations SET state='dispatched' WHERE order_id=?i", $order);
    }

    public function setProviderId($provider, $order)
    {
        return $this->db->query('UPDATE pre_payments SET destanation_order_id=?s WHERE id=?i', $provider, $order);
    }

    public function setRegistrationResult($state, $url, $order)
    {
        return $this->db->query('UPDATE payment_registrations SET state=?s,form_url=?s WHERE order_id=?i', $state, $url, $order);
    }

    public function markUnknown($order)
    {
        return $this->db->query("UPDATE payment_registrations SET state='unknown' WHERE order_id=?i AND state<>'ready'", $order);
    }

    public function releaseLock($name)
    {
        return $this->db->getOne('SELECT RELEASE_LOCK(?s)', $name);
    }
}
