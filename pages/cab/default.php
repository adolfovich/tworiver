<?php
if (!defined('SNT_BOOTSTRAPPED')) { http_response_code(404); exit; }
try {
    extract((new \Snt\Service\CabinetService($db))->overview($user_data['id']), EXTR_SKIP);
} catch (InvalidArgumentException $error) { snt_fail(422, $error->getMessage()); }
include 'tpl/cab/default.tpl';
