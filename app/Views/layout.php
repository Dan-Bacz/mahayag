<?php $user=auth_user(); $route=$_GET['route']??'dashboard'; $isLogin=in_array($route,['login','register'],true); $unreadNotificationCount=0; if($user && isset($pdo) && $pdo instanceof PDO){try{$notificationCount=$pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');$notificationCount->execute([(int)$user['id']]);$unreadNotificationCount=(int)$notificationCount->fetchColumn();}catch(Throwable $ignored){$unreadNotificationCount=0;}} ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="<?=e(asset_url('assets/images/logo.png'))?>">
    <meta name="csrf-token" content="<?=e(csrf_token())?>">
    <title><?=e($title??'Dashboard')?> · MSWD Mahayag</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?=e(asset_url('assets/css/app.css'))?>">
    <style>
        .topbar{background:linear-gradient(110deg,rgba(7,31,70,.98),rgba(8,43,101,.97) 58%,rgba(7,84,184,.94));backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px)}
        .office-identity{padding:9px 22px;border:1px solid rgba(233,185,73,.28);border-radius:16px;background:rgba(255,255,255,.07);box-shadow:inset 0 1px 0 rgba(255,255,255,.08)}.office-identity::before{left:10px;top:10px;bottom:10px;width:3px}.office-identity span{font-size:14px}.office-identity small{font-size:10px}
        .topbar-user{padding:5px 7px 5px 10px;border:1px solid rgba(255,255,255,.14);border-radius:15px;background:rgba(255,255,255,.07)}.topbar-user .avatar{width:38px;height:38px;border:2px solid rgba(233,185,73,.65);box-shadow:0 4px 12px rgba(0,0,0,.18)}.topbar-user>a:last-child{display:grid;place-items:center;width:32px;height:32px;margin-left:3px!important;border-radius:9px;color:#fff!important;background:rgba(217,4,41,.82);text-decoration:none}.topbar-user>a:last-child:hover{background:#f21b2d}
        .sidebar .nav-link:focus-visible,.topbar a:focus-visible,.topbar button:focus-visible{outline:3px solid rgba(233,185,73,.65);outline-offset:2px}.nav-section-label{padding-left:4px}
        @media(max-width:768px){.topbar{padding:0 12px}.office-identity{padding:7px 12px}.office-identity::before{left:5px}.office-identity span{font-size:12px}.office-identity small{font-size:8px}.topbar-user{padding:4px}.topbar-user .avatar{width:34px;height:34px}}
    </style>
    <?php if($isLogin): ?><link rel="stylesheet" href="<?=e(asset_url('assets/css/login.css'))?>"><?php endif; ?>
    <?php if($isLogin): ?><script>document.title='MSWD';</script><?php endif; ?>
</head>
<body>
<?php if($user): ?>
    <aside class="sidebar">
        <div class="brand"><div class="brand-mark <?=has_role('Administrator')?'':'officer-brand-mark'?>"><?php if(!has_role('Administrator')): ?><img src="<?=e(asset_url('assets/images/logo.png'))?>" alt="MSWD Mahayag logo"><?php else: ?>M<?php endif; ?></div><div><strong>MSWD</strong><small>MAHAYAG</small></div><?php if(has_role('Administrator')): ?><button class="sidebar-collapse" id="sidebarCollapse" type="button" aria-label="Collapse sidebar">◧</button><?php endif; ?></div>
        <?php if(has_role('Administrator')): ?><nav class="admin-nav" aria-label="Administrator navigation">
            <span class="nav-section-label">OVERVIEW</span>
            <a class="nav-link <?= $route==='dashboard'?'active':'' ?>" href="?route=dashboard"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V5M4 19h16M8 16v-4M12 16V8M16 16v-6"/></svg><span>Dashboard</span></a>
            <span class="nav-section-label">BENEFICIARY SERVICES</span>
            <a class="nav-link <?= $route==='programs'?'active':'' ?>" href="?route=programs"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h6v6H5zM13 14h6v6h-6zM13 4h6v6h-6zM5 14h6v6H5z"/></svg><span>Programs &amp; Services</span></a>
            <a class="nav-link <?= $route==='reports'?'active':'' ?>" href="?route=reports"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l3 3v15H6zM14 3v4h4M9 12h6M9 16h6"/></svg><span>General Reports</span></a>
            <a class="nav-link <?= str_starts_with($route,'beneficiaries')?'active':'' ?>" href="?route=beneficiaries"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 19c.6-3.4 2.6-5 6-5s5.4 1.6 6 5M17 11c2.3.2 3.6 1.5 4 3"/></svg><span>Beneficiaries</span></a>
            <a class="nav-link <?= $route==='beneficiary-approvals'?'active':'' ?>" href="?route=beneficiary-approvals"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18H6zM9 8h6M9 12h4"/><path d="m14 16 2 2 3-4"/></svg><span>Membership Approvals</span></a>
            <a class="nav-link <?= $route==='beneficiary-create'?'active':'' ?>" href="?route=beneficiary-create"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="3" width="12" height="18" rx="2"/><path d="M9 3v3h6V3M9 11h6M9 15h4"/></svg><span>Membership Form</span></a>
            <a class="nav-link <?= $route==='households'?'active':'' ?>" href="?route=households"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11 12 4l9 7v8a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M9 20v-6h6v6"/></svg><span>Households</span></a>
            <span class="nav-section-label">ASSISTANCE &amp; SERVICES</span>
            <a class="nav-link <?= $route==='assistance'?'active':'' ?>" href="?route=assistance"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20s-7-4.2-7-9a4 4 0 0 1 7-2.5A4 4 0 0 1 19 11c0 4.8-7 9-7 9Z"/><path d="M8 12h3l1-2 2 4 1-2h2"/></svg><span>Assistance</span></a>
            <a class="nav-link <?= $route==='assistance-approvals'?'active':'' ?>" href="?route=assistance-approvals"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14v16H5zM8 9h8M8 13h5"/><path d="m14 17 2 2 3-4"/></svg><span>Assistance Approvals</span></a>
            <a class="nav-link <?= $route==='cnsp-counseling-requests'?'active':'' ?>" href="?route=cnsp-counseling-requests"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v11H8l-4 4z"/><path d="M8 9h8M8 12h5"/></svg><span>CNSP Counseling</span></a>
            <a class="nav-link <?= $route==='documents'?'active':'' ?>" href="?route=documents"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l3 3v15H6zM14 3v4h4M9 12h6M9 16h6"/></svg><span>Documents</span></a>
            <a class="nav-link <?= str_starts_with($route,'officer')||$route==='category-assignments'?'active':'' ?>" href="?route=officer-requests"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 5 6v5c0 4.5 3 8 7 10 4-2 7-5.5 7-10V6z"/><path d="m9 12 2 2 4-4"/></svg><span>Officers</span></a>
            <a class="nav-link <?= $route==='notifications'?'active':'' ?>" href="?route=notifications"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg><span>Notifications</span></a>
            <span class="nav-section-label">STAFF &amp; REPORTS</span>
            <a class="nav-link <?= $route==='staff'?'active':'' ?>" href="?route=staff"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 19c.6-3.4 2.6-5 6-5s5.4 1.6 6 5M16 5h4M18 3v4"/></svg><span>Staff Assignments</span></a>
            <a class="nav-link <?= $route==='accomplishment-reports'?'active':'' ?>" href="?route=accomplishment-reports"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14v16H5zM8 8h8M8 12h8M8 16h5"/></svg><span>Accomplishment Reports</span></a>
            <a class="nav-link <?= $route==='backups'?'active':'' ?>" href="?route=backups"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 5h14v14H5zM8 9h8M8 13h8M8 17h5"/></svg><span>Backup &amp; Recovery</span></a>
            <span class="nav-section-label">SYSTEM ADMINISTRATION</span>
            <a class="nav-link <?= $route==='settings'?'active':'' ?>" href="?route=settings"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-1.8 1.8-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.6v.2h-2.6V20a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1-1.8-1.8.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.6-1H6v-2.6h.2a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1 1.8-1.8.1.1a1.7 1.7 0 0 0 1.9.3 1.7 1.7 0 0 0 1-1.6V6h2.6v.2a1.7 1.7 0 0 0 1 1.6 1.7 1.7 0 0 0 1.9-.3l.1-.1 1.8 1.8-.1.1a1.7 1.7 0 0 0-.3 1.9 1.7 1.7 0 0 0 1.6 1h.2v2.6h-.2a1.7 1.7 0 0 0-1.6 1Z"/></svg><span>Settings</span></a>
        </nav><?php endif; ?>
        <?php if(!has_role('Administrator')): ?><nav class="officer-nav" aria-label="Officer navigation">
            <span class="nav-section-label">OVERVIEW</span>
            <a class="nav-link <?= $route==='dashboard'?'active':'' ?>" href="?route=dashboard"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V5M4 19h16M8 16v-4M12 16V8M16 16v-6"/></svg><span>Dashboard</span></a>
            <a class="nav-link <?= $route==='select-category'?'active':'' ?>" href="?route=select-category"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h6v6H5zM13 14h6v6h-6zM13 4h6v6h-6zM5 14h6v6H5z"/></svg><span>My Assigned Categories</span></a>
            <span class="nav-section-label">BENEFICIARY SERVICES</span>
            <a class="nav-link <?= str_starts_with($route,'beneficiaries')?'active':'' ?>" href="?route=beneficiaries"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 19c.6-3.4 2.6-5 6-5s5.4 1.6 6 5M17 11c2.3.2 3.6 1.5 4 3"/></svg><span>Beneficiaries</span></a>
            <a class="nav-link <?= $route==='beneficiary-status'?'active':'' ?>" href="?route=beneficiary-status"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14v16H5zM8 9h8M8 13h5"/><path d="m15 16 2 2 3-4"/></svg><span>Registration Status</span></a>
            <a class="nav-link <?= str_starts_with($route,'beneficiary-application')?'active':'' ?>" href="?route=beneficiary-applications"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18H6zM9 8h6M9 12h6M9 16h4"/></svg><span>Membership Applications</span></a>
            <a class="nav-link <?= $route==='beneficiary-create'?'active':'' ?>" href="?route=beneficiary-create"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="3" width="12" height="18" rx="2"/><path d="M9 3v3h6V3M9 11h6M9 15h4"/></svg><span>Membership Form</span></a>
            <a class="nav-link <?= $route==='assistance'?'active':'' ?>" href="?route=assistance"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20s-7-4.2-7-9a4 4 0 0 1 7-2.5A4 4 0 0 1 19 11c0 4.8-7 9-7 9Z"/><path d="M8 12h3l1-2 2 4 1-2h2"/></svg><span>Assistance</span></a>
            <a class="nav-link <?= $route==='assistance-applications'?'active':'' ?>" href="?route=assistance-applications"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14v16H5zM8 9h8M8 13h5"/><path d="m14 17 2 2 3-4"/></svg><span>Assistance Requests</span></a>
            <a class="nav-link <?= $route==='cnsp-counseling-requests'?'active':'' ?>" href="?route=cnsp-counseling-requests"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v11H8l-4 4z"/><path d="M8 9h8M8 12h5"/></svg><span>CNSP Counseling</span></a>
            <a class="nav-link <?= $route==='documents'?'active':'' ?>" href="?route=documents"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l3 3v15H6zM14 3v4h4M9 12h6M9 16h6"/></svg><span>Supporting Documents</span></a>
            <span class="nav-section-label">REPORTS</span>
            <a class="nav-link <?= $route==='reports'?'active':'' ?>" href="?route=reports"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l3 3v15H6zM14 3v4h4M9 12h6M9 16h6"/></svg><span>General Reports</span></a>
            <a class="nav-link <?= $route==='accomplishment-reports'?'active':'' ?>" href="?route=accomplishment-reports"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14v16H5zM8 8h8M8 12h8M8 16h5"/></svg><span>Accomplishment Reports</span></a>
            <a class="nav-link <?= $route==='notifications'?'active':'' ?>" href="?route=notifications"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg><span>Notifications</span></a>
            <span class="nav-section-label">ACCOUNT</span>
            <a class="nav-link <?= $route==='profile'?'active':'' ?>" href="?route=profile"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3"/><path d="M5 20c.7-4 2.9-6 7-6s6.3 2 7 6"/></svg><span>My Profile</span></a>
        </nav><?php endif; ?>
        <nav>
            <span class="nav-label">OVERVIEW</span>
            <a class="nav-link <?=$route==='dashboard'?'active':''?>" href="?route=dashboard">▦ Dashboard</a>
            <span class="nav-label">BENEFICIARY MANAGEMENT</span>
            <a class="nav-link <?=str_starts_with($route,'beneficiaries')?'active':''?>" href="?route=beneficiaries">◉ All Beneficiaries</a>
            <a class="nav-link" href="?route=beneficiary-create">＋ Register Beneficiary</a>
            <a class="nav-link" href="?route=households">⌂ Household Records</a>
            <span class="nav-label">PROGRAMS &amp; SERVICES</span>
            <a class="nav-link" href="?route=programs">◫ Programs</a>
            <a class="nav-link" href="?route=assistance">♡ Assistance Records</a>
            <span class="nav-label">REPORTS &amp; ADMIN</span>
            <?php if(has_role('Administrator')): ?><a class="nav-link" href="?route=officer-requests">Officer Registration Requests</a><?php endif; ?>
            <?php if(has_role('Administrator')): ?><a class="nav-link" href="?route=category-assignments">Category Assignments</a><?php endif; ?>
            <a class="nav-link" href="?route=reports">▥ Reports &amp; Analytics</a>
            <?php if(has_role('Administrator')): ?><a class="nav-link" href="?route=activity-logs">◈ Activity Logs</a><a class="nav-link" href="?route=settings">⚙ System Settings</a><?php endif; ?>
        </nav>
        <a class="sidebar-logout" href="?route=logout"><span aria-hidden="true">↪</span><span>Logout</span></a>
    </aside>
    <main class="main">
        <header class="topbar">
            <button class="btn icon-btn" id="sidebarToggle">☰</button>
            <div class="office-identity" aria-label="Municipal Social Welfare and Development Office">
                <span>Municipal Social Welfare And Development</span>
                <small>Mahayag Zamboanga Del Sur</small>
            </div>
            <div class="topbar-user"><a class="header-notification-link" href="?route=notifications" aria-label="View notifications"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg><?php if($unreadNotificationCount>0): ?><span class="header-notification-badge"><?=e($unreadNotificationCount>99?'99+':$unreadNotificationCount)?></span><?php endif; ?></a><div class="avatar"><?=e(strtoupper(substr($user['full_name'],0,1)))?></div><div><strong><?=e($user['full_name'])?></strong><small><?=e($user['role_name'])?></small></div><a href="?route=logout" class="ms-3 text-muted">↪</a></div>
        </header>
        <div class="content <?=e($route)?>">
            <div class="d-flex justify-content-between align-items-center mb-4"><div><div class="eyebrow">MUNICIPAL SOCIAL WELFARE &amp; DEVELOPMENT OFFICE</div><h1><?=e($title??'Dashboard')?></h1></div><?php if(!empty($action)): ?><a class="btn btn-primary" href="<?=$action['href']?>">＋ <?=$action['label']?></a><?php endif; ?></div>
            <?php foreach(flashes() as [$type,$message]): ?><div class="alert alert-<?=$type?> alert-dismissible fade show"><?=e($message)?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endforeach; ?>
<?php endif; ?>
<?php if(!$user): foreach(flashes() as [$type,$message]): ?><div class="login-flash alert alert-<?=$type?>"><?=e($message)?></div><?php endforeach; endif; ?>
