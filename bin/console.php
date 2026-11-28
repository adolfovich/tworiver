<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$commands = [
    'db:migrate' => 'bin/migrate.php',
    'import:indications' => 'core/load_ind.php',
    'collect:indications' => 'core/ind_collect.php',
    'notify:monthly' => 'core/send_monthly_sms.php',
    'assets:build' => 'bin/build-public.php',
];
$command = $argv[1] ?? 'help';
if ($command === 'help' || $command === '--help') {
    echo "Commands:\n  " . implode("\n  ", array_keys($commands)) . "\n";
    exit(0);
}
if (!isset($commands[$command])) { fwrite(STDERR, "Unknown command\n"); exit(2); }
// A child PHP process preserves getopt() semantics for existing import scripts.
$parts = array_merge([PHP_BINARY, dirname(__DIR__) . '/' . $commands[$command]], array_slice($argv, 2));
chdir(dirname(__DIR__));
passthru(implode(' ', array_map('escapeshellarg', $parts)), $status);
exit($status);
