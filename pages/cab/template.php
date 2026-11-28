<?php
if (!defined('SNT_BOOTSTRAPPED')) { http_response_code(404); exit; }


$user_data = snt_require_user($db);
$menu = [
  ['name'=>'Главная', 'link' => '/'],
  ['name'=>'Новости', 'link' => 'news'],
  ['name'=>'Контакты', 'link' => 'contacts']
];

$cab_menu = [
  ['name'=>'Главная', 'link' => '/'],
  ['name'=>'Новости', 'link' => 'news'],
  ['name'=>'Контакты', 'link' => 'contacts']
];

//var_dump($_SESSION);

$user_data = $db->getRow("SELECT * FROM `users` WHERE `id` = ?i", $_SESSION['id']);
//var_dump($user_data);

$ind_month_start = $db->getRow("SELECT * FROM `Indications` WHERE `user` = ?i ORDER BY `id` ASC LIMIT 1", $user_data['id']);

$page = $url[1] ?? 'default';
if ($page === '') $page = 'default';
$allowed = ['default', 'electricpower', 'membership', 'target', 'loans', 'reports', 'settings', 'admin', 'admin_users', 'admin_user', 'admin_new_user', 'admin_new_contract', 'admin_edit_contract', 'admin_contributions', 'admin_loans', 'admin_loan', 'admin_opjournal', 'admin_rates', 'admin_settings', 'admin_fhd'];
if (!in_array($page, $allowed, true)) { http_response_code(404); $page = '404'; }
if (strpos($page, 'admin') === 0) $user_data = snt_require_user($db, true);
if (isset($_GET['action']) && in_array($_GET['action'], ['delete', 'save_user', 'save_settings', 'save_contract'], true)) snt_require_post();
$content = 'pages/cab/' . $page . '.php';
// Run the page handler before emitting the layout, so validation can set HTTP status.
$currentmomth = date('m');
$currentyear = date('Y');
ob_start();
try {
    require $content;
    $pageHtml = ob_get_clean();
} catch (Throwable $error) {
    ob_end_clean();
    throw $error;
}
include 'tpl/cab/template.tpl';
