<?php
if (!defined('SNT_BOOTSTRAPPED')) { http_response_code(404); exit; }
try {
    extract((new \Snt\Service\CabinetService($db))->electricity($user_data['id'], $_GET), EXTR_SKIP);
} catch (InvalidArgumentException $error) { snt_fail(422, $error->getMessage()); }
include 'tpl/cab/electricpower.tpl';
