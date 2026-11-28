<?php
require dirname(__DIR__).'/storage/dependencies/autoload.php';
define('SNT_ROOT',dirname(__DIR__));
class ReceiptFixture {
    public function getRow($sql,...$args) { return ['id'=>$args[0],'name'=>'<script>fixture</script>','uchastok'=>'12','phone'=>'123']; }
    public function getOne($sql,...$args) { return ['requisites_bank_rs'=>'111111','requisites_bank_rs2'=>'222222'][$args[0]] ?? 'fixture'; }
}
$service=new \Snt\Service\ReceiptService(new ReceiptFixture());
foreach (['pay_electric'=>'111111','pay_membership'=>'222222','pay_target'=>'222222'] as $type=>$account) {
    $receipt=$service->prepare(2,[$type=>'12,3','user'=>999]);
    if ($receipt['snt_bank_rs']!==$account || $receipt['amount_parts']!==['12','30']) throw new RuntimeException('Receipt data mismatch');
    ob_start(); include SNT_ROOT.'/tpl/documents/receipt_page.tpl'; $html=ob_get_clean();
    if (substr_count($html,'<table class="invoice">')!==2 || strpos($html,'<script>fixture')!==false || strpos($html,'&lt;script&gt;fixture')===false || strpos($html,$receipt['payment_label'])===false) throw new RuntimeException('Receipt rendering mismatch');
}
foreach ([[],['pay_electric'=>'0'],['pay_electric'=>'1e3'],['pay_electric'=>[]],['pay_electric'=>'1','pay_target'=>'2']] as $input) {
    try {$service->prepare(2,$input); throw new LogicException('Invalid receipt accepted');} catch (InvalidArgumentException $expected) {}
}
if ($service->prepare(2,['pay_electric'=>'0.01'])['amount_parts']!==['0','01']) throw new RuntimeException('Kopecks lost');
echo "PASS: all receipt types, separate accounts, exact decimals, two copies, HTML escaping and invalid inputs.\n";
