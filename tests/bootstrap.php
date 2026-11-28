<?php
require dirname(__DIR__).'/storage/dependencies/autoload.php';
require dirname(__DIR__).'/classes/database.php';
require dirname(__DIR__).'/classes/security.php';
function ensure($condition, $message) { if (!$condition) throw new RuntimeException($message); }
class ConfigFixture {
    public function getOne($sql, ...$args) { return 'injected'; }
}
$core = new Core(new ConfigFixture());
$db = null; // Core must never use this legacy global.
ensure($core->cfgRead('test') === 'injected', 'Core database injection failed');
ensure(class_exists('SafeMySQL'), 'SafeMySQL autoload failed');
ensure(class_exists('PHPMailer\PHPMailer\SMTP'), 'SMTP autoload failed');
ensure(class_exists('PHPMailer\PHPMailer\Exception'), 'Exception autoload failed');
$mail = new PHPMailer\PHPMailer\PHPMailer();
ensure($mail::VERSION === '6.0.2', 'Unexpected PHPMailer version');
$mail->setFrom('sender@example.test');
$mail->addAddress('recipient@example.test');
$mail->Subject = 'Autoload smoke';
$mail->Body = 'No mail is sent';
ensure($mail->preSend(), 'Message generation failed');
foreach (['SNT_DB_HOST'=>'fixture','SNT_DB_USER'=>'fixture','SNT_DB_PASSWORD'=>'','SNT_DB_NAME'=>'fixture'] as $key=>$value) putenv($key.'='.$value);
$config = snt_database_config(dirname(__DIR__).'/temp/nonexistent-config');
ensure($config['host']==='fixture' && $config['pass']==='', 'Environment-only configuration failed');
echo "PASS: Composer autoload, Core explicit DB, environment-only DB configuration, PHPMailer message generation without sending.\n";
