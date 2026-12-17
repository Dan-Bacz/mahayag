<?php
function shWords(int $n): string {
    $small=explode(' ','Zero One Two Three Four Five Six Seven Eight Nine Ten Eleven Twelve Thirteen Fourteen Fifteen Sixteen Seventeen Eighteen Nineteen');
    if($n<20) return $small[$n];
    if($n<100) return explode(' ','- - Twenty Thirty Forty Fifty Sixty Seventy Eighty Ninety')[intdiv($n,10)].($n%10?'-'.shWords($n%10):'');
    foreach([1000000000000=>'Trillion',1000000000=>'Billion',1000000=>'Million',1000=>'Thousand',100=>'Hundred'] as $unit=>$word)
        if($n>=$unit) return shWords(intdiv($n,$unit)).' '.$word.($n%$unit?' '.shWords($n%$unit):'');
}
function shMoneyWords(string $v): string {
    $c=shCents($v,13);
    return shWords(intdiv($c,100)).' Pesos and '.str_pad((string)($c%100),2,'0',STR_PAD_LEFT).'/100';
}
$mode=$_GET['print'];
$person=trim($a['first_name'].' '.$a['last_name']);
$rows=['Application'=>$a['reference_no'],'Beneficiary'=>$person,'Incident'=>$a['incident'],'Barangay'=>$a['barangay'],'Approved'=>shPeso($a['approved_amount'])];
$signatures=['Beneficiary','Assigned MSWD officer','Approving administrator'];
$heading='SHELTER ASSISTANCE INTAKE FORM';
if($mode==='intake' && !$restricted && $a['approved_amount'] && $a['status']!=='Cancelled'){
    $approver=shQuery($pdo,'SELECT full_name FROM users WHERE id=?',[$a['admin_reviewed_by']])->fetchColumn();
    $signatures=['Assisted by · '.$a['officer'].' · Social Welfare Officer','Approved by · '.$approver.' · Administrator','Acknowledged by · Beneficiary / Authorized Representative · Date __________'];
    $rows['Cash payout status']=$a['payout_status'];
    $schedule=shSchedule($pdo,$a);
    $rows+=['Incident ID'=>$a['incident_id'],'Submitted'=>$a['submitted_at'],'Approved on'=>$a['admin_reviewed_at'],
        'Age'=>$answers['Date of birth']?(new DateTimeImmutable($answers['Date of birth']))->diff(new DateTimeImmutable($a['submitted_at']))->y:'',
        'Sex'=>$answers['Sex'],'Civil status'=>$answers['Civil status'],'Residence'=>$answers['Permanent address'],'Household head'=>$answers['Household head'],
        'Affected members'=>count(array_filter(array_column($answers['members'],'Affected'))),'Disaster'=>$answers['Disaster type'],'Disaster date'=>$answers['Disaster date'],
        'Damaged residence'=>implode(', ',array_filter(array_intersect_key($answers,array_flip(['House number','Street','Property purok','Property barangay','Property municipality','Property province'])))),
        'Verified classification'=>$a['classification'],'Purpose'=>$a['approved_type'],'In words'=>shMoneyWords($a['approved_amount']),
        'Method'=>'Payroll-Based Cash Payout','Confirmed schedule'=>trim($schedule['Date'].' '.$schedule['Time'].' '.$schedule['Location'])];
}elseif($mode==='receipt' && $payments){
    $sum=0;$receipt=null;
    foreach($payments as $p){
        if(!$p['reversed_at'] || (int)$p['id']===(int)($_GET['payment']??0)) $sum+=shCents($p['amount']);
        if((int)$p['id']===(int)($_GET['payment']??0)){$receipt=$p;break;}
    }
    if(!$receipt){http_response_code(404);exit;}
    $heading='ACKNOWLEDGMENT RECEIPT';
    $view=shQuery($pdo,'INSERT INTO disaster_shelter_receipt_views(payout_id) VALUES(?) ON DUPLICATE KEY UPDATE copies=copies+1',[$receipt['id']]);
    if($view->rowCount()>1) $heading.=' · REPRINT';
    if($receipt['reversed_at']) $heading.=' · REVERSED';
    $words=shMoneyWords($receipt['amount']);
    $rows+=['Receipt'=>$receipt['receipt_reference'],'Payroll'=>$a['payroll_reference'],'Transaction'=>$receipt['transaction_reference'],
        'Amount received'=>shPeso($receipt['amount']),'In words'=>$words,'Balance after release'=>shPeso(shDecimal(shCents($a['approved_amount'])-$sum)),
        'Received at'=>$receipt['created_at'],'Location'=>$receipt['payout_location'],'Received by'=>$receipt['receiving_person'],'Relationship'=>$receipt['relationship_to_beneficiary']];
    $signatures=['Received by · Beneficiary / Authorized Representative','Released by · '.$receipt['full_name'],'Verified by · '.$receipt['verifier'],'Date and time received'];
}elseif($mode==='payroll' && ($admin||$cashier) && $a['payroll_id']){
    $heading='SHELTER ASSISTANCE PAYROLL · '.strtoupper($a['payroll_status']);
    $list=shQuery($pdo,"SELECT a.reference_no,concat(b.first_name,' ',b.last_name) person,s.barangay,s.incident,s.classification,
        p.approved_amount,p.released_amount,p.status,(SELECT MAX(payout_date) FROM disaster_emergency_relief_payouts WHERE payroll_entry_id=p.id) received
        FROM disaster_emergency_relief_payroll_entries p JOIN assistance_applications a ON a.id=p.application_id
        JOIN disaster_shelter_applications s ON s.application_id=a.id JOIN beneficiaries b ON b.id=a.beneficiary_id WHERE p.payroll_id=? ORDER BY p.id",[$a['payroll_id']])->fetchAll(PDO::FETCH_ASSOC);
    $gross=$paid=$unclaimed=$removed=0;
    $counts=['Paid'=>0,'Partially Paid'=>0,'Unpaid'=>0];
    foreach($list as $item){
        $n=shCents($item['approved_amount']);$r=shCents($item['released_amount']);
        $gross+=$n;$paid+=$r;
        if($item['status']==='Unclaimed')$unclaimed+=$n-$r;
        if($item['status']==='Removed')$removed+=$n-$r;
        $counts[$r===$n?'Paid':($r?'Partially Paid':'Unpaid')]++;
    }
    $rows=['Payroll'=>$a['payroll_reference'],'Source'=>$a['funding_source'],'Location'=>$a['payout_location'],'Schedule'=>$a['payout_date'].' '.$a['payout_time'],
        'Beneficiaries'=>count($list),'Approved'=>shPeso(shDecimal($gross)),'In words'=>shMoneyWords(shDecimal($gross)),'Released'=>shPeso(shDecimal($paid)),
        'Unclaimed'=>shPeso(shDecimal($unclaimed)),'Outstanding'=>shPeso(shDecimal($gross-$paid-$removed)),'Returned'=>shPeso($a['returned']??'0'),
        'Difference'=>shPeso(shDecimal($gross-$paid-shCents($a['returned']??'0',13)))]+$counts;
    $staff=shQuery($pdo,"SELECT c.full_name creator,v.full_name approver,u.full_name cashier FROM disaster_emergency_relief_payroll_batches t JOIN users c ON c.id=t.created_by LEFT JOIN users v ON v.id=t.approved_by LEFT JOIN users u ON u.id=? WHERE t.id=?",[$a['disburser'],$a['payroll_id']])->fetch();
    $reviewer=shQuery($pdo,"SELECT u.full_name FROM disaster_shelter_events e JOIN users u ON u.id=e.actor WHERE application_id=? AND action_name='Submit payroll' ORDER BY e.id DESC LIMIT 1",[$id])->fetchColumn();
    $signatures=['Prepared by · '.$staff['creator'],'Reviewed by · '.$reviewer,'Approved by · '.$staff['approver'],'Disbursed by · '.$staff['cashier']];
    if(isset($_GET['xlsx']) && class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)){
        $book=new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet=$book->getActiveSheet();
        foreach(array_merge([array_keys($list[0])],$list) as $i=>$line)
            foreach(array_values($line) as $j=>$cell) $sheet->setCellValueExplicit(chr(65+$j).($i+1),(string)$cell,'s');
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="shelter-payroll.xlsx"');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');exit;
    }
}else{http_response_code(403);exit;}
?>
<!doctype html><html lang="en"><meta charset="utf-8"><title><?=e($heading)?></title>
<style>@page{size:A4 <?=$mode==='payroll'?'landscape':'portrait'?>;margin:14mm}
body{font:12pt "Times New Roman",serif;text-align:center;margin:auto;max-width:1100px}header{display:flex;align-items:center;justify-content:space-around;border-bottom:3px double;padding:.6em}
table{width:100%;border-collapse:collapse;margin-bottom:1em;text-align:left}th,td{border:1px solid;padding:4px}tr{break-inside:avoid}
footer{display:flex;justify-content:space-around;gap:1em;break-inside:avoid}footer div{flex:1;border-top:1px solid;margin-top:4em}p{text-align:justify;line-height:1.6}
@media print{nav{display:none}}</style>
<nav><button onclick="window.print()">Print / Save PDF</button>
<?php if($mode==='payroll'): ?><a href="<?=e($url.'&print=payroll&xlsx=1')?>">Excel</a><?php endif ?></nav>
<header><img width="74" src="<?=e(asset_url('assets/images/municipal.jpg'))?>" alt="Municipality seal">
<div>Republic of the Philippines<br>Province of Zamboanga del Sur<br><b>MUNICIPALITY OF MAHAYAG</b><br>Municipal Social Welfare and Development Office</div>
<img width="74" src="<?=e(asset_url('assets/images/mswdlogo.png'))?>" alt="MSWD"></header>
<h2><?=e($heading)?><br><?=$mode==='receipt'?'SHELTER ASSISTANCE':'Disaster-Affected Families/Individuals'?></h2>
<?php if($mode==='intake'): ?><p>Please present this approved intake form together with the required identification documents at the Municipal Social Welfare and Development Office or designated payout center on the confirmed payout schedule for verification and release of your approved shelter assistance.</p><?php endif ?>
<table><?php foreach($rows as $label=>$value): ?><tr><th><?=e($label)?></th><td><?=e($value)?></td></tr><?php endforeach ?></table>
<?php if($mode==='receipt'): ?><p>I acknowledge that I have received the amount of <?=e($words)?> (<?=e(shPeso($receipt['amount']))?>) from the authorized disbursing personnel of the Municipality of Mahayag, Zamboanga del Sur, as Shelter Assistance for disaster-related housing recovery and shelter needs.</p>
<?php elseif($mode==='payroll'): ?><table><thead><tr><th>No.</th><th>Application</th><th>Name</th><th>Barangay</th><th>Incident</th><th>Damage</th><th>Approved</th><th>Received</th><th>Status</th><th>Last receipt date</th><th>Signature</th><th>Remarks</th></tr></thead>
<?php foreach($list as $i=>$line): ?><tr><td><?=$i+1?></td><?php foreach($line as $value): ?><td><?=e($value)?></td><?php endforeach ?><td></td><td></td></tr><?php endforeach ?></table><?php endif ?>
<footer><?php foreach($signatures as $sig): ?><div><?=e($sig)?></div><?php endforeach ?></footer></html>
