<?php
require_once __DIR__ . '/payment_registration.php';

// Compatibility HTTP adapter. Verification rules have no session/HTTP dependency.
function snt_verified_payment($db, $input, $electricOnly)
{
    snt_integration_enabled();
    try { return (new \Snt\Service\PaymentVerificationService($db, 'snt_bank_call'))->verify($input, $electricOnly); }
    catch (DomainException $error) { snt_fail($error->getCode(), $error->getMessage()); }
}
