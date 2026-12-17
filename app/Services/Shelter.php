<?php
declare(strict_types=1);

function shQuery(PDO $db,string $sql,array $args=[]): PDOStatement
{
    $q=$db->prepare($sql);
    $q->execute($args);
    return $q;
}

function shRequire($ok,string $message='This action is unavailable. Refresh the case and check your permissions.'): void
{
    if(!$ok) throw new DomainException($message);
}

function shCents($value, int $digits=10): int
{
    shRequire(is_string($value) && preg_match('/^[0-9]{1,'.$digits.'}(?:\.[0-9]{1,2})?$/D',$value),
        'Enter a nonnegative PHP amount within the database precision, with up to two decimal places.');
    $parts=explode('.',$value);
    return (int)$parts[0]*100+(int)str_pad($parts[1]??'',2,'0');
}

function shDecimal(int $n): string
{
    shRequire($n>=0 && $n<=999999999999999,'Amount is outside the supported range.');
    return intdiv($n,100).'.'.str_pad((string)($n%100),2,'0',STR_PAD_LEFT);
}

function shPeso($v): string
{
    if($v===null || $v==='') return 'For assessment';
    return '₱'.preg_replace('/\B(?=(\d{3})+\.)/',',',shDecimal(shCents((string)$v,13)));
}

function shRef(string $kind): string
{
    return 'SH-'.$kind.'-'.strtoupper(bin2hex(random_bytes(8)));
}

function shValidate(array $schema,array $input,array $options): array
{
    $out=[];
    foreach($schema as $key=>$type){
        $v=$input[$key]??'';
        if(is_array($type)){
            $out[$key]=[];
            foreach(($input[$key]??[]) as $row){
                $clean=shValidate($type,$row,$options);
                if(array_filter($clean,fn($x)=>$x!=='')) $out[$key][]=$clean;
            }
        }elseif(is_int($type) && $type<0){
            $out[$key]=array_values(array_unique($input[$key]??[]));
            foreach($out[$key] as $choice) shRequire(in_array($choice,$options[-$type],true));
        }else{
            shRequire(is_string($v) && strlen($v)<=($type==='area'?5000:220),"Check $key.");
            $v=trim($v);
            if($v!==''){
                if(is_int($type)) shRequire(in_array($v,$options[$type],true),"Invalid $key.");
                if($type==='money') $v=shDecimal(shCents($v,$key==='Requested amount'?10:13));
                if($type==='check') shRequire($v==='1');
                if($type==='number') shRequire(ctype_digit($v),"Invalid $key.");
                if($type==='date'){
                    $parsed=date_create_from_format('!Y-m-d',$v);
                    shRequire($parsed && $parsed->format('Y-m-d')===$v,"Invalid $key.");
                }
                if($type==='email') shRequire(filter_var($v,FILTER_VALIDATE_EMAIL),'Invalid email.');
                if($type==='time') shRequire(preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D',$v));
            }
            $out[$key]=$v;
        }
    }
    return $out;
}

function shTotals(array $answers): array
{
    $gross=$covered=0;
    $known=!empty($answers['expenses']) && empty($answers['Estimates subject to assessment']);
    $allCovered=$known;
    foreach($answers['expenses'] as $row){
        if($row['Estimated']==='') $known=false;
        if($row['Covered']==='') $allCovered=false;
        $cost=$row['Estimated']===''?null:shCents($row['Estimated'],13);
        $paid=$row['Covered']===''?null:shCents($row['Covered'],13);
        shRequire($cost===null || $paid===null || $paid<=$cost,'Covered amount exceeds estimated expense.');
        if($cost!==null) $gross+=$cost;
        if($paid!==null) $covered+=$paid;
    }
    // Covered includes previous assistance already spent. Only uncommitted resources offset the gap.
    $need=null;
    if($known && $allCovered && $answers['Personal funds']!=='' && $answers['Expected family support']!==''){
        $need=shDecimal(max(0,$gross-$covered-shCents($answers['Personal funds'],13)-shCents($answers['Expected family support'],13)));
    }
    return [$known?shDecimal($gross):null,$allCovered?shDecimal($covered):null,$need];
}

function shCase(PDO $db,int $id,bool $lock=false): array
{
    return shQuery($db,"SELECT a.*,s.*,b.first_name,b.last_name,b.reference_no beneficiary_ref,ba.email,
        u.full_name officer,p.id entry_id,p.payroll_id,p.released_amount,p.status entry_status,
        t.payroll_reference,t.status payroll_status,t.payout_date,t.payout_location,t.funding_source,
        z.disburser,z.payout_time,z.returned
        FROM disaster_shelter_applications s JOIN assistance_applications a ON a.id=s.application_id
        JOIN beneficiaries b ON b.id=a.beneficiary_id JOIN users u ON u.id=s.officer_id
        LEFT JOIN beneficiary_accounts ba ON ba.id=a.beneficiary_account_id
        LEFT JOIN disaster_emergency_relief_payroll_entries p ON p.application_id=a.id
        LEFT JOIN disaster_emergency_relief_payroll_batches t ON t.id=p.payroll_id
        LEFT JOIN disaster_shelter_schedules z ON z.payroll_id=t.id
        WHERE a.id=?".($lock?' FOR UPDATE':''),[$id])->fetch(PDO::FETCH_ASSOC)?:[];
}

function shEvent(PDO $db,int $id,int $actor,string $action,array $details,?string $amount=null): void
{
    shQuery($db,'INSERT INTO disaster_shelter_events(reference_no,application_id,actor,action_name,details,amount) VALUES(?,?,?,?,?,?)',
        [shRef('LOG'),$id,$actor,$action,json_encode($details,JSON_THROW_ON_ERROR),$amount]);
}

function shMail(?string $email,string $stage): void
{
    if(!$email) return;
    try {
        mswd_send_email($email,'MSWD Shelter Assistance update','<p>'.e($stage).'. Sign in to your MSWD account and open Shelter Assistance to review details, documents and appointments.</p>');
    } catch(Throwable $error){ error_log('Shelter notification failed'); }
}

function shSchedule(PDO $pdo,array $a): array
{
    $last=shQuery($pdo,"SELECT details FROM disaster_shelter_events WHERE application_id=? AND action_name='Authorize next release' ORDER BY id DESC LIMIT 1",[$a['id']])->fetchColumn();
    return $last?json_decode($last,true):['Date'=>$a['payout_date'],'Time'=>$a['payout_time'],'Location'=>$a['payout_location']];
}
