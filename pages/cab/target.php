<?php
if (!defined('SNT_BOOTSTRAPPED')) { http_response_code(404); exit; }
$repository = new \Snt\Repository\CabinetRepository($db);
$target_balance = $repository->balance($user_data['id'], 3);
$targets = $repository->operations($user_data['id'], 3);
include 'tpl/cab/target.tpl';
