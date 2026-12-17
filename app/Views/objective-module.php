<?php $module=$data['objective_module']; ?>
<div class="objective-module">
    <?php if(isset($filters,$year,$month) && $route==='accomplishment-reports' && isset($_GET['shelter'])): ?>
    <form class="card-panel" method="get">
        <input type="hidden" name="route" value="accomplishment-reports"><input type="hidden" name="shelter" value="1">
        <label>Year <input name="year" type="number" value="<?=e($year)?>"></label>
        <label>Month (0 for full year) <input name="month" type="number" min="0" max="12" value="<?=e($month)?>"></label>
        <?php foreach($filters as $key=>$column): ?><label><?=e(ucfirst($key))?> <input name="<?=e($key)?>" value="<?=e($_GET[$key]??'')?>"></label><?php endforeach ?>
        <button class="btn btn-primary">Filter shelter report</button>
    </form>
    <?php endif ?>
    <div class="module-intro"><span class="eyebrow">MSWD OPERATIONS</span><p><?=e($module['subtitle'])?></p></div>
    <?php if(!empty($module['error'])): ?><div class="alert alert-warning"><?=e($module['error'])?></div><?php endif; ?>
    <?php if(!empty($module['metrics'])): ?><div class="stat-grid module-stat-grid"><?php foreach($module['metrics'] as $label=>$value): ?><div class="stat-card"><div class="stat-icon">◉</div><div><span><?=e($label)?></span><strong><?=e(is_float($value)?number_format($value,2):$value)?></strong></div></div><?php endforeach; ?></div><?php endif; ?>
    <?php if(!empty($module['links'])): ?><div class="module-actions"><?php foreach($module['links'] as $link): ?><a class="btn btn-light" href="<?=e($link['href'])?>"><?=e($link['label'])?> →</a><?php endforeach; ?></div><?php endif; ?>
    <div class="card-panel module-table"><div class="panel-heading"><div><h3><?=e($module['title'])?></h3><p>Live records from the MSWD database</p></div></div><div class="table-responsive"><table class="table align-middle"><thead><tr><?php foreach($module['columns'] as $label=>$key): ?><th><?=e($label)?></th><?php endforeach; ?></tr></thead><tbody><?php foreach($module['rows'] as $row): ?><tr><?php foreach($module['columns'] as $key): ?><td><?=e($row[$key] ?? '—')?></td><?php endforeach; ?></tr><?php endforeach; ?><?php if(empty($module['rows'])): ?><tr><td colspan="<?=max(1,count($module['columns']))?>" class="text-muted text-center py-5">No records are available yet.</td></tr><?php endif; ?></tbody></table></div></div>
</div>
