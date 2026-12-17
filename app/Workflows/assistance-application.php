<?php
declare(strict_types=1);
require_once $projectRoot . '/app/Services/EmailService.php';
if (!auth_user()) redirect('?route=login');
if($route==='assistance-applications' && isset($_GET['devices'])){
    $portal=false;
    require __DIR__.'/devices.php';
}
if($_SERVER['REQUEST_METHOD']==='POST' && in_array($route,['assistance-applications','assistance-approvals'],true)){
    $guard=$pdo->prepare("SELECT 1 FROM assistance_applications a JOIN category_service_types s ON s.id=a.service_type_id JOIN beneficiary_categories c ON c.id=s.category_id WHERE a.id=? AND s.name='Assistive Devices' AND c.name='Senior Citizens'");
    $guard->execute([(int)($_POST['application_id']??0)]);
    if($guard->fetchColumn()){http_response_code(403);exit('Use the device review workflow.');}
}
if($route==='assistance-applications' && isset($_GET['walkin'])){
    $portal=false;
    require __DIR__.'/shelter.php';
    exit;
}

function assistance_application_notice(PDO $pdo, int $userId, string $title, string $message): void { if ($userId > 0) $pdo->prepare('INSERT INTO notifications(user_id,title,message) VALUES(?,?,?)')->execute([$userId,$title,$message]); }
function assistance_requirements(PDO $pdo, int $serviceId): array { $s=$pdo->prepare("SELECT id,name,is_required FROM category_service_requirements WHERE service_type_id=? AND status='active' ORDER BY is_required DESC,name");$s->execute([$serviceId]);return $s->fetchAll(); }
function assistance_missing_proofs(array $application, array $requirements, array $uploaded): array {
    $missing=[];foreach($requirements as $req)if((int)$req['is_required']&&!in_array($req['name'],$uploaded,true))$missing[]=$req['name'];
    if(($application['service_name']??'')==='Medical Assistance'){$groups=['Hospital bill or confinement'=>['Temporary/final hospital bill or signed statement of account','Certificate of balance or promissory note, if discharged with balance'],'Medicines'=>['Prescription or treatment protocol','Pharmacy price quotation, when applicable'],'Laboratory or diagnostic tests'=>['Laboratory request or doctor\'s order','Official laboratory price quotation'],'Implant or assistive device'=>['Prescription for implant or assistive device','Supplier price quotation'],'Dialysis, chemotherapy, therapy, or other special treatment'=>['Treatment protocol, prescription, or doctor\'s order','Quotation or PhilHealth certification that coverage was used','Psychiatrist or psychologist certification, when applicable']];$conditional=$groups[(string)($application['medical_need_type']??'')]??[];$has=false;foreach($conditional as $name)if(in_array($name,$uploaded,true))$has=true;if($conditional&&!$has)$missing[]='At least one proof for the selected medical need';if((float)($application['requested_amount']??0)>=10000&&!in_array('Social Case Study Report or Case Summary for requests of ₱10,000 or more',$uploaded,true))$missing[]='Social Case Study Report or Case Summary for requests of ₱10,000 or more';}
    return $missing;
}
function aics_medical_change_status(PDO $pdo,array $application,string $next,?int $userId,?string $remarks=null): void
{
    $pdo->prepare('UPDATE assistance_applications SET status=?,reviewed_by=?,reviewed_at=NOW(),approval_reason=? WHERE id=?')->execute([$next,$userId,$remarks?:null,(int)$application['id']]);
    $pdo->prepare('INSERT INTO assistance_application_history(application_id,old_status,new_status,changed_by,remarks) VALUES(?,?,?,?,?)')->execute([(int)$application['id'],$application['status'],$next,$userId,$remarks?:null]);
    $pdo->prepare('INSERT INTO aics_medical_status_history(application_id,old_status,new_status,changed_by,remarks) VALUES(?,?,?,?,?)')->execute([(int)$application['id'],$application['status'],$next,$userId,$remarks?:null]);
}
function aics_medical_authorized(PDO $pdo,array $application): bool
{
    if(has_role('Administrator'))return true;$q=$pdo->prepare("SELECT 1 FROM officer_category_assignments WHERE user_id=? AND category_id=? AND unassigned_at IS NULL");$q->execute([auth_user()['id'],(int)$application['category_id']]);return (bool)$q->fetchColumn();
}
function aics_medical_status_allowed(string $current,string $next,bool $isAdmin): bool
{
    $transitions=[
        'Pending Review'=>['Under Review'],
        'Under Review'=>['Additional Requirements Needed','For Assessment','For Approval'],
        'Additional Requirements Needed'=>['Under Review'],
        'For Assessment'=>['For Approval','Returned for Reassessment'],
        'For Approval'=>['Approved','Disapproved','Returned for Reassessment'],
        'Returned for Reassessment'=>['Under Review','For Assessment','For Approval'],
        'Approved'=>['For Release'],
        'For Release'=>['Released'],
    ];
    if(!$isAdmin&&in_array($next,['Under Review','Additional Requirements Needed','For Assessment','For Approval'],true))return in_array($next,$transitions[$current]??[],true);
    if($isAdmin&&in_array($next,['Approved','Disapproved','Returned for Reassessment','For Release'],true))return in_array($next,$transitions[$current]??[],true);
    return false;
}
function assistance_application_record(PDO $pdo, int $id): ?array { $s=$pdo->prepare("SELECT a.*,b.first_name,b.last_name,b.reference_no beneficiary_reference,c.name category_name,st.name service_name,st.service_kind,ba.email FROM assistance_applications a JOIN beneficiaries b ON b.id=a.beneficiary_id JOIN beneficiary_categories c ON c.id=a.category_id LEFT JOIN category_service_types st ON st.id=a.service_type_id LEFT JOIN beneficiary_accounts ba ON ba.id=a.beneficiary_account_id WHERE a.id=? LIMIT 1");$s->execute([$id]);return $s->fetch()?:null; }
function store_assistance_proofs(array $files, string $projectRoot, PDO $pdo, int $beneficiaryId, int $applicationId): void {
    if(empty($files['name'])||!is_array($files['name']))return;$directory=$projectRoot.'/storage/documents';if(!is_dir($directory)&&!mkdir($directory,0700,true)&&!is_dir($directory))throw new RuntimeException('Private document storage is unavailable.');$allowed=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'];
    foreach($files['name'] as $requirementId=>$name){$error=(int)($files['error'][$requirementId]??UPLOAD_ERR_NO_FILE);if($error===UPLOAD_ERR_NO_FILE)continue;if($error!==UPLOAD_ERR_OK||(int)($files['size'][$requirementId]??0)>5*1024*1024)throw new RuntimeException('Each proof document must be smaller than 5 MB.');$tmp=(string)($files['tmp_name'][$requirementId]??'');$finfo=finfo_open(FILEINFO_MIME_TYPE);$mime=$finfo?finfo_file($finfo,$tmp):'';if($finfo)finfo_close($finfo);if(!isset($allowed[$mime])||!is_uploaded_file($tmp))throw new RuntimeException('Only PDF, JPG, and PNG proof documents are allowed.');$stored='assistance_'.bin2hex(random_bytes(20)).'.'.$allowed[$mime];if(!move_uploaded_file($tmp,$directory.'/'.$stored))throw new RuntimeException('A proof document could not be stored securely.');$req=$pdo->prepare('SELECT name FROM category_service_requirements WHERE id=? LIMIT 1');$req->execute([(int)$requirementId]);$category=(string)($req->fetchColumn()?:'Additional assistance proof');$pdo->prepare('INSERT INTO documents(beneficiary_id,assistance_application_id,category,original_name,stored_name,mime_type,file_size,uploaded_by) VALUES(?,?,?,?,?,?,?,?)')->execute([$beneficiaryId,$applicationId,$category,basename((string)$name),$stored,$mime,(int)$files['size'][$requirementId],null]);}
}

if ($route === 'assistance-application-review' && isset($_GET['id'])) {
    $cnspApplication=assistance_application_record($pdo,(int)$_GET['id']);
    if (($cnspApplication['service_name']??'')==='Assistive Devices' && $cnspApplication['category_name']==='Senior Citizens'){
        $portal=false;
        require __DIR__.'/devices.php';
    }
    if (($cnspApplication['service_name']??'')==='Shelter Assistance' && $cnspApplication['category_name']==='Disaster-Affected Families/Individuals') {
        $portal=false;
        require __DIR__.'/shelter.php';
        exit;
    }
    if($cnspApplication&&$cnspApplication['service_name']==='Counseling' && $cnspApplication['category_name']!=='CICL/CAR'){require $projectRoot.'/app/Workflows/cnsp-counseling-review.php';exit;}
    if($cnspApplication&&$cnspApplication['service_name']==='Educational Support'){require $projectRoot.'/app/Workflows/cnsp-educational-support-review.php';exit;}
    if($cnspApplication&&$cnspApplication['service_name']==='Family Intervention'){require $projectRoot.'/app/Workflows/cnsp-family-intervention-review.php';exit;}
    if($cnspApplication&&$cnspApplication['service_name']==='Medical Referral'){require $projectRoot.'/app/Workflows/cnsp-medical-referral-review.php';exit;}
    if($cnspApplication&&$cnspApplication['service_name']==='Protective Services'){require $projectRoot.'/app/Workflows/cnsp-protective-services-review.php';exit;}
    if($cnspApplication&&$cnspApplication['service_name']==='Temporary Shelter'){require $projectRoot.'/app/Workflows/cnsp-temporary-shelter-review.php';exit;}
    if($cnspApplication&&$cnspApplication['service_name']==='Case Monitoring'){require $projectRoot.'/app/Workflows/cicl-car-case-monitoring-review.php';exit;}
    if($cnspApplication&&$cnspApplication['service_name']==='Counseling' && $cnspApplication['category_name']==='CICL/CAR'){require $projectRoot.'/app/Workflows/cicl-car-counseling-review.php';exit;}
    if($cnspApplication&&$cnspApplication['service_name']==='Educational Reintegration' && $cnspApplication['category_name']==='CICL/CAR'){require $projectRoot.'/app/Workflows/cicl-car-educational-reintegration-review.php';exit;}
    if($cnspApplication&&$cnspApplication['service_name']==='Family Intervention' && $cnspApplication['category_name']==='CICL/CAR'){require $projectRoot.'/app/Workflows/cicl-car-family-intervention-review.php';exit;}
    if($cnspApplication&&$cnspApplication['service_name']==='Legal Referral' && $cnspApplication['category_name']==='CICL/CAR'){require $projectRoot.'/app/Workflows/cicl-car-legal-referral-review.php';exit;}
    if($cnspApplication&&$cnspApplication['service_name']==='Psychological Support' && $cnspApplication['category_name']==='CICL/CAR'){require $projectRoot.'/app/Workflows/cicl-car-psychological-support-review.php';exit;}
    if($cnspApplication&&$cnspApplication['service_name']==='Psychosocial Support' && $cnspApplication['category_name']==='CICL/CAR'){require $projectRoot.'/app/Workflows/cicl-car-psychosocial-support-review.php';exit;}
    if($cnspApplication&&$cnspApplication['service_name']==='Clothing and Hygiene Kit' && $cnspApplication['category_name']==='Disaster-Affected Families/Individuals'){require $projectRoot.'/app/Workflows/disaster-clothing-hygiene-review.php';exit;}
}

if ($route === 'assistance-application-review' && isset($_GET['id'])) {
    $medicalApplication=assistance_application_record($pdo,(int)$_GET['id']);
    if($medicalApplication&&$medicalApplication['service_name']==='Medical Assistance'){
        if(!aics_medical_authorized($pdo,$medicalApplication)){http_response_code(403);exit('You are not authorized to review this medical application.');}
        if($_SERVER['REQUEST_METHOD']==='POST'){
            verify_csrf();$action=$_POST['medical_action']??'';$remarks=trim((string)($_POST['remarks']??''));$isAdmin=has_role('Administrator');
            if($action==='verify_document'){$docId=(int)($_POST['document_id']??0);$verification=$_POST['verification_status']??'Pending';if(!in_array($verification,['Verified','Invalid','Incomplete'],true)){flash('danger','Invalid document verification status.');redirect('?route=assistance-application-review&id='.$medicalApplication['id']);}$pdo->prepare('UPDATE documents SET verification_status=?,verified_by=?,verified_at=NOW(),verification_remarks=? WHERE id=? AND assistance_application_id=?')->execute([$verification,auth_user()['id'],$remarks?:null,$docId,(int)$medicalApplication['id']]);audit($pdo,'aics_medical_document_'.$verification,$medicalApplication['reference_no'],['document_id'=>$docId]);flash('success','Document verification was recorded.');redirect('?route=assistance-application-review&id='.$medicalApplication['id']);}
            if($action==='save_assessment'&&!$isAdmin){$eligibility=$_POST['eligibility']??'Pending';if(!in_array($eligibility,['Pending','Eligible','Not eligible','For reassessment'],true)){flash('danger','Select a valid assessment result.');redirect('?route=assistance-application-review&id='.$medicalApplication['id']);}$q=$pdo->prepare('INSERT INTO aics_medical_assessments(application_id,findings,eligibility,previous_assistance,recommended_amount,recommendation,interview_scheduled_at,assessed_by,assessed_at) VALUES(?,?,?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE findings=VALUES(findings),eligibility=VALUES(eligibility),previous_assistance=VALUES(previous_assistance),recommended_amount=VALUES(recommended_amount),recommendation=VALUES(recommendation),interview_scheduled_at=VALUES(interview_scheduled_at),assessed_by=VALUES(assessed_by),assessed_at=NOW()');$q->execute([(int)$medicalApplication['id'],trim((string)($_POST['findings']??'')),$eligibility,trim((string)($_POST['previous_assistance']??'')),($_POST['recommended_amount']??'')!==''?(float)$_POST['recommended_amount']:null,trim((string)($_POST['recommendation']??'')),($_POST['interview_scheduled_at']??'')?:null,auth_user()['id']]);if($medicalApplication['status']==='Under Review')aics_medical_change_status($pdo,$medicalApplication,'For Assessment',auth_user()['id'],'Officer recorded assessment findings.');flash('success','Assessment findings saved.');redirect('?route=assistance-application-review&id='.$medicalApplication['id']);}
            if($action==='medical_status'){
                $next=(string)($_POST['next_status']??'');
                $officerStatuses=['Under Review','Additional Requirements Needed','For Assessment','For Approval'];
                $adminStatuses=['Approved','Disapproved','Returned for Reassessment','For Release'];
                $remarksRequired=['Additional Requirements Needed','Disapproved','Returned for Reassessment'];
                $validTransition=($isAdmin&&in_array($next,$adminStatuses,true))||(!$isAdmin&&in_array($next,$officerStatuses,true));
                if(!$validTransition||!aics_medical_status_allowed((string)$medicalApplication['status'],$next,$isAdmin)||in_array($next,$remarksRequired,true)&&$remarks===''){
                    flash('danger','This status transition or its remarks are not valid.');
                    redirect('?route=assistance-application-review&id='.$medicalApplication['id']);
                }
                if($isAdmin&&$next==='Approved'){
                    $approvedAmount=(float)($_POST['approved_amount']??-1);
                    if($approvedAmount<0){
                        flash('danger','Enter the approved assistance amount.');
                        redirect('?route=assistance-application-review&id='.$medicalApplication['id']);
                    }
                    $pdo->prepare('UPDATE assistance_applications SET approved_amount=? WHERE id=?')->execute([$approvedAmount,(int)$medicalApplication['id']]);
                }
                $pdo->beginTransaction();
                aics_medical_change_status($pdo,$medicalApplication,$next,auth_user()['id'],$remarks);
                $pdo->commit();
                if(!empty($medicalApplication['email']))mswd_notify_beneficiary_assistance_decision($medicalApplication,$next,$remarks);
                flash('success','Medical application status updated.');
                redirect('?route=assistance-application-review&id='.$medicalApplication['id']);
            }
            if($action==='release'&&$isAdmin){$actual=(float)($_POST['actual_released_amount']??0);$approved=(float)($medicalApplication['approved_amount']??0);if($actual<0||$actual>$approved||trim((string)($_POST['received_by']??''))===''){flash('danger','Enter a valid release amount and receiving person.');redirect('?route=assistance-application-review&id='.$medicalApplication['id']);}$pdo->beginTransaction();$pdo->prepare('INSERT INTO aics_medical_releases(application_id,approved_amount,actual_released_amount,source_of_funds,mode_of_assistance,release_date,release_reference_no,received_by,service_provider,release_remarks,released_by) VALUES(?,?,?,?,?,?,?,?,?,?,?)')->execute([(int)$medicalApplication['id'],$approved,$actual,$_POST['source_of_funds']??null,$_POST['mode_of_assistance']??'Direct financial assistance',$_POST['release_date']??date('Y-m-d'),$_POST['release_reference_no']??null,$_POST['received_by'],$_POST['service_provider']??null,$remarks?:null,auth_user()['id']]);aics_medical_change_status($pdo,$medicalApplication,'Released',auth_user()['id'],$remarks?:'Release recorded.');$pdo->commit();if(!empty($medicalApplication['email']))mswd_notify_beneficiary_assistance_decision($medicalApplication,'Released',$remarks);flash('success','Medical assistance release was recorded.');redirect('?route=assistance-application-review&id='.$medicalApplication['id']);}
        }
        $rq=$pdo->prepare("SELECT id,code,name,is_required FROM aics_medical_document_requirements WHERE assistance_type_id=? OR assistance_type_id IN (SELECT id FROM aics_medical_assistance_types WHERE code='ALL') ORDER BY is_required DESC,id");$rq->execute([(int)$medicalApplication['medical_assistance_type_id']]);$reqs=$rq->fetchAll();$d=$pdo->prepare('SELECT d.*,r.name requirement_name FROM documents d LEFT JOIN aics_medical_document_requirements r ON r.id=d.aics_medical_requirement_id WHERE d.assistance_application_id=? ORDER BY d.id');$d->execute([(int)$medicalApplication['id']]);$documents=$d->fetchAll();$docByReq=[];foreach($documents as $document)$docByReq[(int)$document['aics_medical_requirement_id']]=$document;$assessmentQuery=$pdo->prepare('SELECT * FROM aics_medical_assessments WHERE application_id=?');$assessmentQuery->execute([(int)$medicalApplication['id']]);$assessment=$assessmentQuery->fetch()?:[];$a=$medicalApplication;$isAdmin=has_role('Administrator');$title='Review AICS Medical Application';$data['assistance_application']=$medicalApplication;include $projectRoot.'/app/Views/layout.php';include $projectRoot.'/app/Views/aics-medical-review.php';include $projectRoot.'/app/Views/end.php';exit;
    }
}

if ($route === 'assistance-application-review' && isset($_GET['id'])) {
    $funeralApplication=assistance_application_record($pdo,(int)$_GET['id']);
    if($funeralApplication&&$funeralApplication['service_name']==='Funeral Assistance'){require $projectRoot.'/app/Workflows/aics-funeral-review.php';exit;}
}

if ($route === 'assistance-application-review' && isset($_GET['id'])) {
    $cashApplication=assistance_application_record($pdo,(int)$_GET['id']);
    if($cashApplication&&in_array($cashApplication['service_name'],['Cash Relief Assistance','Emergency Relief Assistance'],true)){require $projectRoot.'/app/Workflows/aics-cash-relief-review.php';exit;}
}

if ($route === 'assistance-application-review' && isset($_GET['id'])) {
    $foodApplication=assistance_application_record($pdo,(int)$_GET['id']);
    if($foodApplication&&in_array($foodApplication['service_name'],['Food Assistance','Food Packs'],true)){require $projectRoot.'/app/Workflows/aics-food-review.php';exit;}
}
if ($route === 'assistance-application-review' && isset($_GET['id'])) {
    $materialApplication=assistance_application_record($pdo,(int)$_GET['id']);
    if($materialApplication&&$materialApplication['service_name']==='Material Assistance'){require $projectRoot.'/app/Workflows/aics-material-review.php';exit;}
}
if ($route === 'assistance-application-review' && isset($_GET['id'])) {
    $transportApplication=assistance_application_record($pdo,(int)$_GET['id']);
    if($transportApplication&&$transportApplication['service_name']==='Transportation Assistance'){require $projectRoot.'/app/Workflows/aics-transportation-review.php';exit;}
}

if ($route === 'assistance-application-review') {
    $application=assistance_application_record($pdo,(int)($_GET['id']??0));if(!$application){http_response_code(404);exit('Assistance application not found.');}$allowed=has_role('Administrator');if(!$allowed){$q=$pdo->prepare("SELECT 1 FROM officer_category_assignments WHERE user_id=? AND category_id=? AND unassigned_at IS NULL");$q->execute([auth_user()['id'],$application['category_id']]);$allowed=(bool)$q->fetchColumn();}if(!$allowed){http_response_code(403);exit('You are not assigned to review this assistance application.');}$application['requirements']=assistance_requirements($pdo,(int)$application['service_type_id']);$d=$pdo->prepare('SELECT id,category,original_name,mime_type,file_size,created_at FROM documents WHERE assistance_application_id=? ORDER BY id');$d->execute([(int)$application['id']]);$application['documents']=$d->fetchAll();$title='Review Assistance Application';$data['assistance_application']=$application;include $projectRoot.'/app/Views/layout.php';include $projectRoot.'/app/Views/assistance-application-review.php';include $projectRoot.'/app/Views/end.php';exit;
}

if ($route === 'assistance-applications' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    if(has_role('Administrator'))redirect('?route=assistance-approvals');
    $s=$pdo->prepare("SELECT a.id,a.reference_no,a.status,a.priority,a.submitted_at,CONCAT(b.first_name,' ',b.last_name) beneficiary_name,c.name category_name,st.name service_name,(SELECT COUNT(*) FROM documents d WHERE d.assistance_application_id=a.id) document_count FROM assistance_applications a JOIN beneficiaries b ON b.id=a.beneficiary_id JOIN beneficiary_categories c ON c.id=a.category_id LEFT JOIN category_service_types st ON st.id=a.service_type_id LEFT JOIN disaster_shelter_applications sh ON sh.application_id=a.id LEFT JOIN disaster_emergency_relief_payroll_entries pe ON pe.application_id=sh.application_id LEFT JOIN disaster_shelter_schedules sched ON sched.payroll_id=pe.payroll_id WHERE ((sh.officer_id=? OR sched.disburser=?) OR (sh.application_id IS NULL AND a.status IN ('Pending Officer Review','Pending Review','Under Review','Additional Requirements Needed','For Assessment','For Revision'))) AND (sched.disburser=? OR EXISTS (SELECT 1 FROM officer_category_assignments oa WHERE oa.user_id=? AND oa.category_id=a.category_id AND oa.unassigned_at IS NULL)) ORDER BY (a.priority='urgent') DESC,a.submitted_at DESC");$s->execute(array_fill(0,4,auth_user()['id']));$data['assistance_requests']=$s->fetchAll();$title='Assistance Requests';include $projectRoot.'/app/Views/layout.php';include $projectRoot.'/app/Views/assistance-officer-applications.php';include $projectRoot.'/app/Views/end.php';exit;
}

if ($route === 'assistance-applications') {
    if(has_role('Administrator'))redirect('?route=assistance-approvals');
    if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$id=(int)($_POST['application_id']??0);$decision=$_POST['decision']??'';$remarks=trim((string)($_POST['remarks']??''));if(!in_array($decision,['Approved','Rejected','For Revision'],true)||($decision!=='Approved'&&$remarks==='')){flash('danger','Remarks are required for revision or rejection.');redirect('?route=assistance-applications');}$application=assistance_application_record($pdo,$id);if(($application['service_name']??'')==='Shelter Assistance'){http_response_code(403);exit;}$q=$pdo->prepare("SELECT 1 FROM officer_category_assignments WHERE user_id=? AND category_id=? AND unassigned_at IS NULL");$q->execute([auth_user()['id'],$application['category_id']??0]);if(!$application||!$q->fetchColumn()||!in_array($application['status'],['Pending Officer Review','For Revision'],true)){flash('danger','This assistance request is no longer assigned to your account.');redirect('?route=assistance-applications');}if($decision==='Approved'){$reqs=assistance_requirements($pdo,(int)$application['service_type_id']);$d=$pdo->prepare('SELECT category FROM documents WHERE assistance_application_id=?');$d->execute([$id]);$uploaded=array_map('strval',$d->fetchAll(PDO::FETCH_COLUMN));$missing=assistance_missing_proofs($application,$reqs,$uploaded);if($missing){flash('danger','Complete the required or conditional proof documents before endorsing: '.implode('; ',$missing));redirect('?route=assistance-application-review&id='.$id);}}$next=$decision==='Approved'?'Officer Approved - Pending Admin':($decision==='Rejected'?'Officer Rejected':'For Revision');$pdo->beginTransaction();$pdo->prepare('UPDATE assistance_applications SET status=?,reviewed_by=?,reviewed_at=NOW(),approval_reason=?,officer_reviewed_by=?,officer_reviewed_at=NOW(),officer_remarks=? WHERE id=?')->execute([$next,auth_user()['id'],$remarks?:null,auth_user()['id'],$remarks?:null,$id]);$pdo->prepare('INSERT INTO assistance_application_history(application_id,old_status,new_status,changed_by,remarks) VALUES(?,?,?,?,?)')->execute([$id,$application['status'],$next,auth_user()['id'],$remarks?:null]);if($next==='Officer Approved - Pending Admin'){$admins=$pdo->query("SELECT id FROM users WHERE role_id=(SELECT id FROM roles WHERE name='Administrator' LIMIT 1) AND status='active'")->fetchAll(PDO::FETCH_COLUMN);foreach($admins as $adminId)assistance_application_notice($pdo,(int)$adminId,'Assistance request ready for admin review',$application['first_name'].' '.$application['last_name'].' requested '.$application['service_name'].' and it is ready for final review.');}$pdo->commit();if($application['email']&&$next==='Officer Approved - Pending Admin')mswd_notify_beneficiary_assistance_officer_approved($application);if($application['email']&&$next==='For Revision')mswd_notify_beneficiary_assistance_revision($application,$remarks);flash('success',$decision==='Approved'?'Request endorsed and sent for Administrator approval.':'Assistance request updated and the beneficiary was notified.');redirect('?route=assistance-applications');}
    $s=$pdo->prepare("SELECT a.id,a.reference_no,a.status,a.priority,a.submitted_at,CONCAT(b.first_name,' ',b.last_name) beneficiary_name,c.name category_name,st.name service_name,(SELECT COUNT(*) FROM documents d WHERE d.assistance_application_id=a.id) document_count FROM assistance_applications a JOIN beneficiaries b ON b.id=a.beneficiary_id JOIN beneficiary_categories c ON c.id=a.category_id LEFT JOIN category_service_types st ON st.id=a.service_type_id WHERE a.status IN ('Pending Officer Review','For Revision') AND EXISTS (SELECT 1 FROM officer_category_assignments oa WHERE oa.user_id=? AND oa.category_id=a.category_id AND oa.unassigned_at IS NULL) ORDER BY a.submitted_at DESC");$s->execute([auth_user()['id']]);$data['assistance_requests']=$s->fetchAll();$title='Assistance Requests';include $projectRoot.'/app/Views/layout.php';include $projectRoot.'/app/Views/assistance-officer-applications.php';include $projectRoot.'/app/Views/end.php';exit;
}

if ($route === 'assistance-approvals' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    if(!has_role('Administrator'))redirect('?route=dashboard');
    $data['assistance_requests']=$pdo->query("SELECT a.id,a.reference_no,a.status,a.priority,a.submitted_at,CONCAT(b.first_name,' ',b.last_name) beneficiary_name,c.name category_name,st.name service_name,(SELECT COUNT(*) FROM documents d WHERE d.assistance_application_id=a.id) document_count FROM assistance_applications a JOIN beneficiaries b ON b.id=a.beneficiary_id JOIN beneficiary_categories c ON c.id=a.category_id LEFT JOIN category_service_types st ON st.id=a.service_type_id WHERE (a.status IN ('Officer Approved - Pending Admin','For Approval') OR st.name='Shelter Assistance') ORDER BY a.submitted_at DESC")->fetchAll();$title='Assistance Approvals';include $projectRoot.'/app/Views/layout.php';include $projectRoot.'/app/Views/assistance-admin-approvals.php';include $projectRoot.'/app/Views/end.php';exit;
}

if ($route === 'assistance-approvals') {
    if(!has_role('Administrator'))redirect('?route=dashboard');
    if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$id=(int)($_POST['application_id']??0);$decision=$_POST['decision']??'';$remarks=trim((string)($_POST['remarks']??''));if(!in_array($decision,['Approved','Rejected','For Revision'],true)||($decision!=='Approved'&&$remarks==='')){flash('danger','Remarks are required for revision or rejection.');redirect('?route=assistance-approvals');}$application=assistance_application_record($pdo,$id);if(($application['service_name']??'')==='Shelter Assistance'){http_response_code(403);exit;}if(!$application||$application['status']!=='Officer Approved - Pending Admin'){flash('danger','This assistance request is no longer waiting for approval.');redirect('?route=assistance-approvals');}$next=$decision==='Approved'?'Admin Approved':($decision==='Rejected'?'Admin Rejected':'For Revision');$pdo->beginTransaction();$pdo->prepare('UPDATE assistance_applications SET status=?,reviewed_by=?,reviewed_at=NOW(),approval_reason=?,admin_reviewed_by=?,admin_reviewed_at=NOW(),admin_remarks=? WHERE id=?')->execute([$next,auth_user()['id'],$remarks?:null,auth_user()['id'],$remarks?:null,$id]);$pdo->prepare('INSERT INTO assistance_application_history(application_id,old_status,new_status,changed_by,remarks) VALUES(?,?,?,?,?)')->execute([$id,$application['status'],$next,auth_user()['id'],$remarks?:null]);if((int)$application['officer_reviewed_by']>0)assistance_application_notice($pdo,(int)$application['officer_reviewed_by'],'Administrator decision recorded',$application['first_name'].' '.$application['last_name'].' assistance request is now '.$next.'.');$pdo->commit();if($application['email'])mswd_notify_beneficiary_assistance_decision($application,$next,$remarks);flash('success',$decision==='Approved'?'Assistance request approved by Administrator.':'Assistance request updated and the beneficiary was notified.');redirect('?route=assistance-approvals');}
    $data['assistance_requests']=$pdo->query("SELECT a.id,a.reference_no,a.status,a.priority,a.submitted_at,CONCAT(b.first_name,' ',b.last_name) beneficiary_name,c.name category_name,st.name service_name,(SELECT COUNT(*) FROM documents d WHERE d.assistance_application_id=a.id) document_count FROM assistance_applications a JOIN beneficiaries b ON b.id=a.beneficiary_id JOIN beneficiary_categories c ON c.id=a.category_id LEFT JOIN category_service_types st ON st.id=a.service_type_id WHERE a.status='Officer Approved - Pending Admin' ORDER BY a.submitted_at DESC")->fetchAll();$title='Assistance Approvals';include $projectRoot.'/app/Views/layout.php';include $projectRoot.'/app/Views/assistance-admin-approvals.php';include $projectRoot.'/app/Views/end.php';exit;
}
