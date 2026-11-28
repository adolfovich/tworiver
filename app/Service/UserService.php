<?php
namespace Snt\Service;

require_once dirname(__DIR__, 2) . '/classes/security.php';
require_once dirname(__DIR__, 2) . '/classes/finance.php';

use InvalidArgumentException;

final class UserService
{
    private $db;
    private $users;
    public function __construct($db) { $this->db = $db; $this->users = new \Snt\Repository\UserRepository($db); }

    public function create(array $input)
    {
        foreach (['name'=>'ФИО', 'email'=>'Email', 'phone'=>'Телефон', 'uchastok'=>'Номер участка', 'pass'=>'Пароль'] as $field=>$label) {
            if (!isset($input[$field]) || !is_string($input[$field]) || trim($input[$field]) === '') throw new InvalidArgumentException('Не заполнено поле '.$label);
        }
        if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Неверный адрес электронной почты');
        if ($input['pass'] !== ($input['repass'] ?? null)) throw new InvalidArgumentException('Пароли не совпадают');
        $values = array_intersect_key($input, array_flip(['name','email','phone','uchastok']));
        $values['pass'] = $this->hashPassword($input['pass']);
        $values['email_notice'] = 0;
        $values['send_monthly_sms'] = !empty($input['send_monthly_sms']) ? 1 : 0;
        return snt_transaction($this->db, function () use ($values) {
            $id = $this->users->create($values);
            foreach ([1,2,3] as $type) $this->users->createWallet($id, $type);
            return $id;
        });
    }

    public function updateProfile($id, array $input)
    {
        $values = array_intersect_key($input, array_flip(['name','email','phone','uchastok','cad_number','p_area','send_monthly_sms','pass']));
        foreach ($values as $value) if (!is_scalar($value)) throw new InvalidArgumentException('Некорректное поле профиля');
        if (isset($values['email']) && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Неверный адрес электронной почты');
        if (empty($values['pass'])) unset($values['pass']);
        else $values['pass'] = $this->hashPassword($values['pass']);
        return $values ? $this->users->update($id, $values) : true;
    }

    // Returns session changes to the HTTP adapter; never touches $_SESSION itself.
    public function updateSettings(array $user, array $input)
    {
        $email = $input['setting_email'] ?? $user['email'];
        if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Неверный адрес электронной почты');
        $password = $input['setting_new_pass'] ?? '';
        if (!is_string($password)) throw new InvalidArgumentException('Некорректный пароль');
        $hash = null;
        if ($password !== '') {
            if (strlen($password) < 8) throw new InvalidArgumentException('Пароль должен быть 8 символов или более');
            if ($password !== ($input['setting_new_pass2'] ?? null)) throw new InvalidArgumentException('Введенные пароли не совпадают');
            $hash = $this->hashPassword($password);
        }
        snt_transaction($this->db, function () use ($user, $email, $hash) {
            if ($email !== $user['email']) $this->users->updateEmail($user['id'], $email);
            if ($hash !== null) $this->users->updatePassword($user['id'], $hash);
        });
        return ['auth_hash'=>$hash === null ? null : hash('sha256', $hash)];
    }

    private function hashPassword($password)
    {
        if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72 || strpos($password, "\0") !== false) throw new InvalidArgumentException('Пароль должен содержать от 8 до 72 байт без нулевых символов');
        $column = $this->users->passwordColumn();
        if (!$column || !preg_match('/^(?:var)?char\((\d+)\)$/i', $column['Type'], $match) || (int)$match[1] < 60) throw new \RuntimeException('Password storage migration required');
        return password_hash($password, PASSWORD_BCRYPT);
    }
}
