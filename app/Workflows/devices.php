<?php
declare(strict_types=1);
require_once $projectRoot.'/app/Services/Devices.php';
require_once $projectRoot.'/app/Services/DeviceActions.php';
$policy=json_decode(file_get_contents($projectRoot.'/config/devices.json'),true,512,JSON_THROW_ON_ERROR);
$uid=$portal?0:(int)auth_user()['id'];
$admin=$professional=$inventory=$distribution=$assigned=false;
$walk=!$portal && isset($_GET['senior']);
$id=(int)($portal?($_GET['case']??0):($_GET['id']??0));
$post=$_SERVER['REQUEST_METHOD']==='POST';
if($post){csrf_token();verify_csrf();}
$service=adQuery("SELECT s.* FROM category_service_types s JOIN beneficiary_categories c ON c.id=s.category_id
    WHERE s.name='Assistive Devices' AND c.name='Senior Citizens' AND s.status='active' AND c.status='active' AND s.service_kind='nonmonetary'")->fetch();
if(!$service || ($portal && $service['id']!=$selected)){http_response_code(404);exit('Inactive service.');}
$officers=adQuery("SELECT u.id,u.full_name FROM officer_category_assignments o JOIN users u ON u.id=o.user_id
    WHERE o.category_id=? AND o.unassigned_at IS NULL AND u.status='active' ORDER BY o.is_primary DESC,o.assigned_at",[$service['category_id']])->fetchAll(PDO::FETCH_KEY_PAIR);
$staff=adQuery("SELECT id,full_name FROM users WHERE status='active'")->fetchAll(PDO::FETCH_KEY_PAIR);
$distributors=array_intersect_key($staff,array_flip($policy['distribution']));
if(!$portal && isset($staff[$uid])){
    $admin=has_role('Administrator') && in_array($uid,adAdmins());
    $professional=in_array($uid,$policy['professionals'],true);
    $inventory=in_array($uid,$policy['inventory'],true);
    $distribution=isset($distributors[$uid]);
}
if($portal){
    $account=adQuery("SELECT id,email,beneficiary_id FROM beneficiary_accounts WHERE id=? AND beneficiary_id=? AND status='active'",[$account['id'],$profile['id']])->fetch();
    if(!$account){http_response_code(403);exit('Inactive membership.');}
} elseif(!($admin||$professional||$inventory||$distribution||isset($officers[$uid]))){
    http_response_code(403);exit('Device access restricted.');
}
$requirements=adQuery("SELECT * FROM category_service_requirements WHERE service_type_id=? AND status='active' ORDER BY id",[$service['id']])->fetchAll();
$catalog=adCatalog();
$base=$portal?'?route=beneficiary-assistance&service_id='.$service['id']:'?route=assistance-applications&devices=1';
$url=$id?($portal?$base.'&case='.$id:'?route=assistance-application-review&id='.$id):$base;
$title=$portal?'Apply Assistance':'Assistive Devices';
$paths=[];
$error='';
$view='queue';
try {
    if($post) $pdo->beginTransaction();
    $action=$post?adText($_POST['action']??'',35,true):'';
    if($id){
        $case=adCase($id,$post);
        adCheck($case && $case['service_type_id']==$service['id'],'Device record unavailable.');
        
        $assigned=!$portal && isset($officers[$uid]) && $case['officer_id']==$uid;
        $lines=adLines($id);
        $events=adEvents($id);
        $handling=$distribution && in_array($uid,array_column($lines,'distributor'));
        $clinical=$professional && array_intersect(array_column($lines,'stage'),['Pending Professional Assessment','Awaiting Professional Fitting']);
        $logistics=$inventory && array_sum(array_column($lines,'approved'));
        adCheck($portal?($case['beneficiary_account_id']==$account['id'] && $case['beneficiary_id']==$profile['id']):($admin||$assigned||$clinical||$logistics||$handling),'Access restricted.');
        $private=$assigned||$clinical;
        $answers=json_decode($case['answers'],true);
        $docs=adQuery('SELECT id,category,original_name,mime_type,stored_name,verification_status FROM documents WHERE assistance_application_id=?',[$id])->fetchAll();
        $view='review';
        if(!$portal && !$admin && !$assigned){
            $lines=array_filter($lines,fn($l)=>($distribution && $l['distributor']==$uid) || ($inventory && $l['approved']) ||
                ($clinical && in_array($l['stage'],['Pending Professional Assessment','Awaiting Professional Fitting'],true)));
            $events=array_filter($events,fn($ev)=>isset($lines[$ev['request_id']]));
        }
        if(isset($_GET['file'])){
            adCheck(!$post && ($private||$portal));
            $file=array_column($docs,null,'id')[(int)$_GET['file']]??null;
            adCheck($file && preg_match('/^device_[a-f0-9]+\.(pdf|jpg|png)$/D',$file['stored_name']));
            $path=$projectRoot.'/storage/devices/'.$file['stored_name'];
            adCheck(is_file($path));
            adAccess('Document '.$file['id']);
            header('Content-Type: '.$file['mime_type']);
            header('Content-Disposition: attachment; filename="'.$file['stored_name'].'"');
            readfile($path);exit;
        }
        if(isset($_GET['print'])){
            adCheck(!$post && ($portal||$assigned||$admin||$handling));
            require $projectRoot.'/app/Views/devices/print.php';
            exit;
        }
        if($post){
            adCheck((string)$case['version_no']===($_POST['version']??''),'This record changed. Refresh before continuing.');
            if($action==='Verify'){
                $doc=adNumber($_POST['document']??0);
                $status=$_POST['verification']??'';
                adCheck($assigned && in_array($status,['Verified','Invalid','Incomplete'],true));
                adCheck(adQuery('UPDATE documents SET verification_status=?,verified_by=?,verified_at=NOW(),verification_remarks=? WHERE id=? AND assistance_application_id=?',
                    [$status,$uid,adText($_POST['remarks']??'',500),$doc,$id])->rowCount()===1);
                adQuery('UPDATE senior_assistive_device_applications SET version_no=version_no+1 WHERE application_id=?',[$id]);
                audit($pdo,'Device document verification',$case['reference_no'],['document'=>$doc,'status'=>$status]);
                $stage='Document review updated';
            } elseif($action==='Assign'){
                $next=adNumber($_POST['officer']??0);
                adCheck($admin && isset($officers[$next]));
                adQuery('UPDATE senior_assistive_device_applications SET officer_id=?,version_no=version_no+1 WHERE application_id=?',[$next,$id]);
                audit($pdo,'Device assignment',$case['reference_no'],['officer'=>$next]);
                adNotify([$next],'Review '.$case['reference_no']);
                $stage='Officer assigned';
            } else {
                $line=$lines[adNumber($_POST['line']??0)]??null;
                adCheck($line);
                $stage=adAct($action,$line);
            }
            adAccess($action);
            $email=$case['email'];
        } else adAccess('Open');
    } elseif($portal||$walk){
        if($walk){
            adCheck(isset($officers[$uid]));
            $profile=adQuery("SELECT * FROM beneficiaries WHERE reference_no=? AND category_id=? AND status='active'",[$_GET['senior'],$service['category_id']])->fetch();
            adCheck($profile,'Check the active Senior Citizens profile reference.');
            $account=adQuery("SELECT id,email FROM beneficiary_accounts WHERE beneficiary_id=? AND status='active' LIMIT 1",[$profile['id']])->fetch()?:[];
            $url.='&senior='.rawurlencode($_GET['senior']);
            $officers=[$uid=>$staff[$uid]]+$officers;
        }
        $house=adQuery("SELECT h.reference_no,h.member_count,CONCAT_WS(' ',b.first_name,b.last_name) head,m.relationship_to_head
            FROM households h LEFT JOIN beneficiaries b ON b.id=h.household_head_id LEFT JOIN household_members m ON m.household_id=h.id AND m.beneficiary_id=? WHERE h.id=?",
            [$profile['id'],$profile['household_id']])->fetch()?:[];
        $defaults=['Senior citizen'=>['Senior Citizen Full Name'=>trim(implode(' ',array_filter([$profile['first_name'],$profile['middle_name'],$profile['last_name'],$profile['suffix']]))),
            'Date of Birth'=>$profile['date_of_birth'],'Sex'=>$profile['sex'],'Civil Status'=>$profile['civil_status'],'Contact Number'=>$profile['contact_no'],
            'Email Address (Optional)'=>$account['email']??'','Permanent Residential Address'=>$profile['address'],'Purok/Sitio'=>$profile['purok'],'Barangay'=>$profile['barangay'],
            'Existing MSWD Beneficiary Reference Number'=>$profile['reference_no'],'Household Reference Number'=>$house['reference_no']??'','Name of Household Head'=>$house['head']??'',
            'Relationship to Household Head'=>$house['relationship_to_head']??''],'Household and caregiver'=>['Number of Household Members'=>($house['member_count']??0)?:'']];
        $draftKey='devices-'.$uid.'-'.$profile['id'];
        $_SESSION[$draftKey]??=['token'=>bin2hex(random_bytes(16))];
        $view='apply';
        if($post){
            if($action==='Draft'){
                $_SESSION[$draftKey]['form']=$_POST;
                $pdo->commit();flash('success','Draft saved for this sign-in. Reattach files before submitting.');redirect($url);
            }
            adCheck($action==='Submit');
            $id=adSubmit();
            $url=$portal?$base.'&case='.$id:'?route=assistance-application-review&id='.$id;
            $email=$account['email']??null;
            $stage='Application submitted';
        }
    } elseif($post){
        $waitingEmails=adInventory($action);
        $stage='Inventory updated';
    }
    if($post){
        $pdo->commit();
        if($action==='Submit') unset($_SESSION[$draftKey]);
        foreach($waitingEmails??[] as $recipient){
            try {mswd_send_email($recipient,'MSWD Assistive Devices update','<p>Potentially suitable stock has arrived. MSWD must confirm allocation before collection. Please wait for your appointment.</p>');}
            catch(Throwable $e){error_log('Device availability email unavailable');}
        }
        if(!empty($email)){
            try {mswd_send_email($email,'MSWD Assistive Devices update','<p>'.e($stage).'. Sign in to Assistive Devices to review progress, approved intake forms and collection instructions.</p>');}
            catch(Throwable $e){error_log('Device email delivery unavailable');}
        }
        flash('success',$stage);redirect($url);
    }
} catch(Throwable $ex){
    if($pdo->inTransaction()) $pdo->rollBack();
    foreach($paths as $path) if(is_file($path)) unlink($path);
    if(!$ex instanceof DomainException) error_log('Device operation failed '.$ex->getCode().' line '.$ex->getLine());
    $error=$ex instanceof DomainException?$ex->getMessage():'Unable to save. Check required fields, duplicate identifiers and deployment configuration.';
    if(!$post){http_response_code(403);exit(e($error));}
    if($view!=='apply'){flash('danger',$error);redirect($url);}
}
if($view==='queue' && isset($_GET['report'],$_GET['export'])){
    if(!$admin && !isset($officers[$uid])){http_response_code(403);exit('Report access restricted.');}
    require $projectRoot.'/app/Views/devices/report.php';
    exit;
}
if($portal){$data['beneficiary_profile']=$profile;$data['beneficiary_account']=$account;}
include $projectRoot.'/app/Views/'.($portal?'beneficiary-account-layout':'layout').'.php';
require $projectRoot.'/app/Views/devices/common.php';
require $projectRoot.'/app/Views/devices/'.$view.'.php';
echo '</main><script src="'.e(asset_url('assets/js/devices.js')).'"></script>';
if(!$portal) include $projectRoot.'/app/Views/end.php';
exit;

