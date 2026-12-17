<?php
$actions=shActions($a,$admin,$assigned,$assessor,$cashier,$owner,$policy,$funds);
$action=$_POST['action']??'';
shRequire(isset($actions[$action]));
$d=shActionData($actions[$action],$_POST['details']??[]);
$run=fn($sql,$params=[])=>shQuery($pdo,$sql,$params);
$next=$a['status'];
$amount=null;
$casesToUpdate=[$id=>$a];
$notices=[];
$stage=$action;
$balance=shCents($a['reservation']);
$batch=$a['payroll_id'];
$fundId=$a['fund_id'];
$today=date('Y-m-d');
$changeFund=function(int $reserve,int $spend)use($run,$fundId){
    $f=$run('SELECT * FROM disaster_shelter_funds WHERE id=? FOR UPDATE',[$fundId])->fetch();
    $reserved=shCents($f['reserved'],13)+$reserve;
    $spent=shCents($f['spent'],13)+$spend;
    shRequire($reserved>=0 && $spent>=0 && $reserved+$spent<=shCents($f['allocation'],13),'Budget mismatch.');
    $run('UPDATE disaster_shelter_funds SET reserved=?,spent=? WHERE id=?',[shDecimal($reserved),shDecimal($spent),$fundId]);
};
switch($action){
case 'Add documents':
    $files=$_FILES['proofs']??[];
    shRequire(in_array(UPLOAD_ERR_OK,$files['error']??[],true) && !array_diff(array_keys($files['name']),array_column($requirements,'id')),'Choose a document.');
    $store=$portal?'store_beneficiary_assistance_files':'store_assistance_proofs';
    $store($files,$projectRoot,$pdo,(int)$a['beneficiary_id'],$id);
    break;
case 'Verify document':
    shRequire($run('UPDATE documents SET verification_status=?,verified_by=?,verified_at=NOW(),verification_remarks=? WHERE assistance_application_id=? AND id=?',
        [$d['Finding'],$staffId,$d['Remarks'],$id,$d['Document ID']])->rowCount());
    break;
case 'Disaster verification':
    $next='Under Review';
    break;
case 'Request information':
    $next='Additional Requirements Needed';
    break;
case 'Schedule assessment':
case 'Technical verification':
    $run('UPDATE disaster_shelter_applications SET housing_status=? WHERE application_id=?',[$action==='Schedule assessment'?'Scheduled':'Awaiting Technical Verification',$id]);
    break;
case 'Housing assessment':
    shRequire($d['Assessment date']<=$today && (int)$d['Displaced people']<=(int)$d['Affected people'],'Check assessment date and counts.');
    $amount=$d['Verified expenses']!==''?$d['Verified expenses']:null;
    $run('UPDATE disaster_shelter_applications SET property_ref=?,classification=?,verified_cost=?,housing_status=? WHERE application_id=?',
        [$d['Property reference'],$d['Classification'],$amount,$d['Further verification']==='Yes'?'Awaiting Technical Verification':'Verified',$id]);
    $next='For Assessment';
    break;
case 'Recommend':
    $amount=$d['Recommended amount']?:null;
    shRequire(($amount && shCents($amount)>0)||str_starts_with($d['Recommendation'],'Recommend Disapproval'),'Enter a positive recommendation or document disapproval.');
    $run('UPDATE assistance_applications SET officer_reviewed_by=?,officer_reviewed_at=NOW(),recommended_amount=?,officer_remarks=? WHERE id=?',[$staffId,$amount,$d['Basis'],$id]);
    $next='For Approval';
    foreach($run("SELECT u.id FROM users u JOIN roles r ON r.id=u.role_id WHERE r.name='Administrator' AND u.status='active'")->fetchAll(PDO::FETCH_COLUMN) as $uid)
        assistance_application_notice($pdo,(int)$uid,'Shelter approval pending',$a['reference_no']);
    break;
case 'Register allocation':
    $amount=$d['Allocation'];
    shRequire(shCents($amount,13)>0 && preg_match('/^[1-9]\d{3}$/',$d['Fiscal year']),'Check allocation and year.');
    if($d['Award limit']!=='') shRequire(shCents($d['Award limit'])>0);
    $run('INSERT INTO disaster_shelter_funds(reference_no,source_name,fiscal_year,allocation,award_limit,installments,created_by) VALUES(?,?,?,?,?,?,?)',
        [$d['Budget reference'],$d['Funding source'],$d['Fiscal year'],$amount,$d['Award limit']?:null,(int)($d['Allow installments']==='Yes'),$staffId]);
    break;
case 'Return':
case 'Require technical review':
case 'Disapprove':
case 'Pending Available Funds':
case 'Approve':
    $next=match($action){'Approve'=>$d['Decision'],'Disapprove'=>'Disapproved','Pending Available Funds'=>$action,default=>'Returned for Reassessment'};
    if($action==='Require technical review') $run("UPDATE disaster_shelter_applications SET housing_status='Awaiting Technical Verification' WHERE application_id=?",[$id]);
    if($action==='Approve'){
        shRequire(!$fundId && $a['housing_status']==='Verified' && $a['officer_reviewed_by'] && $staffId!==(int)$a['officer_reviewed_by']);
        foreach($requirements as $r) if($r['is_required'])
            shRequire($run("SELECT id FROM documents WHERE assistance_application_id=? AND category=? AND verification_status='Verified'",[$id,$r['name']])->fetchColumn(),'Verify required documents before approval.');
        $amount=$d['Final amount'];
        $n=shCents($amount);
        shRequire($n>0,'Approval must be positive.');
        shRequire($amount===$a['recommended_amount'] || $d['Adjustment reason']!=='','Document the adjustment.');
        $f=$run('SELECT *,allocation-reserved-spent available FROM disaster_shelter_funds WHERE id=? AND active=1 FOR UPDATE',[$d['Fund']])->fetch();
        shRequire($f && shCents($f['available'],13)>=$n,'Insufficient available funds.');
        shRequire(!$f['award_limit'] || $n<=shCents($f['award_limit']) || $d['Limit exception authorization']!=='','Document authorized exception.');
        $run('UPDATE disaster_shelter_funds SET reserved=reserved+? WHERE id=?',[$amount,$f['id']]);
        $run('UPDATE disaster_shelter_applications SET reservation=?,fund_id=?,approved_type=? WHERE application_id=?',[$amount,$f['id'],$d['Approved type'],$id]);
        $stage=$next.' · Official intake available';
    }
    $run('UPDATE disaster_shelter_applications SET approval=? WHERE application_id=?',[$next,$id]);
    $run('UPDATE assistance_applications SET admin_reviewed_by=?,admin_reviewed_at=NOW(),admin_remarks=?,approved_amount=? WHERE id=?',[$staffId,$d['Remarks'],$amount,$id]);
    break;
case 'Create payroll':
    $source=$run('SELECT source_name FROM disaster_shelter_funds WHERE id=?',[$fundId])->fetchColumn();
    $run('INSERT INTO disaster_emergency_relief_payroll_batches(payroll_reference,funding_source,created_by) VALUES(?,?,?)',[shRef('PAY'),$source,$staffId]);
    $batch=(int)$pdo->lastInsertId();
    $run('INSERT INTO disaster_shelter_schedules(payroll_id,fund_id,remarks) VALUES(?,?,?)',[$batch,$fundId,$d['Remarks']]);
    foreach($d['Additional cases'] as $other) $casesToUpdate[$other]=shCase($pdo,$other,true);
    foreach($casesToUpdate as $cid=>$item){
        shRequire($item && !$item['entry_id'] && $item['fund_id']===$fundId && in_array($item['status'],['Approved','Partially Approved'],true) && shCents($item['reservation'])>0,'Only approved unpaid cases on this allocation may be included.');
        $run('INSERT INTO disaster_emergency_relief_payroll_entries(payroll_id,application_id,approved_amount) VALUES(?,?,?)',[$batch,$cid,$item['approved_amount']]);
    }
    $next='Included in Payroll';
    break;
case 'Submit payroll':
case 'Approve payroll':
case 'Schedule payroll':
case 'Ready for collection':
case 'Reconcile':
    $casesToUpdate=[];
    foreach($run("SELECT application_id FROM disaster_emergency_relief_payroll_entries WHERE payroll_id=? AND status<>'Removed' FOR UPDATE",[$batch])->fetchAll(PDO::FETCH_COLUMN) as $cid)
        $casesToUpdate[$cid]=shCase($pdo,(int)$cid,true);
    if($action==='Reconcile') $casesToUpdate[$id]=$a;
    if($action==='Submit payroll') $run("UPDATE disaster_emergency_relief_payroll_batches SET status='For Review' WHERE id=?",[$batch]);
    if($action==='Approve payroll') $run("UPDATE disaster_emergency_relief_payroll_batches SET status='Approved',approved_by=?,approved_at=NOW() WHERE id=?",[$staffId,$batch]);
    if($action==='Schedule payroll'){
        $uid=(int)$d['Disburser user ID'];
        foreach($casesToUpdate as $item) shRequire($uid!==(int)$item['officer_id'],'Select a disburser separate from the assigned verifier.');
        shRequire($d['Date']>=$today && in_array($uid,$policy['disbursers'],true) && $run("SELECT id FROM users WHERE id=? AND status='active'",[$uid])->fetchColumn(),'Select an authorized disburser and valid date.');
        $run("UPDATE disaster_emergency_relief_payroll_batches SET status='Scheduled',payout_date=?,payout_location=? WHERE id=?",[$d['Date'],$d['Location'],$batch]);
        $run('UPDATE disaster_shelter_schedules SET payout_time=?,disburser=? WHERE payroll_id=?',[$d['Time'],$uid,$batch]);
        assistance_application_notice($pdo,$uid,'Shelter payroll assigned','Open ?route=assistance-application-review&id='.$id);
        $next='Payout Scheduled';
    }
    if($action==='Ready for collection'){
        $run("UPDATE disaster_emergency_relief_payroll_batches SET status='Payout Ongoing' WHERE id=?",[$batch]);
        $next='Ready for Payout';
    }
    if($action==='Reconcile'){
        $gap=$run('SELECT SUM(approved_amount-released_amount) FROM disaster_emergency_relief_payroll_entries WHERE payroll_id=?',[$batch])->fetchColumn();
        shRequire(shCents($gap,13)===shCents($d['Returned funds'],13),'Returned amount must match unused funds.');
        foreach($casesToUpdate as $item) shRequire(shCents($item['reservation'])===0,'Resolve outstanding amounts before reconciliation.');
        $run('UPDATE disaster_shelter_schedules SET returned=? WHERE payroll_id=?',[$d['Returned funds'],$batch]);
        $run("UPDATE disaster_emergency_relief_payroll_batches SET status='Reconciled' WHERE id=?",[$batch]);
    }
    break;
case 'Cancel balance':
    $amount=$a['reservation'];
    $changeFund(-$balance,0);
    $run("UPDATE disaster_shelter_applications SET reservation=0,payout_status='Cancelled' WHERE application_id=?",[$id]);
    if($batch) $run("UPDATE disaster_emergency_relief_payroll_entries SET status='Removed' WHERE application_id=?",[$id]);
    $next='Cancelled';
    break;
case 'Unclaimed':
    $amount=$a['reservation'];
    $run("UPDATE disaster_emergency_relief_payroll_entries SET status='Unclaimed' WHERE application_id=?",[$id]);
    $run("UPDATE disaster_shelter_applications SET payout_status='Unclaimed' WHERE application_id=?",[$id]);
    $next='Unclaimed';
    break;
case 'Authorize next release':
    shRequire($d['Date']>=$today,'Select a current or future date.');
    $next='Payout Rescheduled';
    $run("UPDATE disaster_shelter_applications SET payout_status='Ready for collection' WHERE application_id=?",[$id]);
    break;
case 'Reverse latest payout':
    $last=$run('SELECT p.* FROM disaster_emergency_relief_payouts p LEFT JOIN disaster_shelter_reversals r ON r.payout_id=p.id WHERE p.payroll_entry_id=? AND r.payout_id IS NULL ORDER BY p.id DESC LIMIT 1 FOR UPDATE',[$a['entry_id']])->fetch();
    shRequire($last && $last['transaction_reference']===$d['Transaction reference'] && (int)$last['released_by']!==$staffId,'Check latest unreversed reference and independent authorization.');
    $amount=$last['amount'];
    $n=shCents($amount);
    $run('INSERT INTO disaster_shelter_reversals(payout_id,reference_no,amount,reason,authorized_by) VALUES(?,?,?,?,?)',[$last['id'],shRef('REV'),$amount,$d['Return or correction authorization'],$staffId]);
    $changeFund($n,-$n);
    $run("UPDATE disaster_emergency_relief_payroll_entries SET status='Unclaimed',released_amount=? WHERE id=?",[shDecimal(shCents($a['released_amount'])-$n),$a['entry_id']]);
    $run("UPDATE disaster_shelter_applications SET payout_status='Unclaimed',reservation=? WHERE application_id=?",[shDecimal($balance+$n),$id]);
    $next='Unclaimed';
    break;
case 'Verify receiver':
case 'Confirm cash payout':
    $schedule=shSchedule($pdo,$a);
    shRequire($schedule['Date']<=$today && $a['entry_id'] && $a['payroll_status']==='Payout Ongoing','Check payout schedule.');
    $amount=$d['Current amount'];
    $n=shCents($amount);
    $released=shCents($a['released_amount']);
    $confirmed=$run('SELECT COALESCE(SUM(p.amount),0.00) FROM disaster_emergency_relief_payouts p LEFT JOIN disaster_shelter_reversals r ON r.payout_id=p.id WHERE p.payroll_entry_id=? AND r.payout_id IS NULL',[$a['entry_id']])->fetchColumn();
    shRequire(shCents($confirmed)===$released && $released+$balance===shCents($a['approved_amount']) && $n>0 && $n<=$balance,'Invalid amount or outstanding balance.');
    shRequire($n===$balance || $run('SELECT installments FROM disaster_shelter_funds WHERE id=?',[$fundId])->fetchColumn(),'This funding source requires full payment.');
    $representative=$d['Receiver']!=='Beneficiary';
    $receiver=$representative?$answers['Representative name']:trim($a['first_name'].' '.$a['last_name']);
    shRequire($receiver===$d['Receiving person'] && (!$representative || ($d['Representative authorization reference']!=='' && $d['Relationship']===$answers['Representative relationship'])),'Confirm registered receiver and representative authorization.');
    if($action==='Verify receiver'){
        $d['Version']=(int)$a['version_no']+1;
        assistance_application_notice($pdo,(int)$a['disburser'],'Shelter collection verified',$a['reference_no']);
        break;
    }
    $verification=$run("SELECT actor,details FROM disaster_shelter_events WHERE application_id=? AND action_name='Verify receiver' ORDER BY id DESC LIMIT 1",[$id])->fetch();
    $verified=json_decode($verification['details']??'{}',true);
    shRequire(($verified['Version']??null)===(int)$a['version_no'],'The assigned officer must verify this release before confirmation.');
    foreach(['Current amount','Receiver','Receiving person','Relationship','Representative authorization reference'] as $field)
        shRequire($verified[$field]===$d[$field],'Payment details must match the officer verification.');
    $verifier=(int)$verification['actor'];
    shRequire($verifier!==$staffId && $verifier===(int)$a['officer_id'] && $run("SELECT id FROM users WHERE id=? AND status='active'",[$verifier])->fetchColumn(),'Assigned officer must independently verify collection.');
    $run('INSERT INTO disaster_emergency_relief_payouts(payroll_entry_id,transaction_reference,amount,payout_date,payout_location,receiving_person,relationship_to_beneficiary,representative_verification_status,released_by,verified_by,remarks) VALUES(?,?,?,?,?,?,?,?,?,?,?)',
        [$a['entry_id'],shRef('TX'),$amount,$today,$schedule['Location'],$receiver,$d['Relationship'],$representative?'Verified':null,$staffId,$verifier,$d['Remarks']]);
    $run('INSERT INTO disaster_emergency_relief_receipts(payout_id,receipt_reference,generated_by) VALUES(?,?,?)',[$pdo->lastInsertId(),shRef('AR'),$staffId]);
    $changeFund(-$n,$n);
    $next=$balance===$n?'Fully Paid':'Partially Paid';
    $stage=$next;
    $run('UPDATE disaster_emergency_relief_payroll_entries SET status=?,released_amount=? WHERE id=?',[$n===$balance?'Paid':'Partially Paid',shDecimal($released+$n),$a['entry_id']]);
    $run('UPDATE disaster_shelter_applications SET payout_status=?,reservation=? WHERE application_id=?',[$next,shDecimal($balance-$n),$id]);
    break;
case 'Monitoring':
    shRequire($d['Monitoring date']<=$today && ($d['Follow up']==='No'||$d['Next appointment']>$d['Monitoring date']),'Check monitoring and follow-up dates.');
    $amount=$a['released_amount'];
    $run('UPDATE disaster_shelter_applications SET recovery=? WHERE application_id=?',[$d['Recovery'],$id]);
    break;
case 'Complete':
    $approval=$run("SELECT details FROM disaster_shelter_events WHERE application_id=? AND action_name='Approve' ORDER BY id DESC LIMIT 1",[$id])->fetchColumn();
    shRequire($a['recovery'] || (json_decode($approval,true)['Monitoring required']??'Yes')==='No','Record required monitoring first.');
    $next='Completed';
    break;
default: throw new DomainException('Invalid action.');
}
foreach($casesToUpdate as $cid=>$item){
    $status=$action==='Reconcile'?$item['status']:$next;
    if($action==='Ready for collection') $run("UPDATE disaster_shelter_applications SET payout_status='Ready for collection' WHERE application_id=?",[$cid]);
    $run('UPDATE disaster_shelter_applications SET version_no=version_no+1 WHERE application_id=?',[$cid]);
    if($staffId) shEvent($pdo,(int)$cid,$staffId,$action,$d,$action==='Create payroll'?$item['approved_amount']:$amount);
    if($status!==$item['status']) $run('UPDATE assistance_applications SET status=? WHERE id=?',[$status,$cid]);
    $run('INSERT INTO assistance_application_history(application_id,old_status,new_status,changed_by,remarks) VALUES(?,?,?,?,?)',[$cid,$item['status'],$status,$staffId?:null,$action]);
    if($staffId!==(int)$item['officer_id']) assistance_application_notice($pdo,(int)$item['officer_id'],'Shelter Assistance update',$item['reference_no'].' · '.$action);
    if(!in_array($action,['Register allocation','Verify document','Reconcile','Submit payroll','Approve payroll'],true)) $notices[]=[$item['email'],$stage];
}
