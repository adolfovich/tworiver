<?php
if (!defined('SNT_BOOTSTRAPPED')) { http_response_code(404); exit; }
if (isset($form['auth'])) {
    snt_require_post();
    $login = $form['login'] ?? '';
    $pass = $_POST['pass'] ?? '';
    if (!is_string($login) || !is_string($pass) || strlen($pass) > 72 || strpos($pass, "\0") !== false) snt_fail(422, 'Некорректные данные входа');
    $result_auth = $db->getRow('SELECT * FROM users WHERE email = ?s', $login);
    if (!$result_auth || !empty($result_auth['is_del']) || !snt_password_verify($pass, $result_auth['pass'])) {
        $message = ['type' => 'error', 'msg' => 'Неверный логин или пароль'];
    } elseif (!$core->cfgRead('cabEnable') && empty($result_auth['is_admin'])) {
        $message = ['type' => 'error', 'msg' => 'Технические работы. Попробуйте позже.'];
    } else {
        if (password_needs_rehash($result_auth['pass'], PASSWORD_BCRYPT)) {
            snt_password_storage_ready($db);
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $db->query('UPDATE users SET pass = ?s WHERE id = ?i', $hash, $result_auth['id']);
            $result_auth['pass'] = $hash;
        }
        session_regenerate_id(true);
        $_SESSION = ['id' => $result_auth['id'], 'login' => $result_auth['email'], 'auth_hash' => hash('sha256', $result_auth['pass'])];
        snt_csrf_token();
        header('Location: /cab', true, 303);
        exit;
    }
}
$menu = [
  ['name'=>'Главная', 'link' => '/'],
  ['name'=>'Новости', 'link' => 'news'],
  ['name'=>'Контакты', 'link' => 'contacts']
];


$page = $url[0] ?? '';
if ($page === '') $page = 'default';
if (!in_array($page, ['default', 'news', 'contacts', 'changelog'], true)) { http_response_code(404); $page = '404'; }
include 'tpl/main/header.tpl';
include 'pages/main/' . $page . '.php';
include ('tpl/main/footer.tpl');
