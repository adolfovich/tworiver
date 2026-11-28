<?php
require_once dirname(__DIR__) . '/bootstrap.php';
snt_integration_enabled();

	$link = 'https://api.prostor-sms.ru/messages/v2/send/';
	$sms_login = snt_secret('SNT_SMS_LOGIN');
	$sms_pass = snt_secret('SNT_SMS_PASSWORD');
	$sender = 'SNTDvureche';

$result = $db->getAll("SELECT * FROM `users` WHERE `send_monthly_sms` = 1 AND is_del = 0");

foreach ($result as $row) {
		$text = 'Ваша задолженность за электроэнергию в СНТ Двуречье %sum%руб.';
		$balance = $db->getOne("SELECT balance FROM purses WHERE type = 1 AND user_id = ?i", $row['id']);
		if ($balance < 0) {
			echo 'user: '.$row['name']."\r\n";
			$sum = abs($balance);
			echo 'sum: '.$sum."\r\n";
			$text = str_replace('%sum%', $sum, $text);
			$text = str_replace(' ', '%20', $text);
      $url = $link.'?login='.$sms_login.'&password='.$sms_pass.'&sender='.$sender.'&phone=%2B'.$row['phone'].'&text='.$text;

    	$result_sms = file_get_contents($url);
    	echo $result_url."\r\n";
		}
	}

