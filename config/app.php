<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$envFile = $root . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($value, " \\\"'");
    }
}
date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'Asia/Manila');
return ['root'=>$root,'name'=>$_ENV['APP_NAME'] ?? 'MSWD Mahayag','env'=>$_ENV['APP_ENV'] ?? 'production','debug'=>filter_var($_ENV['APP_DEBUG'] ?? false,FILTER_VALIDATE_BOOLEAN),'url'=>rtrim($_ENV['APP_URL'] ?? '','/'),'session_lifetime'=>(int)($_ENV['SESSION_LIFETIME'] ?? 30)];
