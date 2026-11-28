<?php
if (!defined('SNT_BOOTSTRAPPED')) { http_response_code(404); exit; }
if (isset($form['setting_email']) || !empty($form['setting_new_pass'])) {
    try {
        $result = (new \Snt\Service\UserService($db))->updateSettings($user_data, $_POST);
        if ($result['auth_hash'] !== null) {
            $_SESSION['auth_hash'] = $result['auth_hash'];
            session_regenerate_id(true);
        }
        unset($form['setting_new_pass'], $form['setting_new_pass2']);
        $swal_message = ['type'=>'success','text'=>'Настройки сохранены'];
    } catch (InvalidArgumentException $error) {
        $swal_message = ['type'=>'error','text'=>$error->getMessage()];
    }
}
$user_email = (new \Snt\Repository\UserRepository($db))->email($user_data['id']);
include 'tpl/cab/settings.tpl';
