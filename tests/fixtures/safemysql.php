<?php
// Test double, copied only into an isolated temporary site by security_smoke.py.
class SafeMySQL
{
    private $file;
    public function __construct($options = []) { $this->file = dirname(__DIR__) . '/fixture-users.json'; }
    private function users() { return json_decode(file_get_contents($this->file), true); }
    public function getRow($sql, ...$args) {
        if ($sql === 'SELECT `version`, `date` FROM `changelog` ORDER BY `id` DESC LIMIT 1') return ['version'=>'3.0.0', 'date'=>'2026-11-19 12:00:00'];
        if (strpos($sql, 'SHOW COLUMNS') === 0) return ['Type' => 'varchar(255)'];
        if (preg_match('/FROM `?users`? WHERE/i', $sql)) {
            foreach ($this->users() as $u) {
                if (strpos($sql, 'email =') !== false ? $u['email'] === ($args[0] ?? '') : $u['id'] === (int)($args[0] ?? 0)) return $u;
            }
            return false;
        }
        if (strpos($sql, 'FROM users_contracts WHERE') !== false) return ['id'=>1,'num'=>'FixtureContract','date_start'=>'2020-01-01','date_end'=>null];
        if (strpos($sql, 'FROM counters WHERE') !== false) return ['id'=>1,'contract_id'=>1,'model'=>'FixtureCounter','num'=>'2','plomb'=>'3','install_date'=>'2020-01-01'];
        if (strpos($sql, 'FROM acts WHERE') !== false) return ['id' => 1, 'user' => 2, 'visible' => 1, 'path' => 'uploads/fixture.txt'];
        if (strpos($sql, 'FROM reports_fhd') !== false) return ['id' => 1, 'path' => 'uploads/fixture.txt'];
        return false;
    }
    public function getOne($sql, ...$args) {
        if (strpos($sql, 'SELECT is_admin FROM users') !== false) {
            foreach ($this->users() as $u) if ($u['id'] === (int)$args[0]) return $u['is_admin'];
        }
        if (preg_match('/FROM `?settings`?/i', $sql)) return 1;
        return 0;
    }
    public function getAll($sql, ...$args) {
        if (strpos($sql, ' AS sort_key FROM users u') !== false) {
            $rows=[];
            foreach ($this->users() as $u) if (!$u['is_del']) $rows[]=['id'=>$u['id'],'sort_key'=>$u['uchastok']];
            return $rows;
        }
        if (strpos($sql, 'FROM users u LEFT JOIN purses') !== false) {
            $rows=[];
            foreach ($this->users() as $u) if (in_array($u['id'],$args[1])) { $u['balance']='12.34'; $rows[]=$u; }
            return $rows;
        }
        if (strpos($sql, 'FROM users_contracts WHERE user IN') !== false) return [['id'=>1,'user'=>1,'num'=>'FixtureContract','date_start'=>'2020-01-01']];
        if (strpos($sql, 'FROM counters c LEFT JOIN') !== false) return [['id'=>1,'user_id'=>1,'model'=>'FixtureCounter','num'=>'2','modem_num'=>'3']];
        if (strpos($sql, 'FROM users_contracts WHERE') !== false || strpos($sql, 'FROM counters WHERE') !== false) return [$this->getRow($sql, ...$args)];
        return [];
    }
    public function query($sql, ...$args) {
        file_put_contents(dirname(__DIR__) . '/fixture-writes.log', $sql . "\n", FILE_APPEND);
        if (strpos($sql, 'UPDATE users SET pass =') === 0) {
            $users = $this->users();
            foreach ($users as &$u) if ($u['id'] === (int)$args[1]) $u['pass'] = $args[0];
            file_put_contents($this->file, json_encode($users));
        }
        return true;
    }
    public function parse($sql, ...$args) { return $sql; }
    public function insertId() { return 100; }
}
