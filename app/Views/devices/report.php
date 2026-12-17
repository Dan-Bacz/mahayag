<?php
$month=$_GET['month']??date('Y-m');
if(!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',$month)) $month=date('Y-m');
$start=$month.'-01';
$end=date('Y-m-d',strtotime($start.' +1 month'));
$age="CASE WHEN d.age_years IS NULL THEN 'Unknown' WHEN d.age_years<60 THEN 'Under 60' WHEN d.age_years<70 THEN '60–69' WHEN d.age_years<80 THEN '70–79' ELSE '80+' END";
$filter=['Barangay'=>'d.barangay','Age'=>$age,'Family'=>'c.family','Device'=>'i.item_name','Application'=>'a.status','Distribution'=>'r.stage'];
$where=['1=1'];$params=[];
if(!$admin){$where[]='d.officer_id=?';$params[]=$uid;}
foreach($filter as $label=>$expr) if(trim($_GET[$label]??'')!==''){
    $where[]="($expr) LIKE ?";$params[]='%'.trim($_GET[$label]).'%';
}
$from=" FROM senior_assistive_device_requests r JOIN senior_assistive_device_applications d USING(application_id)
    JOIN assistance_applications a ON a.id=d.application_id JOIN senior_device_catalog c ON c.item_id=r.item_id
    JOIN material_inventory_items i ON i.id=r.item_id LEFT JOIN users u ON u.id=d.officer_id ";
$condition=implode(' AND ',$where);
$stats=['Applications received'=>0,'Devices requested'=>0,'Applications with approvals'=>0,'Applications disapproved'=>0,'Pending applications received'=>0,
    'Approved physical units'=>0,'Units reserved during month'=>0,'Confirmed units distributed'=>0,'Unique seniors served'=>0,
    'Replacements issued'=>0,'Professional assessments'=>0,'Fittings'=>0,'Follow-ups'=>0,'Home visits'=>0,'Repair requests'=>0,
    'Referrals recorded'=>0,'Referrals completed'=>0,'Waiting seniors now'=>0,'Units awaiting stock now'=>0,'Currently unclaimed units'=>0];
$groups=[];$unique=[];
$linesForReport=adQuery("SELECT r.*,a.status,a.beneficiary_id,a.submitted_at,c.referral FROM senior_assistive_device_requests r
    JOIN senior_assistive_device_applications d USING(application_id) JOIN assistance_applications a ON a.id=d.application_id
    JOIN senior_device_catalog c ON c.item_id=r.item_id JOIN material_inventory_items i ON i.id=r.item_id WHERE $condition",$params);
foreach($linesForReport as $row){
    if(substr($row['submitted_at'],0,7)===$month){
        $unique['Applications received'][$row['application_id']]=1;
        if(!$row['referral']) $stats['Devices requested']+=$row['requested'];
        if(in_array($row['stage'],['Pending Officer Review','Pending Professional Assessment','Pending Administrator Approval','Returned for Further Assessment','Additional Information Required'],true)) $unique['Pending applications received'][$row['application_id']]=1;
    }
    if($row['stage']==='Waiting for Available Device'){
        $unique['Waiting seniors now'][$row['beneficiary_id']]=1;
        $stats['Units awaiting stock now']+=$row['approved']-$row['released'];
    }
    if($row['stage']==='Unclaimed') $stats['Currently unclaimed units']+=$row['reserved'];
}
$activity=adQuery("SELECT e.action_name,e.stage,e.quantity,a.beneficiary_id,r.application_id,c.family,i.item_name,d.barangay,$age age_group,
    u.full_name,b.source_of_supplies,c.referral,
    JSON_UNQUOTE(JSON_EXTRACT(e.details,'$.Decision')) decision,
    JSON_UNQUOTE(JSON_EXTRACT(e.details,'$.\"Monitoring Method\"')) method,
    JSON_UNQUOTE(JSON_EXTRACT(d.answers,'$.\"Senior citizen\".\"Application type\"')) request_type
    $from JOIN senior_device_events e ON e.request_id=r.id LEFT JOIN material_inventory_batches b ON b.id=e.batch_id
    WHERE $condition AND e.created_at>=? AND e.created_at<?",[...$params,$start,$end]);
foreach($activity as $row){
    $q=(int)$row['quantity'];
    switch($row['action_name']){
        case 'Decision':
            if($row['stage']==='Disapproved') $unique['Applications disapproved'][$row['application_id']]=1;
            elseif($q){
                $unique['Applications with approvals'][$row['application_id']]=1;
                if(!$row['referral']) $stats['Approved physical units']+=$q;
                if($row['stage']==='Inventory Reserved') $stats['Units reserved during month']+=$q;
            } break;
        case 'Reserve':$stats['Units reserved during month']+=$q;break;
        case 'Professional':$stats['Professional assessments']++;break;
        case 'Fit':$stats['Fittings']++;break;
        case 'Monitor':$stats['Follow-ups']++;if($row['method']==='Authorized Home Visit')$stats['Home visits']++;break;
        case 'Repair':$stats['Repair requests']++;break;
        case 'Refer':$stats['Referrals recorded']++;break;
        case 'Complete':if($row['referral'])$stats['Referrals completed']++;break;
        case 'Release':
            $stats['Confirmed units distributed']+=$q;
            $unique['Unique seniors served'][$row['beneficiary_id']]=1;
            if(str_starts_with($row['request_type']??'','Replacement')) $stats['Replacements issued']+=$q;
            foreach(['Device'=>'item_name','Family'=>'family','Age'=>'age_group','Barangay'=>'barangay','Source'=>'source_of_supplies','Officer'=>'full_name'] as $label=>$field){
                $key=$label.' · '.($row[$field]?:'Unknown');
                $groups[$key]=($groups[$key]??0)+$q;
            }
    }
}
foreach($unique as $label=>$ids)$stats[$label]=count($ids);
if($admin||$inventory){
    $stats['Inventory on hand less reservations now']=0;$stats['Low stock device types now']=0;
    foreach($catalog as $item) if(!$item['referral'] && $item['enabled']){
        $stats['Inventory on hand less reservations now']+=$item['free'];
        if($item['free']<=$item['low_stock'])$stats['Low stock device types now']++;
    }
}
$export=$_GET['export']??'';
audit($pdo,'Device monthly report',$month,['export'=>$export]);
if($export==='xlsx' && class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)){
    $book=new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet=$book->getActiveSheet();
    $sheet->setTitle($month);
    $sheet->fromArray([['Assistive Devices · '.$month,'Count']],null,'A1');
    $sheet->getStyle('A1:B1')->getFont()->setBold(true);
    $sheet->getColumnDimension('A')->setWidth(60);
    $rowNo=2;
    foreach($stats+$groups as $key=>$value){
        $sheet->setCellValueExplicit('A'.$rowNo,$key,\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $sheet->setCellValue('B'.$rowNo++,$value);
    }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="devices-'.$month.'.xlsx"');
    (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
    exit;
}
if($export==='pdf' && class_exists(\Dompdf\Dompdf::class)){
    $pdf=new \Dompdf\Dompdf();
    $html='<h2>MSWD Mahayag | Senior Citizens</h2><h3>Assistive Devices | '.e($month).'</h3><table width="100%" cellpadding="4" border="1" cellspacing="0">';
    foreach($stats+$groups as $key=>$value) $html.='<tr><td>'.e($key).'</td><td>'.e($value).'</td></tr>';
    $pdf->loadHtml('<meta charset="utf-8">'.$html.'</table>');
    $pdf->setPaper('A4');$pdf->render();$pdf->stream('devices-'.$month.'.pdf');
    exit;
}
if($export!==''){http_response_code(503);exit('Check Composer report dependencies.');}
?>
<h2>Monthly accomplishments · <?=e($month)?></h2>
<p>Activity counts use transaction dates. Waiting and inventory figures show current balances. Inventory totals cover all active devices.</p>
<form method="get"><input type="hidden" name="route" value="assistance-applications"><input type="hidden" name="devices" value="1"><input type="hidden" name="report" value="1">
<div class="grid"><?php adField('month','Month','month',$month);foreach($filter as $label=>$expr)adField($label,$label,'search',$_GET[$label]??'');?></div><button>Filter</button></form>
<p><a href="?<?=e(http_build_query(['export'=>'pdf']+$_GET))?>">Download PDF</a> · <a href="?<?=e(http_build_query(['export'=>'xlsx']+$_GET))?>">Download Excel</a></p>
<button onclick="window.print()">Print</button><button id="ad-export">Excel CSV</button>
<table id="ad-report"><tr><th>Measure · <?=e($month)?></th><th>Count</th></tr>
<?php foreach($stats+$groups as $key=>$v):?><tr><td><?=e($key)?></td><td><?=e($v)?></td></tr><?php endforeach?></table>
<a href="<?=e($base)?>">Return to queue</a>
