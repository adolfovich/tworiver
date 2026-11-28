<?php
require 'connect.php';
try {
    (new \Snt\Service\OperationService($db))->add($_SESSION['id'], $form);
    $json = ['status'=>'success','text'=>'Операция добавлена'];
} catch (InvalidArgumentException $error) { $json = ['status'=>'error','text'=>$error->getMessage()]; }
echo json_encode($json, JSON_UNESCAPED_UNICODE);
