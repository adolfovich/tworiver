<?php
namespace Snt\Service;

final class ReceiptService
{
    private $users;
    private $settings;
    public function __construct($db) { $this->users=new \Snt\Repository\UserRepository($db); $this->settings=new \Snt\Repository\PresentationRepository($db); }
    public function prepare($userId, array $query)
    {
        $types=['pay_electric'=>['оплата за электроэнергию','requisites_bank_rs'], 'pay_membership'=>['оплата членских взносов','requisites_bank_rs2'], 'pay_target'=>['оплата целевых взносов','requisites_bank_rs2']];
        $selected=array_intersect(array_keys($types),array_keys($query));
        if (count($selected)!==1) throw new \InvalidArgumentException('Укажите один вид платежа');
        $type=reset($selected);
        $amount=$query[$type];
        if (!is_string($amount) || !preg_match('/^\d{1,9}(?:[.,]\d{1,2})?$/D',$amount)) throw new \InvalidArgumentException('Некорректная сумма');
        $parts=explode('.',str_replace(',','.',$amount));
        $rubles=ltrim($parts[0],'0'); $rubles=$rubles===''?'0':$rubles;
        $kopecks=str_pad($parts[1] ?? '',2,'0');
        if ($rubles==='0' && $kopecks==='00') throw new \InvalidArgumentException('Сумма должна быть положительной');
        $user=$this->users->find($userId);
        if (!$user) throw new \InvalidArgumentException('Пользователь не найден');
        $view=['user_name'=>$user['name'],'user_uchastok'=>$user['uchastok'],'phone'=>$user['phone'],'payment_label'=>$types[$type][0],'amount_parts'=>[$rubles,$kopecks]];
        foreach (['snt_name'=>'requisites_full_name','snt_inn'=>'requisites_inn','snt_bank_name'=>'requisites_bank_name','snt_bank_bik'=>'requisites_bank_bik','snt_bank_ks'=>'requisites_bank_ks','snt_bank_rs'=>$types[$type][1]] as $name=>$setting) $view[$name]=(string)$this->settings->setting($setting);
        return $view;
    }
}
