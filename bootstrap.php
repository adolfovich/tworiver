<?php
require_once __DIR__ . '/classes/security.php';
require_once __DIR__ . '/classes/finance.php';
if (!defined('SNT_ROOT')) define('SNT_ROOT', __DIR__);
$entry = realpath(defined('SNT_ENTRY_FILE') ? SNT_ENTRY_FILE : ($_SERVER['SCRIPT_FILENAME'] ?? '')) ?: '';
$entryName = basename($entry);
$isCallback = in_array($entryName, ['online_payment.php', 'online_payment_contrib.php'], true) && dirname($entry) === __DIR__;
snt_security_init($isCallback);
if (strpos(str_replace('\\', '/', $entry), str_replace('\\', '/', __DIR__) . '/core/') === 0 && PHP_SAPI !== 'cli') snt_fail(403, 'Служебный скрипт недоступен по HTTP');
require_once __DIR__ . '/classes/database.php';
$databaseConfig = snt_database_config(__DIR__);
// Compatibility variables for existing backup/import handlers.
$db_host = $databaseConfig['host'];
$db_user = $databaseConfig['user'];
$db_pass = $databaseConfig['pass'];
$db_name = $databaseConfig['db'];
if (!is_file(__DIR__ . '/storage/dependencies/autoload.php')) snt_fail(503, 'Зависимости не установлены. Выполните composer install.');
require_once __DIR__ . '/storage/dependencies/autoload.php';
$db = new SafeMySQL($databaseConfig);
define('SNT_BOOTSTRAPPED', true);
$core = new Core($db);
if (defined('SNT_ROUTE_ACCESS') && SNT_ROUTE_ACCESS !== 'public') {
    $auth_user = snt_require_user($db, SNT_ROUTE_ACCESS === 'admin');
}
$url = $core->url;
$form = $core->form ?: [];
$get = $core->setGet();
$ip = $core->ip;

if (strpos(str_replace('\\', '/', $entry), '/pages/cab/ajax/') !== false) {
    $userEndpoints = ['getIndications.php', 'getMonthGraph.php', 'modal_act_electric.php', 'modal_pay_electric.php', 'modal_pay_membership.php', 'modal_pay_target.php', 'modal_receipt_electric.php', 'modal_receipt_membership.php', 'modal_receipt_target.php', 'payElectricOnline.php', 'payMembershipOnline.php', 'payTargetOnline.php'];
    $auth_user = snt_require_user($db, !in_array($entryName, $userEndpoints, true));
    $mutations = ['add_contribution.php', 'add_counter.php', 'add_loan.php', 'add_loan_payout.php', 'add_operation.php', 'change_rate.php', 'delete_indications.php', 'uploadIndications.php', 'upload_act.php', 'payElectricOnline.php', 'payMembershipOnline.php', 'payTargetOnline.php'];
    if (in_array($entryName, $mutations, true)) snt_require_post();
    if (in_array($entryName, ['payElectricOnline.php', 'payMembershipOnline.php', 'payTargetOnline.php'], true)) {
        snt_require_owner($auth_user, $form['user'] ?? null);
        if (!isset($form['amount']) || !is_scalar($form['amount']) || !preg_match('/^\d{1,6}(?:\.\d{1,2})?$/D', (string)$form['amount']) || (float)$form['amount'] <= 0 || (float)$form['amount'] > 500000) snt_fail(422, 'Некорректная сумма');
        snt_integration_enabled();
    }
    if ($entryName === 'uploadIndications.php') snt_validate_upload($_FILES['csvFile'] ?? null, true);
    if ($entryName === 'upload_act.php') snt_validate_upload($_FILES[0] ?? null);
} elseif (strpos(str_replace('\\', '/', $entry), '/pages/ajax/') !== false) {
    $auth_user = snt_require_user($db, $entryName !== 'searchReport.php');
} elseif (strpos(str_replace('\\', '/', $entry), '/forms/') !== false) {
    $auth_user = snt_require_user($db);
    if (str_replace('\\', '/', dirname($entry)) === str_replace('\\', '/', __DIR__) . '/forms') snt_require_owner($auth_user, $get['user'] ?? null);
}
