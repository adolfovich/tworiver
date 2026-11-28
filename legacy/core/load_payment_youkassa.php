<?php
require_once dirname(__DIR__, 2) . '/bootstrap.php';


    $url = $core->url;
    $form = $core->form;
    $ip = $core->ip;
    $get = $core->setGet();

    echo '<pre>';

$file = SNT_ROOT . '/core/yoomoney.csv';
$lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
foreach ($lines as $line) {
    $data = explode(";", $line);
    var_dump($data);



    //ищем id для таблицы pre_payments
    $arr1 = explode('|', $data[7]);

    if (stripos($arr1[0], 'Оплата электроэнергии') !== false) {
        $pre_payments_id = mb_substr($arr1[0], 23);
        echo 'Оплата электроэнергии'.'<br>';
        $pre_payment_variant = 1;
    } else if (stripos($arr1[0], 'Оплата членских взносов') !== false) {
        $pre_payments_id = mb_substr($arr1[0], 25);
        echo '<b>Оплата членских взносов</b>'.'<br>';
        $pre_payment_variant = 2;
    } else if (stripos($arr1[0], 'Оплата целевых взносов') !== false) {
        $pre_payments_id = mb_substr($arr1[0], 24);
        echo '<b>Оплата целевых взносов</b>'.'<br>';
        $pre_payment_variant = 3;
    } else {
        die("!!!!!!!!!!!!!!!!!!!!!!");
    }

    $pre_payments_id = trim($pre_payments_id, ' ');
    var_dump($pre_payments_id);


    //ищем user_id для таблицы pre_payments
    $pre_payments_uchastok = mb_substr($arr1[1], 10);
    $pre_payments_user_q = $db->parse("SELECT id FROM `users` WHERE uchastok = ?s AND is_del = 0", $pre_payments_uchastok);
    var_dump($pre_payments_user_q);
    $pre_payments_user = $db->getOne($pre_payments_user_q);
    if ($pre_payments_user) {
        echo 'pre_payments_user';
        var_dump($pre_payments_user);
    } else {
        die('Пользователь не найден');
    }

    //ищем сумму платежа для таблицы pre_payments
    $pre_payments_amount = $data[1];

    //ищем дату платежа для таблицы pre_payments
    $pre_payments_date = date('Y-m-d H:i:s', strtotime($data[5]));

    //ищем id платежа юкасса для таблицы pre_payments
    $pre_payments_yid = $data[0];

    echo '<br><br>';

    //создаем запись в таблице pre_payments

    $insert_pre_payments = [
        'id' => $pre_payments_id,
        'user_id' => $pre_payments_user,
        'variant' => $pre_payment_variant,
        'amount' => $pre_payments_amount,
        'date' => $pre_payments_date,
        'status' => 0,
        'destanation_order_id' => $pre_payments_yid
    ];

    snt_transaction($db, function () use ($db, $insert_pre_payments) {
        // Primary order ID serializes imports and callbacks; never overwrite an existing order.
        $db->query('INSERT INTO pre_payments SET ?u ON DUPLICATE KEY UPDATE id = id', $insert_pre_payments);
        snt_settle_payment($db, $insert_pre_payments);
    });
}
echo "Import completed.\n";
