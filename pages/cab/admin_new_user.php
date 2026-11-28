<?php
if (!defined('SNT_BOOTSTRAPPED')) { http_response_code(404); exit; }
$sms_checked = '';
if (isset($_POST['saveNewUser'])) {
    try {
        $new_user_id = (new \Snt\Service\UserService($db))->create($_POST);
        $core->jsredir('admin_user?id='.$new_user_id);
    } catch (InvalidArgumentException $error) {
        $swal_message = ['type'=>'error', 'text'=>$error->getMessage()];
    }
}
include 'tpl/cab/admin_new_user.tpl';
