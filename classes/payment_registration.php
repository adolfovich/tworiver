<?php
require_once __DIR__.'/finance.php';

function snt_bank_call($variant, $method, array $parameters)
{
    $names=[1=>'ELECTRIC',2=>'MEMBERSHIP',3=>'TARGET'];
    if (!isset($names[$variant])) throw new InvalidArgumentException('Invalid variant');
    $prefix='SNT_BANK_'.$names[$variant].'_';
    $parameters['userName']=snt_secret($prefix.'USER');
    $parameters['password']=snt_secret($prefix.'PASSWORD');
    $curl=curl_init('https://3dsec-payments.yookassa.ru/payment/rest/'.$method.'.do');
    curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($parameters),CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>30,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
    $body=curl_exec($curl); $http=curl_getinfo($curl,CURLINFO_HTTP_CODE); curl_close($curl);
    $response=is_string($body) ? json_decode($body,true) : null;
    if ($http!==200 || !is_array($response)) throw new RuntimeException('Bank response unavailable');
    return $response;
}

function snt_payment_url($url)
{
    $parts=is_string($url) ? parse_url($url) : false;
    // Never construct an undocumented payment URL from a provider ID.
    if (!$parts || ($parts['scheme'] ?? '')!=='https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) throw new RuntimeException('Bank did not return a payment URL');
    return $url;
}

// Persist the intent BEFORE contacting the bank. A dispatched/unknown intent is
// reconciled by orderNumber only; register.do is never repeated after ambiguity.
function snt_register_payment($db, $userId, $variant, $amount, $requestKey, callable $bank)
{
    return (new \Snt\Service\PaymentRegistrationService($db))->register($userId, $variant, $amount, $requestKey, $bank);
}
