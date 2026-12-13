<?php
$category = $data['managed_category'];
$type = $data['category_record_type'];
$labels = ['beneficiaries'=>'Beneficiary profiles','assistance'=>'Assistance and services'];
$eyebrows = ['beneficiaries'=>'APPROVED BENEFICIARIES','assistance'=>'SERVICES & ASSISTANCE'];
?>
<div class="category-records-page">
    <a class="program-back-link" href="?route=program-manage&amp;category_id=<?=e($category['id'])?>">← Back to category dashboard</a>
    <section class="records-hero">
        <div><span class="eyebrow"><?=e($eyebrows[$type])?></span><h2><?=e($labels[$type])?></h2><p><?=e($category['name'])?> · Category workspace</p></div>
        <div class="records-hero-links"><a href="?route=category-beneficiaries&amp;category_id=<?=e($category['id'])?>" class="<?= $type==='beneficiaries'?'active':'' ?>">Profiles</a><a href="?route=category-assistance&amp;category_id=<?=e($category['id'])?>" class="<?= $type==='assistance'?'active':'' ?>">Assistance &amp; services</a></div>
    </section>

    <?php if ($type === 'beneficiaries'): ?>
        <section class="card-panel records-panel"><div class="records-panel-heading"><div><span class="eyebrow">CATEGORY DIRECTORY</span><h3>Beneficiary profiles</h3><p>Approved beneficiaries enrolled in this category.</p></div><span class="badge-soft info"><?=e(count($data['managed_beneficiaries']))?> records</span></div><div class="table-responsive"><table class="table align-middle records-table"><thead><tr><th>Reference</th><th>Beneficiary</th><th>Barangay</th><th>Registered</th><th></th></tr></thead><tbody><?php foreach ($data['managed_beneficiaries'] as $row): ?><tr><td><span class="ref-code"><?=e($row['reference_no'])?></span></td><td><strong><?=e($row['full_name'])?></strong></td><td><?=e($row['barangay'] ?: '—')?></td><td><?=e(date('M d, Y',strtotime($row['registration_date'])))?></td><td><a class="btn btn-sm btn-light" href="?route=beneficiary-view&amp;id=<?=e($row['id'])?>">View profile</a></td></tr><?php endforeach; ?><?php if (!$data['managed_beneficiaries']): ?><tr><td colspan="5" class="empty-record">No approved beneficiaries in this category yet.</td></tr><?php endif; ?></tbody></table></div></section>
    <?php else: ?>
        <section class="card-panel records-panel"><div class="records-panel-heading"><div><span class="eyebrow">DELIVERED SUPPORT</span><h3>Assistance and services</h3><p>Recorded support provided to beneficiaries in this category.</p></div><span class="badge-soft success"><?=e(count($data['managed_assistance']))?> recent records</span></div><div class="table-responsive"><table class="table align-middle records-table"><thead><tr><th>Reference</th><th>Beneficiary</th><th>Service or assistance</th><th>Amount</th><th>Date provided</th><th>Status</th></tr></thead><tbody><?php foreach ($data['managed_assistance'] as $row): ?><tr><td><span class="ref-code"><?=e($row['reference_no'])?></span></td><td><strong><?=e($row['beneficiary_name'])?></strong></td><td><?=e($row['assistance_type'])?></td><td><?=e(number_format((float)$row['amount'],2))?></td><td><?=e($row['date_provided'] ? date('M d, Y',strtotime($row['date_provided'])) : '—')?></td><td><span class="badge-soft success"><?=e($row['status'])?></span></td></tr><?php endforeach; ?><?php if (!$data['managed_assistance']): ?><tr><td colspan="6" class="empty-record">No assistance or service records in this category yet.</td></tr><?php endif; ?></tbody></table></div></section>
    <?php endif; ?>
</div>
