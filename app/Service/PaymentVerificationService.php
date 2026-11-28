<?php
namespace Snt\Service;

require_once dirname(__DIR__, 2) . '/classes/finance.php';

use DomainException;
use Throwable;

final class PaymentVerificationService
{
    private $orders;
    private $bank;
    public function __construct($db, callable $bank)
    {
        $this->orders = new \Snt\Repository\PaymentRegistrationRepository($db);
        $this->bank = $bank;
    }
    public function verify(array $input, $electricOnly)
    {
        foreach (['status', 'orderNumber', 'mdOrder'] as $key) {
            if (!isset($input[$key]) || !is_string($input[$key])) throw new DomainException('Некорректное уведомление', 400);
        }
        if ($input['status'] !== '1' || !ctype_digit($input['orderNumber']) || strlen($input['mdOrder']) > 128) throw new DomainException('Некорректное уведомление', 400);
        $order = $this->orders->findOrder($input['orderNumber']);
        if (!$order) throw new DomainException('Заказ не найден', 404);
        $variant = (int)$order['variant'];
        if (!in_array($variant, [1,2,3], true) || ($electricOnly && $variant !== 1)) throw new DomainException('Неверный тип заказа', 400);
        if (empty($order['destanation_order_id']) || !hash_equals((string)$order['destanation_order_id'], $input['mdOrder'])) throw new DomainException('Идентификатор платежа не совпадает', 403);
        try { $status = call_user_func($this->bank, $variant, 'getOrderStatusExtended', ['orderId'=>$input['mdOrder']]); }
        catch (Throwable $error) { throw new DomainException('Не удалось подтвердить платёж', 502, $error); }
        if (!is_array($status) || (string)($status['errorCode'] ?? '') !== '0' || (int)($status['orderStatus'] ?? -1) !== 2 ||
            (string)($status['orderNumber'] ?? '') !== (string)$order['id'] || (string)($status['currency'] ?? '') !== '643' ||
            (string)($status['amount'] ?? '') !== (string)(int)str_replace('.', '', snt_money($order['amount']))) throw new DomainException('Платёж не подтверждён', 403);
        return $order;
    }
}
