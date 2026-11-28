<?php
namespace Snt\Service;

use InvalidArgumentException;

final class ContributionService
{
    private $users;
    private $finance;
    public function __construct($db)
    {
        $this->users = new \Snt\Repository\UserRepository($db);
        $this->finance = new FinanceService($db);
    }
    public function charge($actor, array $input)
    {
        $userId = $input['contribution_user'] ?? '';
        if (!is_scalar($userId) || !ctype_digit((string)$userId) || (int)$userId < 1) throw new InvalidArgumentException('Не выбран пользователь');
        if (isset($input['contribution_comment']) && !is_string($input['contribution_comment'])) throw new InvalidArgumentException('Некорректный комментарий');
        if (!isset($input['contribution_type']) || !is_scalar($input['contribution_type'])) throw new InvalidArgumentException('Неизвестный вид взноса');
        $user = $this->users->find($input['contribution_user'] ?? 0);
        if (!$user || !empty($user['is_del'])) throw new InvalidArgumentException('Пользователь не найден');
        $type = (string)($input['contribution_type'] ?? '');
        if (!in_array($type, ['2','3'], true)) throw new InvalidArgumentException('Неизвестный вид взноса');
        $amount = snt_money($input['contribution_amount'] ?? null);
        $payload = $input;
        unset($payload['command_key']);
        ksort($payload);
        return $this->finance->executeCommand($input['command_key'] ?? null, [$actor, 'add_contribution.php', $payload], function () use ($user, $type, $amount, $input) {
            $this->finance->changeBalance($user['id'], $type, $type, $amount, $input['contribution_comment'] ?? '');
        });
    }
}
