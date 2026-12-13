<?php $profile = $data['beneficiary_profile']; ?>
<div class="beneficiary-profile-page">
    <a class="program-back-link" href="?route=beneficiaries">← Back to beneficiaries</a>
    <section class="profile-hero card-panel">
        <div>
            <span class="eyebrow">BENEFICIARY PROFILE</span>
            <h2><?=e(trim($profile['first_name'].' '.($profile['middle_name'] ?? '').' '.$profile['last_name'].' '.($profile['suffix'] ?? '')))?></h2>
            <p><span class="ref-code"><?=e($profile['reference_no'])?></span> · <?=e($profile['category_name'] ?? 'Uncategorized')?> · Approved profile · Managed by <?=e($profile['created_by_name'] ?? 'Unknown officer')?></p>
        </div>
        <span class="badge-soft success">Active</span>
    </section>

    <div class="profile-detail-grid">
        <section class="card-panel">
            <div class="panel-heading"><div><span class="eyebrow">PERSONAL INFORMATION</span><h3>Profile details</h3></div></div>
            <dl class="profile-details">
                <div><dt>Date of birth</dt><dd><?=e($profile['date_of_birth'] ? date('M d, Y', strtotime($profile['date_of_birth'])) : '—')?></dd></div>
                <div><dt>Sex</dt><dd><?=e($profile['sex'] ?: '—')?></dd></div>
                <div><dt>Civil status</dt><dd><?=e($profile['civil_status'] ?: '—')?></dd></div>
                <div><dt>Contact number</dt><dd><?=e($profile['contact_no'] ?: '—')?></dd></div>
                <div><dt>Barangay / Purok</dt><dd><?=e(trim(($profile['barangay'] ?: '—').' / '.($profile['purok'] ?: '—')))?></dd></div>
                <div><dt>Occupation</dt><dd><?=e($profile['occupation'] ?: '—')?></dd></div>
                <div class="wide"><dt>Complete address</dt><dd><?=e($profile['address'] ?: '—')?></dd></div>
            </dl>
        </section>
        <section class="card-panel">
            <div class="panel-heading"><div><span class="eyebrow">DOCUMENTS</span><h3>Supporting files</h3></div><span class="badge-soft info"><?=e(count($data['beneficiary_documents']))?> files</span></div>
            <?php if ($data['beneficiary_documents']): ?><div class="profile-document-list"><?php foreach ($data['beneficiary_documents'] as $document): ?><a href="?route=document-view&amp;id=<?=e($document['id'])?>" target="_blank" rel="noopener"><span class="document-icon">▣</span><span><strong><?=e($document['original_name'])?></strong><small><?=e($document['category'])?> · <?=e($document['mime_type'])?></small></span><span>↗</span></a><?php endforeach; ?></div><?php else: ?><div class="empty-state"><p>No supporting documents uploaded.</p></div><?php endif; ?>
        </section>
    </div>

    <div class="profile-workspace-grid">
        <section class="card-panel">
            <div class="panel-heading"><div><span class="eyebrow">CASE MONITORING</span><h3>Cases and interventions</h3></div><span class="badge-soft warning"><?=e(count($data['beneficiary_cases']))?> records</span></div>
            <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Reference</th><th>Category</th><th>Status</th><th>Received</th></tr></thead><tbody><?php foreach ($data['beneficiary_cases'] as $case): ?><tr><td><span class="ref-code"><?=e($case['reference_no'])?></span></td><td><?=e($case['case_category'] ?: '—')?></td><td><span class="badge-soft info"><?=e($case['status'])?></span></td><td><?=e($case['date_received'] ? date('M d, Y', strtotime($case['date_received'])) : '—')?></td></tr><?php endforeach; ?><?php if (!$data['beneficiary_cases']): ?><tr><td colspan="4" class="text-muted text-center py-4">No case records yet.</td></tr><?php endif; ?></tbody></table></div>
        </section>
        <section class="card-panel">
            <div class="panel-heading"><div><span class="eyebrow">SERVICES & ASSISTANCE</span><h3>Provided support</h3></div><span class="badge-soft success"><?=e(count($data['beneficiary_assistance']))?> records</span></div>
            <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Type</th><th>Amount</th><th>Date</th><th>Status</th></tr></thead><tbody><?php foreach ($data['beneficiary_assistance'] as $record): ?><tr><td><strong><?=e($record['assistance_type'])?></strong><small class="d-block text-muted"><?=e($record['reference_no'])?></small></td><td><?=e(number_format((float)$record['amount'],2))?></td><td><?=e($record['date_provided'] ? date('M d, Y', strtotime($record['date_provided'])) : '—')?></td><td><span class="badge-soft success"><?=e($record['status'])?></span></td></tr><?php endforeach; ?><?php if (!$data['beneficiary_assistance']): ?><tr><td colspan="4" class="text-muted text-center py-4">No assistance or service records yet.</td></tr><?php endif; ?></tbody></table></div>
        </section>
    </div>
</div>
