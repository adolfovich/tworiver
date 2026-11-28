<?php
if (!defined('SNT_BOOTSTRAPPED')) { http_response_code(404); exit; }
if (($url[0] ?? '') === 'cab' && ($url[1] ?? '') === 'logout') {
    snt_require_post();
    snt_logout();
} elseif (($url[0] ?? '') === 'cab') {
    require 'pages/cab/template.php';
} else {
    require 'pages/main/template.php';
}
