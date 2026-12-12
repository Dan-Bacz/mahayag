<?php
declare(strict_types=1);

if (!has_role('Administrator')) redirect('?route=dashboard');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['program_action'] ?? '';
    try {
        if ($action === 'add_service') {
            $categoryId = (int)($_POST['category_id'] ?? 0);
            $name = trim((string)($_POST['name'] ?? ''));
            $kind = $_POST['service_kind'] ?? 'nonmonetary';
            if ($categoryId < 1 || $name === '' || !in_array($kind, ['monetary','nonmonetary'], true)) throw new RuntimeException('Enter a valid service name and service kind.');
            $check = $pdo->prepare("SELECT 1 FROM beneficiary_categories WHERE id=? AND status='active'"); $check->execute([$categoryId]);
            if (!$check->fetchColumn()) throw new RuntimeException('Select an active official MSWD category.');
            $pdo->prepare('INSERT INTO category_service_types(category_id,name,service_kind,status,created_by) VALUES(?,?,?,\'active\',?)')->execute([$categoryId,$name,$kind,auth_user()['id']]);
            audit($pdo,'category_service_created',$name,['category_id'=>$categoryId]); flash('success','Service type added to the category.');
        } elseif ($action === 'toggle_service') {
            $serviceId = (int)($_POST['service_type_id'] ?? 0);
            $pdo->prepare("UPDATE category_service_types SET status=CASE WHEN status='active' THEN 'inactive' ELSE 'active' END WHERE id=?")->execute([$serviceId]);
            audit($pdo,'category_service_status_changed',(string)$serviceId); flash('success','Service status updated.');
        } elseif ($action === 'add_requirement') {
            $serviceId = (int)($_POST['service_type_id'] ?? 0);
            $name = trim((string)($_POST['requirement_name'] ?? ''));
            if ($serviceId < 1 || $name === '') throw new RuntimeException('Enter a documentary requirement.');
            $pdo->prepare('INSERT INTO category_service_requirements(service_type_id,name,is_required,status,created_by) VALUES(?,?,1,\'active\',?)')->execute([$serviceId,$name,auth_user()['id']]);
            audit($pdo,'service_requirement_created',$name,['service_type_id'=>$serviceId]); flash('success','Documentary requirement added.');
        } elseif ($action === 'toggle_requirement') {
            $requirementId = (int)($_POST['requirement_id'] ?? 0);
            $pdo->prepare("UPDATE category_service_requirements SET status=CASE WHEN status='active' THEN 'inactive' ELSE 'active' END WHERE id=?")->execute([$requirementId]);
            audit($pdo,'service_requirement_status_changed',(string)$requirementId); flash('success','Requirement status updated.');
        }
    } catch (Throwable $e) {
        flash('danger', $e instanceof RuntimeException ? $e->getMessage() : 'The program configuration could not be saved.');
    }
    redirect('?route=programs');
}

$categories = $pdo->query("SELECT id,name FROM beneficiary_categories WHERE status='active' ORDER BY name")->fetchAll();
$services = $pdo->query("SELECT s.id,s.category_id,s.name,s.service_kind,s.status,c.name category_name FROM category_service_types s JOIN beneficiary_categories c ON c.id=s.category_id WHERE c.status='active' ORDER BY c.name,s.name")->fetchAll();
$requirements = $pdo->query("SELECT r.id,r.service_type_id,r.name,r.is_required,r.status FROM category_service_requirements r ORDER BY r.name")->fetchAll();
$requirementsByService = [];
foreach ($requirements as $requirement) $requirementsByService[(int)$requirement['service_type_id']][] = $requirement;
$servicesByCategory = [];
foreach ($services as $service) $servicesByCategory[(int)$service['category_id']][] = $service;
$title = 'Programs and Services';
$data['program_categories'] = $categories;
$data['program_services'] = $servicesByCategory;
$data['program_requirements'] = $requirementsByService;
include $projectRoot.'/app/Views/layout.php';
include $projectRoot.'/app/Views/programs.php';
include $projectRoot.'/app/Views/end.php';
exit;
