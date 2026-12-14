<?php
declare(strict_types=1);

if (($selectedService['name'] ?? '') !== 'Counseling' || ($profile['category_name'] ?? '') !== 'CICL/CAR') {
    return;
}

$draft = $_SESSION['cicl_car_counseling_draft'] ?? [];
$types = ['Individual Counseling','Family Counseling','Parent-Child Counseling','Behavioral Support Counseling','Emotional Support Counseling','Peer Relationship Counseling','Conflict Resolution Counseling','Anger and Emotional Regulation Support','Self-Confidence and Personal Development','Decision-Making Support','Educational and School Adjustment Counseling','Social Adjustment Counseling','Stress Management Support','Psychosocial Counseling','Diversion Program Counseling (When Applicable)','Rehabilitation Support Counseling','Community Reintegration Counseling','Aftercare Counseling','Grief and Loss Counseling','Substance Use Support Referral','Unsure / Need Officer Assessment','Others'];
$reasons = ['Family Conflict','Difficulty Communicating with Parents','Lack of Family Support','Difficulty Managing Emotions','Stress or Emotional Distress','Difficulty Managing Anger','Low Self-Confidence','Peer Pressure','Friendship or Relationship Difficulties','Bullying or Harassment','School Attendance Difficulties','Academic Difficulties','Difficulty Adjusting to School','Difficulty Adjusting to the Community','Difficulty Making Decisions','Need for Personal Guidance','Loss of a Family Member','Existing Intervention Program Requirement','Rehabilitation Support','Reintegration Support','Referral from School','Referral from Barangay','Referral from Social Welfare Officer','Referral from Authorized Agency','Prefer to Discuss Privately','Others'];

function cicl_car_counseling_reference(PDO $pdo): string {
    do {
        $ref = 'CICLCAR-COU-' . date('Y') . '-' . str_pad((string)random_int(1, 99999), 5, '0', STR_PAD_LEFT);
        $q = $pdo->prepare('SELECT 1 FROM assistance_applications WHERE reference_no=?');
        $q->execute([$ref]);
    } while ($q->fetchColumn());
    return $ref;
}

function cicl_car_counseling_uploads(array $files, string $root, PDO $pdo, int $beneficiaryId, int $applicationId): void {
    if (empty($files['name']) || !is_array($files['name'])) return;
    $dir = $root . '/storage/documents';
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) throw new RuntimeException('Private document storage is unavailable.');
    $allowed = ['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'];
    foreach ($files['name'] as $key => $name) {
        $error = (int)($files['error'][$key] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) continue;
        if ($error !== UPLOAD_ERR_OK || (int)($files['size'][$key] ?? 0) > 5 * 1024 * 1024) throw new RuntimeException('Each document must be smaller than 5 MB.');
        $tmp = (string)($files['tmp_name'][$key] ?? '');
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $fi ? finfo_file($fi, $tmp) : '';
        if ($fi) finfo_close($fi);
        if (!isset($allowed[$mime]) || !is_uploaded_file($tmp)) throw new RuntimeException('Only PDF, JPG, and PNG documents are allowed.');
        $stored = 'cicl_car_counseling_' . bin2hex(random_bytes(20)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($tmp, $dir . '/' . $stored)) throw new RuntimeException('Document storage failed.');
        $pdo->prepare('INSERT INTO documents(beneficiary_id,assistance_application_id,category,original_name,stored_name,mime_type,file_size,uploaded_by) VALUES(?,?,?,?,?,?,?,?)')->execute([$beneficiaryId,$applicationId,'CICL/CAR Counseling Document',basename((string)$name),$stored,$mime,(int)$files['size'][$key],null]);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $posted = $_POST;
    $selectedTypes = array_values(array_filter(array_map('trim', (array)($_POST['counseling_types'] ?? []))));
    $selectedReasons = array_values(array_filter(array_map('trim', (array)($_POST['reasons'] ?? []))));
    $urgent = in_array((string)($_POST['immediate_concern'] ?? ''), ['Yes','Unsure','Prefer to Discuss Privately'], true);
    if (isset($_POST['save_draft'])) {
        $_SESSION['cicl_car_counseling_draft'] = array_merge($draft, $posted, ['counseling_types'=>$selectedTypes,'reasons'=>$selectedReasons]);
        flash('success', 'CICL/CAR Counseling draft saved in this browser session.');
        redirect('?route=beneficiary-assistance&service_id=' . (int)$selectedService['id']);
    }
    $errors = [];
    if (!$urgent) {
        foreach (['request_type','child_name','reason_description'] as $field) if (trim((string)($_POST[$field] ?? '')) === '') $errors[] = $field;
        if (!$selectedTypes) $errors[] = 'at least one counseling type';
        if (!$selectedReasons) $errors[] = 'at least one reason';
        if (($_POST['consent_accuracy'] ?? '') !== '1' || ($_POST['consent_privacy'] ?? '') !== '1' || ($_POST['consent_assessment'] ?? '') !== '1') $errors[] = 'all acknowledgments';
    } else {
        if (!$selectedTypes) $selectedTypes = ['Unsure / Need Officer Assessment'];
        if (!$selectedReasons) $selectedReasons = ['Prefer to Discuss Privately'];
    }
    if ($errors) {
        $_SESSION['cicl_car_counseling_draft'] = array_merge($draft, $posted, ['counseling_types'=>$selectedTypes,'reasons'=>$selectedReasons]);
        flash('danger', 'Please complete: ' . implode(', ', $errors) . '.');
        redirect('?route=beneficiary-assistance&service_id=' . (int)$selectedService['id']);
    }
    $officer = $pdo->prepare("SELECT oa.user_id FROM officer_category_assignments oa JOIN users u ON u.id=oa.user_id WHERE oa.category_id=? AND oa.unassigned_at IS NULL AND u.status='active' ORDER BY oa.is_primary DESC,oa.assigned_at ASC LIMIT 1");
    $officer->execute([(int)$profile['category_id']]);
    $officerId = (int)$officer->fetchColumn();
    $status = $urgent ? 'Urgent Professional Review' : 'Pending Officer Review';
    try {
        $pdo->beginTransaction();
        $reference = cicl_car_counseling_reference($pdo);
        $pdo->prepare('INSERT INTO assistance_applications(reference_no,beneficiary_id,beneficiary_account_id,category_id,service_type_id,crisis_type,purpose,needs_assessment,priority,consent_given,status,submitted_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,NOW())')->execute([$reference,$profile['id'],$account['id'],$profile['category_id'],$selectedService['id'],'CICL/CAR Counseling',$_POST['reason_description'] ?? null,$_POST['expected_support'] ?? null,$urgent ? 'urgent' : 'normal',1,$status]);
        $applicationId = (int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO cicl_car_counseling(application_id,request_type,applicant_name,applicant_relationship,applicant_contact,applicant_email,applicant_barangay,safe_contact_method,safe_to_contact,child_name,child_preferred_name,child_date_of_birth,child_sex,child_barangay,child_municipality,child_province,educational_status,school_name,living_arrangement,guardian_name,guardian_relationship,guardian_contact,guardian_safe_to_contact,counseling_types,reasons,reason_description,expected_support,additional_information,immediate_concern,preferred_method,preferred_date,preferred_time,preferred_language,urgent,confidential_priority) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute([
            $applicationId,$_POST['request_type'] ?? 'Request Initial Counseling',$_POST['applicant_name'] ?? trim(($profile['first_name'] ?? '') . ' ' . ($profile['last_name'] ?? '')),$_POST['applicant_relationship'] ?? null,$_POST['applicant_contact'] ?? ($profile['contact_no'] ?? null),$_POST['applicant_email'] ?? ($account['email'] ?? null),$_POST['applicant_barangay'] ?? ($profile['barangay'] ?? null),$_POST['safe_contact_method'] ?? null,$_POST['safe_to_contact'] ?? null,$_POST['child_name'] ?? null,$_POST['child_preferred_name'] ?? null,($_POST['child_date_of_birth'] ?? '') ?: null,$_POST['child_sex'] ?? null,$_POST['child_barangay'] ?? ($profile['barangay'] ?? null),$_POST['child_municipality'] ?? 'Mahayag',$_POST['child_province'] ?? 'Zamboanga del Sur',$_POST['educational_status'] ?? null,$_POST['school_name'] ?? null,$_POST['living_arrangement'] ?? null,$_POST['guardian_name'] ?? null,$_POST['guardian_relationship'] ?? null,$_POST['guardian_contact'] ?? null,$_POST['guardian_safe_to_contact'] ?? null,json_encode($selectedTypes, JSON_UNESCAPED_UNICODE),json_encode($selectedReasons, JSON_UNESCAPED_UNICODE),$_POST['reason_description'] ?? null,$_POST['expected_support'] ?? null,$_POST['additional_information'] ?? null,$_POST['immediate_concern'] ?? null,$_POST['preferred_method'] ?? null,($_POST['preferred_date'] ?? '') ?: null,($_POST['preferred_time'] ?? '') ?: null,$_POST['preferred_language'] ?? null,$urgent ? 1 : 0,$urgent ? 1 : 0
        ]);
        cicl_car_counseling_uploads($_FILES['proofs'] ?? [], $projectRoot, $pdo, (int)$profile['id'], $applicationId);
        $pdo->prepare('INSERT INTO assistance_application_history(application_id,old_status,new_status,changed_by,remarks) VALUES(?,?,?,?,?)')->execute([$applicationId,null,$status,null,$urgent ? 'Urgent counseling review requested.' : 'CICL/CAR Counseling request submitted.']);
        if ($officerId) $pdo->prepare('INSERT INTO notifications(user_id,title,message) VALUES(?,?,?)')->execute([$officerId,'New CICL/CAR Counseling request','A confidential Counseling request requires authorized review.']);
        $pdo->commit();
        unset($_SESSION['cicl_car_counseling_draft']);
        flash('success', 'Your CICL/CAR Counseling request was submitted. Reference: ' . $reference);
        redirect('?route=beneficiary-portal');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $_SESSION['cicl_car_counseling_draft'] = array_merge($draft, $posted, ['counseling_types'=>$selectedTypes,'reasons'=>$selectedReasons]);
        flash('danger', $e instanceof RuntimeException ? $e->getMessage() : 'Counseling request could not be submitted.');
        redirect('?route=beneficiary-assistance&service_id=' . (int)$selectedService['id']);
    }
}

$data['cicl_counseling_types'] = $types;
$data['cicl_counseling_reasons'] = $reasons;
$data['cicl_counseling_draft'] = $draft;
$data['cicl_counseling_requirements'] = $requirements;
$title = 'CICL/CAR Counseling';
include $projectRoot . '/app/Views/beneficiary-account-layout.php';
include $projectRoot . '/app/Views/cicl-car-counseling.php';
exit;
