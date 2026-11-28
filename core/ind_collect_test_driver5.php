<?php
// Historical CLI path retained for external callers; implementation is isolated.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require dirname(__DIR__).'/legacy/core/ind_collect_test_driver5.php';
