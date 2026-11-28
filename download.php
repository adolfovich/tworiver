<?php
require_once __DIR__ . '/bootstrap.php';
$user = snt_require_user($db);
try {
    $file = (new \Snt\Service\DocumentService($db, SNT_ROOT))->download($user, $_GET['kind'] ?? '', $_GET['id'] ?? '');
} catch (DomainException $error) { snt_fail($error->getCode(), $error->getMessage()); }
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $file['name'] . '"');
header('Content-Length: ' . $file['size']);
session_write_close();
readfile($file['path']);
