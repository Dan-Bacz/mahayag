<?php
declare(strict_types=1);

if (!has_role('Administrator')) redirect('?route=dashboard');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $userId = (int)($_POST['user_id'] ?? 0);
    $action = $_POST['assignment_action'] ?? 'assign';
    if ($categoryId < 1 || $userId < 1) { flash('danger','Select a category and approved officer.'); redirect('?route=category-assignments'); }
    if ($action === 'remove') {
        $s = $pdo->prepare('UPDATE officer_category_assignments SET unassigned_at=NOW() WHERE category_id=? AND user_id=? AND unassigned_at IS NULL');
        $s->execute([$categoryId,$userId]);
        audit($pdo,'category_assignment_removed',$userId.':'.$categoryId);
        flash('success','Category assignment removed.');
    } else {
        $check = $pdo->prepare("SELECT 1 FROM users u JOIN account_approval_requests a ON a.user_id=u.id WHERE u.id=? AND u.status='active' AND a.status='Approved'");
        $check->execute([$userId]);
        if (!$check->fetchColumn()) { flash('danger','Only approved active officers can be assigned.'); redirect('?route=category-assignments'); }
        $s = $pdo->prepare('SELECT 1 FROM officer_category_assignments WHERE category_id=? AND user_id=? AND unassigned_at IS NULL');
        $s->execute([$categoryId,$userId]);
        if ($s->fetchColumn()) flash('warning','That officer is already assigned to this category.');
        else { $pdo->prepare('INSERT INTO officer_category_assignments(user_id,category_id,is_primary,assigned_by) VALUES(?,?,?,?)')->execute([$userId,$categoryId,!empty($_POST['is_primary'])?1:0,auth_user()['id']]); audit($pdo,'category_assignment_created',$userId.':'.$categoryId); flash('success','Officer assigned to category.'); }
    }
    redirect('?route=category-assignments');
}
$categories = $pdo->query('SELECT id,name,status FROM beneficiary_categories WHERE status="active" ORDER BY name')->fetchAll();
$officers = $pdo->query("SELECT u.id,u.full_name,p.employee_id FROM users u JOIN account_approval_requests a ON a.user_id=u.id AND a.status='Approved' JOIN officer_profiles p ON p.user_id=u.id WHERE u.status='active' ORDER BY u.full_name")->fetchAll();
$assignments = $pdo->query("SELECT a.category_id,a.user_id,a.is_primary,u.full_name,p.employee_id FROM officer_category_assignments a JOIN users u ON u.id=a.user_id JOIN officer_profiles p ON p.user_id=u.id WHERE a.unassigned_at IS NULL ORDER BY u.full_name")->fetchAll();
$byCategory = [];
foreach ($assignments as $assignment) $byCategory[(int)$assignment['category_id']][] = $assignment;
$title = 'Category Assignments';
include $projectRoot.'/app/Views/layout.php';
include $projectRoot.'/app/Views/category-assignments.php';
include $projectRoot.'/app/Views/end.php';
exit;
