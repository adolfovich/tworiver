<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/classes/payment_verification.php';
$order = snt_verified_payment($db, $_GET, false);
$applied = snt_settle_payment($db, $order);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['status'=>'OK', 'applied'=>$applied]);
