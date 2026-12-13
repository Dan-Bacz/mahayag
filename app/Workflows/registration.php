<?php
declare(strict_types=1);

require_once $projectRoot . '/app/Services/EmailService.php';

if ($route === 'register') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $first = trim((string)($_POST['first_name'] ?? ''));
        $middle = trim((string)($_POST['middle_name'] ?? '')) ?: null;
        $last = trim((string)($_POST['last_name'] ?? ''));
        $suffix = trim((string)($_POST['suffix'] ?? '')) ?: null;
        $employeeId = trim((string)($_POST['employee_id'] ?? ''));
        $position = trim((string)($_POST['position'] ?? ''));
        $department = trim((string)($_POST['department'] ?? ''));
        $contact = trim((string)($_POST['contact_no'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['password_confirmation'] ?? '');
        $errors = [];
        if ($first === '' || $last === '' || $employeeId === '' || $position === '' || $department === '' || $contact === '') $errors[] = 'Complete all required employment details.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
        if (strlen($password) < 10 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) $errors[] = 'Password must be at least 10 characters and include uppercase, lowercase, and a number.';
        if (!hash_equals($password, $confirm)) $errors[] = 'Password confirmation does not match.';
        if (empty($_POST['privacy_ack'])) $errors[] = 'Acknowledge the privacy notice to continue.';
        if ($errors) { $_SESSION['registration_error'] = implode(' ', $errors); redirect('?route=register'); }
        try {
            $pdo->beginTransaction();
            $check = $pdo->prepare('SELECT 1 FROM users WHERE username=? LIMIT 1');
            $check->execute([$email]);
            if ($check->fetchColumn()) throw new RuntimeException('That email address is already registered.');
            $check = $pdo->prepare('SELECT 1 FROM officer_profiles WHERE employee_id=? LIMIT 1');
            $check->execute([$employeeId]);
            if ($check->fetchColumn()) throw new RuntimeException('That employee ID is already registered.');
            $role = $pdo->query("SELECT id FROM roles WHERE name='MSWD Officer' LIMIT 1")->fetchColumn();
            if (!$role) throw new RuntimeException('Officer role is not configured.');
            $fullName = trim(implode(' ', array_filter([$first, $middle, $last, $suffix])));
            $user = $pdo->prepare('INSERT INTO users(staff_id,role_id,username,password_hash,full_name,status) VALUES(NULL,?,?,?,?,?)');
            $user->execute([$role, $email, password_hash($password, PASSWORD_DEFAULT), $fullName, 'suspended']);
            $userId = (int)$pdo->lastInsertId();
            $profile = $pdo->prepare('INSERT INTO officer_profiles(user_id,employee_id,first_name,middle_name,last_name,suffix,position,department,contact_no) VALUES(?,?,?,?,?,?,?,?,?)');
            $profile->execute([$userId,$employeeId,$first,$middle,$last,$suffix,$position,$department,$contact]);
            $approval = $pdo->prepare("INSERT INTO account_approval_requests(user_id,status) VALUES(?, 'Pending Approval')");
            $approval->execute([$userId]);
            $admins = $pdo->query("SELECT id FROM users WHERE role_id=(SELECT id FROM roles WHERE name='Administrator' LIMIT 1) AND status='active'")->fetchAll(PDO::FETCH_COLUMN);
            $notice = $pdo->prepare('INSERT INTO notifications(user_id,title,message) VALUES(?,?,?)');
            foreach ($admins as $adminId) $notice->execute([(int)$adminId, 'New officer registration', $fullName.' ('.$email.') submitted an officer registration and is awaiting review.']);
            $pdo->commit();
            mswd_notify_admin_of_registration(['full_name'=>$fullName,'email'=>$email,'registration_date'=>date('Y-m-d H:i:s')]);
            $_SESSION['registration_success'] = 'Your registration has been submitted successfully. Please wait for the MSWD Administrator to verify and approve your account before signing in.';
            redirect('?route=register');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['registration_error'] = $e instanceof RuntimeException ? $e->getMessage() : 'Registration could not be submitted. Please try again.';
            redirect('?route=register');
        }
    }
    $title = 'Officer registration';
    include $projectRoot.'/app/Views/layout.php';
    include $projectRoot.'/app/Views/register.php';
    include $projectRoot.'/app/Views/end.php';
    exit;
}

if ($route === 'officer-requests') {
    if (!has_role('Administrator')) redirect('?route=dashboard');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $userId = (int)($_POST['user_id'] ?? 0);
        $decision = $_POST['decision'] ?? '';
        $reason = trim((string)($_POST['reason'] ?? ''));
        if (!in_array($decision, ['Approved','Rejected','Suspended','Deactivated'], true) || ($decision === 'Rejected' && $reason === '')) { flash('danger','A valid decision and rejection reason are required.'); redirect('?route=officer-requests'); }
        $pdo->beginTransaction();
        $officerLookup = $pdo->prepare('SELECT u.username,u.full_name,a.status FROM users u JOIN account_approval_requests a ON a.user_id=u.id WHERE u.id=? LIMIT 1');
        $officerLookup->execute([$userId]);
        $officer = $officerLookup->fetch();
        if (!$officer) { $pdo->rollBack(); flash('danger','Officer registration request was not found.'); redirect('?route=officer-requests'); }
        $wasApproved = ($officer['status'] ?? '') === 'Approved';
        $s = $pdo->prepare('UPDATE account_approval_requests SET status=?,reviewed_by=?,reviewed_at=NOW(),decision_reason=? WHERE user_id=?');
        $s->execute([$decision,auth_user()['id'],$reason ?: null,$userId]);
        $userStatus = $decision === 'Approved' ? 'active' : 'suspended';
        $pdo->prepare('UPDATE users SET status=? WHERE id=?')->execute([$userStatus,$userId]);
        $pdo->prepare('INSERT INTO notifications(user_id,title,message) VALUES(?,?,?)')->execute([$userId,'Registration decision','Your officer registration status is now '.$decision.'.']);
        audit($pdo,'officer_registration_'.$decision,(string)$userId,['reason'=>$reason]);
        $pdo->commit();
        if ($decision === 'Approved' && !$wasApproved) mswd_notify_officer_approved(['email'=>$officer['username'],'full_name'=>$officer['full_name']]);
        flash('success','Registration request updated.');
        redirect('?route=officer-requests');
    }
    $data['officer_requests'] = $pdo->query("SELECT u.id,u.username,u.full_name,u.status,p.employee_id,p.position,p.department,p.contact_no,a.status approval_status,a.submitted_at,a.decision_reason FROM account_approval_requests a JOIN users u ON u.id=a.user_id JOIN officer_profiles p ON p.user_id=u.id ORDER BY a.submitted_at DESC")->fetchAll();
    $title = 'Officer Registration Requests';
    include $projectRoot.'/app/Views/layout.php';
    include $projectRoot.'/app/Views/officer-requests.php';
    include $projectRoot.'/app/Views/end.php';
    exit;
}
