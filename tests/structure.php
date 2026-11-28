<?php
$root=dirname(__DIR__);
// Preserve historical asset URLs while separating application and third-party sources.
$map=require $root.'/config/assets.php';
foreach ($map as $source=>$url) {
    if (!is_dir($root.'/'.$source)) throw new RuntimeException('Missing asset directory: '.$source);
    if (is_dir($root.'/'.$url)) throw new RuntimeException('Duplicate old asset source: '.$url);
}
$routes=require $root.'/config/routes.php';
foreach ($routes as $route) if (!is_file($root.'/'.$route['file'])) throw new RuntimeException('Broken route target');
foreach (['invoice_electric.php','invoice_member.php','invoice_target.php'] as $file) if (is_file($root.'/pages/cab/forms/'.$file)) throw new RuntimeException('Duplicate receipt implementation');
foreach (['core/ind_collect_test_driver5.php','core/load_payment_youkassa.php'] as $path) {
    $code=file_get_contents($root.'/'.$path);
    if (strpos($code,"PHP_SAPI !== 'cli'")===false || strpos($code,"'/legacy/core/")===false) throw new RuntimeException('Missing legacy CLI compatibility wrapper');
}
foreach (['classes/PHPM/PHPMailerAutoload.php','classes/PHPM/extras/htmlfilter.php'] as $path) if (is_file($root.'/'.$path)) throw new RuntimeException('Unused PHP 8 incompatible helper restored');
echo "PASS: asset layout, route targets, shared receipts, CLI compatibility and removed library helpers.\n";
