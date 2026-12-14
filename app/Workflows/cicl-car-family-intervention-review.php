<?php
declare(strict_types=1);

$application=assistance_application_record($pdo,(int)($_GET['id']??0));
if(!$application){http_response_code(404);exit('Family Intervention application not found.');}
$isAdmin=has_role('Administrator');
$q=$pdo->prepare('SELECT 1 FROM officer_category_assignments WHERE user_id=? AND category_id=? AND unassigned_at IS NULL');
$q->execute([auth_user()['id'],(int)$application['category_id']]);
if(!$isAdmin&&!$q->fetchColumn()){http_response_code(403);exit('You are not authorized to review this confidential family record.');}
$id=(int)$application['id'];
$one=function(string $sql,array $params=[])use($pdo){$q=$pdo->prepare($sql);$q->execute($params);return $q->fetch()?:[];};
$many=function(string $sql,array $params=[])use($pdo){$q=$pdo->prepare($sql);$q->execute($params);return $q->fetchAll();};
$detail=$one('SELECT * FROM cicl_car_family_interventions WHERE application_id=?',[$id]);
$assessment=$one('SELECT * FROM cicl_car_family_assessments WHERE application_id=?',[$id]);
$plan=$one('SELECT * FROM cicl_car_family_intervention_plans WHERE application_id=?',[$id]);
$documents=$many('SELECT * FROM documents WHERE assistance_application_id=? ORDER BY id',[$id]);
$sessions=$many('SELECT * FROM cicl_car_family_sessions WHERE application_id=? ORDER BY id DESC',[$id]);
$visits=$many('SELECT * FROM cicl_car_family_home_visits WHERE application_id=? ORDER BY id DESC',[$id]);

function cicl_car_fi_status(PDO $pdo,array $application,string $next,int $userId,?string $remarks=null):void
{
    $pdo->prepare('UPDATE assistance_applications SET status=?,reviewed_by=?,reviewed_at=NOW(),approval_reason=? WHERE id=?')->execute([$next,$userId,$remarks?:null,(int)$application['id']]);
    $pdo->prepare('INSERT INTO assistance_application_history(application_id,old_status,new_status,changed_by,remarks) VALUES(?,?,?,?,?)')->execute([(int)$application['id'],$application['status'],$next,$userId,$remarks?:null]);
    audit($pdo,'cicl_car_family_status_'.$next,$application['reference_no'],['remarks'=>$remarks]);
}

if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();$action=(string)($_POST['fi_action']??'');$userId=(int)auth_user()['id'];$remarks=trim((string)($_POST['remarks']??''));
    try{
        if($action==='verify_document'){
            $status=(string)($_POST['verification_status']??'Pending');
            if(!in_array($status,['Pending','Verified','Invalid','Incomplete'],true))throw new RuntimeException('Invalid document status.');
            $pdo->prepare('UPDATE documents SET verification_status=?,verified_by=?,verified_at=NOW(),verification_remarks=? WHERE id=? AND assistance_application_id=?')->execute([$status,$userId,$remarks?:null,(int)$_POST['document_id'],$id]);
            flash('success','Document verification saved.');
        }elseif($action==='status'){
            $next=(string)($_POST['next_status']??'');
            $officer=['Under Family Assessment','Additional Information Required','Intervention Plan Prepared','Family Intervention Ongoing','Parenting Guidance Ongoing','For Progress Evaluation','Additional Intervention Required','For Reintegration Assessment','Returned to Officer'];
            $admin=['Approved','Disapproved','Returned to Officer'];
            if(($isAdmin&&!in_array($next,$admin,true))||(!$isAdmin&&!in_array($next,$officer,true)))throw new RuntimeException('That status transition is not available.');
            if(in_array($next,['Additional Information Required','Disapproved','Returned to Officer'],true)&&$remarks==='')throw new RuntimeException('Remarks are required.');
            cicl_car_fi_status($pdo,$application,$next,$userId,$remarks);flash('success','Family Intervention status updated.');
        }elseif($action==='assessment'&&!$isAdmin){
            $ref=$assessment['assessment_reference']??('CICLCAR-FI-ASSESS-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(3))));
            $sql='INSERT INTO cicl_car_family_assessments(application_id,assessment_reference,assessment_date,assessed_by,assessment_method,family_situation,identified_concerns,child_needs,parenting_assessment,family_strengths,support_system,safety_assessment,recommended_intervention,recommended_sessions,proposed_schedule,joint_session_safety,priority,recommendation,confidential_notes,remarks) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE assessment_date=VALUES(assessment_date),assessed_by=VALUES(assessed_by),assessment_method=VALUES(assessment_method),family_situation=VALUES(family_situation),identified_concerns=VALUES(identified_concerns),child_needs=VALUES(child_needs),parenting_assessment=VALUES(parenting_assessment),family_strengths=VALUES(family_strengths),support_system=VALUES(support_system),safety_assessment=VALUES(safety_assessment),recommended_intervention=VALUES(recommended_intervention),recommended_sessions=VALUES(recommended_sessions),proposed_schedule=VALUES(proposed_schedule),joint_session_safety=VALUES(joint_session_safety),priority=VALUES(priority),recommendation=VALUES(recommendation),confidential_notes=VALUES(confidential_notes),remarks=VALUES(remarks)';
            $pdo->prepare($sql)->execute([$id,$ref,$userId,$_POST['assessment_date']?:date('Y-m-d'),$_POST['assessment_method']??null,$_POST['family_situation']??null,$_POST['identified_concerns']??null,$_POST['child_needs']??null,$_POST['parenting_assessment']??null,$_POST['family_strengths']??null,$_POST['support_system']??null,$_POST['safety_assessment']??null,$_POST['recommended_intervention']??null,($_POST['recommended_sessions']??'')!==''?(int)$_POST['recommended_sessions']:null,$_POST['proposed_schedule']??null,$_POST['joint_session_safety']??null,$_POST['priority']??'Routine',$_POST['recommendation']??null,$_POST['confidential_notes']??null,$remarks?:null]);
            if($application['status']==='Family Intervention Submitted')cicl_car_fi_status($pdo,$application,'Under Family Assessment',$userId,'Family assessment started.');flash('success','Family assessment saved.');
        }elseif($action==='plan'&&!$isAdmin){
            $ref=$plan['plan_reference']??('CICLCAR-FI-PLAN-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(3))));
            $pdo->prepare('INSERT INTO cicl_car_family_intervention_plans(application_id,plan_reference,start_date,target_completion_date,identified_needs,goals,expected_outcomes,recommended_services,participants,responsible_officer,frequency,planned_sessions,monitoring_schedule,review_date,safety_considerations,status,remarks) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE identified_needs=VALUES(identified_needs),goals=VALUES(goals),expected_outcomes=VALUES(expected_outcomes),recommended_services=VALUES(recommended_services),participants=VALUES(participants),responsible_officer=VALUES(responsible_officer),frequency=VALUES(frequency),planned_sessions=VALUES(planned_sessions),monitoring_schedule=VALUES(monitoring_schedule),review_date=VALUES(review_date),safety_considerations=VALUES(safety_considerations),status=VALUES(status),remarks=VALUES(remarks)')->execute([$id,$ref,$_POST['start_date']?:null,$_POST['target_completion_date']?:null,$_POST['identified_needs']??null,$_POST['goals']??null,$_POST['expected_outcomes']??null,$_POST['recommended_services']??null,$_POST['participants']??null,$userId,$_POST['frequency']??null,($_POST['planned_sessions']??'')!==''?(int)$_POST['planned_sessions']:null,$_POST['monitoring_schedule']??null,$_POST['review_date']?:null,$_POST['safety_considerations']??null,'Active',$remarks?:null]);flash('success','Family intervention plan saved.');
        }elseif($action==='session'&&!$isAdmin){
            $ref='CICLCAR-FI-SES-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(3)));$pdo->prepare('INSERT INTO cicl_car_family_sessions(application_id,plan_id,session_reference,session_number,session_date,intervention_type,session_method,location,participants,facilitating_officer,attendance_status,intervention_provided,progress_observations,next_session_date,follow_up_required,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$id,$plan['id']??null,$ref,(int)($_POST['session_number']??1),$_POST['session_date']?:date('Y-m-d'),$_POST['intervention_type']??null,$_POST['session_method']??null,$_POST['location']??null,$_POST['participants']??null,$userId,$_POST['attendance_status']??'Attended',$_POST['intervention_provided']??null,$_POST['progress_observations']??null,$_POST['next_session_date']?:null,!empty($_POST['follow_up_required'])?1:0,$_POST['session_status']??'Completed']);flash('success','Family session saved.');
        }elseif($action==='home_visit'&&!$isAdmin){
            $pdo->prepare('INSERT INTO cicl_car_family_home_visits(application_id,scheduled_date,actual_date,assigned_officer,purpose,observations,recommendations,follow_up_required,next_visit_date,status,confidential_remarks) VALUES(?,?,?,?,?,?,?,?,?,?,?)')->execute([$id,$_POST['scheduled_date']?:null,$_POST['actual_date']?:null,$userId,$_POST['purpose']??null,$_POST['observations']??null,$_POST['recommendations']??null,!empty($_POST['follow_up_required'])?1:0,$_POST['next_visit_date']?:null,$_POST['visit_status']??'Scheduled',$_POST['confidential_remarks']??null]);flash('success','Home visitation record saved.');
        }else{throw new RuntimeException('That action is not available for your role.');}
    }catch(Throwable $e){flash('danger',$e instanceof RuntimeException?$e->getMessage():'Family Intervention update could not be saved.');}
    redirect('?route=assistance-application-review&id='.$id);
}
$data['cicl_car_fi_application']=$application;$data['cicl_car_fi_detail']=$detail;$data['cicl_car_fi_assessment']=$assessment;$data['cicl_car_fi_plan']=$plan;$data['cicl_car_fi_documents']=$documents;$data['cicl_car_fi_sessions']=$sessions;$data['cicl_car_fi_visits']=$visits;$title='Review CICL/CAR Family Intervention';include $projectRoot.'/app/Views/layout.php';include $projectRoot.'/app/Views/cicl-car-family-intervention-review.php';include $projectRoot.'/app/Views/end.php';exit;
