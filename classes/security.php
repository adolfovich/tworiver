<?php
// Shared security policy. Compatible with PHP 7.2+.
function snt_secret($name, $default = null)
{
    $value = getenv($name);
    if ($value !== false && $value !== '') return $value;
    static $local;
    if ($local === null) {
        $path = dirname(__DIR__) . '/_secrets.local.php';
        $local = is_file($path) ? require $path : [];
    }
    return array_key_exists($name, $local) ? $local[$name] : $default;
}

function snt_fail($status, $message)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'ERROR', 'error' => $message, 'text' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

function snt_csrf_token()
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function snt_csrf_valid($token)
{
    return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function snt_require_post()
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        snt_fail(405, 'Требуется POST-запрос');
    }
}

function snt_security_init($callback = false)
{
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');
    $logDir = dirname(__DIR__) . '/storage/logs';
    if (!is_dir($logDir)) mkdir($logDir, 0700, true);
    ini_set('error_log', $logDir . '/php-errors.log');
    // Do not put exception messages (which may contain SQL or credentials) in responses/logs.
    set_exception_handler(function ($error) {
        error_log('Unhandled ' . get_class($error) . ' at ' . basename($error->getFile()) . ':' . $error->getLine());
        snt_fail(500, 'Внутренняя ошибка. Обратитесь к администратору.');
    });
    if (PHP_SAPI === 'cli') return;
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('X-Frame-Options: SAMEORIGIN');
    header('Cache-Control: no-store');
    if ($callback) return;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
    } else {
        session_set_cookie_params(0, '/; SameSite=Lax', '', $secure, true);
    }
    session_start();
    snt_csrf_token();
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD', 'POST'], true)) snt_fail(405, 'Метод не поддерживается');
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!snt_csrf_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? null))) snt_fail(403, 'Сессия формы истекла. Обновите страницу.');
        unset($_POST['_csrf']);
    }
}

function snt_current_user($db)
{
    $id = $_SESSION['id'] ?? null;
    if (!is_scalar($id) || !ctype_digit((string)$id) || (int)$id < 1) return false;
    $user = $db->getRow('SELECT * FROM users WHERE id = ?i', $id);
    if (!$user || !empty($user['is_del'])) return false;
    // A password change invalidates sessions on other devices, including old legacy sessions.
    if (empty($_SESSION['auth_hash']) || !hash_equals($_SESSION['auth_hash'], hash('sha256', $user['pass']))) return false;
    return $user;
}

function snt_require_user($db, $admin = false)
{
    $user = snt_current_user($db);
    if (!$user) snt_fail(401, 'Требуется повторный вход');
    if ($admin && empty($user['is_admin'])) snt_fail(403, 'Недостаточно прав');
    if (empty($user['is_admin']) && !$db->getOne("SELECT data FROM settings WHERE cfgname = 'cabEnable'")) snt_fail(403, 'Кабинет временно закрыт');
    return $user;
}

function snt_require_owner($user, $id)
{
    if (!is_scalar($id) || !ctype_digit((string)$id) || (int)$id < 1) snt_fail(400, 'Некорректный пользователь');
    if (empty($user['is_admin']) && (int)$user['id'] !== (int)$id) snt_fail(403, 'Нет доступа к данным пользователя');
}

function snt_password_verify($password, $stored)
{
    if (!is_string($password) || !is_string($stored)) return false;
    if (preg_match('/^[a-f0-9]{32}$/i', $stored)) return hash_equals(strtolower($stored), md5($password));
    return password_verify($password, $stored);
}

function snt_password_hash($password)
{
    global $db;
    if (isset($db)) snt_password_storage_ready($db);
    if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72 || strpos($password, "\0") !== false) snt_fail(422, 'Пароль должен содержать от 8 до 72 байт без нулевых символов');
    return password_hash($password, PASSWORD_BCRYPT);
}

function snt_password_storage_ready($db)
{
    $column = $db->getRow("SHOW COLUMNS FROM users LIKE 'pass'");
    if (!$column || !preg_match('/^(?:var)?char\((\d+)\)$/i', $column['Type'], $match) || (int)$match[1] < 60) {
        snt_fail(503, 'Перед обновлением паролей примените миграцию 20261119_password_hash.sql');
    }
}

function snt_logout()
{
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
    foreach (['/', '/cab'] as $path) {
        foreach ([session_name(), 'user', 'user_name', 'session'] as $name) setcookie($name, '', time() - 3600, $path, '', !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', true);
    }
    header('Location: /', true, 303);
    exit;
}

function snt_validate_upload($file, $csv = false)
{
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) snt_fail(422, 'Ошибка загрузки файла');
    if (($file['size'] ?? 0) <= 0 || $file['size'] > 10 * 1024 * 1024) snt_fail(422, 'Размер файла должен быть от 1 байта до 10 МБ');
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = $csv ? ['csv'] : ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];
    if (!in_array($extension, $allowed, true)) snt_fail(422, 'Недопустимое расширение файла');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $types = ['pdf' => ['application/pdf'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'],
        'doc' => ['application/msword', 'application/x-ole-storage', 'application/CDFV2'],
        'xls' => ['application/vnd.ms-excel', 'application/x-ole-storage', 'application/CDFV2'],
        'docx' => ['application/zip', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'xlsx' => ['application/zip', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'csv' => ['text/plain', 'text/csv', 'application/csv']];
    if (!in_array($mime, $types[$extension], true)) snt_fail(422, 'Содержимое файла не соответствует типу');
}

function snt_integration_enabled()
{
    if (snt_secret('SNT_ENABLE_EXTERNAL', '0') !== '1') snt_fail(503, 'Внешние интеграции отключены в тестовой среде');
}
