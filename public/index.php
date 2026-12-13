<?php
declare(strict_types=1);

/*
 * The repository is normally /home/<cpanel-user>/repositories/mahayag while
 * this file is deployed to /home/<cpanel-user>/public_html. Keep the private
 * application tree outside the document root and discover it from known,
 * non-public candidates. A future server can override this with the
 * MSWD_PRIVATE_ROOT Apache/PHP environment variable.
 */
$publicRoot = __DIR__;
$privateRoot = getenv('MSWD_PRIVATE_ROOT') ?: null;
$rootCandidates = array_filter([
    $privateRoot,
    dirname($publicRoot) . '/repositories/mahayag',
    dirname($publicRoot) . '/mahayag',
    dirname($publicRoot),
]);
$projectRoot = null;
foreach ($rootCandidates as $candidate) {
    $candidate = rtrim($candidate, '/\\');
    if (is_file($candidate . '/config/app.php') && realpath($candidate) !== realpath($publicRoot)) {
        $projectRoot = $candidate;
        break;
    }
}
if ($projectRoot === null) {
    http_response_code(503);
    exit('Application configuration is unavailable.');
}
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>!empty($_SERVER['HTTPS']),'httponly'=>true,'samesite'=>'Lax']); session_start();
require $projectRoot.'/app/Helpers/security.php'; $app=$GLOBALS['app']=require $projectRoot.'/config/app.php';
$autoload = $projectRoot . '/vendor/autoload.php'; if (is_file($autoload)) require_once $autoload;
header('Link: </assets/images/logo.png>; rel="icon"; type="image/png"');
header('X-Frame-Options: SAMEORIGIN'); header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0'); header('Pragma: no-cache');
$requestPath = rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'), '/');
$adminEntry = $requestPath !== '' && str_ends_with($requestPath, '/admin');
if ($adminEntry) {
    // /admin is the staff entry point: signed-out users see login, while an
    // authenticated user returning with the browser Back button stays in the dashboard.
    $route = auth_user() ? 'dashboard' : 'login';
} else {
    $route = $_GET['route'] ?? (auth_user()?'dashboard':'landing');
}
if ($route === 'login' && auth_user() && $_SERVER['REQUEST_METHOD'] !== 'POST') redirect('?route=dashboard');
$pdo=null; if($route!=='login' && $route!=='landing' || in_array($route,['register','beneficiary-register','beneficiary-login','beneficiary-apply','beneficiary-portal','beneficiary-account-logout','beneficiary-applications','beneficiary-application-review','officer-requests','category-assignments','notifications'],true) || $_SERVER['REQUEST_METHOD']==='POST') $pdo=require $projectRoot.'/config/database.php';
if($route==='landing'){ $title='MSWD Mahayag'; include $projectRoot.'/app/Views/landing.php'; exit; }
if(in_array($route,['register','officer-requests'],true)){require $projectRoot.'/app/Workflows/registration.php';}
if(in_array($route,['beneficiaries','beneficiary-create','beneficiary-approvals','beneficiary-status','beneficiary-view','beneficiary-review','document-view'],true)){require $projectRoot.'/app/Workflows/beneficiary-registration.php';}
if(in_array($route,['beneficiary-register','beneficiary-login','beneficiary-apply','beneficiary-portal','beneficiary-account-logout','beneficiary-applications','beneficiary-application-review'],true)){require $projectRoot.'/app/Workflows/beneficiary-account.php';}
if($route==='category-assignments'){require $projectRoot.'/app/Workflows/category-assignments.php';}
if($route==='notifications'){require $projectRoot.'/app/Workflows/notifications.php';}
if($route==='login' && $_SERVER['REQUEST_METHOD']==='POST'){require $projectRoot.'/app/Workflows/login.php';}
if($route==='login' && $_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$attempts=$_SESSION['_login_attempts']??['count'=>0,'at'=>time()];if(time()-$attempts['at']>900)$attempts=['count'=>0,'at'=>time()];if($attempts['count']>=5){flash('danger','Too many failed attempts. Please wait 15 minutes.');redirect('?route=login');}$s=$pdo->prepare('SELECT u.*,r.name role_name FROM users u JOIN roles r ON r.id=u.role_id WHERE u.username=? AND u.status="active" LIMIT 1');$s->execute([trim($_POST['username']??'')]);$row=$s->fetch();if($row&&password_verify($_POST['password']??'',$row['password_hash'])){unset($_SESSION['_login_attempts']);session_regenerate_id(true);$_SESSION['user']=['id'=>(int)$row['id'],'full_name'=>$row['full_name'],'role_name'=>$row['role_name']];audit($pdo,'login',$row['username']);redirect('?route=dashboard');}$attempts['count']++;$attempts['at']=time();$_SESSION['_login_attempts']=$attempts;audit($pdo,'failed_login',trim($_POST['username']??''));flash('danger','Invalid username or password.');redirect('?route=login');}
if($route==='logout'){if(auth_user())audit($pdo,'logout');session_destroy();redirect('?route=login');} if(!in_array($route,['login','register','beneficiary-register','beneficiary-login','beneficiary-apply','beneficiary-portal','beneficiary-account-logout'],true)) require_auth();
require $projectRoot.'/app/Workflows/objective-modules.php';
if(in_array($route,['programs','program-manage','category-beneficiaries','category-cases','category-assistance','category-services'],true)){require $projectRoot.'/app/Workflows/programs.php';}
if(in_array($route,['officer-category','officer-case-create','officer-assistance-create','officer-services'],true)){require $projectRoot.'/app/Workflows/officer-category.php';}
if (!has_role('Administrator') && in_array($route, ['beneficiaries','cases','assistance'], true)) {
    $scope = ' INNER JOIN officer_category_assignments oa ON oa.category_id=b.category_id AND oa.user_id=? AND oa.unassigned_at IS NULL ';
    $params = [auth_user()['id']];
    $categoryFilter = (int)($_GET['category_id'] ?? 0);
    if ($route === 'beneficiaries') {
        $title = 'My Beneficiaries'; $q = trim($_GET['q'] ?? ''); $like = "%$q%";
        $sql = "SELECT b.*,c.name category_name,creator.full_name created_by_name FROM beneficiaries b $scope LEFT JOIN beneficiary_categories c ON c.id=b.category_id LEFT JOIN users creator ON creator.id=b.created_by WHERE b.status<>'archived' AND (b.reference_no LIKE ? OR b.first_name LIKE ? OR b.last_name LIKE ? OR b.barangay LIKE ?)";
        $queryParams = array_merge($params, [$like,$like,$like,$like]); if ($categoryFilter > 0) { $sql .= ' AND b.category_id=?'; $queryParams[] = $categoryFilter; }
        $s = $pdo->prepare($sql.' ORDER BY b.id DESC LIMIT 100'); $s->execute($queryParams); $data['rows'] = $s->fetchAll(); $action=['label'=>'Register beneficiary','href'=>'?route=beneficiary-create'.($categoryFilter>0?'&category_id='.$categoryFilter:'')];
    } elseif ($route === 'cases') {
        $title = 'My Case Management';
        $sql = "SELECT c.*,CONCAT(b.first_name,' ',b.last_name) beneficiary_name,p.name program_name FROM cases c JOIN beneficiaries b ON b.id=c.beneficiary_id $scope LEFT JOIN programs p ON p.id=c.program_id"; if ($categoryFilter > 0) { $sql .= ' WHERE b.category_id=?'; $params[] = $categoryFilter; }
        $s = $pdo->prepare($sql.' ORDER BY c.id DESC LIMIT 100'); $s->execute($params); $data['rows'] = $s->fetchAll(); $action=['label'=>'Add case','href'=>'?route=officer-case-create'.($categoryFilter>0?'&category_id='.$categoryFilter:'')];
    } else {
        $title = 'My Assistance Records';
        $sql = "SELECT a.*,CONCAT(b.first_name,' ',b.last_name) beneficiary_name,p.name program_name FROM assistance_records a JOIN beneficiaries b ON b.id=a.beneficiary_id $scope LEFT JOIN programs p ON p.id=a.program_id"; if ($categoryFilter > 0) { $sql .= ' WHERE b.category_id=?'; $params[] = $categoryFilter; }
        $s = $pdo->prepare($sql.' ORDER BY a.id DESC LIMIT 100'); $s->execute($params); $data['rows'] = $s->fetchAll(); $action=['label'=>'Add assistance or service','href'=>'?route=officer-assistance-create'.($categoryFilter>0?'&category_id='.$categoryFilter:'')];
    }
    include $projectRoot.'/app/Views/layout.php';
    include $projectRoot.'/app/Views/'.($route==='beneficiaries'?'beneficiaries':($route==='cases'?'cases':'assistance')).'.php';
    include $projectRoot.'/app/Views/end.php'; exit;
}
if ($route === 'beneficiary-create' && $_SERVER['REQUEST_METHOD'] === 'POST' && !has_role('Administrator')) {
    verify_csrf(); $categoryId = (int)($_POST['category_id'] ?? 0);
    $check = $pdo->prepare('SELECT 1 FROM officer_category_assignments WHERE user_id=? AND category_id=? AND unassigned_at IS NULL');
    $check->execute([auth_user()['id'], $categoryId]);
    if (!$check->fetchColumn()) { flash('danger','You may register beneficiaries only under categories assigned to your account.'); redirect('?route=beneficiary-create'); }
}
if($route==='beneficiary-create'&&$_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$first=trim($_POST['first_name']??'');$last=trim($_POST['last_name']??'');if($first===''||$last===''){flash('danger','First name and last name are required.');redirect('?route=beneficiary-create');}$dup=$pdo->prepare('SELECT reference_no FROM beneficiaries WHERE status="active" AND LOWER(first_name)=LOWER(?) AND LOWER(last_name)=LOWER(?) AND (date_of_birth=? OR (? IS NULL AND date_of_birth IS NULL)) LIMIT 1');$dob=$_POST['date_of_birth']?:null;$dup->execute([$first,$last,$dob,$dob]);if($found=$dup->fetchColumn()){flash('warning','Possible duplicate record found: '.$found.'. Review existing records before registering.');redirect('?route=beneficiaries');}$ref='BEN-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(3)));$s=$pdo->prepare('INSERT INTO beneficiaries(reference_no,first_name,middle_name,last_name,suffix,date_of_birth,sex,civil_status,contact_no,barangay,purok,address,occupation,educational_attainment,category_id,registration_date,status,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,? ,"active",?)');$s->execute([$ref,$first,$_POST['middle_name']??null,$last,$_POST['suffix']??null,$dob,$_POST['sex']??null,$_POST['civil_status']??null,$_POST['contact_no']??null,$_POST['barangay']??null,$_POST['purok']??null,$_POST['address']??null,$_POST['occupation']??null,$_POST['educational_attainment']??null,$_POST['category_id']?:null,date('Y-m-d'),auth_user()['id']]);audit($pdo,'beneficiary_created',$ref);flash('success','Beneficiary registered successfully.');redirect('?route=beneficiaries');}
$title=$route==='login'?'Staff Portal Sign In':'Dashboard';$data=[];
if($route==='beneficiary-create'){$data['categories']=has_role('Administrator')?$pdo->query("SELECT id,name FROM beneficiary_categories WHERE status='active' ORDER BY name")->fetchAll():$pdo->prepare('SELECT c.id,c.name FROM beneficiary_categories c JOIN officer_category_assignments oa ON oa.category_id=c.id WHERE c.status="active" AND oa.user_id=? AND oa.unassigned_at IS NULL ORDER BY c.name');if(!has_role('Administrator')){$data['categories']->execute([auth_user()['id']]);$data['categories']=$data['categories']->fetchAll();}}
if($route==='dashboard'){$data['stats']=[];foreach(['Total Registered Beneficiaries'=>'SELECT COUNT(*) FROM beneficiaries WHERE status="active"','Total Households'=>'SELECT COUNT(*) FROM households WHERE status="active"','Ongoing Cases'=>'SELECT COUNT(*) FROM cases WHERE status IN ("Ongoing","For Follow-up")','Completed Cases'=>'SELECT COUNT(*) FROM cases WHERE status IN ("Completed","Closed")','Assistance This Month'=>'SELECT COALESCE(SUM(amount),0) FROM assistance_records WHERE MONTH(date_provided)=MONTH(CURRENT_DATE()) AND YEAR(date_provided)=YEAR(CURRENT_DATE())','Active Programs'=>'SELECT COUNT(*) FROM programs WHERE status="active"'] as $label=>$sql)$data['stats'][$label]=(float)$pdo->query($sql)->fetchColumn();$data['recent']=$pdo->query('SELECT reference_no,first_name,last_name,barangay,registration_date FROM beneficiaries ORDER BY id DESC LIMIT 6')->fetchAll();}
if($route==='beneficiaries'){$title='All Beneficiaries';$q=trim($_GET['q']??'');$categoryId=(int)($_GET['category_id']??0);$view=has_role('Administrator')&&($_GET['view']??'approved')==='pending'?'pending':'approved';$data['beneficiary_view']=$view;$data['beneficiary_categories']=$pdo->query("SELECT id,name FROM beneficiary_categories WHERE status='active' ORDER BY name")->fetchAll();$like="%$q%";$data['selected_category_id']=$categoryId;$action=has_role('Administrator')?null:['label'=>'Register beneficiary','href'=>'?route=beneficiary-create'];if($view==='approved'){$sql='SELECT b.*,c.name category_name FROM beneficiaries b LEFT JOIN beneficiary_categories c ON c.id=b.category_id WHERE b.status="active" AND (b.reference_no LIKE ? OR b.first_name LIKE ? OR b.last_name LIKE ? OR b.barangay LIKE ?)';$params=[$like,$like,$like,$like];if($categoryId>0){$sql.=' AND b.category_id=?';$params[]=$categoryId;}$sql.=' ORDER BY b.id DESC LIMIT 100';$s=$pdo->prepare($sql);$s->execute($params);$data['rows']=$s->fetchAll();$data['pending_rows']=[];}else{$pendingSql="SELECT r.id,r.status,r.submitted_at,b.reference_no,b.id beneficiary_id,CONCAT(b.first_name,' ',b.last_name) beneficiary_name,c.name category_name,u.full_name submitted_by,(SELECT COUNT(*) FROM documents d WHERE d.beneficiary_id=b.id) document_count,(SELECT MIN(d.id) FROM documents d WHERE d.beneficiary_id=b.id) document_id FROM beneficiary_registration_requests r JOIN beneficiaries b ON b.id=r.beneficiary_id JOIN beneficiary_categories c ON c.id=r.category_id JOIN users u ON u.id=r.submitted_by WHERE r.status IN ('Pending Approval','For Revision')";$pendingParams=[];if($categoryId>0){$pendingSql.=' AND r.category_id=?';$pendingParams[]=$categoryId;}$pendingSql.=' AND (b.reference_no LIKE ? OR b.first_name LIKE ? OR b.last_name LIKE ? OR b.barangay LIKE ?) ORDER BY r.submitted_at DESC';array_push($pendingParams,$like,$like,$like,$like);$pending=$pdo->prepare($pendingSql);$pending->execute($pendingParams);$data['pending_rows']=$pending->fetchAll();$data['rows']=[];}}
if($route==='beneficiaries' && has_role('Administrator')){$action=null;}
if($route==='cases'){$title='Case Management';$data['rows']=$pdo->query('SELECT c.*,CONCAT(b.first_name," ",b.last_name) beneficiary_name,p.name program_name FROM cases c JOIN beneficiaries b ON b.id=c.beneficiary_id LEFT JOIN programs p ON p.id=c.program_id ORDER BY c.id DESC LIMIT 100')->fetchAll();$action=['label'=>'Create case','href'=>'?route=case-create'];}
if($route==='programs'){$title='Programs and Services';$data['rows']=$pdo->query('SELECT * FROM programs ORDER BY status DESC,name')->fetchAll();$action=['label'=>'Add program','href'=>'?route=program-create'];}
if($route==='assistance'){$title='Assistance Records';$data['rows']=$pdo->query('SELECT a.*,CONCAT(b.first_name," ",b.last_name) beneficiary_name,p.name program_name FROM assistance_records a JOIN beneficiaries b ON b.id=a.beneficiary_id LEFT JOIN programs p ON p.id=a.program_id ORDER BY a.id DESC LIMIT 100')->fetchAll();}
if(in_array($route,['beneficiary-register','beneficiary-login'],true)){ $title=$route==='beneficiary-register'?'Create Beneficiary Account':'Beneficiary Sign In'; include $projectRoot.'/app/Views/beneficiary-account-layout.php'; include $projectRoot.'/app/Views/'.($route==='beneficiary-register'?'beneficiary-register':'beneficiary-login').'.php'; exit; }
include $projectRoot.'/app/Views/layout.php';if($route==='login')include $projectRoot.'/app/Views/login.php';elseif($route==='dashboard')include $projectRoot.'/app/Views/dashboard.php';elseif($route==='beneficiaries')include $projectRoot.'/app/Views/beneficiaries.php';elseif($route==='beneficiary-create')include $projectRoot.'/app/Views/beneficiary-form.php';elseif($route==='cases')include $projectRoot.'/app/Views/cases.php';elseif($route==='programs')include $projectRoot.'/app/Views/programs.php';elseif($route==='assistance')include $projectRoot.'/app/Views/assistance.php';else echo '<div class="empty-state"><h2>Module ready for configuration</h2><p>This protected module is included in the system architecture and will be enabled after its data requirements are configured.</p></div>';include $projectRoot.'/app/Views/end.php';
