<?php
// Incremental token-based rules for migrated application code; not a type checker.
$files=new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__).'/app',FilesystemIterator::SKIP_DOTS));
$count=0;
foreach ($files as $file) {
    if ($file->getExtension()!=='php') continue;
    foreach (token_get_all(file_get_contents($file->getPathname())) as $token) {
        if (!is_array($token)) continue;
        if (in_array($token[0],[T_EVAL,T_EXIT,T_GLOBAL],true)) throw new RuntimeException('Forbidden process/global operation: '.$file->getFilename().':'.$token[2]);
        if ($token[0]===T_VARIABLE && in_array($token[1],['$_GET','$_POST','$_REQUEST','$_SESSION','$_FILES','$_COOKIE','$_SERVER'],true)) throw new RuntimeException('HTTP state in application layer: '.$file->getFilename().':'.$token[2]);
        if ($token[0]===T_STRING && in_array(strtolower($token[1]),['unserialize','extract','shell_exec','system','exec','passthru'],true)) throw new RuntimeException('Unsafe operation: '.$file->getFilename().':'.$token[2]);
    }
    $count++;
}
echo "PASS: incremental static rules for $count application files.\n";
