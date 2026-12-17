<?php
$bid=(int)$profile['id'];
$draftKey='shelter-'.$bid.'-'.$staffId;
$hh=shQuery($pdo,"SELECT h.*,concat(b.first_name,' ',b.last_name) head_name FROM households h LEFT JOIN beneficiaries b ON b.id=h.household_head_id WHERE h.id=?",[$profile['household_id']])->fetch()?:[];
$members=shQuery($pdo,"SELECT concat(b.first_name,' ',b.last_name) Name,m.relationship_to_head Relationship,b.date_of_birth Birthdate,b.sex Sex,b.occupation Occupation FROM household_members m JOIN beneficiaries b ON b.id=m.beneficiary_id WHERE m.household_id=?",[$profile['household_id']])->fetchAll(PDO::FETCH_ASSOC);
$incidents=shQuery($pdo,"SELECT i.id,i.incident_name,i.start_date,i.disaster_type,i.location,
    (SELECT a.reference_no FROM disaster_emergency_relief_applications d JOIN assistance_applications a ON a.id=d.application_id
    WHERE d.incident_id=i.id AND a.beneficiary_id=? ORDER BY a.id DESC LIMIT 1) previous_ref
    FROM disaster_relief_incidents i WHERE i.status='Active' ORDER BY start_date DESC",[$bid])->fetchAll(PDO::FETCH_ASSOC);
$names=array_column($incidents,'incident_name','id');
$answers=$_SESSION[$draftKey]??[
    'Full name'=>trim($profile['first_name'].' '.$profile['last_name']),'Date of birth'=>$profile['date_of_birth'],
    'Sex'=>$profile['sex'],'Civil status'=>$profile['civil_status'],'Contact'=>$profile['contact_no'],'Email'=>$account['email']??'',
    'Permanent address'=>$profile['address'],'Purok'=>$profile['purok'],'Barangay'=>$profile['barangay'],
    'Municipality'=>'Mahayag','Province'=>'Zamboanga del Sur','Occupation'=>$profile['occupation'],'Employment'=>$profile['employment_status'],
    'Household reference'=>$hh['reference_no']??'','Household head'=>$hh['head_name']??'','Household size'=>$hh['member_count']??'',
    'Relationship'=>current(array_column(array_filter($members,fn($m)=>$m['Name']===trim($profile['first_name'].' '.$profile['last_name'])),'Relationship'))?:'',
    'Monthly income before'=>$hh['income']??'','members'=>$members
];
$key=$_SESSION[$draftKey.'-token']??=bin2hex(random_bytes(16));
if($post){
    try{
        shRequire(hash_equals($key,$_POST['key']??''),'This form has already been submitted or expired.');
        $answers=shValidate(array_merge(...array_values($sections)),$_POST['answers']??[],$options);
        $_SESSION[$draftKey]=$answers;
        if(($_POST['save']??'')==='draft'){
            flash('success','Draft saved for this session. Reattach documents before submitting.');
            redirect($base);
        }
        $urgent=$answers['Immediate coordination']==='Yes';
        shRequire(count(array_intersect($options[60],$_POST['agree']??[]))===5,'Confirm all declarations.');
        if(!$urgent){
            foreach(['Application','Disaster type','Condition','Purposes','Incident','Reason'] as $field)
                shRequire(!empty($answers[$field]),"Complete $field.");
            shRequire($answers['Amount subject to assessment'] || $answers['Requested amount']!=='','Enter a request or select officer assessment.');
            if(in_array(end($options[31]),$answers['Purposes'],true)) shRequire($answers['Other purpose'],'Specify the other purpose.');
        }
        $incidentId=array_search($answers['Incident'],$names,true);
        shRequire($incidentId || in_array($answers['Incident'],$options[5],true) || ($urgent && !$answers['Incident']),'Select a listed incident or choose unlisted.');
        if(!$urgent && in_array($answers['Application'],[$options[1][6]],true)){
            shRequire($answers['Representative name'] && $answers['Representative relationship'],'Provide representative details.');
        }
        if($answers['Date of birth']!=='') shRequire($answers['Date of birth']<=date('Y-m-d'),'Check date of birth.');
        if($answers['Displacement date']!=='') shRequire($answers['Displacement date']<=date('Y-m-d'),'Check displacement date.');
        foreach($answers['members'] as $member) shRequire($member['Name']!=='' && $member['Birthdate']<=date('Y-m-d'),'Check household member name and date.');
        foreach($answers['expenses'] as $expense) shRequire($expense['Category']!=='','Choose an expense category.');
        $request=$answers['Amount subject to assessment']?null:($answers['Requested amount']!==''?$answers['Requested amount']:null);
        shRequire($request===null || shCents($request)>0,'Requested amount must be positive.');
        [$expenses,$covered,$need]=shTotals($answers);
        $pdo->beginTransaction();
        $officer=shQuery($pdo,"SELECT oa.user_id FROM officer_category_assignments oa JOIN users u ON u.id=oa.user_id
            WHERE oa.category_id=? AND oa.unassigned_at IS NULL AND u.status='active' ORDER BY oa.is_primary DESC,oa.assigned_at LIMIT 1 FOR UPDATE",[$profile['category_id']])->fetchColumn();
        if($walkIn) $officer=$staffId;
        shRequire($officer,'No active disaster officer assigned. Contact MSWD for coordination.');
        $ref=shRef('APP');
        shQuery($pdo,"INSERT INTO assistance_applications(reference_no,beneficiary_id,beneficiary_account_id,category_id,service_type_id,requested_by,
            purpose,problem_presented,needs_assessment,requested_amount,priority,consent_given,declaration_accepted,privacy_accepted,verification_authorized,status,submitted_at)
            VALUES(?,?,?,?,?,?,?,?,?,?,?,1,1,1,1,'Pending Review',NOW())",[$ref,$bid,$account['id']??null,$profile['category_id'],$selected,$staffId?:null,
            $answers['Reason'],$answers['Impact'],$answers['Immediate needs'],$request,$urgent?'urgent':'normal']);
        $newId=(int)$pdo->lastInsertId();
        shQuery($pdo,'INSERT INTO disaster_shelter_applications(application_id,submission_key,officer_id,household_id,incident_id,barangay,incident,displaced,
            answers,damage_estimate,expenses,covered,financial_need) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$newId,$key,$officer,$profile['household_id'],$incidentId?:null,$answers['Property barangay']?:$profile['barangay'],
            $incidentId?$answers['Incident']:$answers['Unlisted incident'],$answers['Displaced'],json_encode($answers,JSON_THROW_ON_ERROR),
            $answers['Damage estimate']===''?null:$answers['Damage estimate'],$expenses,$covered,$need]);
        $files=$_FILES['proofs']??[];
        shRequire(!array_diff(array_keys($files['name']??[]),array_column($requirements,'id')));
        $store=$portal?'store_beneficiary_assistance_files':'store_assistance_proofs';
        $store($files,$projectRoot,$pdo,$bid,$newId);
        shQuery($pdo,"INSERT INTO assistance_application_history(application_id,new_status,changed_by,remarks) VALUES(?,'Pending Review',?,'Application submitted')",[$newId,$staffId?:null]);
        shQuery($pdo,'INSERT INTO notifications(user_id,title,message) VALUES(?,?,?)',[$officer,$urgent?'Urgent shelter coordination':'Shelter Assistance assigned','Review '.$ref.' in Assistance Requests.']);
        $pdo->commit();
        unset($_SESSION[$draftKey],$_SESSION[$draftKey.'-token']);
        shMail($account['email']??null,'Application submitted and officer assigned');
        flash('success','Application submitted. Reference '.$ref);
        redirect($portal?$base.'&case='.$newId:'?route=assistance-application-review&id='.$newId);
    }catch(Throwable $ex){
        if($pdo->inTransaction()) $pdo->rollBack();
        if(!$ex instanceof DomainException) error_log('Shelter intake '.$ex->getCode().' line '.$ex->getLine());
        flash('danger',$ex instanceof DomainException?$ex->getMessage():'Submission failed. Check documents and form details.');
        redirect($base);
    }
}
$cases=shQuery($pdo,'SELECT a.id,a.reference_no,a.status FROM assistance_applications a JOIN disaster_shelter_applications s ON s.application_id=a.id WHERE a.beneficiary_id=? AND a.beneficiary_account_id=? ORDER BY a.id DESC',[$bid,$account['id']??null])->fetchAll();
$data['beneficiary_profile']=$profile;$data['beneficiary_account']=$account;
$data['beneficiary_services']=$services??[];$data['selected_service_id']=$selected;
include $projectRoot.'/app/Views/'.($portal?'beneficiary-account-layout':'layout').'.php';
include $projectRoot.'/app/Views/shelter-form.php';
if(!$portal) include $projectRoot.'/app/Views/end.php';
