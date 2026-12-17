<?php
function adPane($label){
    echo '<section data-pane="'.e($label).'"><h2>'.e($label).'</h2>';
}
function adHistory($actions,$events,$full=true){
    global $catalog,$lines;
    foreach($events as $event){
        if(!in_array($event['action_name'],$actions,true)) continue;
        $d=json_decode($event['details'],true);
        echo '<details><summary>'.e($event['created_at'].' · '.$event['action_name'].' · '.$catalog[$lines[$event['request_id']]['item_id']]['item_name'].' · '.$event['reference_no']).'</summary>';
        if($full) adShow(['Recorded by'=>$event['full_name'],'Quantity'=>$event['quantity'],'Related issue'=>$event['issue_id'],'Follow-up'=>$event['due_date']]+$d);
        else adShow(array_intersect_key($d,array_flip(['Location','Method','Appointment','Instructions','Device','Serial','Model','Unit','Specification','Size','Condition'])));
        echo '</details>';
    }
}
function adActionForm($name,$r){
    global $policy,$catalog,$distributors,$events,$case,$inventory,$requirements;
    $id=$r['id'];
    echo '<details><summary>'.e($name.' · '.$catalog[$r['item_id']]['item_name']).'</summary>';
    adForm($name,$id);
    if($name==='Assess'){
        foreach($policy['requiredDocumentsByDevice'][$catalog[$r['item_id']]['item_name']]??[] as $label)
            echo '<p>Verify or document an alternative · '.e($label).'</p>';
        adField('item','Recommended device',adOptions(),$r['item_id'],true);
        adField('quantity','Recommended quantity','number',$r['requested'],true);
        adField('spec','Recommended specification','text','',true);
        echo '<p>Verify eligibility, supporting documents or approved alternatives and prior issues. Use qualified assessment for clinical specifications.</p>';
    }
    if($name==='Professional') adField('suitable','I confirm professional suitability. Leave unchecked to return for reassessment.','check');
    if($name==='Decision'){
        echo '<p>Review the officer’s recommendation and verified specifications in the overview.</p>';
        adField('quantity','Approved quantity for approval decisions','number',$r['recommended']);
        adField('distributor','Distribution officer (physical devices)',$distributors);
        echo '<p>Only the assessed specification can be approved. Return to the officer for changes.</p>';
    }
    if($name==='Reserve'){
        $options=[];
        foreach(adQuery("SELECT b.*,x.* FROM material_inventory_batches b JOIN senior_device_assets x ON x.batch_id=b.id
            WHERE b.item_id=? AND b.status='active' AND b.available_quantity>b.reserved_quantity ORDER BY b.date_received",[$r['item_id']]) as $b)
            $options[$b['id']]=implode(' · ',[$b['asset_ref'],$b['model'],$b['serial_no'],$b['specification'],$b['device_size'],$b['storage_location'],($b['available_quantity']-$b['reserved_quantity']).' free']);
        adField('batch','Compatible asset or batch',$options,'',true);
        adField('quantity','Quantity to reserve','number',1,true);
    }
    if($name==='Wait') adField('expected','Expected availability if confirmed','date');
    if($name==='Inspect'||$name==='Fit') adField('passed',$name==='Fit'?'Personal fitting completed and suitability verified':'Inspected and passed condition and specification checks','check','',true);
    if($name==='Release'){
        adField('quantity','Physical quantity handed over','number',$r['reserved'],true);
        adField('verifier','Witnessing verifier',$distributors,'',true);
        echo '<p>Verify identity and written authority for representative collection. Confirm only after physical handover, orientation and signed acknowledgment.</p>';
    }
    if(in_array($name,['Monitor','Repair'],true)){
        $issues=[];
        foreach($events as $event) if($event['action_name']==='Release' && $event['request_id']==$id) $issues[$event['id']]=$event['reference_no'].' · '.$event['created_at'];
        adField('issue','Distribution reference',$issues,'',true);
    }
    if($name==='RepairDecision'){
        $repairs=[];
        foreach($events as $event) if($event['action_name']==='Repair' && $event['request_id']==$id) $repairs[$event['id']]=$event['reference_no'];
        adField('repair','Repair request',$repairs,'',true);
    }
    if($name==='Supplement') adUpload();
    adGroup($policy['actions'][$name]??[],'fields',[],adRequired($name));
    adField('reason',match($name){'Clarify'=>'Instructions visible to applicant','Supplement'=>'Additional information','Assess','Decision'=>'Reason for any adjustment',default=>'Details and remarks'},'textarea','',in_array($name,['Cancel','Clarify','Supplement','Unreserve','Unclaimed','Wait','Inspect','Fit','Complete'],true));
    adButton('Confirm '.$name);
    echo '</details>';
}
?>
<h2><?=e($case['reference_no'])?> · <?=e($case['status'])?></h2>
<?php if(!$portal && $admin){
    adForm('Assign');adField('officer','Assigned Senior Citizens officer',$officers,$case['officer_id'],true);adButton('Save assignment');
}?>
<nav class="ad-tabs" aria-label="Application sections"></nav>
<?php adPane('Assistance overview');
adShow(['Senior citizen'=>$case['senior'],'Beneficiary reference'=>$case['beneficiary_ref'],'Officer'=>$case['officer']?:'Awaiting assignment','Submitted'=>$case['submitted_at']]);
if($assigned||$admin){
    $reg=$answers['Registration'];
    if($case['age_years']===null||$case['age_years']<$policy['minimumAge']||$reg['Membership Status']!=='Registered'||$reg['Registered senior citizen']!=='Yes'||!($reg['Senior Citizen ID Number']||$reg['Office for Senior Citizens Affairs (OSCA) ID Number']))
        echo '<p class="status wait">Verify age, registration and alternative identification.</p>';
}
$approved=false;
$groups=['Officer assessment'=>['Assess','Clarify','Supplement','Appointment'],'Professional recommendation'=>['Professional'],'Administrator approval'=>['Decision','Cancel'],
    'Inventory allocation'=>['Reserve','Unreserve'],'Waiting list'=>['Wait'],'Device preparation'=>['Inspect','Prepare'],'Device fitting'=>['Fit'],
    'Distribution records'=>['Schedule','Unclaimed','Release'],'Device acknowledgment'=>[],'Follow-up monitoring'=>['Monitor','Complete'],'Repair and replacement history'=>['Repair','RepairDecision'],'Referrals'=>['Refer']];
$available=[];
foreach($lines as $lineId=>$r){
    $available[$lineId]=adAllowed($r);
    $item=$catalog[$r['item_id']];
    $approved=$approved||($r['approved'] && $r['stage']!=='Cancelled' && !$item['referral']);
    echo '<article><h3>'.e($item['item_name']).' <span class="status '.($r['waiting_since']?'wait':'').'">'.e($r['stage']).'</span></h3>';
    adShow(['Requested device'=>$catalog[$r['requested_item']]['item_name'],'Unit'=>$item['default_unit'],'Requested'=>$r['requested'],'Recommended'=>$r['recommended'],
        'Approved'=>$r['approved'],'Reserved'=>$r['reserved'],'Released'=>$r['released'],'Remaining'=>$r['approved']?$r['approved']-$r['released']:null,
        'Specification'=>!$portal||$r['approved']?$r['specification']:null,'Size'=>!$portal||$r['approved']?$r['device_size']:null,
        'Fitting needed'=>$r['fitting']?'Yes':'No','Appointment'=>$r['appointment'],'Location'=>$r['location'],'Method'=>$r['method'],'Instructions'=>$r['instructions'],
        'Approver'=>$r['administrator'],'Distribution officer'=>$distributors[$r['distributor']]??null,'Waiting since'=>$r['waiting_since']]);
    if($admin && $r['recommended']){
        foreach($events as $review){
            if($review['request_id']==$lineId && $review['action_name']==='Assess'){
                adShow(array_intersect_key(json_decode($review['details'],true),array_flip(['Officer Recommendation','Recommended Distribution Method','Proposed Distribution Schedule','Follow-up Monitoring Required','reason'])));
                break;
            }
        }
    }
    if(($admin||$assigned) && $r['recommended']) adShow(['Officer recommendation'=>$r['recommended'].' × '.$item['item_name'],'Professional verification'=>$r['professional']?($r['cleared']?'Confirmed':'Pending'):'Not required','Approval status'=>$r['approved']?($r['approved']<max($r['requested'],$r['recommended'])?'Partial':'Approved'):'Pending']);
    if(!$portal) adShow(['Availability'=>$item['referral']?'Referral':(int)$item['free'],'Asset'=>$r['asset_ref'],'Serial'=>$r['serial_no'],'Model'=>$r['model'],'Priority'=>$r['priority']]);
    if($portal && in_array('Supplement',$available[$lineId],true)) adActionForm('Supplement',$r);
    echo '</article>';
}
if($approved && ($portal||$assigned||$admin||$handling)) echo '<a target="_blank" href="'.e($url.'&print=intake').'">Print official intake form</a>';
echo '<h3>Progress</h3><ol><li>Application submitted</li>';
foreach(array_reverse($events) as $event){
    echo '<li>'.e($event['created_at'].' · '.$catalog[$lines[$event['request_id']]['item_id']]['item_name'].' · '.$event['stage']).'</li>';
    if($event['action_name']==='Appointment' && ($portal||$private)) adShow(array_intersect_key(json_decode($event['details'],true),array_flip(['Appointment type','Appointment','Location','Instructions'])));
    if($event['action_name']==='Refer' && $assigned && !empty(json_decode($event['details'],true)['Authorization to issue letter']))
        echo '<a target="_blank" href="'.e($url.'&print=referral&event='.$event['id']).'">Print referral letter</a>';
    if($event['action_name']==='Clarify' && ($portal||$assigned)) echo '<p>'.e(json_decode($event['details'],true)['reason']).'</p>';
}
echo '</ol>';
$seen=[];
foreach($events as $event){
    $key=$event['issue_id']?:$event['id'];
    if(!isset($seen[$key]) && in_array($event['action_name'],['Monitor','Release'],true)){
        $seen[$key]=true;
        if($event['due_date']) echo '<p class="status wait">Follow-up · '.e($event['due_date']).'</p>';
    }
    if($event['action_name']==='Release' && ($portal||$admin||$assigned||($handling && $lines[$event['request_id']]['distributor']==$uid)))
        echo '<p><a target="_blank" href="'.e($url.'&print=receipt&event='.$event['id']).'">Print acknowledgment · '.e($event['reference_no']).'</a></p>';
}
echo '</section>';
if($portal||$private||$admin||$handling){
    foreach($answers as $section=>$fields){
        if(in_array($section,['Supporting documents','Review and submit'],true)) continue;
        if(!$private && !$portal && !in_array($section,['Senior citizen','Collection','Representative','Requested devices'],true)) continue;
        adPane($section);
        if($section==='Requested devices'){
            foreach($lines as $r){
                echo '<h3>'.e($catalog[$r['requested_item']]['item_name']).'</h3>';
                if($private||$portal) adShow(json_decode($r['details'],true));
                else adShow(['Requested quantity'=>$r['requested']]);
            }
        } else adShow($fields);
        if($section==='Existing device history'){
            foreach(adQuery("SELECT a.reference_no,i.item_name,r.requested,r.released,r.stage,
                (SELECT GROUP_CONCAT(e.reference_no) FROM senior_device_events e WHERE e.request_id=r.id AND e.action_name='Release') distributions
                FROM senior_assistive_device_requests r JOIN assistance_applications a ON a.id=r.application_id
                JOIN material_inventory_items i ON i.id=r.item_id WHERE a.beneficiary_id=? AND a.id<>? ORDER BY a.id DESC",[$case['beneficiary_id'],$id]) as $past){
                if(in_array($past['item_name'],array_map(fn($l)=>$catalog[$l['requested_item']]['item_name'],$lines),true)) echo '<b>Possible repeat request · verify prior issue</b>';
                adShow($past);
            }
        }
        echo '</section>';
    }
}
if($private||$portal){
    adPane('Supporting documents');
    adShow($answers['Supporting documents']);
    foreach($docs as $doc){
        echo '<p><a href="'.e($url.'&file='.$doc['id']).'">'.e($doc['category'].' · '.$doc['original_name']).'</a> · '.e($doc['verification_status']).'</p>';
        if($assigned){
            adForm('Verify');
            echo '<input type="hidden" name="document" value="'.(int)$doc['id'].'">';
            adField('verification','Verification result',['Verified','Invalid','Incomplete'],'',true);
            adField('remarks','Officer notes');adButton('Record verification');
        }
    }
    foreach($lines as $r) foreach($policy['requiredDocumentsByDevice'][$catalog[$r['item_id']]['item_name']]??[] as $label)
        echo '<p>For review · '.e($label).'</p>';
    echo '</section>';
}
foreach($groups as $label=>$actions){
    $visible=match($label){
        'Officer assessment','Professional recommendation','Follow-up monitoring','Referrals'=>$private,
        'Administrator approval','Repair and replacement history'=>$assigned||$admin,
        'Device fitting'=>$professional||$assigned,
        'Distribution records','Device acknowledgment'=>$handling||$assigned||$admin||$portal,
        default=>$inventory||$assigned||$admin
    };
    if(!$visible) continue;
    adPane($label);
    if($label==='Device acknowledgment') adHistory(['Release'],$events,!$portal);
    else adHistory($actions,$events,!$portal);
    foreach($lines as $key=>$line) foreach(array_intersect($actions,$available[$key]) as $name) if(!$portal) adActionForm($name,$line);
    echo '</section>';
}

