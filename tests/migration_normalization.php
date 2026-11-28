<?php
require dirname(__DIR__).'/storage/dependencies/autoload.php';
use Snt\Database\Migrator;
$baseline=json_decode(file_get_contents(dirname(__DIR__).'/database/migrations/0001_baseline.json'),true);
$expected=$baseline['loans'];
$hosting=str_replace(['utf8mb3','ENGINE=InnoDB'],['utf8','ENGINE=InnoDB AUTO_INCREMENT=8'],$expected);
if (Migrator::normalize($hosting)!==Migrator::normalize($expected)) throw new RuntimeException('Hosting charset aliases differ');
foreach (['utf8mb4','ascii'] as $charset) {
    if (Migrator::normalize(str_replace('utf8mb3',$charset,$expected))===Migrator::normalize($expected)) throw new RuntimeException('Different charset accepted');
}
$literal="CREATE TABLE `CHARSET=utf8` (`v` text DEFAULT 'CHARACTER SET utf8 COLLATE utf8_general_ci') ENGINE=InnoDB DEFAULT CHARSET=utf8";
$normalized=Migrator::normalize($literal);
if (strpos($normalized,"DEFAULT 'CHARACTER SET utf8 COLLATE utf8_general_ci'")===false || strpos($normalized,'`CHARSET=utf8`')===false) throw new RuntimeException('Literal or identifier changed');
if (Migrator::normalize(str_replace('decimal(10,2)','decimal(12,2)',$expected))===Migrator::normalize($expected)) throw new RuntimeException('Column drift accepted');
echo "PASS: hosting loans aliases, distinct charsets, literals, identifiers and column drift.\n";
