<?php
require 'connect.php';
try {
    (new \Snt\Service\ContributionService($db))->charge($_SESSION['id'], $form);
    $json = ['status'=>'success','text'=>'Взнос добавлен','redirect'=>'/cab/admin_contributions'];
} catch (InvalidArgumentException $error) {
    $json = ['status'=>'error','text'=>$error->getMessage()];
}
echo json_encode($json, JSON_UNESCAPED_UNICODE);
