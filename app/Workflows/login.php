<?php
declare(strict_types=1);

verify_csrf();
$attempts = $_SESSION['_login_attempts'] ?? ['count'=>0,'at'=>time()];
if (time() - $attempts['at'] > 900) $attempts = ['count'=>0,'at'=>time()];
if ($attempts['count'] >= 5) { flash('danger','Too many failed attempts. Please wait 15 minutes.'); redirect('?route=login'); }
$username = trim((string)($_POST['username'] ?? ''));
$s = $pdo->prepare("SELECT u.*,r.name role_name,a.status approval_status FROM users u JOIN roles r ON r.id=u.role_id LEFT JOIN account_approval_requests a ON a.user_id=u.id WHERE u.username=? LIMIT 1");
$s->execute([$username]);
$row = $s->fetch();
if ($row && password_verify((string)($_POST['password'] ?? ''), $row['password_hash'])) {
    if (($row['approval_status'] ?? null) === 'Pending Approval' || $row['status'] !== 'active') {
        $message = ($row['approval_status'] ?? '') === 'Pending Approval' ? 'Your account is awaiting Administrator approval.' : 'This account is not currently authorized to sign in.';
        flash('warning',$message);
        redirect('?route=login');
    }
    unset($_SESSION['_login_attempts']);
    session_regenerate_id(true);
    $_SESSION['user'] = ['id'=>(int)$row['id'],'full_name'=>$row['full_name'],'role_name'=>$row['role_name']];
    $pdo->prepare('UPDATE users SET last_login_at=NOW() WHERE id=?')->execute([(int)$row['id']]);
    audit($pdo,'login',$row['username']);
    redirect('?route=dashboard');
}
$attempts['count']++;
$attempts['at'] = time();
$_SESSION['_login_attempts'] = $attempts;
audit($pdo,'failed_login',$username);
flash('danger','Invalid username or password.');
redirect('?route=login');
