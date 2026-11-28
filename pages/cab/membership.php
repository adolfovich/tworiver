<?php
if (!defined('SNT_BOOTSTRAPPED')) { http_response_code(404); exit; }
$repository = new \Snt\Repository\CabinetRepository($db);
$membership_balance = $repository->balance($user_data['id'], 2);
$memberchips = $repository->operations($user_data['id'], 2);
include 'tpl/cab/membership.tpl';
