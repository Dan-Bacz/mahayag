<?php
declare(strict_types=1);

$objectiveRoutes = ['households','documents','staff','backups','activity-logs','settings','reports','accomplishment-reports','select-category','profile'];
if (!in_array($route, $objectiveRoutes, true)) return;

$adminOnly = ['staff','backups','activity-logs','settings'];
if (in_array($route, $adminOnly, true) && !has_role('Administrator')) redirect('?route=dashboard');

if ($route === 'select-category') {
    if (has_role('Administrator')) redirect('?route=programs');
    $assigned = $pdo->prepare("SELECT c.id,c.name,COUNT(DISTINCT st.id) service_count,COUNT(DISTINCT CASE WHEN st.status='active' THEN st.id END) active_service_count,(SELECT COUNT(*) FROM beneficiaries b WHERE b.category_id=c.id AND b.status='active') beneficiary_count,(SELECT COUNT(*) FROM beneficiary_registration_requests br WHERE br.category_id=c.id AND br.submitted_by=? AND br.status IN ('Pending Approval','For Revision')) pending_count FROM officer_category_assignments oa JOIN beneficiary_categories c ON c.id=oa.category_id LEFT JOIN category_service_types st ON st.category_id=c.id WHERE oa.user_id=? AND oa.unassigned_at IS NULL AND c.status='active' GROUP BY c.id,c.name ORDER BY c.name");
    $assigned->execute([auth_user()['id'],auth_user()['id']]);
    $data['assigned_categories']=$assigned->fetchAll(); $title='My Assigned Categories'; include $projectRoot.'/app/Views/layout.php'; include $projectRoot.'/app/Views/officer-categories.php'; include $projectRoot.'/app/Views/end.php'; exit;
}

$titleMap = [
    'households'=>'Household Records', 'documents'=>'Document Management', 'staff'=>'Staff Assignments',
    'backups'=>'Backup & Recovery', 'activity-logs'=>'Activity Logs', 'settings'=>'System Settings',
    'reports'=>'General Reports', 'accomplishment-reports'=>'Accomplishment Reports',
    'select-category'=>'My Assigned Categories', 'profile'=>'My Profile',
];
$module = ['title'=>$titleMap[$route], 'subtitle'=>'Operational data connected to the MSWD Mahayag objectives.', 'metrics'=>[], 'columns'=>[], 'rows'=>[], 'links'=>[]];

try {
    if ($route === 'households') {
        $module['subtitle'] = 'Centralized household information and beneficiary membership records.';
        $module['metrics'] = ['Active households'=>(int)$pdo->query("SELECT COUNT(*) FROM households WHERE status='active'")->fetchColumn(), 'Household members'=>(int)$pdo->query('SELECT COUNT(*) FROM household_members')->fetchColumn()];
        $module['columns'] = ['Reference'=>'reference_no','Head'=>'head_name','Members'=>'member_count','Barangay'=>'barangay','Status'=>'status'];
        $module['rows'] = $pdo->query("SELECT h.reference_no,h.member_count,h.status,COALESCE(CONCAT(b.first_name,' ',b.last_name),'Not assigned') head_name,COALESCE(b.barangay,'—') barangay FROM households h LEFT JOIN beneficiaries b ON b.id=h.household_head_id ORDER BY h.id DESC LIMIT 100")->fetchAll();
    } elseif ($route === 'documents') {
        $module['subtitle'] = 'Inventory of supporting documents linked to beneficiaries. Files remain private.';
        if (has_role('Administrator')) {
            $module['metrics'] = ['Stored documents'=>(int)$pdo->query('SELECT COUNT(*) FROM documents')->fetchColumn(), 'Documents this month'=>(int)$pdo->query("SELECT COUNT(*) FROM documents WHERE created_at >= DATE_FORMAT(CURRENT_DATE(),'%Y-%m-01')")->fetchColumn()];
        } else {
            $docCount = $pdo->prepare('SELECT COUNT(*) FROM documents d JOIN beneficiaries b ON b.id=d.beneficiary_id JOIN officer_category_assignments oa ON oa.category_id=b.category_id WHERE oa.user_id=? AND oa.unassigned_at IS NULL');
            $docCount->execute([auth_user()['id']]);
            $module['metrics'] = ['Assigned documents'=>(int)$docCount->fetchColumn()];
        }
        $module['columns'] = ['File'=>'original_name','Category'=>'category','Type'=>'mime_type','Size'=>'file_size','Uploaded'=>'created_at'];
        if (has_role('Administrator')) $module['rows'] = $pdo->query('SELECT original_name,category,mime_type,file_size,created_at FROM documents ORDER BY id DESC LIMIT 100')->fetchAll();
        else { $docs = $pdo->prepare('SELECT d.original_name,d.category,d.mime_type,d.file_size,d.created_at FROM documents d JOIN beneficiaries b ON b.id=d.beneficiary_id JOIN officer_category_assignments oa ON oa.category_id=b.category_id WHERE oa.user_id=? AND oa.unassigned_at IS NULL AND NOT EXISTS (SELECT 1 FROM disaster_shelter_applications sh WHERE sh.application_id=d.assistance_application_id AND sh.officer_id<>oa.user_id) ORDER BY d.id DESC LIMIT 100'); $docs->execute([auth_user()['id']]); $module['rows'] = $docs->fetchAll(); }
    } elseif ($route === 'staff') {
        $module['subtitle'] = 'Staff accounts and operational assignment overview.';
        $module['metrics'] = ['Active staff'=>(int)$pdo->query("SELECT COUNT(*) FROM staff WHERE employment_status='active'")->fetchColumn(), 'Active users'=>(int)$pdo->query("SELECT COUNT(*) FROM users WHERE status='active'")->fetchColumn()];
        $module['columns'] = ['Staff no.'=>'staff_no','Name'=>'full_name','Position'=>'position','Unit'=>'unit','Status'=>'employment_status'];
        $module['rows'] = $pdo->query('SELECT staff_no,full_name,position,unit,employment_status FROM staff ORDER BY full_name LIMIT 100')->fetchAll();
    } elseif ($route === 'backups') {
        $module['subtitle'] = 'Review backup history and confirm scheduled recovery coverage.';
        $module['metrics'] = ['Recorded backups'=>(int)$pdo->query('SELECT COUNT(*) FROM backup_history')->fetchColumn()];
        $module['columns'] = ['Filename'=>'filename','Type'=>'backup_type','Size'=>'size_bytes','Checksum'=>'checksum','Created'=>'created_at'];
        $module['rows'] = $pdo->query('SELECT filename,backup_type,size_bytes,checksum,created_at FROM backup_history ORDER BY id DESC LIMIT 100')->fetchAll();
    } elseif ($route === 'activity-logs') {
        $module['subtitle'] = 'Auditable record of protected system operations.';
        $module['metrics'] = ['Logged activities'=>(int)$pdo->query('SELECT COUNT(*) FROM activity_logs')->fetchColumn()];
        $module['columns'] = ['Action'=>'action','Reference'=>'record_reference','User'=>'user_name','Created'=>'created_at'];
        $module['rows'] = $pdo->query("SELECT l.action,l.record_reference,COALESCE(u.full_name,'System') user_name,l.created_at FROM activity_logs l LEFT JOIN users u ON u.id=l.user_id ORDER BY l.id DESC LIMIT 100")->fetchAll();
    } elseif ($route === 'settings') {
        $module['subtitle'] = 'Current system configuration values. Credentials are never displayed here.';
        $module['columns'] = ['Setting'=>'setting_key','Updated'=>'updated_at','Updated by'=>'updated_by_name'];
        $module['rows'] = $pdo->query("SELECT s.setting_key,s.updated_at,COALESCE(u.full_name,'Not recorded') updated_by_name FROM system_settings s LEFT JOIN users u ON u.id=s.updated_by ORDER BY s.setting_key")->fetchAll();
    } elseif (in_array($route, ['reports','accomplishment-reports'], true)) {
        $module['subtitle'] = 'Summaries calculated from registered beneficiaries, assistance, and services.';
        $module['metrics'] = ['Beneficiaries served'=>(int)$pdo->query("SELECT COUNT(*) FROM beneficiaries WHERE status='active'")->fetchColumn(), 'Assistance released'=>(float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM assistance_records WHERE status='recorded'")->fetchColumn(), 'Active services'=>(int)$pdo->query("SELECT COUNT(*) FROM category_service_types WHERE status='active'")->fetchColumn()];
        $module['columns'] = ['Category'=>'category_name','Beneficiaries'=>'beneficiary_count','Assistance'=>'assistance_total','Services'=>'service_count'];
        $module['rows'] = $pdo->query("SELECT c.name category_name,(SELECT COUNT(*) FROM beneficiaries b WHERE b.category_id=c.id AND b.status='active') beneficiary_count,(SELECT COALESCE(SUM(ar.amount),0) FROM assistance_records ar JOIN beneficiaries b3 ON b3.id=ar.beneficiary_id WHERE b3.category_id=c.id AND ar.status='recorded') assistance_total,(SELECT COUNT(*) FROM category_service_types st WHERE st.category_id=c.id AND st.status='active') service_count FROM beneficiary_categories c ORDER BY c.name")->fetchAll();
        $module['links'] = [['label'=>'Export PDF','href'=>'?route='.$route.'&export=pdf'],['label'=>'Export Excel','href'=>'?route='.$route.'&export=xlsx'],['label'=>'View beneficiaries','href'=>'?route=beneficiaries'],['label'=>'View assistance records','href'=>'?route=assistance']];
        if($route==='accomplishment-reports'){
            $module['links'][]=['label'=>'Senior Citizens · Assistive Devices','href'=>'?route=assistance-applications&devices=1&report=1'];
            $module['links'][]=['label'=>'Shelter Assistance','href'=>'?route=accomplishment-reports&shelter=1'];
            if(isset($_GET['shelter'])) require __DIR__.'/shelter-report.php';
        }
        $export = $_GET['export'] ?? '';
        if (in_array($export, ['pdf','xlsx'], true)) {
            $headers = array_keys($module['columns']);
            $keys = array_values($module['columns']);
            if ($export === 'xlsx' && class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
                $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
                $sheet = $spreadsheet->getActiveSheet();
                $sheet->fromArray([$headers], null, 'A1');
                $sheet->fromArray(array_map(fn(array $row): array => array_map(fn(string $key): mixed => $row[$key] ?? '', $keys), $module['rows']), null, 'A2');
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment; filename="mswd-'.$route.'-'.date('Y-m-d').'.xlsx"');
                (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
                exit;
            }
            if ($export === 'pdf' && class_exists(\Dompdf\Dompdf::class)) {
                $table = '<table border="1" cellpadding="6" cellspacing="0" width="100%"><tr>';
                foreach ($headers as $header) $table .= '<th>'.e($header).'</th>';
                $table .= '</tr>';
                foreach ($module['rows'] as $row) { $table .= '<tr>'; foreach ($keys as $key) $table .= '<td>'.e($row[$key] ?? '').'</td>'; $table .= '</tr>'; }
                $table .= '</table>';
                $dompdf = new \Dompdf\Dompdf();
                $dompdf->loadHtml('<h1>MSWD Mahayag - '.e($module['title']).'</h1><p>Generated '.e(date('F d, Y')).'</p>'.$table);
                $dompdf->setPaper('A4', 'landscape');
                $dompdf->render();
                $dompdf->stream('mswd-'.$route.'-'.date('Y-m-d').'.pdf', ['Attachment'=>true]);
                exit;
            }
        }
    } elseif ($route === 'select-category') {
        $module['subtitle'] = 'Categories currently assigned to your officer account.';
        $module['columns'] = ['Category'=>'category_name','Primary officer'=>'is_primary','Assigned'=>'assigned_at'];
        $query = $pdo->prepare("SELECT c.name category_name,CASE WHEN a.is_primary=1 THEN 'Yes' ELSE 'No' END is_primary,a.assigned_at FROM officer_category_assignments a JOIN beneficiary_categories c ON c.id=a.category_id WHERE a.user_id=? AND a.unassigned_at IS NULL ORDER BY c.name");
        $query->execute([auth_user()['id']]);
        $module['rows'] = $query->fetchAll();
    } elseif ($route === 'profile') {
        $module['subtitle'] = 'Your account and role information.';
        $query = $pdo->prepare('SELECT u.full_name,u.username,u.status,r.name role_name,u.created_at,u.last_login_at FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?');
        $query->execute([auth_user()['id']]);
        $module['columns'] = ['Name'=>'full_name','Email / username'=>'username','Role'=>'role_name','Status'=>'status','Created'=>'created_at','Last login'=>'last_login_at'];
        $module['rows'] = $query->fetchAll();
    }
} catch (Throwable $e) {
    $module['error'] = 'This module could not load its records. Verify that the corresponding migration and table are available.';
}

$title = $module['title'];
$data['objective_module'] = $module;
include $projectRoot.'/app/Views/layout.php';
include $projectRoot.'/app/Views/objective-module.php';
include $projectRoot.'/app/Views/end.php';
exit;
