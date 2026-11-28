<?php
namespace Snt\Service;

use InvalidArgumentException;

final class OperationService
{
    private $users;
    private $finance;
    public function __construct($db) { $this->users = new \Snt\Repository\UserRepository($db); $this->finance = new FinanceService($db); }
    public function add($actor, array $input)
    {
        if (isset($input['operation_comment']) && !is_string($input['operation_comment'])) throw new InvalidArgumentException('Некорректный комментарий');
        foreach (['balance_type','operation_type','area_number','operation_date','operation_amount'] as $field) {
            if (!isset($input[$field]) || !is_scalar($input[$field]) || (string)$input[$field] === '') throw new InvalidArgumentException('Заполните тип, участок, дату и сумму операции');
        }
        $user = $this->users->findByPlot($input['area_number']);
        if (!$user) throw new InvalidArgumentException('Номер участка не найден');
        if (strtotime($input['operation_date']) >= time()) throw new InvalidArgumentException('Дата не может быть больше текущей');
        $input['operation_amount'] = str_replace(',', '.', $input['operation_amount']);
        $payload = $input;
        unset($payload['command_key']);
        ksort($payload);
        return $this->finance->executeCommand($input['command_key'] ?? null, [$actor,'add_operation.php',$payload], function () use ($user, $input) {
            $this->finance->changeBalance($user['id'], $input['balance_type'], $input['operation_type'], $input['operation_amount'], $input['operation_comment'] ?? '', $input['operation_date']);
        });
    }
}
