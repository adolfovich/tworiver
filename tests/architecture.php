<?php
// Prevent the migrated boundaries from silently acquiring SQL or HTTP state again.
$root = dirname(__DIR__);
$templates = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/tpl', FilesystemIterator::SKIP_DOTS));
$count = 0;
foreach ($templates as $file) {
    if ($file->getExtension() !== 'tpl') continue;
    foreach (token_get_all(file_get_contents($file->getPathname())) as $token) {
        if (!is_array($token)) continue;
        if ($token[0] === T_VARIABLE && in_array($token[1], ['$db','$repository','$presentation'], true)) throw new RuntimeException('Data access in template: '.$file->getFilename());
        if ($token[0] === T_STRING && in_array(strtolower($token[1]), ['cfgread','login','getall','getrow','getone','query','getcol'], true)) throw new RuntimeException('Database helper in template: '.$file->getFilename());
    }
    $count++;
}
foreach (glob($root.'/app/Service/*.php') as $file) {
    foreach (token_get_all(file_get_contents($file)) as $token) {
        if (!is_array($token)) continue;
        if ($token[0] === T_VARIABLE && in_array($token[1], ['$_GET','$_POST','$_SESSION','$_FILES','$_SERVER'], true)) throw new RuntimeException('HTTP state in service: '.basename($file));
        if ($token[0] === T_STRING && in_array(strtolower($token[1]), ['snt_fail','header','http_response_code'], true)) throw new RuntimeException('HTTP response in service: '.basename($file));
        if ($token[0] === T_CONSTANT_ENCAPSED_STRING && preg_match('/^[\'\"](?:SELECT |INSERT |UPDATE |DELETE )/i', $token[1])) throw new RuntimeException('SQL in service: '.basename($file));
    }
}
echo "PASS: $count templates without DB access; services without HTTP state/responses or SQL.\n";
