<?php
namespace Snt\Service;

require_once dirname(__DIR__, 2) . '/classes/finance.php';

use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class FinanceService
{
    private $db;
    private $repository;
    public function __construct($db)
    {
        $this->db = $db;
        $this->repository = new \Snt\Repository\FinanceRepository($db);
    }

    public function executeCommand($key, $payload, callable $work)
    {
        $db = $this->db;
        if (!is_string($key) || !preg_match('/^[a-f0-9]{64}$/D', $key)) throw new InvalidArgumentException('Missing command key');
        $fingerprint = hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION));
        return snt_transaction($db, function () use ($db, $key, $fingerprint, $work) {
            $this->repository->claimCommand($key, $fingerprint);
            $row = $this->repository->lockCommand($key);
            if (!hash_equals($row['fingerprint'], $fingerprint)) throw new InvalidArgumentException('Command key reused with changed data');
            if ((int)$row['completed'] === 1) return false;
            $work();
            $this->repository->completeCommand($key);
            return true;
        });
    }

    public function changeBalance($user, $wallet, $operation, $amount, $comment = '', $date = '')
    {
        $db = $this->db;
        $amount = snt_money($amount);
        if (!ctype_digit((string)$user) || (int)$user < 1 || !in_array((string)$wallet, ['1','2','3'], true) || !ctype_digit((string)$operation)) throw new InvalidArgumentException('Invalid financial identifiers');
        if ($date && (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}(?: \d{2}:\d{2}:\d{2})?$/D', $date) || strtotime($date) === false || date(strlen($date) === 10 ? 'Y-m-d' : 'Y-m-d H:i:s', strtotime($date)) !== $date)) throw new InvalidArgumentException('Invalid date');
        return snt_transaction($db, function () use ($db, $user, $wallet, $operation, $amount, $comment, $date) {
            $type = $this->repository->operationType($operation);
            if (!in_array($type, ['debit','credit'], true)) throw new InvalidArgumentException('Invalid operation type');
            $purses = $this->repository->lockWallets($user, $wallet);
            if (count($purses) !== 1) throw new RuntimeException('Expected exactly one wallet');
            $symbol = $type === 'debit' ? '+' : '-';
            $this->repository->updateBalance($symbol, $amount, $purses[0]['id'], $amount);
            if ($this->repository->affectedRows() !== 1) throw new InvalidArgumentException('Balance outside supported range');
            $entry = ['user_id'=>$user, 'op_type'=>$operation, 'balance_type'=>$wallet, 'amount'=>$symbol.$amount, 'comment'=>$comment];
            if ($date) $entry['date'] = $date;
            $this->repository->addJournalEntry($entry);
        });
    }

    public function settlePayment($verified)
    {
        $db = $this->db;
        return snt_transaction($db, function () use ($db, $verified) {
            $order = $this->repository->lockOrder($verified['id']);
            if (!$order) throw new RuntimeException('Order not found');
            foreach (['user_id','variant','destanation_order_id'] as $field) {
                if ((string)$order[$field] !== (string)$verified[$field]) throw new RuntimeException('Order changed after verification');
            }
            if (snt_money($order['amount']) !== snt_money($verified['amount'])) throw new RuntimeException('Order amount changed');
            if ((int)$order['status'] === 1) return false;
            if ((int)$order['status'] !== 0) throw new RuntimeException('Invalid order status');
            snt_change_balance($db, $order['user_id'], $order['variant'], 4, $order['amount'], 'Онлайн оплата #'.$order['destanation_order_id']);
            $this->repository->addPayment(['user'=>$order['user_id'], 'sum'=>snt_money($order['amount']), 'base'=>'Онлайн оплата #'.$order['id']]);
            $this->repository->completeOrder($order['id']);
            return true;
        });
    }
}
