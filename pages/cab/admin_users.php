<?php
if (!defined('SNT_BOOTSTRAPPED')) { http_response_code(404); exit; }


if ($user_data['is_admin']) {

  if (isset($_POST['action']) && $_POST['action'] == 'delete') {
    $db->query("UPDATE users SET is_del = 1 WHERE id = ?i", $_POST['id']);

    $swal_message = [
      'text' => 'Пользователь удален',
      'type' => 'success'
    ];
  }



  include('tpl/cab/admin_users.tpl');
} else {
  include('tpl/cab/403.tpl');
}
