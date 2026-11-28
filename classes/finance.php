<?php
if (is_file(__DIR__ . "/../storage/dependencies/autoload.php")) require_once __DIR__ . "/../storage/dependencies/autoload.php";
// All financial writes must use this connection and transaction boundary.
function snt_transaction($db, callable $work)
{
    static $depth = 0;
    $level = $depth;
    $db->query($level ? 'SAVEPOINT snt_' . $level : 'START TRANSACTION');
    $depth++;
    try {
        $result = $work();
        $db->query($level ? 'RELEASE SAVEPOINT snt_' . $level : 'COMMIT');
        return $result;
    } catch (Throwable $error) {
        $db->query($level ? 'ROLLBACK TO SAVEPOINT snt_' . $level : 'ROLLBACK');
        throw $error;
    } finally { $depth--; }
}

function snt_money($value)
{
    if (!is_scalar($value)) throw new InvalidArgumentException('Invalid amount');
    // DECIMAL columns can return trailing zeroes beyond the currency precision.
    $value = str_replace(',', '.', (string)$value);
    if (!preg_match('/^([0-9]{1,8})(?:\.([0-9]{1,2})(0*))?$/D', $value, $m)) throw new InvalidArgumentException('Invalid amount');
    $cents = (int)$m[1] * 100 + (int)str_pad($m[2] ?? '', 2, '0');
    if ($cents <= 0 || $cents > 9999999999) throw new InvalidArgumentException('Invalid amount');
    return intdiv($cents, 100) . '.' . str_pad((string)($cents % 100), 2, '0', STR_PAD_LEFT);
}

function snt_financial_command($db, $key, $payload, callable $work)
{
    return (new \Snt\Service\FinanceService($db))->executeCommand($key, $payload, $work);
}

function snt_change_balance($db, $user, $wallet, $operation, $amount, $comment = '', $date = '')
{
    return (new \Snt\Service\FinanceService($db))->changeBalance($user, $wallet, $operation, $amount, $comment, $date);
}

// $verified is the order snapshot verified by the bank (or trusted CLI import).
function snt_settle_payment($db, $verified)
{
    return (new \Snt\Service\FinanceService($db))->settlePayment($verified);
}
