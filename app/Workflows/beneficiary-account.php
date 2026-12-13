<?php
declare(strict_types=1);

function beneficiary_account(): ?array { return $_SESSION['beneficiary_account'] ?? null; }
function require_beneficiary_account(): void { if (!beneficiary_account()) redirect('?route=beneficiary-login'); }

if ($route === 'beneficiary-account-logout') { unset($_SESSION['beneficiary_account']); redirect('?route=beneficiary-login'); }

if ($route === 'beneficiary-register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || $password !== (string)($_POST['password_confirmation'] ?? '')) {
        flash('danger', 'Use a valid email and a matching password with at least 8 characters.'); redirect('?route=beneficiary-register');
    }
    $exists = $pdo->prepare('SELECT id FROM beneficiary_accounts WHERE email=?'); $exists->execute([$email]);
    if ($exists->fetchColumn()) { flash('danger', 'That email is already registered. Please sign in.'); redirect('?route=beneficiary-login'); }
    try {
        $pdo->prepare('INSERT INTO beneficiary_accounts(email,password_hash) VALUES(?,?)')->execute([$email,password_hash($password,PASSWORD_DEFAULT)]);
        $_SESSION['beneficiary_account'] = ['id'=>(int)$pdo->lastInsertId(),'email'=>$email];
        redirect('?route=beneficiary-apply');
    } catch (Throwable $e) { flash('danger','Account could not be created.'); redirect('?route=beneficiary-register'); }
}

if ($route === 'beneficiary-login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf(); $email=strtolower(trim((string)($_POST['email']??''))); $s=$pdo->prepare('SELECT * FROM beneficiary_accounts WHERE email=? AND status="active" LIMIT 1'); $s->execute([$email]); $account=$s->fetch();
    if (!$account || !password_verify((string)($_POST['password']??''),$account['password_hash'])) { flash('danger','Invalid beneficiary account credentials.'); redirect('?route=beneficiary-login'); }
    session_regenerate_id(true); $_SESSION['beneficiary_account']=['id'=>(int)$account['id'],'email'=>$account['email'],'beneficiary_id'=>(int)($account['beneficiary_id']??0)]; redirect('?route=beneficiary-portal');
}

if (in_array($route,['beneficiary-apply','beneficiary-portal'],true)) {
    require_beneficiary_account(); $account=beneficiary_account();
    if ($route==='beneficiary-apply' && $_SERVER['REQUEST_METHOD']==='POST') {
        verify_csrf(); $category=(int)($_POST['category_id']??0); $first=trim((string)($_POST['first_name']??'')); $last=trim((string)($_POST['last_name']??''));
        if (!$first || !$last || !$category) { flash('danger','First name, last name, and category are required.'); redirect('?route=beneficiary-apply'); }
        $officer=$pdo->prepare("SELECT oa.user_id FROM officer_category_assignments oa JOIN users u ON u.id=oa.user_id WHERE oa.category_id=? AND oa.unassigned_at IS NULL AND u.status='active' ORDER BY oa.is_primary DESC,oa.assigned_at ASC LIMIT 1"); $officer->execute([$category]); $officerId=(int)$officer->fetchColumn();
        if (!$officerId) { flash('danger','This category is not currently assigned to an officer. Please choose another category.'); redirect('?route=beneficiary-apply'); }
        try {
            $pdo->beginTransaction(); $ref='BEN-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(3)));
            $pdo->prepare('INSERT INTO beneficiaries(reference_no,first_name,middle_name,last_name,suffix,date_of_birth,sex,civil_status,contact_no,barangay,purok,address,occupation,educational_attainment,category_id,registration_date,status,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,? ,"archived",NULL)')->execute([$ref,$first,$_POST['middle_name']??null,$last,$_POST['suffix']??null,$_POST['date_of_birth']?:null,$_POST['sex']??null,$_POST['civil_status']??null,$_POST['contact_no']??null,$_POST['barangay']??null,$_POST['purok']??null,$_POST['address']??null,$_POST['occupation']??null,$_POST['educational_attainment']??null,$category,date('Y-m-d')]);
            $beneficiaryId=(int)$pdo->lastInsertId(); $pdo->prepare('UPDATE beneficiary_accounts SET beneficiary_id=? WHERE id=?')->execute([$beneficiaryId,$account['id']]);
            $pdo->prepare("INSERT INTO beneficiary_registration_requests(beneficiary_id,category_id,submitted_by,applicant_account_id,assigned_officer_id,status) VALUES(?,?,NULL,?,?, 'Pending Approval')")->execute([$beneficiaryId,$category,$account['id'],$officerId]);
            store_beneficiary_document($_FILES['supporting_document']??[],$projectRoot,$pdo,$beneficiaryId,(int)$officerId);
            $pdo->prepare('INSERT INTO notifications(user_id,title,message) VALUES(?,?,?)')->execute([$officerId,'New beneficiary membership application',$first.' '.$last.' submitted a membership application for your assigned category.']); $pdo->commit();
            $_SESSION['beneficiary_account']['beneficiary_id']=$beneficiaryId; flash('success','Application submitted. Your assigned MSWD officer will review your details and documents.'); redirect('?route=beneficiary-portal');
        } catch (Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); flash('danger',$e instanceof RuntimeException?$e->getMessage():'Application could not be submitted.'); redirect('?route=beneficiary-apply'); }
    }
    $title=$route==='beneficiary-apply'?'Apply for Membership':'Beneficiary Portal'; $data['beneficiary_account']=$account;
    if ($route==='beneficiary-apply') { $data['categories']=$pdo->query("SELECT id,name FROM beneficiary_categories WHERE status='active' ORDER BY name")->fetchAll(); include $projectRoot.'/app/Views/beneficiary-account-layout.php'; include $projectRoot.'/app/Views/beneficiary-apply.php'; }
    else { $s=$pdo->prepare("SELECT r.status,r.submitted_at,r.reviewed_at,r.remarks,b.reference_no,CONCAT(b.first_name,' ',b.last_name) beneficiary_name,c.name category_name FROM beneficiary_registration_requests r JOIN beneficiaries b ON b.id=r.beneficiary_id JOIN beneficiary_categories c ON c.id=r.category_id WHERE r.applicant_account_id=? ORDER BY r.id DESC"); $s->execute([$account['id']]); $data['applications']=$s->fetchAll(); include $projectRoot.'/app/Views/beneficiary-account-layout.php'; include $projectRoot.'/app/Views/beneficiary-portal.php'; }
    exit;
}

if (in_array($route,['beneficiary-applications','beneficiary-application-review'],true)) {
    if (!auth_user() || !in_array($route,['beneficiary-applications','beneficiary-application-review'],true)) redirect('?route=login');
    if ($route==='beneficiary-application-review') { $id=(int)($_GET['id']??0); $s=$pdo->prepare("SELECT r.*,b.*,c.name category_name,u.full_name officer_name FROM beneficiary_registration_requests r JOIN beneficiaries b ON b.id=r.beneficiary_id JOIN beneficiary_categories c ON c.id=r.category_id LEFT JOIN users u ON u.id=r.assigned_officer_id WHERE r.id=? AND r.assigned_officer_id=? LIMIT 1"); $s->execute([$id,auth_user()['id']]); $review=$s->fetch(); if(!$review){http_response_code(404);exit('Application not found.');} $d=$pdo->prepare('SELECT id,original_name,category,mime_type,file_size,created_at FROM documents WHERE beneficiary_id=? ORDER BY id DESC');$d->execute([(int)$review['beneficiary_id']]);$review['documents']=$d->fetchAll();$title='Review Membership Application';$data['beneficiary_review']=$review;include $projectRoot.'/app/Views/layout.php';include $projectRoot.'/app/Views/beneficiary-officer-review.php';include $projectRoot.'/app/Views/end.php';exit; }
    if ($_SERVER['REQUEST_METHOD']==='POST') { verify_csrf(); $id=(int)$_POST['request_id'];$decision=$_POST['decision']??'';$remarks=trim((string)($_POST['remarks']??''));if(!in_array($decision,['Approved','Rejected','For Revision'],true)||($decision!=='Approved'&&!$remarks)){flash('danger','Remarks are required for revision or rejection.');redirect('?route=beneficiary-applications');}$s=$pdo->prepare('SELECT r.*,b.reference_no FROM beneficiary_registration_requests r JOIN beneficiaries b ON b.id=r.beneficiary_id WHERE r.id=? AND r.assigned_officer_id=? AND r.status IN ("Pending Approval","For Revision")');$s->execute([$id,auth_user()['id']]);$r=$s->fetch();if(!$r){flash('danger','Application is no longer pending.');redirect('?route=beneficiary-applications');}$pdo->beginTransaction();$pdo->prepare('UPDATE beneficiary_registration_requests SET status=?,reviewed_by=?,reviewed_at=NOW(),remarks=? WHERE id=?')->execute([$decision,auth_user()['id'],$remarks?:null,$id]);if($decision==='Approved')$pdo->prepare("UPDATE beneficiaries SET status='active',created_by=? WHERE id=?")->execute([auth_user()['id'],$r['beneficiary_id']]);$pdo->prepare('INSERT INTO beneficiary_request_history(request_id,old_status,new_status,changed_by,remarks) VALUES(?,?,?,?,?)')->execute([$id,$r['status'],$decision,auth_user()['id'],$remarks?:null]);$pdo->commit();flash('success','Membership application reviewed.');redirect('?route=beneficiary-applications'); }
    $s=$pdo->prepare("SELECT r.id,r.status,r.submitted_at,b.reference_no,CONCAT(b.first_name,' ',b.last_name) beneficiary_name,c.name category_name,(SELECT COUNT(*) FROM documents d WHERE d.beneficiary_id=b.id) document_count FROM beneficiary_registration_requests r JOIN beneficiaries b ON b.id=r.beneficiary_id JOIN beneficiary_categories c ON c.id=r.category_id WHERE r.assigned_officer_id=? AND r.status IN ('Pending Approval','For Revision') ORDER BY r.submitted_at DESC");$s->execute([auth_user()['id']]);$data['beneficiary_requests']=$s->fetchAll();$title='Membership Applications';include $projectRoot.'/app/Views/layout.php';include $projectRoot.'/app/Views/beneficiary-officer-applications.php';include $projectRoot.'/app/Views/end.php';exit;
}
