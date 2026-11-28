<?php
if (!defined('SNT_BOOTSTRAPPED')) { http_response_code(404); exit; }
$sms_checked = '';
if (!isset($_GET['id']) || !is_string($_GET['id']) || !ctype_digit($_GET['id'])) snt_fail(422, 'Некорректный пользователь');
try {
    if (($_GET['action'] ?? '') === 'save_user') {
        (new \Snt\Service\UserService($db))->updateProfile($_GET['id'], $_POST);
        $swal_message = ['text'=>'Данные сохранены','type'=>'success'];
    }
    extract((new \Snt\Service\CabinetService($db))->userCard($_GET['id']), EXTR_SKIP);
} catch (InvalidArgumentException $error) { snt_fail(422, $error->getMessage()); }
include 'tpl/cab/admin_user.tpl';
