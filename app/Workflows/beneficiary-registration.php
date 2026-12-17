<?php
declare(strict_types=1);

require_once $projectRoot . '/app/Services/EmailService.php';

function store_beneficiary_document(array $file, string $projectRoot, PDO $pdo, int $beneficiaryId, int $userId): void
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return;
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 5 * 1024 * 1024) throw new RuntimeException('Supporting document must be smaller than 5 MB.');
    $allowed = ['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
    if ($finfo) finfo_close($finfo);
    if (!isset($allowed[$mime]) || !is_uploaded_file($file['tmp_name'])) throw new RuntimeException('Only PDF, JPG, and PNG supporting documents are allowed.');
    $directory = $projectRoot . '/storage/documents';
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) throw new RuntimeException('Private document storage is unavailable.');
    $stored = bin2hex(random_bytes(20)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $stored)) throw new RuntimeException('Supporting document could not be stored securely.');
    $pdo->prepare('INSERT INTO documents(beneficiary_id,category,original_name,stored_name,mime_type,file_size,uploaded_by) VALUES(?,?,?,?,?,?,?)')->execute([$beneficiaryId,'Beneficiary registration',basename((string)$file['name']),$stored,$mime,(int)$file['size'],$userId]);
}

if ($route === 'beneficiaries' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!has_role('Administrator')) { http_response_code(403); exit('Not authorized.'); }
    verify_csrf(); $requestId=(int)($_POST['request_id']??0); $decision=$_POST['decision']??''; $remarks=trim((string)($_POST['remarks']??''));
    if (!in_array($decision,['Approved','Rejected','For Revision'],true) || ($decision!=='Approved' && $remarks==='')) { flash('danger','Select a valid decision and provide remarks for non-approved registrations.'); redirect('?route=beneficiaries'); }
    $pdo->beginTransaction(); $s=$pdo->prepare('SELECT r.*,b.reference_no FROM beneficiary_registration_requests r JOIN beneficiaries b ON b.id=r.beneficiary_id WHERE r.id=? FOR UPDATE'); $s->execute([$requestId]); $request=$s->fetch();
    if (!$request || !in_array($request['status'],['Pending Approval','For Revision'],true)) { $pdo->rollBack(); flash('danger','This registration is no longer awaiting review.'); redirect('?route=beneficiaries'); }
    $pdo->prepare('UPDATE beneficiary_registration_requests SET status=?,reviewed_by=?,reviewed_at=NOW(),remarks=? WHERE id=?')->execute([$decision,auth_user()['id'],$remarks?:null,$requestId]);
    if ($decision==='Approved') $pdo->prepare("UPDATE beneficiaries SET status='active' WHERE id=?")->execute([(int)$request['beneficiary_id']]);
    $pdo->prepare('INSERT INTO beneficiary_request_history(request_id,old_status,new_status,changed_by,remarks) VALUES(?,?,?,?,?)')->execute([$requestId,$request['status'],$decision,auth_user()['id'],$remarks?:null]);
    $pdo->prepare('INSERT INTO notifications(user_id,title,message) VALUES(?,?,?)')->execute([(int)$request['submitted_by'],'Beneficiary registration decision','Your beneficiary registration is now '.$decision.'.']);
    audit($pdo,'beneficiary_registration_'.$decision,$request['reference_no'],['remarks'=>$remarks]); $pdo->commit(); flash('success','Beneficiary registration reviewed.'); redirect('?route=beneficiaries');
}

if ($route === 'beneficiary-status') {
    $s=$pdo->prepare("SELECT r.status,r.submitted_at,r.reviewed_at,r.remarks,b.reference_no,CONCAT(b.first_name,' ',b.last_name) beneficiary_name,c.name category_name FROM beneficiary_registration_requests r JOIN beneficiaries b ON b.id=r.beneficiary_id JOIN beneficiary_categories c ON c.id=r.category_id WHERE r.submitted_by=? ORDER BY r.submitted_at DESC"); $s->execute([auth_user()['id']]); $data['beneficiary_status']=$s->fetchAll(); $title='Beneficiary Registration Status'; include $projectRoot.'/app/Views/layout.php'; include $projectRoot.'/app/Views/beneficiary-status.php'; include $projectRoot.'/app/Views/end.php'; exit;
}

if ($route === 'document-view') {
    $documentId = (int)($_GET['id'] ?? 0);
    $s = $pdo->prepare('SELECT d.*,b.category_id FROM documents d LEFT JOIN beneficiaries b ON b.id=d.beneficiary_id WHERE d.id=? LIMIT 1'); $s->execute([$documentId]); $document=$s->fetch();
    if (str_starts_with((string)($document['stored_name']??''),'device_')) {http_response_code(403);exit('Use the restricted device review page.');}
    if (!$document) { http_response_code(404); exit('Document not found.'); }
    if (!has_role('Administrator')) { $auth=$pdo->prepare('SELECT 1 FROM officer_category_assignments WHERE user_id=? AND category_id=? AND unassigned_at IS NULL'); $auth->execute([auth_user()['id'],(int)$document['category_id']]); if (!$auth->fetchColumn()) { http_response_code(403); exit('Not authorized.'); } }
    if (!empty($document['assistance_application_id']) && !has_role('Administrator')) {
        $shelterAccess=$pdo->prepare('SELECT officer_id FROM disaster_shelter_applications WHERE application_id=?');
        $shelterAccess->execute([$document['assistance_application_id']]);
        $assignedShelterOfficer=$shelterAccess->fetchColumn();
        if ($assignedShelterOfficer && (int)$assignedShelterOfficer!==(int)auth_user()['id']) {
            http_response_code(403);
            exit('Not authorized.');
        }
    }
    $privatePath=realpath($projectRoot.'/storage/documents/'.basename($document['stored_name'])); $privateRoot=realpath($projectRoot.'/storage/documents');
    if (!$privatePath || !$privateRoot || !str_starts_with($privatePath,$privateRoot.DIRECTORY_SEPARATOR) || !is_file($privatePath)) { http_response_code(404); exit('Stored document not found.'); }
    header('Content-Type: '.$document['mime_type']); header('Content-Disposition: inline; filename="'.str_replace(['"',"\r","\n"],'_',basename($document['original_name'])).'"'); header('X-Content-Type-Options: nosniff'); readfile($privatePath); exit;
}

if ($route === 'beneficiary-review') {
    if (!has_role('Administrator')) redirect('?route=dashboard');
    $requestId=(int)($_GET['id']??0); $s=$pdo->prepare("SELECT r.id request_id,r.status,r.submitted_at,r.remarks,b.*,c.name category_name,COALESCE(u.full_name,'Beneficiary self-registration') submitted_by FROM beneficiary_registration_requests r JOIN beneficiaries b ON b.id=r.beneficiary_id JOIN beneficiary_categories c ON c.id=r.category_id LEFT JOIN users u ON u.id=r.submitted_by WHERE r.id=? AND r.status='Officer Approved - Pending Admin' LIMIT 1"); $s->execute([$requestId]); $review=$s->fetch();
    if (!$review) { http_response_code(404); exit('Pending beneficiary registration not found.'); }
    $s=$pdo->prepare('SELECT id,original_name,category,mime_type,file_size,created_at FROM documents WHERE beneficiary_id=? ORDER BY id DESC'); $s->execute([(int)$review['id']]); $review['documents']=$s->fetchAll();
    $title='Review Beneficiary Registration'; $data['beneficiary_review']=$review; include $projectRoot.'/app/Views/layout.php'; include $projectRoot.'/app/Views/beneficiary-review.php'; include $projectRoot.'/app/Views/end.php'; exit;
}

if ($route === 'beneficiary-view') {
    $beneficiaryId = (int)($_GET['id'] ?? 0);
    $s = $pdo->prepare("SELECT b.*, c.name category_name, creator.full_name created_by_name FROM beneficiaries b LEFT JOIN beneficiary_categories c ON c.id=b.category_id LEFT JOIN users creator ON creator.id=b.created_by WHERE b.id=? AND b.status='active' LIMIT 1");
    $s->execute([$beneficiaryId]);
    $profile = $s->fetch();
    if (!$profile) { http_response_code(404); exit('Beneficiary profile not found.'); }
    if (!has_role('Administrator')) {
        $auth = $pdo->prepare('SELECT 1 FROM officer_category_assignments WHERE user_id=? AND category_id=? AND unassigned_at IS NULL');
        $auth->execute([auth_user()['id'], (int)$profile['category_id']]);
        if (!$auth->fetchColumn()) { http_response_code(403); exit('Not authorized.'); }
    }
    $s = $pdo->prepare('SELECT reference_no,assistance_type,amount,quantity,date_provided,status,description FROM assistance_records WHERE beneficiary_id=? ORDER BY id DESC'); $s->execute([$beneficiaryId]);
    $assistance = $s->fetchAll();
    $s = $pdo->prepare('SELECT id,original_name,category,mime_type,file_size,created_at FROM documents WHERE beneficiary_id=? ORDER BY id DESC'); $s->execute([$beneficiaryId]);
    $documents = $s->fetchAll();
    $title = 'Beneficiary Profile';
    $data['beneficiary_profile'] = $profile; $data['beneficiary_assistance'] = $assistance; $data['beneficiary_documents'] = $documents;
    include $projectRoot.'/app/Views/layout.php'; include $projectRoot.'/app/Views/beneficiary-view.php'; include $projectRoot.'/app/Views/end.php'; exit;
}

if ($route === 'beneficiary-create') {
    if (has_role('Administrator')) redirect('?route=beneficiary-approvals');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $first = trim((string)($_POST['first_name'] ?? '')); $last = trim((string)($_POST['last_name'] ?? '')); $categoryId = (int)($_POST['category_id'] ?? 0);
        if ($first === '' || $last === '' || $categoryId < 1) { flash('danger','First name, last name, and an assigned MSWD category are required.'); redirect('?route=beneficiary-create'); }
        $assigned = $pdo->prepare('SELECT 1 FROM officer_category_assignments WHERE user_id=? AND category_id=? AND unassigned_at IS NULL'); $assigned->execute([auth_user()['id'],$categoryId]);
        if (!$assigned->fetchColumn()) { flash('danger','You may submit beneficiaries only under categories assigned to your account.'); redirect('?route=beneficiary-create'); }
        try {
            $pdo->beginTransaction();
            $ref = 'BEN-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(3)));
            $pdo->prepare('INSERT INTO beneficiaries(reference_no,first_name,middle_name,last_name,father_name,mother_name,spouse_name,suffix,date_of_birth,place_of_birth,nationality,religion,application_filled_by,assister_name,assister_relationship,assister_contact,assistance_notes,sex,civil_status,contact_no,barangay,purok,address,occupation,employer_business,employment_status,occupation_details,monthly_income,educational_attainment,category_id,registration_date,status,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,? ,"archived",?)')->execute([$ref,$first,$_POST['middle_name']??null,$last,$_POST['father_name']??null,$_POST['mother_name']??null,$_POST['spouse_name']??null,$_POST['suffix']??null,$_POST['date_of_birth']?:null,$_POST['place_of_birth']??null,$_POST['nationality']??null,$_POST['religion']??null,$_POST['application_filled_by']??null,$_POST['assister_name']??null,$_POST['assister_relationship']??null,$_POST['assister_contact']??null,$_POST['assistance_notes']??null,$_POST['sex']??null,$_POST['civil_status']??null,$_POST['contact_no']??null,$_POST['barangay']??null,$_POST['purok']??null,$_POST['address']??null,$_POST['occupation']??null,$_POST['employer_business']??null,$_POST['employment_status']??null,$_POST['occupation_details']??null,($_POST['monthly_income']??'')!==''?((float)$_POST['monthly_income']):null,$_POST['educational_attainment']??null,$categoryId,date('Y-m-d'),auth_user()['id']]);
            $beneficiaryId = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT INTO beneficiary_registration_requests(beneficiary_id,category_id,submitted_by,status,officer_reviewed_by,officer_reviewed_at,officer_remarks) VALUES(?,?,?,'Officer Approved - Pending Admin',?,NOW(),?)")->execute([$beneficiaryId,$categoryId,auth_user()['id'],auth_user()['id'],'Submitted by assigned officer']);
            store_beneficiary_document($_FILES['supporting_document'] ?? [], $projectRoot, $pdo, $beneficiaryId, (int)auth_user()['id']);
            $admins = $pdo->query("SELECT id FROM users WHERE role_id=(SELECT id FROM roles WHERE name='Administrator' LIMIT 1) AND status='active'")->fetchAll(PDO::FETCH_COLUMN);
            $categoryName = (string)$pdo->query('SELECT name FROM beneficiary_categories WHERE id='.(int)$categoryId.' LIMIT 1')->fetchColumn();
            $notice = $pdo->prepare('INSERT INTO notifications(user_id,title,message) VALUES(?,?,?)'); foreach ($admins as $adminId) $notice->execute([(int)$adminId,'Beneficiary approval required',$first.' '.$last.' was reviewed by an officer under '.$categoryName.' and is awaiting final Administrator approval.']);
            $pdo->commit(); audit($pdo,'beneficiary_registration_submitted',$ref); flash('success','Beneficiary registration submitted for Administrator approval.');
        } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('danger',$e instanceof RuntimeException ? $e->getMessage() : 'Beneficiary registration could not be submitted.'); }
        redirect('?route=beneficiaries');
    }
    $categories = $pdo->prepare("SELECT c.id,c.name FROM beneficiary_categories c JOIN officer_category_assignments oa ON oa.category_id=c.id WHERE c.status='active' AND oa.user_id=? AND oa.unassigned_at IS NULL ORDER BY c.name"); $categories->execute([auth_user()['id']]);
    $data['categories'] = $categories->fetchAll(); if (!$data['categories']) { flash('warning','You cannot register a beneficiary until the Administrator assigns a category to your account.'); redirect('?route=select-category'); } $data['barangays']=$pdo->query("SELECT name FROM barangays WHERE status='active' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN); $data['selected_category_id']=(int)($_GET['category_id']??0); $title='Register Beneficiary'; include $projectRoot.'/app/Views/layout.php'; include $projectRoot.'/app/Views/beneficiary-form.php'; include $projectRoot.'/app/Views/end.php'; exit;
}

if ($route === 'beneficiary-approvals') {
    if (!has_role('Administrator')) redirect('?route=dashboard');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf(); $requestId=(int)($_POST['request_id']??0); $decision=$_POST['decision']??''; $remarks=trim((string)($_POST['remarks']??''));
        if (!in_array($decision,['Approved','Rejected','For Revision'],true) || ($decision!=='Approved' && $remarks==='')) { flash('danger','Select a valid decision and provide remarks for non-approved registrations.'); redirect('?route=beneficiary-approvals'); }
        $pdo->beginTransaction(); $s=$pdo->prepare('SELECT r.*,b.reference_no,b.status beneficiary_status FROM beneficiary_registration_requests r JOIN beneficiaries b ON b.id=r.beneficiary_id WHERE r.id=? FOR UPDATE'); $s->execute([$requestId]); $request=$s->fetch();
        if (!$request || $request['status'] !== 'Officer Approved - Pending Admin') { $pdo->rollBack(); flash('danger','This registration is no longer awaiting Administrator review.'); redirect('?route=beneficiary-approvals'); }
        $nextStatus=$decision==='Approved'?'Admin Approved':($decision==='Rejected'?'Admin Rejected':'For Revision');
        $application=$pdo->prepare('SELECT r.*,b.first_name,b.last_name,c.name category_name,ba.email FROM beneficiary_registration_requests r JOIN beneficiaries b ON b.id=r.beneficiary_id JOIN beneficiary_categories c ON c.id=r.category_id LEFT JOIN beneficiary_accounts ba ON ba.id=r.applicant_account_id WHERE r.id=?'); $application->execute([$requestId]); $application=$application->fetch();
        $pdo->prepare('UPDATE beneficiary_registration_requests SET status=?,reviewed_by=?,reviewed_at=NOW(),remarks=?,admin_reviewed_by=?,admin_reviewed_at=NOW(),admin_remarks=? WHERE id=?')->execute([$nextStatus,auth_user()['id'],$remarks?:null,auth_user()['id'],$remarks?:null,$requestId]);
        if ($decision==='Approved') { $pdo->prepare("UPDATE beneficiaries SET status='active' WHERE id=?")->execute([(int)$request['beneficiary_id']]); if($application && $application['applicant_account_id']) $pdo->prepare("UPDATE beneficiary_accounts SET status='active' WHERE id=?")->execute([(int)$application['applicant_account_id']]); }
        $pdo->prepare('INSERT INTO beneficiary_request_history(request_id,old_status,new_status,changed_by,remarks) VALUES(?,?,?,?,?)')->execute([$requestId,$request['status'],$nextStatus,auth_user()['id'],$remarks?:null]);
        if ($application && $application['assigned_officer_id']) $pdo->prepare('INSERT INTO notifications(user_id,title,message) VALUES(?,?,?)')->execute([(int)$application['assigned_officer_id'],'Administrator decision recorded',$application['first_name'].' '.$application['last_name'].' is now '.$nextStatus.'.']);
        audit($pdo,'beneficiary_registration_'.$nextStatus,$request['reference_no'],['remarks'=>$remarks]); $pdo->commit();
        if ($application && $application['email']) { if($decision==='Approved') mswd_notify_beneficiary_admin_approved($application); else mswd_notify_beneficiary_decision($application,'Administrator review',$nextStatus,$remarks); }
        flash('success',$decision==='Approved'?'Beneficiary membership approved. The beneficiary can now sign in.':'Beneficiary registration updated.'); redirect('?route=beneficiary-approvals');
    }
    $data['beneficiary_requests']=$pdo->query("SELECT r.id,r.status,r.submitted_at,r.remarks,b.reference_no,b.id beneficiary_id,CONCAT(b.first_name,' ',b.last_name) beneficiary_name,c.name category_name,COALESCE(u.full_name,'Beneficiary self-registration') submitted_by,(SELECT COUNT(*) FROM documents d WHERE d.beneficiary_id=b.id) document_count,(SELECT MIN(d.id) FROM documents d WHERE d.beneficiary_id=b.id) document_id FROM beneficiary_registration_requests r JOIN beneficiaries b ON b.id=r.beneficiary_id JOIN beneficiary_categories c ON c.id=r.category_id LEFT JOIN users u ON u.id=r.submitted_by WHERE r.status='Officer Approved - Pending Admin' ORDER BY r.submitted_at DESC")->fetchAll();
    $title='Beneficiary Approvals'; include $projectRoot.'/app/Views/layout.php'; include $projectRoot.'/app/Views/beneficiary-approvals.php'; include $projectRoot.'/app/Views/end.php'; exit;
}
