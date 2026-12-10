<?php
declare(strict_types=1);
function e(mixed $value): string { return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8'); }
function csrf_token(): string { if(empty($_SESSION['_csrf'])) $_SESSION['_csrf']=bin2hex(random_bytes(32)); return $_SESSION['_csrf']; }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="'.e(csrf_token()).'">'; }
function verify_csrf(): void { if(!hash_equals($_SESSION['_csrf'] ?? '',$_POST['_csrf'] ?? '')) { http_response_code(419); exit('Invalid security token.'); } }
function redirect(string $path): never { header('Location: '.$path); exit; }
function flash(string $type,string $message): void { $_SESSION['_flash'][]=[$type,$message]; }
function flashes(): array { $v=$_SESSION['_flash'] ?? []; unset($_SESSION['_flash']); return $v; }
function auth_user(): ?array { return $_SESSION['user'] ?? null; }
function require_auth(): void { if(!auth_user()) redirect('?route=login'); }
function has_role(string ...$roles): bool { return in_array(auth_user()['role_name'] ?? '',$roles,true); }
function audit(PDO $pdo,string $action,?string $reference=null,?array $meta=null): void { if(!auth_user()) return; $s=$pdo->prepare('INSERT INTO activity_logs (user_id,action,record_reference,ip_address,user_agent,metadata) VALUES (?,?,?,?,?,?)'); $s->execute([auth_user()['id'],$action,$reference,$_SERVER['REMOTE_ADDR'] ?? null,substr($_SERVER['HTTP_USER_AGENT'] ?? '',0,255),$meta?json_encode($meta):null]); }
function asset_url(string $path): string { $path=ltrim($path,'/'); $root=$GLOBALS['app']['root'] ?? dirname(__DIR__,2); $file=$root.'/public/'.$path; $version=is_file($file)?(string)filemtime($file):'1'; return '/'.$path.'?v='.$version; }
