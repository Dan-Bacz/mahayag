<?php
declare(strict_types=1);
if (!auth_user()) redirect('?route=login');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['mark_all'])) $pdo->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([auth_user()['id']]);
    elseif (isset($_POST['notification_id'])) $pdo->prepare('UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?')->execute([(int)$_POST['notification_id'],auth_user()['id']]);
    flash('success','Notifications updated.');
    redirect('?route=notifications');
}
$s = $pdo->prepare('SELECT id,title,message,is_read,created_at FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 100');
$s->execute([auth_user()['id']]);
$data['notifications'] = $s->fetchAll();
$title = 'Notifications';
include $projectRoot.'/app/Views/layout.php';
include $projectRoot.'/app/Views/notifications.php';
include $projectRoot.'/app/Views/end.php';
exit;
