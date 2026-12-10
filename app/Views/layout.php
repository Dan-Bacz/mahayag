<?php $user=auth_user(); $route=$_GET['route']??'dashboard'; $isLogin=in_array($route,['login','register'],true); ?>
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
    <?php if($isLogin): ?><link rel="stylesheet" href="<?=e(asset_url('assets/css/login.css'))?>"><?php endif; ?>
    <?php if($isLogin): ?><script>document.title='MSWD';</script><?php endif; ?>
</head>
<body>
<?php if($user): ?>
    <aside class="sidebar">
        <div class="brand"><div class="brand-mark">M</div><div><strong>MSWD</strong><small>MAHAYAG</small></div></div>
        <nav>
            <span class="nav-label">OVERVIEW</span>
            <a class="nav-link <?=$route==='dashboard'?'active':''?>" href="?route=dashboard">▦ Dashboard</a>
            <span class="nav-label">BENEFICIARY MANAGEMENT</span>
            <a class="nav-link <?=str_starts_with($route,'beneficiaries')?'active':''?>" href="?route=beneficiaries">◉ All Beneficiaries</a>
            <a class="nav-link" href="?route=beneficiary-create">＋ Register Beneficiary</a>
            <a class="nav-link" href="?route=households">⌂ Household Records</a>
            <span class="nav-label">CASE MANAGEMENT</span>
            <a class="nav-link <?=str_starts_with($route,'cases')?'active':''?>" href="?route=cases">▣ All Cases</a>
            <a class="nav-link" href="?route=case-create">＋ New Case</a>
            <span class="nav-label">PROGRAMS &amp; SERVICES</span>
            <a class="nav-link" href="?route=programs">◫ Programs</a>
            <a class="nav-link" href="?route=assistance">♡ Assistance Records</a>
            <span class="nav-label">REPORTS &amp; ADMIN</span>
            <?php if(has_role('Administrator')): ?><a class="nav-link" href="?route=officer-requests">Officer Registration Requests</a><?php endif; ?>
            <?php if(has_role('Administrator')): ?><a class="nav-link" href="?route=category-assignments">Category Assignments</a><?php endif; ?>
            <a class="nav-link" href="?route=reports">▥ Reports &amp; Analytics</a>
            <?php if(has_role('Administrator')): ?><a class="nav-link" href="?route=activity-logs">◈ Activity Logs</a><a class="nav-link" href="?route=settings">⚙ System Settings</a><?php endif; ?>
        </nav>
        <div class="sidebar-footer">🔒 Protected workspace<br><small>Data access is audited</small></div>
    </aside>
    <main class="main">
        <header class="topbar">
            <button class="btn icon-btn" id="sidebarToggle">☰</button>
            <div class="topbar-search">⌕ <input placeholder="Search beneficiaries, cases, programs..."></div>
            <div class="topbar-user"><div class="avatar"><?=e(strtoupper(substr($user['full_name'],0,1)))?></div><div><strong><?=e($user['full_name'])?></strong><small><?=e($user['role_name'])?></small></div><a href="?route=logout" class="ms-3 text-muted">↪</a></div>
        </header>
        <div class="content">
            <div class="d-flex justify-content-between align-items-center mb-4"><div><div class="eyebrow">MUNICIPAL SOCIAL WELFARE &amp; DEVELOPMENT OFFICE</div><h1><?=e($title??'Dashboard')?></h1></div><?php if(!empty($action)): ?><a class="btn btn-primary" href="<?=$action['href']?>">＋ <?=$action['label']?></a><?php endif; ?></div>
            <?php foreach(flashes() as [$type,$message]): ?><div class="alert alert-<?=$type?> alert-dismissible fade show"><?=e($message)?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endforeach; ?>
<?php endif; ?>
<?php if(!$user): foreach(flashes() as [$type,$message]): ?><div class="login-flash alert alert-<?=$type?>"><?=e($message)?></div><?php endforeach; endif; ?>
