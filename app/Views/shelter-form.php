<?php
function shControl(string $label,$type,$value,string $name,array $options): void {
    $attrs='name="'.e($name).'" data-field="'.e($label).'" aria-label="'.e($label).'"';
    if(is_int($type) && $type<0){
        echo '<fieldset class="wide"><legend>'.e($label).'</legend><div class="shgrid">';
        foreach($options[-$type] as $choice)
            echo '<label class="choice"><input type="checkbox" name="'.e($name).'[]" value="'.e($choice).'" '.(in_array($choice,(array)$value,true)?'checked':'').'> '.($type===-31?'⌂ ':'').e($choice).'</label>';
        echo '</div></fieldset>';return;
    }
    echo '<label>'.e($label).($type==='money'?' (PHP)':'').' ';
    if(is_int($type)){
        echo '<select class="form-select" '.$attrs.'><option value="">Select if known</option>';
        foreach($options[$type] as $choice) echo '<option '.($choice===$value?'selected':'').'>'.e($choice).'</option>';
        echo '</select>';
    }elseif($type==='area') echo '<textarea class="form-control" '.$attrs.'>'.e($value).'</textarea>';
    elseif($type==='check') echo '<input type="checkbox" '.$attrs.' value="1" '.($value?'checked':'').'>';
    else{
        $extra=match($type){
            'money'=>'inputmode="decimal" pattern="[0-9]+([.][0-9]{1,2})?" placeholder="For assessment"',
            'number'=>'min="0"', 'incident'=>'list="sh-incidents"',default=>''
        };
        echo '<input class="form-control" type="'.(in_array($type,['money','incident'])?'text':e($type)).'" '.$attrs.' '.$extra.' value="'.e($value).'">';
    }
    echo '</label>';
}
?>
<link rel="stylesheet" href="<?=e(asset_url('assets/shelter.css'))?>">
<section class="card-panel shelter">
<span class="eyebrow">DISASTER-AFFECTED FAMILIES / INDIVIDUALS</span>
<h2>Shelter Assistance</h2>
<p>Financial assistance · Payroll-based cash payout</p>
<?php if($portal) foreach($cases as $case): ?>
<a class="btn btn-outline-primary mb-2" href="<?=e($base.'&case='.$case['id'])?>"><?=e($case['reference_no'].' · '.$case['status'])?></a>
<?php endforeach ?>
<div class="alert alert-info">Never enter a damaged structure to collect evidence. Documents may follow. For urgent accommodation, select immediate coordination in Displacement and proceed directly to review. <?=e($policy['coordination'])?></div>
<form id="shelter" method="post" enctype="multipart/form-data">
<?=csrf_field()?><input type="hidden" name="service_type_id" value="<?=e($selected)?>"><input type="hidden" name="key" value="<?=e($key)?>">
<datalist id="sh-incidents" data-list="<?=e(json_encode($incidents))?>"><?php foreach(array_merge($options[5],array_values($names)) as $name): ?><option value="<?=e($name)?>"><?php endforeach ?></datalist>
<progress max="<?=count($sections)?>" value="1"></progress>
<select id="jump" aria-label="Application step" class="form-select mb-3"><?php foreach(array_keys($sections) as $i=>$section): ?><option><?=($i+1).' · '.e($section)?></option><?php endforeach ?></select>
<?php foreach($sections as $section=>$fields): ?>
<section class="step"><h3><?=e($section)?></h3>
<?php if($section==='Financial information'): ?><p>Leave unknown amounts blank. Enter only resources still available. Include prior support already spent under Covered in expenses, once.</p><?php endif ?>
<div class="shgrid">
<?php foreach($fields as $field=>$type):
if(!is_array($type)){shControl($field,$type,$answers[$field]??'',"answers[$field]",$options);continue;} ?>
<div class="wide">
<div class="table-responsive"><table class="table" data-rows="<?=e($field)?>"><thead><tr>
<?php foreach($type as $col=>$kind): ?><th><?=e($col)?></th><?php endforeach ?><th><?=$field==='members'?'Age':'Remaining'?></th><th>Action</th></tr></thead><tbody>
<?php foreach(array_merge($answers[$field]??[],[null]) as $index=>$row): ?>
<tr <?=$row===null?'hidden':''?>><?php foreach($type as $col=>$kind): ?><td><?php shControl($col,$kind,$row[$col]??'',"answers[$field][$index][$col]",$options);?></td><?php endforeach ?><td class="computed"></td><td><button type="button" class="btn btn-outline-danger remove">Remove</button></td></tr>
<?php endforeach ?></tbody></table></div>
<button type="button" class="btn btn-outline-primary add">+ Add <?=$field==='members'?'household member for verification':'expense'?></button>
<?php if($field==='members'): ?><button type="button" class="btn btn-link" id="affected">Select all affected</button><?php endif ?>
<output class="d-block mt-2"></output></div>
<?php endforeach ?>
<?php if($section==='Supporting documents'): foreach($requirements as $r): ?>
<label><?=e($r['name'])?> · up to 5 MB<input class="form-control" type="file" accept=".jpg,.jpeg,.png,.pdf" name="proofs[<?=e($r['id'])?>]"><a target="_blank" rel="noopener"></a><button class="btn btn-link clear" type="button">Clear</button></label>
<?php endforeach; elseif($section==='Review and declarations'): ?>
<pre class="wide" id="summary"></pre>
<?php foreach($options[60] as $line): ?><label class="wide"><input type="checkbox" name="agree[]" value="<?=e($line)?>"> <?=e($line)?></label><?php endforeach ?>
<?php endif ?>
</div></section>
<?php endforeach ?>
<output id="financial" class="d-block my-3"></output>
<button type="button" class="btn btn-outline-primary" id="prev">Previous</button>
<button class="btn btn-light" name="save" value="draft" formnovalidate>Save session draft</button>
<button type="button" class="btn btn-primary" id="next">Next</button>
<button class="btn btn-primary" id="send" name="save" value="submit">Submit application</button>
</form></section>
<script src="<?=e(asset_url('assets/shelter.js'))?>"></script>
