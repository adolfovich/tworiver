<?php
// Historical CLI path retained for external callers; implementation is isolated.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require dirname(__DIR__).'/legacy/core/load_payment_youkassa.php';
