<?php
if (!defined('SNT_BOOTSTRAPPED')) { http_response_code(404); exit; }


if ($user_data['is_admin']) {

  if (isset($_GET['action']) && $_GET['action'] == 'save_settings') {
    unset($form['version']);
    foreach ($form as $key => $value) {
      if (!is_scalar($value) || !$db->getRow('SELECT cfgname FROM settings WHERE cfgname = ?s', $key)) snt_fail(422, 'Неизвестная настройка');
    }
    foreach ($form as $s_key => $s_value) {
      $db->query("UPDATE settings SET data = ?s WHERE cfgname = ?s", $s_value, $s_key);
    }

    $swal_message = [
      'text' => 'Настройки сохранены',
      'type' => 'success'
    ];
  }

  $all_settings = $db->getAll("SELECT * FROM settings");

  include('tpl/cab/admin_settings.tpl');
} else {
  include('tpl/cab/403.tpl');
}
