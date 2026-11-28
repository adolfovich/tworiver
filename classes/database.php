<?php
// Configuration is loaded in a local scope; legacy globals are exported by bootstrap only.
function snt_database_config($root)
{
    $db_host = $db_user = $db_pass = $db_name = null;
    if (is_file($root . '/_conf.php')) require $root . '/_conf.php';
    $config = ['host'=>$db_host, 'user'=>$db_user, 'pass'=>$db_pass, 'db'=>$db_name];
    foreach (['host'=>'SNT_DB_HOST', 'user'=>'SNT_DB_USER', 'pass'=>'SNT_DB_PASSWORD', 'db'=>'SNT_DB_NAME'] as $key=>$name) {
        $value = getenv($name);
        if ($value !== false) $config[$key] = $value;
        if (!is_string($config[$key]) || ($key !== 'pass' && $config[$key] === '')) throw new RuntimeException('Database configuration missing');
    }
    $config['charset'] = 'utf8';
    $config['errmode'] = 'exception';
    return $config;
}
