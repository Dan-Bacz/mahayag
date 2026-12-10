<?php
declare(strict_types=1);
require dirname(__DIR__).'/config/app.php';
$pdo=require dirname(__DIR__).'/config/database.php';
if (PHP_SAPI !== 'cli') exit("CLI only\n");
$username=$argv[1]??null; $password=$argv[2]??null; $name=$argv[3]??'System Administrator';
if(!$username||!$password){exit("Usage: php scripts/create_admin.php USERNAME PASSWORD [FULL NAME]\n");}
$role=$pdo->query("SELECT id FROM roles WHERE name='Administrator'")->fetchColumn();
$s=$pdo->prepare('INSERT INTO users(role_id,username,password_hash,full_name) VALUES(?,?,?,?)');
$s->execute([$role,$username,password_hash($password,PASSWORD_DEFAULT),$name]);
echo "Administrator created.\n";
