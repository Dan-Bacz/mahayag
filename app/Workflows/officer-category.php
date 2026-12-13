<?php
declare(strict_types=1);

if (has_role('Administrator')) redirect('?route=programs');
$user = auth_user();
$categoryId = (int)($_GET['category_id'] ?? $_POST['category_id'] ?? 0);
$q = $pdo->prepare("SELECT c.id,c.name FROM officer_category_assignments oa JOIN beneficiary_categories c ON c.id=oa.category_id WHERE oa.user_id=? AND oa.category_id=? AND oa.unassigned_at IS NULL AND c.status='active' LIMIT 1");
$q->execute([(int)$user['id'], $categoryId]);
$category = $q->fetch();
if (!$category) { http_response_code(403); exit('You are not authorized to manage this category.'); }

$bq = $pdo->prepare("SELECT id,reference_no,first_name,middle_name,last_name FROM beneficiaries WHERE category_id=? AND status='active' ORDER BY last_name,first_name");
$bq->execute([$categoryId]);
$beneficiaries = $bq->fetchAll();

if (in_array($route, ['officer-case-create','officer-assistance-create'], true)) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $beneficiaryId = (int)($_POST['beneficiary_id'] ?? 0);
        $check = $pdo->prepare("SELECT id FROM beneficiaries WHERE id=? AND category_id=? AND status='active'");
        $check->execute([$beneficiaryId, $categoryId]);
        if (!$check->fetchColumn()) { flash('danger','Select a valid beneficiary from this assigned category.'); redirect('?route='.$route.'&category_id='.$categoryId); }
        if ($route === 'officer-case-create') {
            $date = trim($_POST['date_received'] ?? ''); $priority = $_POST['priority'] ?? 'normal';
            if ($date === '' || !in_array($priority, ['low','normal','high','urgent'], true)) { flash('danger','Complete the date and priority.'); redirect('?route='.$route.'&category_id='.$categoryId); }
            $ref = 'CASE-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(3)));
            $insert = $pdo->prepare("INSERT INTO cases(reference_no,beneficiary_id,case_category,description,date_received,priority,status,created_by) VALUES(?,?,?,?,?,?, 'Registered',?)");
            $insert->execute([$ref,$beneficiaryId,$category['name'],trim($_POST['description']??'')?:null,$date,$priority,(int)$user['id']]);
            audit($pdo,'case_created',$ref); flash('success','Case recorded in '.$category['name'].'.');
        } else {
            $type = trim($_POST['assistance_type'] ?? ''); $date = trim($_POST['date_provided'] ?? ''); $amount = (float)($_POST['amount'] ?? 0); $quantity = trim($_POST['quantity'] ?? '') === '' ? null : (float)$_POST['quantity'];
            if ($type === '' || $date === '' || $amount < 0 || ($quantity !== null && $quantity < 0)) { flash('danger','Complete the assistance type, date, and valid amounts.'); redirect('?route='.$route.'&category_id='.$categoryId); }
            $ref = 'AST-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(3))); $staffId = !empty($user['staff_id']) ? (int)$user['staff_id'] : null;
            $insert = $pdo->prepare("INSERT INTO assistance_records(reference_no,beneficiary_id,assistance_type,description,amount,quantity,date_provided,responsible_staff_id,status,remarks,created_by) VALUES(?,?,?,?,?,?,?,?,'recorded',?,?)");
            $insert->execute([$ref,$beneficiaryId,$type,trim($_POST['description']??'')?:null,$amount,$quantity,$date,$staffId,trim($_POST['remarks']??'')?:null,(int)$user['id']]);
            audit($pdo,'assistance_recorded',$ref); flash('success','Assistance record added to '.$category['name'].'.');
        }
        redirect('?route=officer-category&category_id='.$categoryId);
    }
    $title = $route === 'officer-case-create' ? 'Add Case' : 'Add Assistance'; $data=['category'=>$category,'beneficiaries'=>$beneficiaries];
    include $projectRoot.'/app/Views/layout.php'; include $projectRoot.'/app/Views/'.($route === 'officer-case-create' ? 'officer-case-form' : 'officer-assistance-form').'.php'; include $projectRoot.'/app/Views/end.php'; exit;
}

$stats = $pdo->prepare("SELECT (SELECT COUNT(*) FROM beneficiaries WHERE category_id=? AND status='active') beneficiaries,(SELECT COUNT(*) FROM cases cs JOIN beneficiaries b ON b.id=cs.beneficiary_id WHERE b.category_id=? AND cs.status IN ('Registered','For Assessment','Assigned','Ongoing','For Follow-up')) cases,(SELECT COUNT(*) FROM assistance_records ar JOIN beneficiaries b ON b.id=ar.beneficiary_id WHERE b.category_id=? AND ar.status='recorded') assistance,(SELECT COUNT(*) FROM category_service_types WHERE category_id=? AND status='active') services");
$stats->execute([$categoryId,$categoryId,$categoryId,$categoryId]);
$caseQ=$pdo->prepare("SELECT cs.reference_no,cs.status,cs.date_received,CONCAT(b.first_name,' ',b.last_name) beneficiary_name FROM cases cs JOIN beneficiaries b ON b.id=cs.beneficiary_id WHERE b.category_id=? ORDER BY cs.id DESC LIMIT 5"); $caseQ->execute([$categoryId]);
$assistQ=$pdo->prepare("SELECT ar.reference_no,ar.assistance_type,ar.date_provided,CONCAT(b.first_name,' ',b.last_name) beneficiary_name FROM assistance_records ar JOIN beneficiaries b ON b.id=ar.beneficiary_id WHERE b.category_id=? ORDER BY ar.id DESC LIMIT 5"); $assistQ->execute([$categoryId]);
$title=$category['name']; $data=['category'=>$category,'stats'=>$stats->fetch()?:[],'recent_cases'=>$caseQ->fetchAll(),'recent_assistance'=>$assistQ->fetchAll()];
include $projectRoot.'/app/Views/layout.php'; include $projectRoot.'/app/Views/officer-category-dashboard.php'; include $projectRoot.'/app/Views/end.php'; exit;
