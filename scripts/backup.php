<?php
declare(strict_types=1);
require dirname(__DIR__).'/config/app.php';
$pdo=require dirname(__DIR__).'/config/database.php';
$dir=dirname(__DIR__).'/storage/backups'; if(!is_dir($dir)) mkdir($dir,0700,true);
$file=$dir.'/database-'.date('Ymd-His').'.json'; $tables=$pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN); $dump=[];
foreach($tables as $table){$dump[$table]=$pdo->query('SELECT * FROM `'.str_replace('`','',$table).'`')->fetchAll();}
file_put_contents($file,json_encode($dump,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),LOCK_EX); echo $file."\n";
