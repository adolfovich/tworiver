<?php
require 'connect.php';
try {
    $amount = snt_money($form['loan_payout_amount'] ?? null);
    $date = $form['loan_payout_date'] ?? '';
    if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) || date('Y-m-d', strtotime($date)) !== $date) throw new InvalidArgumentException('Invalid date');
    $id = $form['loan_id'] ?? '';
    if (!is_scalar($id) || !ctype_digit((string)$id) || (int)$id < 1) throw new InvalidArgumentException('Invalid loan');
    snt_financial_command($db, $form['command_key'] ?? null, [$_SESSION['id'], 'loan_payout', $id, $amount, $date], function () use ($db, $id, $amount, $date) {
        $loan = $db->getRow('SELECT * FROM loans WHERE id = ?i FOR UPDATE', $id);
        if (!$loan) throw new InvalidArgumentException('Loan not found');
        $remaining = $db->getOne('SELECT amount - (SELECT COALESCE(SUM(payment_amount),0) FROM loans_payments WHERE loan = ?i) FROM loans WHERE id = ?i', $id, $id);
        if ((int)str_replace('.', '', snt_money($remaining)) < (int)str_replace('.', '', $amount)) throw new InvalidArgumentException('Payout exceeds outstanding loan');
        $db->query('INSERT INTO loans_payments SET ?u', ['loan'=>$id, 'payment_date'=>$date, 'payment_amount'=>$amount]);
    });
    echo json_encode(['status'=>'success','text'=>'Выплата добавлена','redirect'=>'/cab/admin_loan?id='.$id]);
} catch (InvalidArgumentException $error) { snt_fail(422, 'Проверьте дату и сумму выплаты: она не должна превышать остаток займа. При изменении данных откройте форму заново.'); }
