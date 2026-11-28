<?php
namespace Snt\Service;

require_once dirname(__DIR__, 2) . '/classes/payment_registration.php';

use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class PaymentRegistrationService
{
    private $db;
    private $repository;
    public function __construct($db)
    {
        $this->db = $db;
        $this->repository = new \Snt\Repository\PaymentRegistrationRepository($db);
    }

    public function register($userId, $variant, $amount, $requestKey, callable $bank)
    {
        $db = $this->db;
        $amount=snt_money($amount);
        if (!is_scalar($userId) || !ctype_digit((string)$userId) || (int)$userId<1 || !in_array($variant,[1,2,3],true) || !is_string($requestKey) || !preg_match('/^[a-f0-9]{64}$/D',$requestKey)) throw new InvalidArgumentException('Некорректный запрос оплаты');
        $fingerprint=hash('sha256',json_encode([(int)$userId,$variant,$amount]));
        $lock='sntreg:'.substr(hash('sha256',$this->repository->databaseName().$fingerprint),0,56);
        if ((int)$this->repository->acquireLock($lock)!==1) throw new RuntimeException('Регистрация ещё выполняется. Повторите запрос.');
        try {
            $orderId=snt_transaction($db,function () use ($db,$userId,$variant,$amount,$requestKey,$fingerprint) {
                $known=$this->repository->lockRequestKey($requestKey);
                if ($known) {
                    if (!hash_equals($known['fingerprint'],$fingerprint)) throw new InvalidArgumentException('Сумма запроса изменилась. Откройте форму заново.');
                    return $known['order_id'];
                }
                $slot=$this->repository->lockSlot($fingerprint);
                $existing=$slot ? $this->repository->lockOrder($slot['order_id']) : false;
                if ($existing && (int)$existing['status']===0) {
                    $orderId=$existing['id'];
                } else {
                    $user=$this->repository->findActiveUser($userId);
                    if (!$user) throw new InvalidArgumentException('Пользователь не найден');
                    if ($variant===1) {
                        $system=$user['paysystem'] ?: $this->repository->defaultPaymentSystem();
                        if ($system!=='sberpay') throw new InvalidArgumentException('Этот способ оплаты не настроен');
                    }
                    $this->repository->createOrder($userId, $variant, $amount);
                    $orderId=$this->repository->insertId();
                    $labels=[1=>'электроэнергии',2=>'членских взносов',3=>'целевых взносов'];
                    $pages=[1=>'electricpower',2=>'membership',3=>'target'];
                    $params=['orderNumber'=>(string)$orderId,'amount'=>(int)str_replace('.','',$amount),'currency'=>643,'returnUrl'=>'https://xn----dtbffa7byadkn0c6c.xn--p1ai/cab/'.$pages[$variant], 'description'=>'Оплата '.$labels[$variant].' #'.$orderId.' | участок №'.$user['uchastok'],'email'=>$user['email'],'phone'=>$user['phone']];
                    $this->repository->prepareRegistration($orderId, 'prepared', json_encode($params,JSON_UNESCAPED_UNICODE));
                    $this->repository->saveSlot($fingerprint, $orderId);
                }
                $this->repository->saveRequestKey($requestKey, $fingerprint, $orderId);
                return $orderId;
            });
            $orderId=(int)$orderId;
            $order=$this->repository->findOrder($orderId);
            if ((int)$order['status']===1) return ['status'=>'PAID','order_id'=>$orderId,'text'=>'Этот заказ уже оплачен. Для нового платежа откройте форму заново.'];
            $registration=$this->repository->findRegistration($orderId);
            if (!$registration) throw new RuntimeException('Registration record missing');
            if ($registration['state']==='ready') return ['status'=>'OK','order_id'=>$orderId,'url'=>snt_payment_url($registration['form_url'])];
            if ($registration['state']==='rejected') throw new RuntimeException('Банк отклонил регистрацию. Требуется проверка заказа #'.$orderId);
            $first=$registration['state']==='prepared';
            if ($first) {
                // Autocommit is intentional: even process death must leave a durable marker.
                $this->repository->markDispatched($orderId);
            }
            try {
                $answer=$bank($variant,$first ? 'register' : 'getOrderStatusExtended',$first ? json_decode($registration['request_json'],true) : ['orderNumber'=>(string)$orderId]);
                if (isset($answer['errorCode']) && (string)$answer['errorCode']!=='0') {
                    // Duplicate-order errors and not-found replies are ambiguous. Do not create a replacement.
                    throw new RuntimeException('Bank did not confirm order');
                }
                $provider=$answer['orderId'] ?? ($answer['mdOrder'] ?? null);
                if (!is_string($provider) || $provider==='' || strlen($provider)>100) throw new RuntimeException('Missing bank order ID');
                if (!$first) {
                    if ((string)($answer['orderNumber'] ?? '')!==(string)$orderId || (string)($answer['currency'] ?? '')!=='643' || (string)($answer['amount'] ?? '')!==(string)(int)str_replace('.','',$amount)) throw new RuntimeException('Bank order mismatch');
                    if (!in_array((int)($answer['orderStatus'] ?? -1),[0,2],true)) throw new RuntimeException('Order requires bank reconciliation');
                }
                $url=isset($answer['formUrl']) ? snt_payment_url($answer['formUrl']) : null;
                if (!$first && (int)$answer['orderStatus']===2) $url=null; // retry settlement, never return a paid URL after a local failure
                snt_transaction($db,function () use ($db,$orderId,$provider,$url) {
                    $locked=$this->repository->lockOrder($orderId);
                    if (!empty($locked['destanation_order_id']) && $locked['destanation_order_id']!==$provider) throw new RuntimeException('Provider ID mismatch');
                    $this->repository->setProviderId($provider, $orderId);
                    $this->repository->setRegistrationResult($url ? 'ready':'unknown', $url, $orderId);
                });
                if (!$first && (int)($answer['orderStatus'] ?? -1)===2) {
                    $verified=$this->repository->findOrder($orderId);
                    snt_settle_payment($db,$verified);
                    return ['status'=>'PAID','order_id'=>$orderId,'text'=>'Платёж подтверждён.'];
                }
                if (!$url) throw new RuntimeException('Банк не вернул ссылку оплаты');
                return ['status'=>'OK','order_id'=>$orderId,'url'=>$url];
            } catch (Throwable $error) {
                $this->repository->markUnknown($orderId);
                throw new RuntimeException('Статус заказа #'.$orderId.' уточняется. Повторите запрос; новый заказ не создаётся.',0,$error);
            }
        } finally { $this->repository->releaseLock($lock); }
    }
}
