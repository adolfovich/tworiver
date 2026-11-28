<?php
namespace Snt\Repository;

final class UserRepository
{
    private $db;
    public function __construct($db) { $this->db = $db; }
    public function passwordColumn() { return $this->db->getRow("SHOW COLUMNS FROM users LIKE 'pass'"); }
    public function find($id) { return $this->db->getRow('SELECT * FROM users WHERE id = ?i', $id); }
    public function findByPlot($plot) { return $this->db->getRow('SELECT * FROM users WHERE uchastok = ?s AND is_del = 0', $plot); }
    public function create(array $values)
    {
        $this->db->query('INSERT INTO users SET ?u', $values);
        return $this->db->insertId();
    }
    public function createWallet($user, $type) { $this->db->query('INSERT INTO purses SET user_id = ?i, type = ?i', $user, $type); }
    public function update($id, array $values) { return $this->db->query('UPDATE users SET ?u WHERE id = ?i', $values, $id); }
    public function email($id) { return $this->db->getOne('SELECT email FROM users WHERE id = ?i', $id); }
    public function updateEmail($id, $email) { return $this->db->query('UPDATE users SET email = ?s WHERE id = ?i', $email, $id); }
    public function updatePassword($id, $hash) { return $this->db->query('UPDATE users SET pass = ?s WHERE id = ?i', $hash, $id); }
}
