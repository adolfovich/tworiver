<?php
require 'connect.php';
require_once dirname(__DIR__,3).'/classes/payment_registration.php';
try {
    $result=snt_register_payment($db,$form['user'],3,$form['amount'],$form['request_key'] ?? null,'snt_bank_call');
    echo json_encode($result,JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $error) { snt_fail(422,$error->getMessage()); }
catch (RuntimeException $error) { snt_fail(503,'Не удалось подтвердить регистрацию. Повторите запрос в этой форме: новый заказ при неопределённом статусе не создаётся. Если ошибка сохраняется, обратитесь к администратору.'); }
