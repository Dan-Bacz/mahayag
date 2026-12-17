<?php
require_once $projectRoot.'/app/Services/Shelter.php';
$year=(int)($_GET['year']??date('Y'));
$month=(int)($_GET['month']??date('n'));
if($year<1900||$year>9998||$month<0||$month>12){http_response_code(400);exit('Invalid period.');}
$start=sprintf('%04d-%02d-01',$year,$month?:1);
$end=date('Y-m-d',strtotime($start.($month?' +1 month':' +1 year')));
$filters=['barangay'=>'s.barangay','incident'=>'s.incident','damage'=>'s.classification','purpose'=>'s.approved_type',
    'source'=>'f.source_name','payroll'=>'t.status','payout'=>'s.payout_status'];
$where=[];$params=[$start,$end,$start,$end,$start,$end,$start,$end];
foreach($filters as $key=>$column) if(($_GET[$key]??'')!==''){
    $where[]=$column.'=?';$params[]=$_GET[$key];
}
if(!has_role('Administrator')){
    $where[]='s.officer_id=? AND EXISTS(SELECT 1 FROM officer_category_assignments o WHERE o.user_id=s.officer_id AND o.category_id=a.category_id AND o.unassigned_at IS NULL)';
    $params[]=auth_user()['id'];
}
$sql="SELECT a.beneficiary_id,a.submitted_at,a.requested_amount,a.recommended_amount,a.approved_amount,a.status,s.*,
    u.full_name,f.source_name,p.approved_amount payroll_amount,paid.actual,adjustments.reversed,ev.visits,ev.assessments,ev.repairs,ev.support
    FROM disaster_shelter_applications s JOIN assistance_applications a ON a.id=s.application_id JOIN users u ON u.id=s.officer_id
    LEFT JOIN disaster_shelter_funds f ON f.id=s.fund_id
    LEFT JOIN disaster_emergency_relief_payroll_entries p ON p.application_id=a.id
    LEFT JOIN disaster_emergency_relief_payroll_batches t ON t.id=p.payroll_id
    LEFT JOIN (SELECT payroll_entry_id,SUM(amount) actual FROM disaster_emergency_relief_payouts
        WHERE payout_date>=? AND payout_date<? GROUP BY payroll_entry_id) paid ON paid.payroll_entry_id=p.id
    LEFT JOIN (SELECT p.payroll_entry_id,SUM(r.amount) reversed FROM disaster_shelter_reversals r
        JOIN disaster_emergency_relief_payouts p ON p.id=r.payout_id
        WHERE r.created_at>=? AND r.created_at<? GROUP BY p.payroll_entry_id) adjustments ON adjustments.payroll_entry_id=p.id
    LEFT JOIN (SELECT application_id,SUM(action_name='Monitoring') visits,SUM(action_name='Housing assessment') assessments,
        MAX(action_name='Monitoring' AND JSON_UNQUOTE(JSON_EXTRACT(details,'$.Recovery'))='Repair Completed') repairs,
        MAX(action_name='Monitoring' AND JSON_UNQUOTE(JSON_EXTRACT(details,'$.Recovery'))='Additional Support Required') support
        FROM disaster_shelter_events WHERE created_at>=? AND created_at<? GROUP BY application_id) ev ON ev.application_id=a.id
    WHERE ((a.submitted_at>=? AND a.submitted_at<?) OR paid.actual IS NOT NULL OR adjustments.reversed IS NOT NULL OR ev.application_id IS NOT NULL)";
$records=shQuery($pdo,$sql.($where?' AND '.implode(' AND ',$where):''),$params);
$stats=array_fill_keys(['Applications','Approved','Disapproved','Pending','Housing assessments','Monitoring activities','Temporary accommodation','Repair','Reconstruction','Fully paid','Partially paid'],0);
$unique=array_fill_keys(['Families served','Affected individuals served','Verified totally damaged properties','Verified partially damaged properties','Displaced households','Completed repairs','Additional support households'],[]);
$money=array_fill_keys(['Requested','Recommended','Approved amount','Payroll','Actual cash released','Reversed in period','Unclaimed','Outstanding'],0);
$groups=[];
foreach($records as $row){
    $family=$row['household_id']?'h'.$row['household_id']:'b'.$row['beneficiary_id'];
    $stats['Housing assessments']+=(int)$row['assessments'];
    $stats['Monitoring activities']+=(int)$row['visits'];
    if($row['repairs'])$unique['Completed repairs'][$row['property_ref']]=1;
    if($row['support'])$unique['Additional support households'][$family]=1;
    $cash=shCents($row['actual']??'0',13);
    $money['Actual cash released']+=$cash;
    $reversed=shCents($row['reversed']??'0',13);
    $money['Reversed in period']+=$reversed;
    if($cash>$reversed){
        $unique['Families served'][$family]=1;
        $members=json_decode($row['answers'],true)['members'];
        $affected=array_filter($members,fn($m)=>!empty($m['Affected'])&&!empty($m['Name']));
        if(!$affected)$unique['Affected individuals served']['b'.$row['beneficiary_id']]=1;
        foreach($affected as $m)$unique['Affected individuals served'][$family.strtolower(trim($m['Name'])).$m['Birthdate']]=1;
    }
    $submitted=$row['submitted_at']>=$start && $row['submitted_at']<$end;
    foreach(['barangay','incident','classification','source_name','full_name'] as $field){
        $label=str_replace('_',' ',$field).' · '.($row[$field]?:'Unspecified');
        $groups[$label]??=[0,0];$groups[$label][0]+=(int)$submitted;$groups[$label][1]+=$cash;
    }
    if(!$submitted) continue;
    $stats['Applications']++;
    if($row['approved_amount']) $stats['Approved']++;
    elseif($row['status']==='Disapproved') $stats['Disapproved']++;
    elseif($row['status']!=='Cancelled') $stats['Pending']++;
    if($row['housing_status']==='Verified' && in_array($row['classification'],['Totally Damaged','Partially Damaged'],true))
        $unique['Verified '.strtolower($row['classification']).' properties'][$row['property_ref']]=1;
    if(in_array($row['displaced'],['Yes','Partially Displaced'],true))$unique['Displaced households'][$family]=1;
    foreach(['Temporary accommodation','Repair','Reconstruction'] as $label)if(stripos($row['approved_type']??'',$label)!==false)$stats[$label]++;
    foreach(['Fully paid','Partially paid'] as $label)if(strcasecmp($row['payout_status'],$label)===0)$stats[$label]++;
    foreach(['Requested'=>'requested_amount','Recommended'=>'recommended_amount','Approved amount'=>'approved_amount','Payroll'=>'payroll_amount','Outstanding'=>'reservation'] as $label=>$key)
        if($row[$key]!==null)$money[$label]+=shCents($row[$key],13);
    if($row['payout_status']==='Unclaimed') $money['Unclaimed']+=shCents($row['reservation']);
}
$module['title']='Shelter Assistance · '.$start.' through '.date('Y-m-d',strtotime($end.' -1 day'));
$module['subtitle']='Current status and amounts for applications submitted in the period. Cash and families served use actual payout dates. Assessments and monitoring use activity dates.';
$module['columns']=['Measure'=>'metric','Count'=>'count','PHP'=>'amount'];
$module['rows']=[];
foreach($stats+array_map('count',$unique) as $label=>$n)$module['rows'][]=['metric'=>$label,'count'=>$n,'amount'=>''];
foreach($money as $label=>$n)$module['rows'][]=['metric'=>$label,'count'=>'','amount'=>shDecimal($n)];
$net=$money['Actual cash released']-$money['Reversed in period'];
$module['rows'][]=['metric'=>'Net cash movement','count'=>'','amount'=>($net<0?'-':'').shDecimal(abs($net))];
foreach($groups as $label=>[$n,$cash])$module['rows'][]=['metric'=>$label,'count'=>$n,'amount'=>shDecimal($cash)];
if(has_role('Administrator'))foreach($pdo->query('SELECT reference_no,allocation-reserved-spent available FROM disaster_shelter_funds WHERE active=1') as $f)
    $module['rows'][]=['metric'=>'Available now · '.$f['reference_no'],'count'=>'','amount'=>$f['available']];
$module['metrics']=[];
$module['links']=[];
foreach(['pdf','xlsx'] as $format)$module['links'][]=['label'=>'Export '.strtoupper($format),'href'=>'?'.http_build_query(['export'=>$format]+$_GET)];
