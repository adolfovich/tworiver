<?php
require_once dirname(__DIR__) . '/security.php';

	//$smtp_host = 'mail.name.com';
	$smtp_host = 'smtp.gmail.com';
	$smtp_port = '587';
	$smtp_username = snt_secret('SNT_SMTP_FROM');
	$smtp_password = snt_secret('SNT_SMTP_CONFIG_PASSWORD');
	