<?php
declare(strict_types=1);

function adQuery(string $sql,array $params=[]): PDOStatement {
    global $pdo;
    $q=$pdo->prepare($sql);
    $q->execute($params);
    return $q;
}
function adCheck($ok,string $message='This action is unavailable. Refresh the record.'): void {
    if(!$ok) throw new DomainException($message);
}
function adRef(string $prefix='SC-AD'): string {
    return $prefix.'-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(6)));
}
function adJson(array $data): string {
    return json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
}
function adNumber($value,int $max=2147483647): int {
    adCheck(filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>$max]])!==false,"Enter a whole number from 1 to $max.");
    return (int)$value;
}
function adText($value,int $limit=180,bool $required=false): string {
    adCheck(is_scalar($value) && mb_strlen(trim((string)$value))<=$limit,"Check the text length (maximum $limit characters).");
    $v=trim((string)$value);
    adCheck(!$required || $v!=='','Please complete the required fields.');
    return $v;
}
function adFields(array $schema,array $input,array $required=[]): array {
    $data=[];
    foreach($schema as $label=>$type){
        $value=$input[$label]??'';
        $many=in_array($label,['Areas of difficulty','Home Accessibility Concerns','Additional assessment','Unavailable documents'],true);
        if($many && $value==='') $value=[];
        if($many){
            adCheck(is_array($value));
            foreach($value as $v) adCheck(in_array($v,$type,true));
            $data[$label]=array_values(array_unique($value));
            continue;
        }
        $v=adText($value,$type==='textarea'?2000:180);
        if($type==='check' || in_array($label,$required,true)) adCheck($v!=='',"Complete “{$label}”.");
        if($v!==''){
            if(is_array($type)) adCheck(in_array($v,$type,true));
            elseif($type==='check') adCheck($v==='1');
            elseif($type==='email') adCheck(filter_var($v,FILTER_VALIDATE_EMAIL),'Check email address.');
            elseif($type==='number') adNumber($v);
            elseif(in_array($type,['date','time','datetime-local'],true)){
                $format=['date'=>'Y-m-d','time'=>'H:i','datetime-local'=>'Y-m-d\TH:i'][$type];
                $parsed=DateTimeImmutable::createFromFormat('!'.$format,$v);
                adCheck($parsed && $parsed->format($format)===$v,"Check $label.");
            }
        }
        $data[$label]=$v;
    }
    return $data;
}
function adAge(string $dob): ?int {
    if(!$dob || $dob>date('Y-m-d') || $dob<'1800-01-01') return null;
    return (new DateTimeImmutable($dob))->diff(new DateTimeImmutable('today'))->y;
}
function adNotify(array $ids,string $message): void {
    foreach(array_unique(array_filter($ids)) as $uid)
        adQuery("INSERT INTO notifications(user_id,title,message) SELECT id,'Assistive Devices',? FROM users WHERE id=? AND status='active'",[$message,$uid]);
}
function adAdmins(): array {
    return adQuery("SELECT u.id FROM users u JOIN roles r ON r.id=u.role_id WHERE r.name='Administrator' AND u.status='active'")->fetchAll(PDO::FETCH_COLUMN);
}
function adLedger($batch,$type,$qty,$app,$ref): void {
    global $uid;
    adQuery('INSERT INTO material_inventory_transactions(batch_id,transaction_type,quantity,application_id,reference_no,created_by) VALUES(?,?,?,?,?,?)',[$batch,$type,$qty,$app,$ref,$uid]);
}
function adCatalog(): array {
    return adQuery("SELECT c.item_id AS catalog_id,c.*,i.item_name,i.default_unit,i.description,
        COALESCE((SELECT SUM(b.available_quantity-b.reserved_quantity) FROM material_inventory_batches b
        JOIN senior_device_assets x ON x.batch_id=b.id WHERE b.item_id=c.item_id AND b.status='active'
        AND b.item_condition IN ('New','Good Condition') AND (b.expiration_date IS NULL OR b.expiration_date>=CURRENT_DATE)),0) free
        FROM senior_device_catalog c JOIN material_inventory_items i ON i.id=c.item_id ORDER BY c.family,i.item_name")->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
}
function adCase(int $id,bool $lock=false){
    return adQuery("SELECT a.*,d.*,b.reference_no beneficiary_ref,CONCAT_WS(' ',b.first_name,b.last_name) senior,
        u.full_name officer,ba.email FROM senior_assistive_device_applications d JOIN assistance_applications a ON a.id=d.application_id
        JOIN beneficiaries b ON b.id=a.beneficiary_id LEFT JOIN users u ON u.id=d.officer_id
        LEFT JOIN beneficiary_accounts ba ON ba.id=a.beneficiary_account_id AND ba.beneficiary_id=a.beneficiary_id
        WHERE a.id=?".($lock?' FOR UPDATE':''),[$id])->fetch();
}
function adLines(int $id): array {
    return adQuery("SELECT r.id line_id,r.*,u.full_name administrator,COALESCE(NULLIF(s.position,''),'Administrator') designation,
        x.asset_ref,x.serial_no,x.model FROM senior_assistive_device_requests r LEFT JOIN users u ON u.id=r.approver
        LEFT JOIN staff s ON s.id=u.staff_id LEFT JOIN senior_device_assets x ON x.batch_id=r.batch_id WHERE application_id=? ORDER BY r.id",[$id])->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
}
function adEvents(int $id): array {
    return adQuery("SELECT e.*,u.full_name FROM senior_device_events e JOIN users u ON u.id=e.actor
        JOIN senior_assistive_device_requests r ON r.id=e.request_id WHERE r.application_id=? ORDER BY e.id DESC",[$id])->fetchAll();
}
function adAccess(string $purpose): void {
    global $id,$portal,$account,$uid;
    adQuery('INSERT INTO senior_device_access(application_id,account_id,staff_id,purpose) VALUES(?,?,?,?)',[$id,$portal?$account['id']:null,$uid?:null,$purpose]);
}
function adDocuments(int $case,int $bid,array $requirements,array &$paths): void {
    global $projectRoot,$uid;
    $files=$_FILES['proof']??[];
    foreach($requirements as $req){
        $key=$req['id'];
        $err=$files['error'][$key]??UPLOAD_ERR_NO_FILE;
        if($err===UPLOAD_ERR_NO_FILE) continue;
        adCheck($err===UPLOAD_ERR_OK && $files['size'][$key]<=5242880,'Upload a file up to 5 MB.');
        $tmp=$files['tmp_name'][$key];
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $ext=['application/pdf'=>'pdf','image/png'=>'png','image/jpeg'=>'jpg'][$mime]??null;
        adCheck($ext && is_uploaded_file($tmp),'Use PDF, PNG or JPEG.');
        $name='device_'.bin2hex(random_bytes(20)).'.'.$ext;
        $dir=$projectRoot.'/storage/devices';
        adCheck(is_dir($dir)||mkdir($dir,0700,true));
        adCheck(move_uploaded_file($tmp,$dir.'/'.$name),'Unable to store attachment.');
        $paths[]=$dir.'/'.$name;
        adQuery('INSERT INTO documents(beneficiary_id,assistance_application_id,category,original_name,stored_name,mime_type,file_size,uploaded_by) VALUES(?,?,?,?,?,?,?,?)',
            [$bid,$case,$req['name'],adText(basename($files['name'][$key]),250),$name,$mime,$files['size'][$key],$uid?:null]);
    }
}

function adSubmit(): int {
    global $pdo,$policy,$profile,$account,$service,$uid,$catalog,$requirements,$paths,$officers,$draftKey,$defaults;
    $token=adText($_POST['token']??'',32,true);
    adCheck(hash_equals($_SESSION[$draftKey]['token']??'-',$token),'This form was already submitted or expired.');
    $answers=[];
    foreach($policy['sections'] as $section=>$schema){
        $raw=$_POST['answers'][$section]??[];
        foreach($defaults[$section]??[] as $label=>$value) if($value!=='' && $value!==null) $raw[$label]=$value;
        $answers[$section]=adFields($schema,$raw,['Senior Citizen Full Name','Application type','Barangay','Completed by','Mobility','Preferred method']);
    }
    $senior=$answers['Senior citizen'];
    $rep=$answers['Representative'];
    adCheck($uid || $rep['Completed by']!=='MSWD Officer-Assisted Application','Officer-assisted submissions require an assigned officer.');
    if(!in_array($rep['Completed by'],['Senior Citizen Personally','MSWD Officer-Assisted Application'],true)){
        foreach(['Representative Full Name','Relationship to Senior Citizen','Contact Number','Reason for Representation'] as $k) adText($rep[$k],180,true);
    } else adCheck($senior['Application type']!=='Application Through Authorized Representative','Provide representative details.');
    if($answers['Collection']['Representative needed']==='Yes') adText($answers['Collection']['Representative Full Name'],180,true);
    $items=$_POST['items']??[];
    adCheck(is_array($items)&&count($items)>0,'Select a device or referral.');
    $bid=$profile['id'];
    adCheck(adQuery("SELECT id FROM beneficiaries WHERE id=? AND category_id=? AND status='active' FOR UPDATE",[$bid,$service['category_id']])->fetchColumn());
    $ref=adRef();
    $officer=array_key_first($officers);
    adQuery("INSERT INTO assistance_applications(reference_no,beneficiary_id,beneficiary_account_id,category_id,service_type_id,requested_by,
        purpose,problem_presented,needs_assessment,consent_given,declaration_accepted,privacy_accepted,verification_authorized,status,submitted_at)
        VALUES(?,?,?,?,?,?,'Assistive Devices','Functional support','For assessment',1,1,1,1,'Pending Officer Review',NOW())",
        [$ref,$bid,$account['id']??null,$service['category_id'],$service['id'],$uid?:null]);
    $new=(int)$pdo->lastInsertId();
    adQuery('INSERT INTO senior_assistive_device_applications(application_id,submission_key,officer_id,answers,age_years,barangay) VALUES(?,?,?,?,?,?)',
        [$new,$token,$officer,adJson($answers),adAge($senior['Date of Birth']),adText($senior['Barangay'],150)]);
    foreach($items as $key=>$row){
        $c=$catalog[$key]??null;
        adCheck($c && $c['enabled'] && isset($row['selected']),'Select an authorized request.');
        $details=adFields($policy['request']+($policy['specific'][$c['family']]??[]),$row,['Intended Use','Reason for Request']);
        $qty=adNumber($row['quantity']??0,$c['referral']?1:$policy['maximumUnits']);
        adQuery('INSERT INTO senior_assistive_device_requests(application_id,requested_item,item_id,details,requested,professional,fitting) VALUES(?,?,?,?,?,?,?)',
            [$new,$key,$key,adJson($details),$qty,$c['professional'],$c['fitting']]);
    }
    adDocuments($new,$bid,$requirements,$paths);
    adQuery("INSERT INTO assistance_application_history(application_id,new_status,changed_by,remarks) VALUES(?,'Pending Officer Review',?,'Device request submitted')",[$new,$uid?:null]);
    adNotify($officer?[$officer]:adAdmins(),"Review $ref in the device queue.");
    return $new;
}
function adInventory(string $action): array {
    $waiting=[];
    global $catalog,$policy,$pdo,$uid,$admin,$inventory;
    $ref=adRef('ASSET');
    if($action==='Catalog'){
        adCheck($admin);
        $name=adText($_POST['name']??'',150,true);
        $family='';
        foreach($policy['catalog'] as $group=>$names) if(in_array($name,$names,true)) $family=$group;
        adCheck(in_array($name,$policy['catalog'][$family]??[],true));
        adCheck(!in_array($name,array_column($catalog,'item_name'),true),'Already authorized. Use the catalog controls to update availability.');
        $referral=isset($_POST['referral']);
        adCheck($referral || !preg_match('/assessment|referral|unsure/i',$name),'This option requires a referral.');
        $code='SC-'.substr(hash('sha256',$name),0,32);
        $unit=$_POST['unit']??'';
        adCheck(in_array($unit,['Unit','Piece','Pair','Set'],true));
        adQuery("INSERT INTO material_inventory_items(category_id,item_code,item_name,description,default_unit,status,created_by)
            SELECT id,?,?,?,?,'inactive',? FROM material_categories WHERE code='SC_DEVICE'",
            [$code,$name,adText($_POST['description']??'',500,true),$referral?'Referral':$unit,$uid]);
        $item=$pdo->lastInsertId();
        $fit=isset($_POST['fitting']);
        adQuery('INSERT INTO senior_device_catalog(item_id,family,referral,professional,fitting,serialized,low_stock) VALUES(?,?,?,?,?,?,?)',
            [$item,$family,(int)$referral,(int)($fit||isset($_POST['professional'])),(int)$fit,(int)isset($_POST['serialized']),adNumber($_POST['threshold']??1)]);
    } elseif($action==='Toggle'){
        adCheck($admin);
        adQuery('UPDATE senior_device_catalog SET enabled=1-enabled WHERE item_id=?',[adNumber($_POST['item']??0)]);
    } elseif($action==='Policy'){
        adCheck($admin);
        $item=adNumber($_POST['item']??0);
        adCheck(isset($catalog[$item]));
        $fit=isset($_POST['fitting']);
        $clinical=$fit||isset($_POST['professional']);
        adQuery('UPDATE senior_device_catalog SET professional=?,fitting=?,low_stock=? WHERE item_id=?',
            [(int)$clinical,(int)$fit,adNumber($_POST['threshold']??1),$item]);
    } elseif($action==='Adjust'){
        adCheck($inventory);
        $batch=adNumber($_POST['batch']??0);
        $qty=adNumber($_POST['quantity']??0,100000);
        $reason=adText($_POST['reason']??'',180,true);
        $row=adQuery("SELECT b.*,x.serial_no FROM material_inventory_batches b JOIN senior_device_assets x ON x.batch_id=b.id WHERE b.id=? FOR UPDATE",[$batch])->fetch();
        adCheck($row && !$row['serial_no'] && $row['status']==='active','Use the asset condition for a serialized unit.');
        $sign=($_POST['direction']??'')==='Increase'?1:-1;
        $delta=$sign*$qty;
        adCheck(adQuery('UPDATE material_inventory_batches SET available_quantity=available_quantity+? WHERE id=? AND available_quantity+?>=reserved_quantity',
            [$delta,$batch,$delta])->rowCount()===1,'Adjustment exceeds usable unreserved units.');
        adLedger($batch,'adjustment',$delta,null,$ref);
        adQuery('UPDATE material_inventory_transactions SET remarks=? WHERE reference_no=?',[$reason,$ref]);
    } elseif($action==='Stock'){
        adCheck($inventory);
        $item=adNumber($_POST['item']??0);
        $c=$catalog[$item]??null;
        adCheck($c && !$c['referral']);
        $serial=adText($_POST['serial']??'',100,(bool)$c['serialized']);
        $qty=adNumber($_POST['quantity']??0,$serial!==''?1:100000);
        if($serial!=='') adCheck(!adQuery('SELECT 1 FROM senior_device_assets WHERE serial_no=?',[$serial])->fetchColumn(),'This serial number is already registered.');
        $condition=$_POST['condition']??'';
        adCheck(in_array($condition,['New','Good Condition'],true));
        adQuery("INSERT INTO material_inventory_batches(item_id,batch_no,item_condition,quantity_received,available_quantity,date_received,source_of_supplies,donor_name,storage_location,created_by)
            VALUES(?,?,?,?,?,CURRENT_DATE,?,?,?,?)",[$item,$ref,$condition,$qty,$qty,adText($_POST['source'],180,true),adText($_POST['donor']??''),adText($_POST['location'],180,true),$uid]);
        $batch=$pdo->lastInsertId();
        adQuery('INSERT INTO senior_device_assets(batch_id,asset_ref,serial_no,model,specification,device_size,warranty) VALUES(?,?,?,?,?,?,?)',
            [$batch,$ref,$serial===''?null:$serial,adText($_POST['model'],150,true),adText($_POST['spec'],180,true),adText($_POST['size']??'',80),$_POST['warranty']?:null]);
        adLedger($batch,'stock_in',$qty,null,$ref);
        $waiting=adQuery("SELECT DISTINCT d.officer_id,ba.email FROM senior_assistive_device_requests r JOIN senior_assistive_device_applications d USING(application_id)
            JOIN assistance_applications a ON a.id=d.application_id LEFT JOIN beneficiary_accounts ba ON ba.id=a.beneficiary_account_id AND ba.beneficiary_id=a.beneficiary_id AND ba.status='active'
            WHERE r.item_id=? AND r.stage='Waiting for Available Device' AND r.specification=? AND (r.device_size IS NULL OR r.device_size='' OR r.device_size=?)",[$item,trim($_POST['spec']),trim($_POST['size']??'')])->fetchAll();
        if($waiting) adNotify(array_merge(array_column($waiting,'officer_id'),$policy['inventory']),'Stock received. Review compatibility and waiting list priority before reserving.');
    } else {
        adCheck($inventory && $action==='Condition');
        $batch=adNumber($_POST['batch']??0);
        $status=$_POST['condition']??'';
        adCheck(in_array($status,['active','damaged','recalled'],true));
        adCheck(adQuery("UPDATE material_inventory_batches b JOIN senior_device_assets x ON x.batch_id=b.id SET b.status=?
            WHERE b.id=? AND b.reserved_quantity=0 AND b.available_quantity>0",[$status,$batch])->rowCount()===1,'Check current status and outstanding allocations.');
        adLedger($batch,'adjustment',0,null,$ref);
        adQuery('UPDATE material_inventory_transactions SET remarks=? WHERE reference_no=?',[$status.' · '.adText($_POST['reason'],180,true),$ref]);
    }
    audit($pdo,'Device '.$action,$ref,['item'=>$item??null,'batch'=>$batch??null]);
    return array_unique(array_filter(array_column($waiting,'email')));
}

