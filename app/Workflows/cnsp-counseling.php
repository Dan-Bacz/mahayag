<?php
declare(strict_types=1);

function cnsp_counseling_reference(PDO $pdo): string
{
    do {
        $reference='CNSP-COUN-'.date('Y').'-'.str_pad((string)random_int(1,999999),6,'0',STR_PAD_LEFT);
        $check=$pdo->prepare('SELECT 1 FROM assistance_applications WHERE reference_no=? LIMIT 1');
        $check->execute([$reference]);
    } while ($check->fetchColumn());
    return $reference;
}

function cnsp_counseling_files(array $files,string $projectRoot,PDO $pdo,int $beneficiaryId,int $applicationId): void
{
    if(empty($files['name'])||!is_array($files['name']))return;
    $directory=$projectRoot.'/storage/documents';
    if(!is_dir($directory)&&!mkdir($directory,0700,true)&&!is_dir($directory))throw new RuntimeException('Confidential document storage is unavailable.');
    $allowed=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'];
    foreach($files['name'] as $requirementId=>$name){
        $error=(int)($files['error'][$requirementId]??UPLOAD_ERR_NO_FILE);
        if($error===UPLOAD_ERR_NO_FILE)continue;
        $size=(int)($files['size'][$requirementId]??0);
        if($error!==UPLOAD_ERR_OK||$size>5*1024*1024)throw new RuntimeException('Each counseling document must be smaller than 5 MB.');
        $tmp=(string)($files['tmp_name'][$requirementId]??'');$fi=finfo_open(FILEINFO_MIME_TYPE);$mime=$fi?finfo_file($fi,$tmp):'';if($fi)finfo_close($fi);
        if(!isset($allowed[$mime])||!is_uploaded_file($tmp))throw new RuntimeException('Only PDF, JPG, and PNG counseling documents are allowed.');
        $stored='cnsp_'.bin2hex(random_bytes(20)).'.'.$allowed[$mime];
        if(!move_uploaded_file($tmp,$directory.'/'.$stored))throw new RuntimeException('A counseling document could not be stored securely.');
        $rq=$pdo->prepare('SELECT name FROM category_service_requirements WHERE id=? AND service_type_id=? LIMIT 1');$rq->execute([(int)$requirementId,(int)$_POST['service_type_id']]);
        $nameLabel=(string)($rq->fetchColumn()?:'Confidential counseling document');
        $pdo->prepare('INSERT INTO documents(beneficiary_id,assistance_application_id,category,original_name,stored_name,mime_type,file_size,uploaded_by) VALUES(?,?,?,?,?,?,?,?)')->execute([$beneficiaryId,$applicationId,'CNSP Counseling - '.$nameLabel,basename((string)$name),$stored,$mime,$size,null]);
    }
}

if(($selectedService['name']??'')!=='Counseling Assistance')return;

$profile=$profile??[];$draft=$_SESSION['cnsp_counseling_draft']??[];
$requirements=beneficiary_assistance_requirements_for($pdo,(int)$selectedService['id']);
$concernOptions=['Emotional Distress','Family Difficulties','School-Related Concerns','Bullying','Grief or Loss','Adjustment Difficulties','Behavioral Concerns','Social or Peer Relationship Difficulties','Child Protection Concern','Need for Psychosocial Support','Other Concerns','Prefer to Discuss Privately with a Counselor'];
$requesterOptions=['Child requesting assistance','Parent','Legal guardian','Authorized relative','Social worker','School representative','Authorized referring agency','Other authorized representative'];
$livingOptions=['Living with Parents','Living with Guardian','Living with Relatives','Temporary Accommodation','Alternative Care Arrangement','Other','Prefer to Discuss with Officer'];
$educationOptions=['Currently Enrolled','Temporarily Not Attending School','Out-of-School Child','Alternative Learning System','Not Yet School-Aged','Other','Prefer to Discuss with Officer'];
$answerOptions=['Yes','No','Unsure','Prefer to Discuss Privately'];
$serviceOptions=['Individual Counseling','Psychosocial Support','Family Counseling','Emotional and Behavioral Support','Grief and Loss Counseling','Bullying-Related Support','Child Protection Counseling','School-Related Counseling','Crisis Intervention','Adjustment and Coping Support','Follow-Up Counseling','Referral for Specialized Professional Services','Other Authorized Counseling Services'];

if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $fields=['requester_role','child_full_name','child_date_of_birth','child_sex','child_barangay','child_address','child_living_arrangement','educational_status','school_name','grade_level','preferred_language','accessibility_needs','guardian_name','guardian_relationship','guardian_contact','guardian_address','guardian_occupation','guardianship_status','preferred_contact_method','contact_availability','safe_to_contact_guardian','presenting_concerns','primary_reason','additional_information','concern_started_on','daily_activity_effect','school_effect','previous_support','preferred_support','safety_feeling','immediate_assistance','trusted_adult_available','safe_to_contact_applicant','safest_contact_method','safe_contact_time','preferred_service','preferred_appointment_date','preferred_appointment_time','preferred_location','preferred_counselor','trusted_accompanying_person','appointment_remarks','consent_summary'];
    $posted=array_intersect_key($_POST,array_flip($fields));
    $concerns=array_values(array_filter(array_map('trim',(array)($_POST['presenting_concerns']??[]))));
    $isProfileChild=!empty($_POST['child_is_beneficiary']);
    if($isProfileChild){$posted['child_full_name']=trim(($profile['first_name']??'').' '.($profile['middle_name']??'').' '.($profile['last_name']??''));$posted['child_date_of_birth']=$profile['date_of_birth']??null;$posted['child_sex']=$profile['sex']??null;$posted['child_barangay']=$profile['barangay']??null;$posted['child_address']=$profile['address']??null;}
    $missing=[];foreach(['requester_role','child_full_name','presenting_concerns','primary_reason','safety_feeling','immediate_assistance','safe_to_contact_applicant','preferred_service'] as $field)if(trim((string)($posted[$field]??''))==='')$missing[]=$field;
    if(!$concerns)$missing[]='presenting concerns';
    if(!in_array((string)($posted['requester_role']??''),$requesterOptions,true)||!in_array((string)($posted['safety_feeling']??''),$answerOptions,true)||!in_array((string)($posted['immediate_assistance']??''),$answerOptions,true)||!in_array((string)($posted['safe_to_contact_applicant']??''),$answerOptions,true)||!in_array((string)($posted['preferred_service']??''),$serviceOptions,true))$missing[]='valid counseling choices';
    if($posted['preferred_appointment_date']??''){if($posted['preferred_appointment_date']<date('Y-m-d'))$missing[]='a future appointment date';}
    $uploaded=[];foreach(($requirements?:[]) as $requirement){$id=(int)$requirement['id'];if(($filesError=$_FILES['proofs']['error'][$id]??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_OK)$uploaded[]=$id;if((int)$requirement['is_required']&&$filesError===UPLOAD_ERR_NO_FILE&&!in_array('Child protection concern',$concerns,true))$missing[]=$requirement['name'];}
    if($missing){$_SESSION['cnsp_counseling_draft']=array_merge($draft,$posted,['presenting_concerns'=>$concerns]);flash('danger','Please complete the counseling intake: '.implode(', ',array_unique($missing)).'.');redirect('?route=beneficiary-assistance&service_id='.(int)$selectedService['id']);}
    $priority=($posted['safety_feeling']==='No'||$posted['immediate_assistance']==='Yes')?'Immediate Protection Response':'Routine Counseling Support';
    $officer=$pdo->prepare("SELECT oa.user_id FROM officer_category_assignments oa JOIN users u ON u.id=oa.user_id WHERE oa.category_id=? AND oa.unassigned_at IS NULL AND u.status='active' ORDER BY oa.is_primary DESC,oa.assigned_at ASC LIMIT 1");$officer->execute([(int)$profile['category_id']]);$officerId=(int)$officer->fetchColumn();
    try{
        $pdo->beginTransaction();$reference=cnsp_counseling_reference($pdo);
        $main=$pdo->prepare("INSERT INTO assistance_applications(reference_no,beneficiary_id,beneficiary_account_id,category_id,service_type_id,crisis_type,purpose,problem_presented,needs_assessment,requested_by,priority,consent_given,status,submitted_at) VALUES(?,?,?,?,?,?,?,?,?,NULL,?,1,'Pending Confidential Review',NOW())");
        $main->execute([$reference,(int)$profile['id'],(int)$account['id'],(int)$profile['category_id'],(int)$selectedService['id'],'CNSP Counseling Assistance',$posted['primary_reason'],$posted['primary_reason'],$posted['preferred_support']??$posted['primary_reason'],$priority]);
        $applicationId=(int)$pdo->lastInsertId();
        $sql='INSERT INTO cnsp_counseling_applications(application_id,requester_role,child_full_name,child_date_of_birth,child_age,child_sex,child_barangay,child_municipality,child_province,child_address,child_living_arrangement,educational_status,school_name,grade_level,preferred_language,accessibility_needs,guardian_name,guardian_relationship,guardian_contact,guardian_address,guardian_occupation,guardianship_status,preferred_contact_method,contact_availability,safe_to_contact_guardian,presenting_concerns,primary_reason,concern_started_on,daily_activity_effect,school_effect,previous_support,preferred_support,safety_feeling,immediate_assistance,trusted_adult_available,safe_to_contact_applicant,safest_contact_method,safe_contact_time,confidential_priority,preferred_service,preferred_appointment_date,preferred_appointment_time,preferred_location,preferred_counselor,trusted_accompanying_person,appointment_remarks,consent_summary) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
        $sql=str_replace(',primary_reason,concern_started_on',',primary_reason,additional_information,concern_started_on',$sql);$sql=preg_replace('/VALUES \(.*/','VALUES ('.implode(',',array_fill(0,48,'?')).')',$sql)??$sql;
        $dob=($posted['child_date_of_birth']??'')?:null;$age=null;if($dob){$age=(new DateTimeImmutable($dob))->diff(new DateTimeImmutable('today'))->y;}
        $values=[$applicationId,$posted['requester_role'],$posted['child_full_name'],$dob,$age,$posted['child_sex']??null,$posted['child_barangay']??null,'Mahayag','Zamboanga del Sur',$posted['child_address']??null,$posted['child_living_arrangement']??null,$posted['educational_status']??null,$posted['school_name']??null,$posted['grade_level']??null,$posted['preferred_language']??null,$posted['accessibility_needs']??null,$posted['guardian_name']??null,$posted['guardian_relationship']??null,$posted['guardian_contact']??null,$posted['guardian_address']??null,$posted['guardian_occupation']??null,$posted['guardianship_status']??null,$posted['preferred_contact_method']??null,$posted['contact_availability']??null,$posted['safe_to_contact_guardian']??null,json_encode($concerns,JSON_UNESCAPED_UNICODE),$posted['primary_reason'],$posted['additional_information']??null,$posted['concern_started_on']?:null,$posted['daily_activity_effect']??null,$posted['school_effect']??null,$posted['previous_support']??null,$posted['preferred_support']??null,$posted['safety_feeling'],$posted['immediate_assistance'],$posted['trusted_adult_available']??null,$posted['safe_to_contact_applicant'],$posted['safest_contact_method']??null,$posted['safe_contact_time']??null,($priority==='Immediate Protection Response'?1:0),$posted['preferred_service'],$posted['preferred_appointment_date']?:null,$posted['preferred_appointment_time']?:null,$posted['preferred_location']??null,$posted['preferred_counselor']??null,$posted['trusted_accompanying_person']??null,$posted['appointment_remarks']??null,$posted['consent_summary']??null];$pdo->prepare($sql)->execute($values);
        cnsp_counseling_files($_FILES['proofs']??[],$projectRoot,$pdo,(int)$profile['id'],$applicationId);
        foreach(['service_information','safe_contact','data_privacy'] as $consent)$pdo->prepare('INSERT INTO cnsp_consent_records(application_id,consent_type,consent_value,recorded_by) VALUES(?,?,?,NULL)')->execute([$applicationId,$consent,'accepted']);
        $pdo->prepare('INSERT INTO assistance_application_history(application_id,old_status,new_status,changed_by,remarks) VALUES(?,?,?,?,?)')->execute([$applicationId,null,'Pending Confidential Review',null,'CNSP Counseling Assistance request submitted for confidential review.']);$pdo->prepare('INSERT INTO cnsp_case_status_history(application_id,previous_status,new_status,updated_by,remarks) VALUES(?,?,?,?,?)')->execute([$applicationId,null,'Pending Confidential Review',null,'Initial confidential counseling intake.']);
        if($officerId)$pdo->prepare('INSERT INTO notifications(user_id,title,message) VALUES(?,?,?)')->execute([$officerId,'New confidential CNSP counseling request','A confidential CNSP Counseling Assistance request is ready for assigned officer review.']);
        else{$admins=$pdo->query("SELECT id FROM users WHERE role_id=(SELECT id FROM roles WHERE name='Administrator' LIMIT 1) AND status='active'")->fetchAll(PDO::FETCH_COLUMN);foreach($admins as $adminId)$pdo->prepare('INSERT INTO notifications(user_id,title,message) VALUES(?,?,?)')->execute([(int)$adminId,'CNSP officer assignment needed','A confidential CNSP counseling request needs assignment to an authorized child-protection officer.']);}
        $pdo->commit();unset($_SESSION['cnsp_counseling_draft']);flash('success','Your confidential counseling request was submitted. Reference: '.$reference);redirect('?route=beneficiary-portal');
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$_SESSION['cnsp_counseling_draft']=array_merge($draft,$posted,['presenting_concerns'=>$concerns]);flash('danger',$e instanceof RuntimeException?$e->getMessage():'The confidential counseling request could not be submitted.');redirect('?route=beneficiary-assistance&service_id='.(int)$selectedService['id']);}
}

$data['cnsp_profile']=$profile;$data['cnsp_requirements']=$requirements;$data['cnsp_draft']=$draft;$data['cnsp_concern_options']=$concernOptions;$data['cnsp_requester_options']=$requesterOptions;$data['cnsp_living_options']=$livingOptions;$data['cnsp_education_options']=$educationOptions;$data['cnsp_answer_options']=$answerOptions;$data['cnsp_service_options']=$serviceOptions;$title='CNSP Counseling Assistance';include $projectRoot.'/app/Views/beneficiary-account-layout.php';include $projectRoot.'/app/Views/cnsp-counseling.php';exit;
