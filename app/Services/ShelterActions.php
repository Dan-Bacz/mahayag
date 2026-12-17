<?php
// A single action catalogue controls both form visibility and POST validation.
// Leading * denotes a required field.
function shActions(array $a,bool $admin,bool $assigned,bool $assessor,bool $cashier,bool $owner,array $policy,array $funds): array
{
    $actions=[];
    $stage=$a['status'];
    $notes=['*Remarks'=>'area'];
    $yes=['Yes','No'];
    $fundChoices=[];
    foreach($funds as $f) $fundChoices[$f['id']]=$f['reference_no'].' · '.$f['source_name'].' · '.shPeso($f['available']).' available';
    $review=in_array($stage,['Pending Review','Under Review','For Assessment','Additional Requirements Needed','Returned for Reassessment'],true);
    if($assigned && $review){
        $actions['Disaster verification']=['*Incident and master list findings'=>'area','*Beneficiary and household verification'=>'area','Coordination and referrals'=>'area','Appointment'=>'date'];
        $actions['Request information']=['*Public instructions'=>'area'];
        $actions['Schedule assessment']=['*Appointment'=>'date','*Office and assigned assessor'=>'text','*Public instructions'=>'area'];
        $actions['Technical verification']=['*Public instructions'=>'area'];
        if($assessor && $stage!=='Pending Review'){
            $actions['Housing assessment']=['*Assessment date'=>'date','*Assessing office'=>'text','*Method'=>$policy['options'][63],
                '*Property reference'=>'text','*Verified location'=>'area','*Occupancy'=>'text','*Structure'=>'text',
                '*Classification'=>$policy['classifications'],'*Affected components'=>'area','*Affected families'=>'number','*Affected people'=>'number',
                '*Displaced people'=>'number','*Displacement findings'=>'area','Technical findings and report reference'=>'area',
                'Verified expenses'=>'money','*Further verification'=>$yes,'*Remarks'=>'area'];
        }
        if($a['housing_status']==='Verified'){
            $actions['Recommend']=['*Method'=>$policy['options'][63],'*Urgency'=>$policy['options'][64],
                '*Accommodation and alternatives'=>'area','*Financial assessment and recovery needs'=>'area',
                '*Prior aid and duplicate review'=>'area','*Recommendation'=>$policy['options'][65],'Recommended amount'=>'money',
                '*Basis'=>'area','Suggested source'=>'text','Proposed payout'=>'date','*Monitoring required'=>$yes,'Additional support'=>'area']+$notes;
        }
    }
    if(($owner||$assigned||$admin) && !in_array($stage,['Cancelled','Disapproved','Completed'],true)) $actions['Add documents']=[];
    if(($assigned||$admin) && $review) $actions['Verify document']=['*Document ID'=>'number','*Finding'=>['Verified','Invalid','Incomplete']]+$notes;
    if($admin){
        $actions['Register allocation']=['*Budget reference'=>'text','*Funding source'=>'text','*Fiscal year'=>'number','*Allocation'=>'money','Award limit'=>'money','*Allow installments'=>$yes]+$notes;
        if(in_array($stage,['For Approval','Pending Available Funds'],true)){
            $actions['Approve']=['*Decision'=>['Approved','Partially Approved'],'*Approved type'=>$policy['options'][31],
                '*Final amount'=>'money','*Fund'=>['map'=>$fundChoices],'Adjustment reason'=>'area','Limit exception authorization'=>'area',
                '*Monitoring required'=>$yes,'Proposed date'=>'date','Proposed location'=>'text']+$notes;
            foreach(['Return','Require technical review','Pending Available Funds','Disapprove'] as $key) $actions[$key]=$notes;
        }
        if($a['fund_id'] && !$a['entry_id'] && $stage!=='Cancelled') $actions['Create payroll']=['Additional cases'=>'cases']+$notes;
        if($a['payroll_status']==='Draft') $actions['Submit payroll']=$notes;
        if($a['payroll_status']==='For Review') $actions['Approve payroll']=$notes;
        if($a['payroll_status']==='Approved') $actions['Schedule payroll']=['*Date'=>'date','*Time'=>'time','*Location'=>'text','*Disburser user ID'=>'number']+$notes;
        if($a['payroll_status']==='Scheduled') $actions['Ready for collection']=$notes;
        if($a['payroll_status']==='Payout Ongoing' && in_array($a['payout_status'],['Fully Paid','Cancelled'],true)) $actions['Reconcile']=['*Returned funds'=>'money']+$notes;
        if($a['fund_id'] && shCents($a['reservation'])>0 && (!$a['entry_id']||$a['entry_status']==='Unclaimed')) $actions['Cancel balance']=$notes;
    }
    if($a['payroll_status']==='Payout Ongoing' && shCents($a['reservation'])>0){
        if($admin && in_array($a['payout_status'],['Unclaimed','Partially Paid'],true))
            $actions['Authorize next release']=['*Date'=>'date','*Time'=>'time','*Location'=>'text','*Requirements'=>'area']+$notes;
        if($assigned && (int)$a['disburser']!==(int)$a['officer_id'] && $a['payout_status']==='Ready for collection'){
            $actions['Verify receiver']=['*Receiver'=>['Beneficiary','Authorized representative'],'*Receiving person'=>'text',
                '*Relationship'=>'text','*Identity verified'=>['Verified'],'Representative authorization reference'=>'text','*Current amount'=>'money']+$notes;
        }
        if($cashier && $a['payout_status']==='Ready for collection'){
            $actions['Unclaimed']=['*Reason'=>'area','Contact attempt'=>'date','Representative'=>'text']+$notes;
            $actions['Confirm cash payout']=['*Current amount'=>'money','*Receiver'=>['Beneficiary','Authorized representative'],
                '*Receiving person'=>'text','*Relationship'=>'text','*Identity verified'=>['Verified'],'Representative authorization reference'=>'text',
                '*Cash handed over'=>['Confirmed']]+$notes;
        }
    }
    if($admin && $a['payroll_status']==='Payout Ongoing' && shCents($a['released_amount'])>0 && $stage!=='Cancelled'){
        $actions['Reverse latest payout']=['*Transaction reference'=>'text','*Return or correction authorization'=>'area']+$notes;
    }
    if($assigned && $a['released_amount'] && shCents($a['released_amount'])>0 && $stage!=='Completed'){
        $actions['Monitoring']=['*Monitoring date'=>'date','*Method'=>$policy['options'][89],'*Recovery'=>$policy['options'][88],
            '*Living arrangement'=>'text','*Progress'=>'area','Additional needs'=>'area','Challenges'=>'area','Document references'=>'text',
            '*Follow up'=>$yes,'Next appointment'=>'date','*Evaluation'=>'area','Confidential remarks'=>'area'];
        if($a['payout_status']==='Fully Paid') $actions['Complete']=$notes;
    }
    return $actions;
}

function shActionData(array $schema,array $input): array
{
    $result=[];
    foreach($schema as $label=>$kind){
        $name=ltrim($label,'*');
        $value=$input[$name]??'';
        if($kind==='cases'){
            $result[$name]=array_unique(array_map('intval',$input[$name]??[]));
            continue;
        }
        shRequire(is_string($value));
        $value=trim($value);
        if(str_starts_with($label,'*')) shRequire($value!=='',"Complete $name.");
        if(is_array($kind)){
            shRequire(isset($kind['map'])?isset($kind['map'][$value]):in_array($value,$kind,true),"Invalid $name.");
        }else{
            $value=shValidate([$name=>$kind],[$name=>$value],[])[$name];
        }
        $result[$name]=$value;
    }
    return $result;
}
