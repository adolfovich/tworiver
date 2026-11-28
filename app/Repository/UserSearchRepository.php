<?php
namespace Snt\Repository;

final class UserSearchRepository
{
    private $db;
    public function __construct($db) { $this->db = $db; }
    public function candidates($text, $sort)
    {
        $keys = ['area'=>'u.uchastok', 'name'=>'u.name', 'id'=>'u.id', 'balance'=>'(SELECT SUM(balance) FROM purses WHERE user_id=u.id)'];
        $like = '%'.$text.'%';
        return $this->db->getAll('SELECT u.id, '.$keys[$sort].' AS sort_key FROM users u WHERE u.is_del=0 AND (u.name LIKE ?s OR u.email LIKE ?s OR u.phone LIKE ?s OR u.uchastok LIKE ?s) ORDER BY u.id', $like, $like, $like, $like);
    }
    public function users(array $ids, $type)
    {
        return $this->db->getAll('SELECT u.id,u.uchastok,u.cad_number,u.p_area,u.name,u.phone,p.balance FROM users u LEFT JOIN purses p ON p.user_id=u.id AND p.type=?i WHERE u.id IN (?a)', $type, $ids);
    }
    public function contracts(array $ids)
    {
        return $this->db->getAll('SELECT id,user,num,date_start FROM users_contracts WHERE user IN (?a) AND date_end IS NULL ORDER BY id', $ids);
    }
    public function counters(array $ids)
    {
        return $this->db->getAll('SELECT c.id,c.user_id,c.model,c.num,c.modem_num FROM counters c LEFT JOIN users_contracts uc ON uc.id=c.contract_id WHERE c.user_id IN (?a) AND uc.date_end IS NULL AND c.dismantling_date IS NULL ORDER BY c.id', $ids);
    }
}
