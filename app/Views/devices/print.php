<?php
if($_GET['print']==='referral'){
    $letter=array_column($events,null,'id')[(int)($_GET['event']??0)]??null;
    adCheck($assigned && $letter && $letter['action_name']==='Refer');
    $info=json_decode($letter['details'],true);
    adCheck(!empty($info['Authorization to issue letter']));
    adAccess('Referral '.$letter['id']);
    ?>
    <!doctype html><html lang="en"><meta charset="utf-8"><title>MSWD Referral</title>
    <style>@page{size:A4;margin:22mm}body{font:12pt/1.7 serif;max-width:165mm;margin:auto}header{text-align:center}img{height:25mm}@media print{button{display:none}}</style>
    <button onclick="window.print()">Print referral</button><header><img src="<?=e(asset_url('assets/images/municipal.jpg'))?>" alt="Mahayag">
    <p>Republic of the Philippines<br>Municipality of Mahayag, Zamboanga del Sur<br>Municipal Social Welfare and Development Office</p><h2>Assistive Devices Referral</h2></header>
    <p><?=e($letter['reference_no'].' · '.$letter['created_at'])?></p><p>To <?=e($info['Receiving Institution'])?>,</p>
    <p>We respectfully refer <?=e($case['senior'])?> for <?=e($info['Requested Service'])?>.</p>
    <p><?=nl2br(e($info['Authorized Referral Summary']))?></p><p>Appointment <?=e($info['Appointment Date']?:'to be coordinated')?></p>
    <br><br>____________________________<br><?=e($letter['full_name'])?><br>Referring officer</html>
    <?php exit;
}
$receipt=$_GET['print']==='receipt';
$person=$answers['Senior citizen'];
$pages=[];
if($receipt){
    $event=array_column($events,null,'id')[(int)($_GET['event']??0)]??null;
    adCheck($event && $event['action_name']==='Release');
    $r=$lines[$event['request_id']];
    adCheck($portal||$assigned||$admin||$r['distributor']==$uid);
    $details=json_decode($event['details'],true);
    $pages[]=$r;
} elseif($_GET['print']==='intake'){
    foreach($lines as $r) if($r['approved'] && $r['approver'] && $r['stage']!=='Cancelled' && !$catalog[$r['item_id']]['referral'] &&
        ($portal||$assigned||$admin||$r['distributor']==$uid)) $pages[]=$r;
}
adCheck($pages,'No approved printable record.');
adAccess($receipt?'Receipt '.$event['id']:'Approved intake');
$logo=is_file(__DIR__.'/../../../public/assets/images/bagong-pilipinas.svg')?'bagong-pilipinas.svg':'mswdlogo.png';
?>
<!doctype html><html lang="en"><meta charset="utf-8"><title><?=e($case['reference_no'])?></title>
<style>
@page{size:A4 portrait;margin:14mm}body{font:11pt/1.4 Arial;color:#14263a;margin:auto;max-width:180mm}header,.sign{display:flex;justify-content:space-between;text-align:center;align-items:center}img{width:26mm;height:26mm;object-fit:contain}h1{text-align:center;font-size:15pt;border-block:2px solid;padding:8pt}table{border-collapse:collapse;width:100%;margin:12pt auto}td,th{border:1px solid #556677;text-align:left;padding:5pt;overflow-wrap:anywhere}th{width:35%}.sign div{width:30%;border-top:1px solid;margin-top:42pt}section+section{break-before:page}@media print{button{display:none}}
</style><button onclick="window.print()">Print / Save PDF</button>
<?php foreach($pages as $r):
$fit='';
foreach($events as $ev) if($ev['request_id']==$r['id'] && $ev['action_name']==='Appointment' && json_decode($ev['details'],true)['Appointment type']==='Personal fitting'){ $fit=json_decode($ev['details'],true)['Appointment'];break; } elseif($ev['request_id']==$r['id'] && $ev['action_name']==='Professional'){ $fit=json_decode($ev['details'],true)['Fitting Appointment Date']??'';break; }
$rows=['Application'=>$case['reference_no'],'Beneficiary'=>$case['senior'].' · '.$case['beneficiary_ref'],'Barangay'=>$case['barangay']];
if($receipt){
    $rows+=['Distribution reference'=>$event['reference_no'],'Date and time received'=>$event['created_at'],'Location'=>$details['Location'],'Method'=>$details['Method'],
        'Received by'=>$details['Receiving Person'].' · '.$details['Relationship to Beneficiary'],'Device'=>$details['Device'],'Model / asset'=>$details['Model'].' · '.$details['Asset'],
        'Serial number'=>$details['Serial'],'Specification / size'=>$details['Specification'].' · '.$details['Size'],'Quantity received'=>$event['quantity'].' '.$details['Unit'],
        'Condition at release'=>$details['Condition'],'Orientation'=>'Usage and maintenance instructions provided'];
} else {
    $rows+=['Applied / approved'=>$case['submitted_at'].' / '.$r['approved_at'],'Age at application / sex / civil status'=>($case['age_years']??'For verification').' · '.$person['Sex'].' · '.$person['Civil Status'],
        'Residence'=>$person['Permanent Residential Address'],'Representative'=>$answers['Collection']['Representative Full Name']?:$answers['Representative']['Representative Full Name'],
        'Approved device'=>$catalog[$r['item_id']]['item_name'],'Specification / size'=>$r['specification'].' · '.$r['device_size'],
        'Approved quantity'=>$r['approved'].' '.$catalog[$r['item_id']]['default_unit'],'Physical distribution'=>$r['method']?:'To be confirmed','Fitting appointment'=>$fit,
        'Collection location'=>$r['location']?:'To be confirmed','Distribution date and time'=>$r['appointment']?:'To be confirmed','Verification reference'=>$case['reference_no'].' / '.$r['id']];
}?>
<section><header><img src="<?=e(asset_url('assets/images/municipal.jpg'))?>" alt="Mahayag">
<div>Republic of the Philippines<br>Province of Zamboanga del Sur<br><b>MUNICIPALITY OF MAHAYAG<br>MUNICIPAL SOCIAL WELFARE AND DEVELOPMENT OFFICE</b></div>
<img src="<?=e(asset_url('assets/images/'.$logo))?>" alt="Government logo"></header>
<h1><?=$receipt?'ASSISTIVE DEVICE ACKNOWLEDGMENT RECEIPT':'ASSISTIVE DEVICES INTAKE FORM'?><br>Senior Citizens</h1>
<table><?php foreach($rows as $key=>$value):if(!$value)continue;?><tr><th><?=e($key)?></th><td><?=e($value)?></td></tr><?php endforeach?></table>
<p><?=$receipt?'I acknowledge that I have received the assistive device listed above from the Municipal Social Welfare and Development Office of Mahayag, Zamboanga del Sur, under its assistance program for senior citizens.':'Please present this approved intake form together with the required identification documents at the Municipal Social Welfare and Development Office or designated distribution area on your confirmed schedule for verification and release of your approved assistive device.'?></p>
<div class="sign">
<?php if($receipt):?><div>Received by<br><?=e($details['Receiving Person'])?></div><div>Released by<br><?=e($event['full_name'])?></div><div>Verified by<br><?=e($details['Verifier'])?></div>
<?php else:?><div>Assisted by<br><?=e($case['officer'])?><br>Social Welfare Officer</div><div>Approved by<br><?=e($r['administrator'])?><br><?=e($r['designation'])?></div><div>Acknowledged by<br>Senior Citizen / Authorized Representative</div><?php endif?>
</div><p>Date ____________________</p></section><?php endforeach?></html>
