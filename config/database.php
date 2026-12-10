<?php
declare(strict_types=1);
$db=['host'=>$_ENV['DB_HOST'] ?? 'localhost','port'=>$_ENV['DB_PORT'] ?? '3306','name'=>$_ENV['DB_DATABASE'] ?? 'mswd_mahayag','user'=>$_ENV['DB_USERNAME'] ?? '','pass'=>$_ENV['DB_PASSWORD'] ?? ''];
try {
    $pdo=new PDO("mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4",$db['user'],$db['pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
} catch (Throwable $e) { if (($_ENV['APP_DEBUG'] ?? 'false')==='true') throw $e; http_response_code(503); exit('Database connection unavailable.'); }
return $pdo;
