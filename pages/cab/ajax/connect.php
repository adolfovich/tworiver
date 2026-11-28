<?php
require_once dirname(__DIR__, 3) . '/bootstrap.php';


$url = $core->url;
$form = $core->form ?: [];
$ip = $core->ip;
$get = $core->setGet();
