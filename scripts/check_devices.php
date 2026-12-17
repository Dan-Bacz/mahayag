<?php
declare(strict_types=1);
// Offline checks only. No application configuration, database or mail transport.
if(PHP_SAPI!=='cli') exit;
require dirname(__DIR__).'/app/Services/Devices.php';
require dirname(__DIR__).'/app/Services/DeviceActions.php';
$policy=json_decode(file_get_contents(dirname(__DIR__).'/config/devices.json'),true,512,JSON_THROW_ON_ERROR);
$checks=0;
function expectDevice(bool $ok,string $message):void {
    global $checks;
    if(!$ok) throw new RuntimeException($message);
    $checks++;
}
function rejectDevice(callable $call):void {
    try{$call();}catch(DomainException $e){expectDevice(true,'');return;}
    throw new RuntimeException('Invalid data accepted');
}
$names=array_merge(...array_values($policy['catalog']));
expectDevice(count($names)===count(array_unique($names)),'Duplicate device option');
expectDevice(adAge(date('Y-m-d',strtotime('-65 years')))===65,'Birthday calculation');
expectDevice(adAge('')===null && adAge('2999-01-01')===null,'Unverified date');
foreach(['0','-1','1.5','2e2','',101] as $invalid) rejectDevice(fn()=>adNumber($invalid,100));
rejectDevice(fn()=>adFields(['Date'=>'date'],['Date'=>'2025-02-29']));
rejectDevice(fn()=>adFields(['Consent'=>'check'],[]));
rejectDevice(fn()=>adFields(['Role'=>['Personal']],['Role'=>'Unknown']));
rejectDevice(fn()=>adFields($policy['actions']['Prepare'],[]));
$uid=10;$portal=true;$professional=$distribution=$assigned=$admin=$inventory=false;
$line=['stage'=>'Distribution Scheduled','distributor'=>10,'released'=>0,'reserved'=>1];
expectDevice(adAllowed($line)===[],'Owner must not release');
$portal=false;$admin=true;
expectDevice(!in_array('Release',adAllowed($line),true),'Administrator cannot confirm release');
$admin=false;$distribution=true;
expectDevice(in_array('Release',adAllowed($line),true),'Assigned distribution');
$uid=11;
expectDevice(!in_array('Release',adAllowed($line),true),'Other distribution officer');
$uid=10;$line['reserved']=0;
expectDevice(!in_array('Release',adAllowed($line),true),'Empty reservation');
$distribution=false;$line['stage']='Awaiting Professional Fitting';$inventory=true;$line['reserved']=1;
expectDevice(!in_array('Prepare',adAllowed($line),true),'Cannot bypass personal fitting');
$professional=true;$inventory=false;
expectDevice(in_array('Fit',adAllowed($line),true),'Professional fitting');
$line['stage']='Device Released';$line['released']=1;$line['reserved']=0;$professional=false;$assigned=true;
expectDevice(in_array('Monitor',adAllowed($line),true),'Post-release monitoring');
expectDevice(!in_array('Complete',adAllowed($line),true),'Monitoring before completion');
$line['stage']='Additional Information Required';$portal=true;
expectDevice(adAllowed($line)===['Supplement'],'Restricted revision');
echo "$checks device checks passed.\n";
