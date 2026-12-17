<?php
declare(strict_types=1);
require_once $projectRoot.'/app/Services/Shelter.php';
require_once $projectRoot.'/app/Services/ShelterActions.php';
$policy=json_decode(file_get_contents($projectRoot.'/config/shelter.json'),true,512,JSON_THROW_ON_ERROR);
$options=$policy['options'];
$sections=$policy['sections'];
$staffId=$portal?0:(int)auth_user()['id'];
$admin=!$portal && has_role('Administrator');
$walkIn=!$portal && $route==='assistance-applications';
$id=$portal?(int)($_GET['case']??0):($walkIn?0:(int)$_GET['id']);
if($walkIn){
    $profile=shQuery($pdo,"SELECT b.*,s.id service_id FROM beneficiaries b
        JOIN beneficiary_categories c ON c.id=b.category_id JOIN category_service_types s ON s.category_id=c.id
        JOIN officer_category_assignments o ON o.category_id=c.id AND o.user_id=? AND o.unassigned_at IS NULL
        WHERE b.reference_no=? AND b.status='active' AND c.name='Disaster-Affected Families/Individuals'
        AND s.name='Shelter Assistance' AND s.status='active'",[$staffId,$_GET['walkin']])->fetch();
    if(!$profile){flash('warning','Check the active disaster beneficiary reference and category assignment.');redirect('?route=assistance-applications');}
    $selected=(int)$profile['service_id'];
    $account=shQuery($pdo,'SELECT id,email FROM beneficiary_accounts WHERE beneficiary_id=? LIMIT 1',[$profile['id']])->fetch()?:[];
    $requirements=assistance_requirements($pdo,$selected);
}
$base=$portal?'?route=beneficiary-assistance&service_id='.$selected:($walkIn?'?route=assistance-applications&walkin='.rawurlencode($_GET['walkin']):'?route=assistance-application-review&id='.$id);
$url=$base.($portal && $id?'&case='.$id:'');
$title=$portal?'Apply Assistance':'Shelter Assistance';
$post=$_SERVER['REQUEST_METHOD']==='POST';
if($post){csrf_token();verify_csrf();}
header('Cache-Control: private, no-store');
if(!$id && ($portal||$walkIn)){
    require __DIR__.'/shelter-intake.php';
    return;
}
$a=shCase($pdo,$id);
$assigned=$a && !$portal && (int)$a['officer_id']===$staffId && aics_medical_authorized($pdo,$a);
$cashier=$a && !$portal && (int)$a['disburser']===$staffId && in_array($staffId,$policy['disbursers'],true);
$assessor=$assigned && in_array($staffId,$policy['assessors'],true);
$owner=$a && $portal && (int)$a['beneficiary_id']===(int)$profile['id'] && (int)$a['beneficiary_account_id']===(int)$account['id'];
if(!$a || !($owner||$admin||$assigned||$cashier)){
    http_response_code(403);exit('Shelter case unavailable.');
}
$answers=json_decode($a['answers'],true);
$restricted=!$assigned && !$admin && !$owner;
$requirements=$portal?$requirements:assistance_requirements($pdo,(int)$a['service_type_id']);
$documents=$restricted?[]:shQuery($pdo,'SELECT * FROM documents WHERE assistance_application_id=?',[$id])->fetchAll();
if(isset($_GET['proof'])){
    foreach($documents as $doc){
        if((int)$doc['id']!==(int)$_GET['proof']) continue;
        $file=$projectRoot.'/storage/documents/'.basename($doc['stored_name']);
        if(!is_file($file)) break;
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="proof-'.(int)$doc['id'].'.'.pathinfo($file,PATHINFO_EXTENSION).'"');
        header('Content-Type: application/octet-stream');
        readfile($file);exit;
    }
    http_response_code(404);exit;
}
$funds=shQuery($pdo,'SELECT *,allocation-reserved-spent available FROM disaster_shelter_funds WHERE active=1')->fetchAll();
if($post){
    try{
        $pdo->beginTransaction();
        $a=shCase($pdo,$id,true);
        shRequire($a['version_no']==($_POST['version']??-1) && isset($_POST['version']),'Case changed. Refresh before continuing.');
        require __DIR__.'/shelter-actions.php';
        $pdo->commit();
        foreach($notices as [$recipient,$stage]) shMail($recipient,$stage);
        flash('success','Shelter record updated.');
    }catch(Throwable $ex){
        if($pdo->inTransaction()) $pdo->rollBack();
        if(!$ex instanceof DomainException) error_log('Shelter action failed '.$ex->getCode().' line '.$ex->getLine());
        flash('danger',$ex instanceof DomainException?$ex->getMessage():'Could not save this action. Check the submitted details.');
    }
    redirect($url);
}
$events=shQuery($pdo,'SELECT e.*,u.full_name FROM disaster_shelter_events e JOIN users u ON u.id=e.actor WHERE application_id=? ORDER BY e.id',[$id])->fetchAll();
$payments=shQuery($pdo,'SELECT p.*,rv.created_at reversed_at,r.receipt_reference,u.full_name,v.full_name verifier FROM disaster_emergency_relief_payouts p
    LEFT JOIN disaster_shelter_reversals rv ON rv.payout_id=p.id JOIN disaster_emergency_relief_receipts r ON r.payout_id=p.id JOIN users u ON u.id=p.released_by
    JOIN users v ON v.id=p.verified_by WHERE payroll_entry_id=? ORDER BY p.id',[$a['entry_id']])->fetchAll();
if(isset($_GET['print'])){require $projectRoot.'/app/Views/shelter-print.php';exit;}
if($portal){$data['beneficiary_profile']=$profile;$data['beneficiary_account']=$account;}
include $projectRoot.'/app/Views/'.($portal?'beneficiary-account-layout':'layout').'.php';
include $projectRoot.'/app/Views/shelter-review.php';
if(!$portal) include $projectRoot.'/app/Views/end.php';
