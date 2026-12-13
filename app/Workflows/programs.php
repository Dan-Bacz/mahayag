<?php
declare(strict_types=1);

if (!has_role('Administrator')) redirect('?route=dashboard');
$isManage = $route === 'program-manage';
$isCategoryRecords = in_array($route,['category-beneficiaries','category-cases','category-assistance'],true);
$isServiceConfig = $route === 'category-services';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf(); $action=$_POST['program_action']??''; $categoryId=(int)($_POST['category_id']??0); $return=$categoryId>0?'?route='.($isServiceConfig?'category-services':'program-manage').'&category_id='.$categoryId:'?route=programs';
    try {
        if ($action === 'add_service') {
            $name=trim((string)($_POST['name']??'')); $kind=$_POST['service_kind']??'nonmonetary';
            if ($categoryId<1 || $name==='' || !in_array($kind,['monetary','nonmonetary'],true)) throw new RuntimeException('Enter a valid service name and service kind.');
            $check=$pdo->prepare("SELECT 1 FROM beneficiary_categories WHERE id=? AND status='active'"); $check->execute([$categoryId]); if(!$check->fetchColumn()) throw new RuntimeException('Select an active official MSWD category.');
            $pdo->prepare('INSERT INTO category_service_types(category_id,name,service_kind,status,created_by) VALUES(?,?,?,\'active\',?)')->execute([$categoryId,$name,$kind,auth_user()['id']]); audit($pdo,'category_service_created',$name,['category_id'=>$categoryId]); flash('success','Service type added.');
        } elseif ($action === 'toggle_service') {
            $serviceId=(int)($_POST['service_type_id']??0); $pdo->prepare("UPDATE category_service_types SET status=CASE WHEN status='active' THEN 'inactive' ELSE 'active' END WHERE id=? AND category_id=?")->execute([$serviceId,$categoryId]); audit($pdo,'category_service_status_changed',(string)$serviceId); flash('success','Service status updated.');
        } elseif ($action === 'add_requirement') {
            $serviceId=(int)($_POST['service_type_id']??0); $name=trim((string)($_POST['requirement_name']??'')); if($serviceId<1||$categoryId<1||$name==='') throw new RuntimeException('Enter a documentary requirement.');
            $check=$pdo->prepare('SELECT 1 FROM category_service_types WHERE id=? AND category_id=?'); $check->execute([$serviceId,$categoryId]); if(!$check->fetchColumn()) throw new RuntimeException('The selected service does not belong to this category.');
            $pdo->prepare('INSERT INTO category_service_requirements(service_type_id,name,is_required,status,created_by) VALUES(?,?,1,\'active\',?)')->execute([$serviceId,$name,auth_user()['id']]); audit($pdo,'service_requirement_created',$name,['service_type_id'=>$serviceId]); flash('success','Documentary requirement added.');
        } elseif ($action === 'toggle_requirement') {
            $requirementId=(int)($_POST['requirement_id']??0); $pdo->prepare("UPDATE category_service_requirements r JOIN category_service_types s ON s.id=r.service_type_id SET r.status=CASE WHEN r.status='active' THEN 'inactive' ELSE 'active' END WHERE r.id=? AND s.category_id=?")->execute([$requirementId,$categoryId]); audit($pdo,'service_requirement_status_changed',(string)$requirementId); flash('success','Requirement status updated.');
        } elseif ($action === 'assign_officer') {
            $userId=(int)($_POST['user_id']??0); if($categoryId<1||$userId<1) throw new RuntimeException('Select an approved officer.');
            $check=$pdo->prepare("SELECT 1 FROM users u JOIN account_approval_requests a ON a.user_id=u.id AND a.status='Approved' WHERE u.id=? AND u.status='active'"); $check->execute([$userId]); if(!$check->fetchColumn()) throw new RuntimeException('Only approved active officers can be assigned.');
            $check=$pdo->prepare('SELECT 1 FROM officer_category_assignments WHERE category_id=? AND user_id=? AND unassigned_at IS NULL'); $check->execute([$categoryId,$userId]); if($check->fetchColumn()) throw new RuntimeException('That officer is already assigned to this category.');
            $pdo->prepare('INSERT INTO officer_category_assignments(user_id,category_id,is_primary,assigned_by) VALUES(?,?,?,?)')->execute([$userId,$categoryId,!empty($_POST['is_primary'])?1:0,auth_user()['id']]); audit($pdo,'category_assignment_created',$userId.':'.$categoryId); flash('success','Officer assigned to this category.');
        } elseif ($action === 'remove_officer') {
            $userId=(int)($_POST['user_id']??0); $reason=trim((string)($_POST['unassignment_reason']??'')); if($userId<1||$reason==='') throw new RuntimeException('A reason is required when removing an officer assignment.');
            $s=$pdo->prepare('UPDATE officer_category_assignments SET unassigned_at=NOW(),unassignment_reason=? WHERE category_id=? AND user_id=? AND unassigned_at IS NULL'); $s->execute([$reason,$categoryId,$userId]); audit($pdo,'category_assignment_removed',$userId.':'.$categoryId,['reason'=>$reason]); flash('success','Officer assignment removed. Historical records remain linked to the original officer.');
        }
    } catch (Throwable $e) { flash('danger',$e instanceof RuntimeException?$e->getMessage():'The program configuration could not be saved.'); }
    redirect($return);
}

if ($isManage || $isCategoryRecords || $isServiceConfig) {
    $categoryId=(int)($_GET['category_id']??0); $s=$pdo->prepare("SELECT id,name FROM beneficiary_categories WHERE id=? AND status='active'"); $s->execute([$categoryId]); $category=$s->fetch(); if(!$category) redirect('?route=programs');
    $s=$pdo->prepare('SELECT id,name,service_kind,status FROM category_service_types WHERE category_id=? ORDER BY status DESC,name'); $s->execute([$categoryId]); $services=$s->fetchAll();
    $assignedOfficers=[]; $availableOfficers=[];
    if ($isManage) {
        $assigned=$pdo->prepare("SELECT a.user_id,a.is_primary,u.full_name,p.employee_id FROM officer_category_assignments a JOIN users u ON u.id=a.user_id LEFT JOIN officer_profiles p ON p.user_id=u.id WHERE a.category_id=? AND a.unassigned_at IS NULL ORDER BY u.full_name"); $assigned->execute([$categoryId]); $assignedOfficers=$assigned->fetchAll();
        $availableOfficers=$pdo->query("SELECT u.id,u.full_name,p.employee_id FROM users u JOIN roles r ON r.id=u.role_id JOIN account_approval_requests a ON a.user_id=u.id AND a.status='Approved' LEFT JOIN officer_profiles p ON p.user_id=u.id WHERE u.status='active' AND r.name IN ('MSWD Officer','MSWD Staff') ORDER BY u.full_name")->fetchAll();
    }
    $req=$pdo->query('SELECT id,service_type_id,name,is_required,status FROM category_service_requirements ORDER BY name')->fetchAll(); $requirements=[]; foreach($req as $row)$requirements[(int)$row['service_type_id']][]=$row;
    $managedBeneficiaries=[]; $managedCases=[]; $managedAssistance=[];
    if ($isCategoryRecords) {
        $beneficiaries=$pdo->prepare("SELECT b.id,b.reference_no,CONCAT(b.first_name,' ',COALESCE(CONCAT(b.middle_name,' '),''),b.last_name) full_name,b.barangay,b.registration_date FROM beneficiaries b WHERE b.category_id=? AND b.status='active' ORDER BY b.id DESC LIMIT 100"); $beneficiaries->execute([$categoryId]); $managedBeneficiaries=$beneficiaries->fetchAll();
        $cases=$pdo->prepare("SELECT c.reference_no,CONCAT(b.first_name,' ',b.last_name) beneficiary_name,c.case_category,c.status,c.date_received FROM cases c JOIN beneficiaries b ON b.id=c.beneficiary_id WHERE b.category_id=? ORDER BY c.id DESC LIMIT 100"); $cases->execute([$categoryId]); $managedCases=$cases->fetchAll();
        $assistance=$pdo->prepare("SELECT a.reference_no,CONCAT(b.first_name,' ',b.last_name) beneficiary_name,a.assistance_type,a.amount,a.date_provided,a.status FROM assistance_records a JOIN beneficiaries b ON b.id=a.beneficiary_id WHERE b.category_id=? ORDER BY a.id DESC LIMIT 100"); $assistance->execute([$categoryId]); $managedAssistance=$assistance->fetchAll();
    }
    $beneficiaryCount = $pdo->prepare("SELECT COUNT(*) FROM beneficiaries WHERE category_id=? AND status='active'"); $beneficiaryCount->execute([$categoryId]);
    $stats=['Beneficiaries'=>(int)$beneficiaryCount->fetchColumn()]; $stats['Ongoing cases']=(int)$pdo->query("SELECT COUNT(*) FROM cases c JOIN beneficiaries b ON b.id=c.beneficiary_id WHERE b.category_id=".(int)$categoryId." AND c.status IN ('Ongoing','For Follow-up')")->fetchColumn(); $stats['Assistance records']=(int)$pdo->query("SELECT COUNT(*) FROM assistance_records a JOIN beneficiaries b ON b.id=a.beneficiary_id WHERE b.category_id=".(int)$categoryId)->fetchColumn(); $stats['Configured services']=count($services); $stats['Active services']=count(array_filter($services,static fn(array $service): bool => $service['status']==='active')); $stats['Document requirements']=count($req);
    $data['managed_category']=$category; $data['managed_services']=$services; $data['managed_requirements']=$requirements; $data['managed_beneficiaries']=$managedBeneficiaries; $data['managed_cases']=$managedCases; $data['managed_assistance']=$managedAssistance; $data['managed_stats']=$stats; $data['assigned_officers']=$assignedOfficers; $data['available_officers']=$availableOfficers;
    if ($isCategoryRecords) {
        $title=$category['name'].' · '.ucwords(str_replace('category-','',$route)); $data['category_record_type']=str_replace('category-','',$route); include $projectRoot.'/app/Views/layout.php'; include $projectRoot.'/app/Views/category-records.php'; include $projectRoot.'/app/Views/end.php'; exit;
    }
    if ($isServiceConfig) {
        $title=$category['name'].' · Service Configuration'; include $projectRoot.'/app/Views/layout.php'; include $projectRoot.'/app/Views/category-services.php'; include $projectRoot.'/app/Views/end.php'; exit;
    }
    $title='Category Management'; include $projectRoot.'/app/Views/layout.php'; include $projectRoot.'/app/Views/program-manage.php'; include $projectRoot.'/app/Views/end.php'; exit;
}

$search = trim((string)($_GET['q'] ?? ''));
$categorySql = "SELECT c.id,c.name,COUNT(s.id) service_count,SUM(CASE WHEN s.status='active' THEN 1 ELSE 0 END) active_service_count FROM beneficiary_categories c LEFT JOIN category_service_types s ON s.category_id=c.id WHERE c.status='active'";
$params=[];
if ($search !== '') { $categorySql .= " AND (c.name LIKE ? OR EXISTS (SELECT 1 FROM category_service_types sx WHERE sx.category_id=c.id AND sx.name LIKE ?))"; $term='%'.$search.'%'; $params=[$term,$term]; }
$categorySql .= ' GROUP BY c.id,c.name ORDER BY c.name'; $categories=$pdo->prepare($categorySql); $categories->execute($params);
$title='Programs and Services'; $data['program_categories']=$categories->fetchAll(); $data['program_search']=$search; include $projectRoot.'/app/Views/layout.php'; include $projectRoot.'/app/Views/programs.php'; include $projectRoot.'/app/Views/end.php'; exit;
