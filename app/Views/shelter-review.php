<?php
$actions=shActions($a,$admin,$assigned,$assessor,$cashier,$owner,$policy,$funds);
$schedule=shSchedule($pdo,$a);
$duplicateCount=$restricted||$owner?0:shQuery($pdo,"SELECT COUNT(*) FROM disaster_shelter_applications s JOIN assistance_applications a ON a.id=s.application_id
    WHERE a.id<>? AND a.status NOT IN ('Cancelled','Disapproved') AND (s.incident_id=? OR (s.incident<>'' AND s.incident=?))
    AND (a.beneficiary_id=? OR s.household_id=? OR s.property_ref=?)",[$id,$a['incident_id'],$a['incident'],$a['beneficiary_id'],$a['household_id'],$a['property_ref']])->fetchColumn();
function shDisplay(array $fields): void {
    echo '<dl class="shgrid">';
    foreach($fields as $key=>$v){
        if($v===null||$v===''||$v===[])continue;
        echo '<div><dt>'.e($key).'</dt><dd>';
        if(is_array($v) && is_array(reset($v))) foreach($v as $row) shDisplay($row);
        else echo e(is_array($v)?implode(', ',$v):$v);
        echo '</dd></div>';
    }
    echo '</dl>';
}
?>
<link rel="stylesheet" href="<?=e(asset_url('assets/shelter.css'))?>">
<section class="card-panel shelter">
<?php if($owner): ?><a href="<?=e($base)?>">All shelter requests</a><?php endif ?>
<span class="eyebrow">SHELTER ASSISTANCE · <?=e($a['reference_no'])?></span>
<h2><?=e($a['first_name'].' '.$a['last_name'])?></h2>
<span class="badge bg-primary"><?=e($a['status'])?></span>
<?php if($a['priority']==='urgent'): ?><p class="alert alert-danger">Urgent accommodation coordination requested. Contact the designated relief team now. <?=e($policy['coordination'])?></p><?php endif ?>
<?php if($duplicateCount): ?><p class="alert alert-warning"><?=e($duplicateCount)?> possible related requests. Verify household, property and prior support separately.</p><?php endif ?>
<?php shDisplay(['Incident'=>$a['incident'],'Officer'=>$a['officer'].' #'.$a['officer_id'],'Housing assessment'=>$a['housing_status'],
    'Approval'=>$a['approval'],'Payroll'=>$a['payroll_reference'],'Batch status'=>$a['payroll_status'],'Payment'=>$a['payout_status'],
    'Requested'=>shPeso($a['requested_amount']),'Approved'=>shPeso($a['approved_amount']),'Released'=>shPeso($a['released_amount']??'0'),
    'Outstanding'=>shPeso($a['reservation']),'Recovery'=>$restricted?null:$a['recovery']]);
if($a['payout_date']) shDisplay(array_intersect_key($schedule,array_flip(['Date','Time','Location','Requirements'])));
if(!$restricted && $a['approved_amount'] && $a['status']!=='Cancelled'): ?>
<a class="btn btn-outline-primary" href="<?=e($url.'&print=intake')?>">Official intake form</a>
<?php endif; if(($admin||$cashier) && $a['payroll_id']): ?>
<a class="btn btn-outline-primary" href="<?=e($url.'&print=payroll')?>">Payroll and reconciliation</a>
<?php endif ?>
<details open><summary>Payment history and acknowledgment receipts</summary>
<?php foreach($payments as $p): ?><p><?=e($p['created_at'].' · '.shPeso($p['amount']).' · '.$p['transaction_reference'].($p['reversed_at']?' · REVERSED':''))?> <a href="<?=e($url.'&print=receipt&payment='.$p['id'])?>"><?=e($p['receipt_reference'])?></a></p><?php endforeach ?>
</details>
<?php if(!$restricted): ?>
<details open><summary>Timeline · <?=e($a['submitted_at'])?> · Submitted</summary>
<?php foreach($events as $event):
    $info=json_decode($event['details'],true);
    if($owner && in_array($event['action_name'],['Register allocation','Verify document','Reconcile','Submit payroll','Approve payroll'],true))continue; ?>
<p><strong><?=e($event['created_at'].' · '.$event['action_name'])?></strong>
<?php if(!$owner) echo e(' · '.$event['full_name'].' · '.$event['reference_no']); ?></p>
<?php shDisplay($owner?array_intersect_key($info,array_flip(['Public instructions','Appointment','Next appointment','Requirements'])):$info); endforeach ?>
</details>
<div class="d-flex flex-wrap gap-1 my-3">
<?php foreach($sections as $section=>$fields): if(!$fields)continue; ?>
<button class="btn btn-sm btn-outline-primary" type="button" data-panel="<?=e($section)?>"><?=e($section)?></button>
<?php endforeach ?></div>
<?php foreach($sections as $section=>$fields): if(!$fields)continue; ?>
<section data-content="<?=e($section)?>" hidden><h3><?=e($section)?></h3>
<?php shDisplay(array_intersect_key($answers,$fields)); ?></section>
<?php endforeach ?>
<script>
document.querySelectorAll('[data-panel]').forEach(button=>button.onclick=()=>{
 document.querySelectorAll('[data-content]').forEach(tab=>tab.hidden=tab.dataset.content!==button.dataset.panel);
 document.querySelectorAll('[data-panel]').forEach(b=>b.classList.toggle('active',b===button));
});
document.querySelector('[data-panel]').click();
</script>
<details><summary>Financial assessment and administrator approval</summary>
<?php shDisplay(['Estimated expenses'=>shPeso($a['expenses']),'Covered'=>shPeso($a['covered']),'Estimated need'=>shPeso($a['financial_need']),
    'Verified recovery expenses'=>shPeso($a['verified_cost']),'Classification'=>$a['classification'],'Approved purpose'=>$a['approved_type'],
    'Officer recommendation'=>$owner?null:shPeso($a['recommended_amount']),'Funding source'=>$a['funding_source']]); ?>
</details>
<details><summary>Supporting documents</summary>
<?php foreach($documents as $doc): ?><p><a href="<?=e($url.'&proof='.$doc['id'])?>"><?=e('#'.$doc['id'].' '.$doc['category'])?></a> · <?=e($doc['verification_status'])?></p><?php endforeach ?>
</details>
<?php else: shDisplay(array_intersect_key($answers,array_flip(['Representative name','Representative relationship']))); endif ?>
<h3>Available actions</h3>
<?php foreach($actions as $action=>$schema): ?>
<details><summary><?=e($action)?></summary>
<form method="post" enctype="multipart/form-data" onsubmit="return confirm(this.elements['action'].value==='Confirm cash payout'?'Confirm cash handed to '+this.elements['details[Receiving person]'].value+' · PHP '+this.elements['details[Current amount]'].value+'?':'Confirm this action? Payroll stage changes apply to the entire batch.')">
<?=csrf_field()?><input type="hidden" name="version" value="<?=e($a['version_no'])?>"><input type="hidden" name="action" value="<?=e($action)?>">
<div class="shgrid my-3">
<?php if($action==='Add documents'): foreach($requirements as $r): ?>
<label><?=e($r['name'])?><input class="form-control" type="file" accept=".pdf,.jpg,.jpeg,.png" name="proofs[<?=e($r['id'])?>]"></label>
<?php endforeach; endif ?>
<?php foreach($schema as $label=>$kind): $name=ltrim($label,'*');$required=$name!==$label?'required':'';$field='name="details['.e($name).']" '.$required;
if($kind==='cases'):
$eligible=shQuery($pdo,"SELECT a.id,a.reference_no,s.incident,s.barangay,s.classification,a.approved_amount FROM disaster_shelter_applications s
    JOIN assistance_applications a ON a.id=s.application_id WHERE s.fund_id=? AND a.status IN ('Approved','Partially Approved') AND a.id<>? AND s.reservation>0",[$a['fund_id'],$id])->fetchAll(PDO::FETCH_ASSOC); ?>
<div class="wide">Current application plus selected approvals from this allocation
<input class="form-control" placeholder="Filter by incident, barangay or damage" oninput="this.parentNode.querySelectorAll('label').forEach(l=>l.hidden=!l.textContent.toLowerCase().includes(this.value.toLowerCase()))">
<?php foreach($eligible as $other): ?><label class="d-block"><input type="checkbox" name="details[Additional cases][]" value="<?=e($other['id'])?>"> <?=e(implode(' · ',$other))?></label><?php endforeach ?></div>
<?php continue; endif ?>
<label><?=e($label)?> <?=$kind==='money'?'(PHP)':''?>
<?php if(is_array($kind)): ?><select class="form-select" <?=$field?>><option value="">Select</option>
<?php foreach(($kind['map']??$kind) as $k=>$v): ?><option value="<?=e(isset($kind['map'])?$k:$v)?>"><?=e($v)?></option><?php endforeach ?></select>
<?php elseif($kind==='area'): ?><textarea class="form-control" <?=$field?>></textarea>
<?php else: ?><input class="form-control" type="<?=e($kind==='money'?'text':$kind)?>" <?=$field?>>
<?php endif ?></label>
<?php endforeach ?></div>
<button class="btn btn-primary"><?=e($action)?></button></form></details>
<?php endforeach ?>
</section>
