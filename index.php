<?php
require_once __DIR__ . '/bootstrap.php';


$url = $core->url;
if (explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0] === '/index.php') $url = [''];
$form = $core->form;
$ip = $core->ip;
$get = $core->setGet();

if (isset($_SESSION['id'])) {
  $user_id = $_SESSION['id'];
  $user_info = $db->getRow("SELECT * FROM users WHERE id = ?i", $user_id);
}

$presentation = new \Snt\Repository\PresentationRepository($db);
$viewSettings = [];
foreach (['siteName', 'pay_enable', 'membership_rate', 'membership_period'] as $name) $viewSettings[$name] = $presentation->setting($name);
$isLoggedIn = (bool)snt_current_user($db);

$month_name = array(
  1 => 'января',
  2 => 'февраля',
  3 => 'марта',
  4 => 'апреля',
  5 => 'мая',
  6 => 'июня',
  7 => 'июля',
  8 => 'августа',
  9 => 'сентября',
  10 => 'октября',
  11 => 'ноября',
  12 => 'декабря'
);

$curdate = date("Y-m-d");

$crm_version = $presentation->latestRelease();
$crm_version_num = $crm_version['version'] ?? 'не указана';
$crm_version_timestamp = !empty($crm_version['date']) ? strtotime($crm_version['date']) : false;
$crm_version_date = $crm_version_timestamp !== false ? date('d.m.Y', $crm_version_timestamp) : '';


require_once('pages/controller.php');
