<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$root = dirname(__DIR__);
$count = 0;
foreach (require $root.'/config/assets.php' as $directory=>$urlPrefix) {
    $source = $root . '/' . $directory;
    if (!is_dir($source)) { fwrite(STDERR, 'Missing asset source: '.$directory.PHP_EOL); exit(1); }
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        $relative = $urlPrefix.'/'.str_replace('\\', '/', substr($file->getPathname(), strlen($source) + 1));
        if (!$file->isFile() || $file->isLink() || preg_match('~(?:^|/)\.~', $relative)) continue;
        if (!preg_match('/\.(css|js|png|jpe?g|gif|svg|ico|webp|woff2?|ttf|eot|otf)$/i', $relative)) continue;
        $target = $root . '/public/' . $relative;
        if (!is_dir(dirname($target)) && !mkdir(dirname($target), 0775, true)) exit(1);
        if (!copy($file->getPathname(), $target)) exit(1);
        $count++;
    }
}
echo "Published $count static files.\n";
