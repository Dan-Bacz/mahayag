<?php
declare(strict_types=1);

function adAllowed(array $line): array {
    global $assigned,$professional,$inventory,$distribution,$admin,$uid,$catalog,$portal;
    $s=$line['stage'];
    $actions=[];
    if($portal) return $s==='Additional Information Required'?['Supplement']:[];
    $delivery=$distribution && (int)$line['distributor']===$uid;
    if($assigned){
        if(in_array($s,['Pending Officer Review','Returned for Further Assessment','Additional Information Required','Pending Professional Assessment'],true))
            $actions=['Assess','Clarify','Refer'];
        if($s==='Referred') $actions=['Refer','Complete'];
        if($line['released']) array_push($actions,'Monitor','Repair','Refer');
        if($s==='Under Follow-up Monitoring') $actions[]='Complete';
        if($s==='Device Released') $actions[]='Monitor';
        if($s==='Waiting for Available Device') array_push($actions,'Wait','Refer');
        if(in_array($s,['Pending Professional Assessment','Awaiting Professional Fitting'],true)) $actions[]='Appointment';
    }
    if($professional && $s==='Pending Professional Assessment') $actions[]='Professional';
    if($professional && $s==='Awaiting Professional Fitting') $actions[]='Fit';
    if($admin && $line['released']) $actions[]='RepairDecision';
    if($admin && $s==='Pending Administrator Approval') $actions[]='Decision';
    if($admin && !in_array($s,['Completed','Disapproved','Cancelled','Device Released','Under Follow-up Monitoring'],true)) $actions[]='Cancel';
    if($inventory){
        if(!$line['reserved'] && in_array($s,['Approved','Partially Approved','Waiting for Available Device','Partially Distributed'],true))
            array_push($actions,'Reserve','Wait');
        if($s==='Inventory Reserved') $actions[]='Inspect';
        if(in_array($s,['Device Preparation','Fitting Completed'],true)) $actions[]='Prepare';
        if($line['reserved']) $actions[]='Unreserve';
    }
    if(($assigned || $delivery) && $line['reserved'] && in_array($s,['Ready for Distribution','Distribution Scheduled','Unclaimed','Rescheduled','Partially Distributed'],true)) $actions[]='Schedule';
    if($delivery && $line['reserved'] && in_array($s,['Distribution Scheduled','Rescheduled','Partially Distributed'],true)) array_push($actions,'Release','Unclaimed');
    return array_unique($actions);
}

function adRequired(string $action): array {
    return [
        'Assess'=>['Assessment method','Priority','Beneficiary Verification Status','Age Verification','Senior Citizen Registration Verification','Residency Verification','Functional Needs Assessment','Professional assessment required','Fitting required','Officer Recommendation','Officer Remarks'],
        'Professional'=>['Device Suitability Confirmation','Professional Designation','Healthcare Facility','Professionally Verified Device Specification','Professional Recommendation','Fitting Required'],
        'Decision'=>['Decision','Administrator Remarks'],'Schedule'=>['Method','Location','Appointment'],
        'Appointment'=>['Appointment type','Location','Appointment'],'RepairDecision'=>['Decision','Remarks'],
        'Prepare'=>['Condition and inspection verified by'],
        'Release'=>['Recipient','Asset or serial scan','Reference check','Receiving Person','Relationship to Beneficiary','Participant Name'],
        'Monitor'=>['Monitoring Method','Current Device Condition','Current Device Usage','Officer Evaluation'],
        'Refer'=>['Receiving Institution','Requested Service','Referral Status'],'Repair'=>['Reported Problem','Requested Service','Repair or Replacement Status']
    ][$action]??[];
}

function adAct(string $action,array $line): string {
    global $uid,$id,$case,$policy,$catalog,$distributors,$requirements,$paths,$pdo;
    adCheck(in_array($action,adAllowed($line),true));
    $before=$line;
    $request=$line['id'];
    $stage=$line['stage'];
    $batch=$line['batch_id'];
    $qty=null;
    $issue=null;
    $due=null;
    $reference=adRef($action==='Release'?'AD-DIST':'AD');
    $notify=[$case['officer_id']];
    $schema=$policy['actions'][$action]??[];
    $data=adFields($schema,$_POST['fields']??[],adRequired($action));
    $reason=adText($_POST['reason']??'',1000,in_array($action,['Cancel','Clarify','Supplement','Unreserve','Unclaimed','Wait','Inspect','Fit','Complete'],true));
    $data['reason']=$reason;
    $item=$catalog[$line['item_id']];
    $remaining=(int)$line['approved']-(int)$line['released'];
    if(in_array($action,['Monitor','Repair'],true)){
        $issue=adNumber($_POST['issue']??0);
        adCheck(adQuery("SELECT id FROM senior_device_events WHERE request_id=? AND id=? AND action_name='Release'",[$request,$issue])->fetchColumn());
    }
    if(in_array($action,['Reserve','Release','Unreserve','Cancel','Inspect','Prepare','Fit'],true) && ($batch || $action==='Reserve')){
        if($action==='Reserve') $batch=adNumber($_POST['batch']??0);
        $stock=adQuery('SELECT b.*,x.* FROM material_inventory_batches b JOIN senior_device_assets x ON x.batch_id=b.id WHERE b.id=? AND b.item_id=? FOR UPDATE',[$batch,$line['item_id']])->fetch();
        adCheck($stock);
        if(!in_array($action,['Cancel','Unreserve'],true)){
            adCheck($stock['status']==='active' && in_array($stock['item_condition'],['New','Good Condition'],true) && (!$stock['expiration_date']||$stock['expiration_date']>=date('Y-m-d')),'Stock is unavailable.');
            adCheck($stock['specification']===$line['specification'] && (!$line['device_size']||$line['device_size']===$stock['device_size']),'Specification or size does not match.');
        }
    }
    switch($action){
        case 'Appointment':
            adCheck(($stage==='Pending Professional Assessment'?'Professional assessment':'Personal fitting')===$data['Appointment type']);
            adCheck(strtotime($data['Appointment'])>=time()-60,'Choose a future appointment.');
            break;
        case 'Supplement':
            adDocuments($id,(int)$case['beneficiary_id'],$requirements,$paths);
            $stage='Pending Officer Review';
            break;
        case 'Clarify':
            $stage='Additional Information Required';
            break;
        case 'Assess':
            $key=adNumber($_POST['item']??0);
            $item=$catalog[$key]??null;
            adCheck($item && $item['enabled']);
            $qty=adNumber($_POST['quantity']??0,$item['referral']?1:$policy['maximumUnits']);
            $spec=adText($_POST['spec']??'',180,true);
            if($key!=$line['requested_item'] || $qty!=$line['requested'] || $spec!==(json_decode($line['details'],true)['Preferred Device Specification (If Known)']??''))
                adCheck($reason!=='','Document the reason for changing the request.');
            $mandatory=$policy['requiredDocumentsByDevice'][$item['item_name']]??[];
            foreach($requirements as $req) if($req['is_required']) $mandatory[]=$req['name'];
            $verified=adQuery("SELECT category FROM documents WHERE assistance_application_id=? AND verification_status='Verified'",[$id])->fetchAll(PDO::FETCH_COLUMN);
            adCheck(!array_diff($mandatory,$verified) || $data['Document verification alternatives']!=='','Verify required documents or record accepted alternatives.');
            $original=$data['Original distribution reference'];
            if($original!==''){
                $issue=adQuery("SELECT e.id FROM senior_device_events e JOIN senior_assistive_device_requests r ON r.id=e.request_id
                    JOIN assistance_applications a ON a.id=r.application_id WHERE a.beneficiary_id=? AND e.action_name='Release' AND e.reference_no=?",
                    [$case['beneficiary_id'],$original])->fetchColumn();
                adCheck($issue,'The original distribution does not match this senior.');
            }
            if(str_starts_with(json_decode($case['answers'],true)['Senior citizen']['Application type'],'Replacement'))
                adCheck($data['Replacement justification']!=='','Explain the replacement and verify the prior device.');
            $line['priority']=$data['Priority'];
            $line['item_id']=$data['item']=$key;
            $line['recommended']=$qty;
            $line['specification']=$data['Specification']=$spec;
            $line['device_size']=null;
            $line['fitting']=(int)($line['fitting'] || $item['fitting'] || $data['Fitting required']==='Yes');
            $line['professional']=(int)($line['professional'] || $data['Officer Recommendation']==='Recommend Professional Assessment' || $item['professional'] || $line['fitting'] || $data['Professional assessment required']==='Yes');
            $line['cleared']=0;
            $stage=$line['professional']?'Pending Professional Assessment':'Pending Administrator Approval';
            adQuery('UPDATE assistance_applications SET officer_reviewed_by=?,officer_reviewed_at=NOW(),priority=? WHERE id=?',[$uid,['Urgent Support Needs'=>'urgent','High Priority'=>'high','Priority'=>'high'][$line['priority']]??'normal',$id]);
            break;
        case 'Professional':
            if(!isset($_POST['suitable']) || $data['Device Suitability Confirmation']!=='Suitable'){ $stage='Returned for Further Assessment'; break; }
            $line['specification']=$data['Professionally Verified Device Specification'];
            $line['device_size']=adText($data['Verified Device Size'],80);
            $line['fitting']=(int)($line['fitting']||$data['Fitting Required']==='Yes');
            $line['cleared']=1;
            $stage='Pending Administrator Approval';
            break;
        case 'Decision':
            adCheck($uid!=(int)$case['officer_id'],'A separate administrator must review this case.');
            $decision=$data['Decision'];
            if($decision==='Return for Further Assessment'){ $stage='Returned for Further Assessment'; break; }
            if($decision==='Disapprove Application'){ $stage='Disapproved'; break; }
            adCheck($item['enabled'] && (!$line['professional']||$line['cleared']));
            adCheck((!$item['professional'] || $line['cleared']) && (!$item['fitting'] || $line['fitting']),'Updated professional requirements require reassessment.');
            adCheck((bool)$item['referral']===($decision==='Approve Specialized Referral'),'Match the decision to the approved device or referral.');
            adCheck($decision!=='Approve Requested Device'||$line['item_id']==$line['requested_item'],'Return for reassessment before changing the device.');
            $qty=adNumber($_POST['quantity']??0,(int)$line['recommended']);
            if($qty!=$line['recommended']) adCheck($reason!=='','Explain the adjustment.');
            $line['approved']=$qty;
            $data['Approval status']=$qty<$line['recommended']||$qty<$line['requested']?'Partially Approved':'Approved';
            $line['approver']=$uid;
            $line['approved_at']=date('Y-m-d H:i:s');
            if($item['referral']) $stage='Referred';
            else {
                $dist=adNumber($_POST['distributor']??0);
                adCheck(isset($distributors[$dist]),'Assign an authorized distribution officer.');
                $line['distributor']=$dist;
                $line['method']=$data['Approved Release Method'];
                $line['location']=$data['Approved Distribution Location'];
                $stage=$qty<$line['requested']||$qty<$line['recommended']?'Partially Approved':'Approved';
                $match=adQuery("SELECT b.id FROM material_inventory_batches b JOIN senior_device_assets x ON x.batch_id=b.id
                    WHERE b.item_id=? AND BINARY x.specification=BINARY ? AND (?='' OR BINARY x.device_size=BINARY ?)
                    AND b.status='active' AND b.item_condition IN ('New','Good Condition')
                    AND (b.expiration_date IS NULL OR b.expiration_date>=CURRENT_DATE)
                    AND b.available_quantity-b.reserved_quantity>=? ORDER BY b.date_received,b.id LIMIT 1 FOR UPDATE",
                    [$line['item_id'],$line['specification'],$line['device_size']??'',$line['device_size'],$qty])->fetchColumn();
                if($decision==='Place on Waiting List'||!$match) $stage='Waiting for Available Device';
                elseif($policy['reserveOnApproval']){
                    // Never jump an existing queue. Replenishments require manual allocation.
                    $waiting=adQuery("SELECT 1 FROM senior_assistive_device_requests WHERE item_id=? AND stage='Waiting for Available Device' LIMIT 1",[$line['item_id']])->fetchColumn();
                    if($waiting) $stage='Waiting for Available Device';
                    else {
                        $batch=$line['batch_id']=$match;
                        adCheck(adQuery('UPDATE material_inventory_batches SET reserved_quantity=reserved_quantity+? WHERE id=? AND available_quantity-reserved_quantity>=?',[$qty,$batch,$qty])->rowCount()===1);
                        $line['reserved']=$qty;
                        $data['Approval status']=$stage;
                        $stage='Inventory Reserved';
                        adLedger($batch,'reserve',$qty,$id,$reference);
                    }
                }
                $notify=array_merge($notify,$policy['inventory'],[$dist]);
            }
            adQuery('UPDATE assistance_applications SET admin_reviewed_by=?,admin_reviewed_at=NOW() WHERE id=?',[$uid,$id]);
            break;
        case 'Wait':
            $stage='Waiting for Available Device';
            $data['Expected availability']=adText($_POST['expected']??'',10);
            break;
        case 'Reserve':
            adCheck($item['enabled'] && !$item['referral'] && !$line['reserved'] && (!$line['professional']||$line['cleared']));
            $qty=adNumber($_POST['quantity']??0,$remaining);
            adCheck(adQuery('UPDATE material_inventory_batches SET reserved_quantity=reserved_quantity+? WHERE id=? AND available_quantity-reserved_quantity>=?',[$qty,$batch,$qty])->rowCount()===1,'Insufficient compatible stock. Record a waiting list entry.');
            $line['reserved']=$qty;
            $line['batch_id']=$batch;
            $line['waiting_since']=null;
            $stage='Inventory Reserved';
            adLedger($batch,'reserve',$qty,$id,$reference);
            break;
        case 'Cancel':
        case 'Unreserve':
            if($batch){
                $qty=$line['reserved'];
                adCheck(adQuery('UPDATE material_inventory_batches SET reserved_quantity=reserved_quantity-? WHERE id=? AND reserved_quantity>=?',[$qty,$batch,$qty])->rowCount()===1);
                adLedger($batch,'release_reservation',$qty,$id,$reference);
                $line['reserved']=$line['fitted']=0;
                $line['batch_id']=$line['appointment']=null;
            }
            $stage=$action==='Cancel'?'Cancelled':'Waiting for Available Device';
            break;
        case 'Inspect':
            adCheck(isset($_POST['passed']),'Quarantine failed equipment by cancelling the reservation and changing stock condition.');
            $stage=$line['fitting']?'Awaiting Professional Fitting':'Device Preparation';
            break;
        case 'Fit':
            adCheck($line['cleared'] && isset($_POST['passed']),'Personal fitting and suitability confirmation required.');
            $line['fitted']=1;
            $stage='Fitting Completed';
            break;
        case 'Prepare':
            adCheck(!$line['fitting']||$line['fitted']);
            $stage='Ready for Distribution';
            $notify[]=$line['distributor'];
            break;
        case 'Schedule':
            adCheck(strtotime($data['Appointment'])>=time()-60,'Choose a current or future appointment.');
            $line['appointment']=str_replace('T',' ',$data['Appointment']);
            $line['method']=$data['Method'];
            $line['location']=$data['Location'];
            $line['instructions']=$data['Instructions'];
            $stage=$stage==='Ready for Distribution'?'Distribution Scheduled':'Rescheduled';
            $notify[]=$line['distributor'];
            break;
        case 'Unclaimed':
            adCheck(strtotime($line['appointment'])<=time());
            $stage='Unclaimed';
            break;
        case 'Release':
            adCheck($data['Reference check']===$case['reference_no'] && in_array($data['Asset or serial scan'],[$stock['asset_ref'],$stock['serial_no']],true),'Verify the application and scan or enter the correct asset or serial number.');
            if($data['Recipient']==='Authorized representative' || $line['method']==='Authorized Representative Collection'){
                adCheck($data['Recipient']==='Authorized representative' && $data['Authority verification reference']!=='','Verify representative authority and record the reference.');
            } else adCheck(strcasecmp(trim($case['senior']),$data['Receiving Person'])===0,'Verify the senior’s name or select representative collection.');
            adCheck($batch && $line['reserved'] && $line['approver'] && (!$line['professional']||$line['cleared']) && (!$line['fitting']||$line['fitted']));
            adCheck(substr($line['appointment'],0,10)===date('Y-m-d'),'Confirm or reschedule for today before releasing.');
            $verifier=adNumber($_POST['verifier']??0);
            adCheck($verifier!==$uid && isset($distributors[$verifier]),'Select another authorized verifier.');
            $qty=adNumber($_POST['quantity']??0,(int)$line['reserved']);
            $data+=['Verifier'=>$distributors[$verifier],'Verifier ID'=>$verifier,'Location'=>$line['location'],'Method'=>$line['method'],
                'Asset'=>$stock['asset_ref'],'Serial'=>$stock['serial_no'],'Model'=>$stock['model'],'Condition'=>$stock['item_condition'],
                'Specification'=>$stock['specification'],'Size'=>$stock['device_size'],'Unit'=>$item['default_unit'],'Device'=>$item['item_name']];
            adCheck(adQuery('UPDATE material_inventory_batches SET reserved_quantity=reserved_quantity-?,available_quantity=available_quantity-?,
                distributed_quantity=distributed_quantity+? WHERE id=? AND reserved_quantity>=? AND available_quantity>=?',
                [$qty,$qty,$qty,$batch,$qty,$qty])->rowCount()===1);
            adLedger($batch,'distribution',$qty,$id,$reference);
            $line['released']+=$qty;
            $line['reserved']-=$qty;
            $line['waiting_since']=null;
            if(!$line['reserved']){
                $line['batch_id']=$line['appointment']=null;
                $line['fitted']=0;
            }
            $stage=$remaining===$qty?'Device Released':'Partially Distributed';

            $due=date('Y-m-d',strtotime('+'.(int)$policy['followUpDays'].' days'));
            break;
        case 'Monitor':
            $due=$data['Next Follow-up Date']?:null;
            if($stage==='Device Released') $stage='Under Follow-up Monitoring';
            break;
        case 'RepairDecision':
            $repair=adNumber($_POST['repair']??0);
            $issue=adQuery("SELECT issue_id FROM senior_device_events WHERE id=? AND request_id=? AND action_name='Repair'",[$repair,$request])->fetchColumn();
            adCheck($issue);
            $data['Repair record']=$repair;
            break;
        case 'Repair':
            $notify=array_merge($notify,adAdmins());
            break;
        case 'Refer':
            $due=$data['Follow-up Date']?:null;
            break;
        case 'Complete':
            if($stage==='Referred') adCheck(adQuery("SELECT 1 FROM senior_device_events WHERE request_id=? AND action_name='Refer' AND JSON_UNQUOTE(JSON_EXTRACT(details,'$.\"Referral Status\"'))='Completed'",[$request])->fetchColumn(),'Record a completed referral first.');
            else adCheck(!adQuery("SELECT 1 FROM senior_device_events e WHERE request_id=? AND action_name='Release' AND NOT EXISTS
                (SELECT 1 FROM senior_device_events m WHERE m.issue_id=e.id AND m.action_name='Monitor')",[$request])->fetchColumn(),'Follow up each release before completion.');
            $stage='Completed';
            break;
    }
    if($stage==='Waiting for Available Device') $line['waiting_since']??=date('Y-m-d H:i:s');
    else $line['waiting_since']=null;
    if($stage==='Pending Administrator Approval') $notify=array_merge($notify,adAdmins());
    if(in_array($stage,['Pending Professional Assessment','Awaiting Professional Fitting'],true)) $notify=array_merge($notify,$policy['professionals']);
    $line['stage']=$stage;
    $changes=array_filter($line,static fn($value,$key)=>$value!==$before[$key],ARRAY_FILTER_USE_BOTH);
    if($changes){
        $sets=implode(',',array_map(fn($k)=>"`$k`=?",array_keys($changes)));
        adQuery("UPDATE senior_assistive_device_requests SET $sets WHERE id=?",[...array_values($changes),$request]);
    }
    adQuery('INSERT INTO senior_device_events(reference_no,request_id,actor,action_name,stage,details,batch_id,quantity,issue_id,due_date) VALUES(?,?,?,?,?,?,?,?,?,?)',
        [$reference,$request,$uid?:null,$action,$stage,adJson($data),$batch,$qty,$issue,$due]);
    $lines=adLines($id);
    $states=array_unique(array_column($lines,'stage'));
    $status=count($states)===1?reset($states):'Under Review';
    if(count($states)>1 && !array_diff($states,['Device Released','Under Follow-up Monitoring','Completed','Cancelled','Disapproved'])) $status=in_array('Under Follow-up Monitoring',$states,true)?'Under Follow-up Monitoring':(in_array('Device Released',$states,true)?'Device Released':'Completed');
    elseif(in_array('Pending Administrator Approval',$states,true)) $status='For Approval';
    elseif(count($states)>1){
        if(!array_diff($states,['Disapproved','Cancelled','Completed'])) $status='Completed';
        elseif(array_sum(array_column($lines,'released'))) $status='Partially Distributed';
        elseif(array_sum(array_column($lines,'approved'))) $status='Partially Approved';
    }
    adQuery('UPDATE assistance_applications SET status=? WHERE id=?',[$status,$id]);
    adQuery('UPDATE senior_assistive_device_applications SET version_no=version_no+1 WHERE application_id=?',[$id]);
    adQuery('INSERT INTO assistance_application_history(application_id,old_status,new_status,changed_by,remarks) VALUES(?,?,?,?,?)',[$id,$case['status'],$status,$uid?:null,$action.' · '.$reference]);
    audit($pdo,'Device '.$action,$reference);
    adNotify($notify,$case['reference_no'].' · '.$action.' · '.$stage);
    return match($action){
        'Appointment'=>$data['Appointment type'].' scheduled',
        'Decision'=>$line['approved']?'Approved · '.$stage:$stage,
        'Monitor'=>'Monitoring updated','Repair','RepairDecision'=>'Service request updated',
        default=>$stage
    };
}

