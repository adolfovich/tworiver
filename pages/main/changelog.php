<?php
if (!defined('SNT_BOOTSTRAPPED')) { http_response_code(404); exit; }


$changelog = $db->getAll("SELECT * FROM `changelog` ORDER BY `id` DESC");

include ('tpl/main/changelog.tpl');
