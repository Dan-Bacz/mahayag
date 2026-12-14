<?php
declare(strict_types=1);

require_auth();

$isAdmin=has_role('Administrator');
$statuses=['Pending Confidential Review','Under Confidential Assessment','Additional Information Needed','For Service Approval','For Appointment Scheduling','Appointment Scheduled','Service In Progress','Follow-Up Required','Referred','Service Completed','Case Closed'];
$placeholders=implode(',',array_fill(0,count($statuses),'?'));
$sql="SELECT a.id,a.reference_no,a.status,a.priority,a.submitted_at,b.first_name,b.last_name,b.barangay,cn.child_full_name,cn.confidential_priority,cn.preferred_service FROM assistance_applications a JOIN beneficiaries b ON b.id=a.beneficiary_id JOIN cnsp_counseling_applications cn ON cn.application_id=a.id JOIN category_service_types st ON st.id=a.service_type_id WHERE st.name='Counseling Assistance' AND a.status IN ($placeholders)";
$params=$statuses;
if(!$isAdmin){$sql.=' AND EXISTS (SELECT 1 FROM officer_category_assignments oa WHERE oa.user_id=? AND oa.category_id=a.category_id AND oa.unassigned_at IS NULL)';$params[]=auth_user()['id'];}
$sql.=' ORDER BY CASE WHEN cn.confidential_priority=1 THEN 0 ELSE 1 END,a.submitted_at DESC';$q=$pdo->prepare($sql);$q->execute($params);$data['cnsp_queue']=$q->fetchAll();$title='CNSP Counseling Requests';include $projectRoot.'/app/Views/layout.php';include $projectRoot.'/app/Views/cnsp-counseling-queue.php';include $projectRoot.'/app/Views/end.php';exit;
