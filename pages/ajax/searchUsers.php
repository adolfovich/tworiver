<?php
require_once dirname(__DIR__, 2) . '/bootstrap.php';
try {
    $result = (new \Snt\Service\UserSearchService($db))->search($core->form ?: []);
} catch (InvalidArgumentException $error) {
    snt_fail(422, $error->getMessage());
}
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
foreach (['total'=>'X-Total-Count','page'=>'X-Page','page_size'=>'X-Page-Size','pages'=>'X-Total-Pages'] as $key=>$header) header($header.': '.$result[$key]);
include SNT_ROOT . '/tpl/cab/user_search_rows.tpl';