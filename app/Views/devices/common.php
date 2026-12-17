<?php
function adField($name,$label,$type='text',$value='',$required=false,$readonly=false){
    $many=in_array($label,['Areas of difficulty','Home Accessibility Concerns','Additional assessment','Unavailable documents'],true);
    $attr=' name="'.e($name).'"'.($required?' required':'').($readonly?' readonly':'');
    if($type==='check'){
        echo '<label class="tick"><input type="checkbox" value="1"'.$attr.($value?' checked':'').'> '.e($label).($required?' *':'').'</label>';
        return;
    }
    if($many){
        echo '<fieldset><legend>'.e($label).'</legend><div class="grid">';
        foreach($type as $option) echo '<label class="tick"><input type="checkbox" name="'.e($name).'[]" value="'.e($option).'"'.(in_array($option,(array)$value,true)?' checked':'').'> '.e($option).'</label>';
        echo '</div></fieldset>';
        return;
    }
    echo '<label data-label="'.e($label).'">'.e($label).($required?' *':'');
    if(is_array($type)){
        echo '<select'.$attr.'><option value="">Select</option>';
        $list=array_is_list($type);
        foreach($type as $key=>$option){
            $v=$list?$option:$key;
            echo '<option value="'.e($v).'"'.((string)$v===(string)$value?' selected':'').'>'.e($option).'</option>';
        }
        echo '</select>';
    } elseif($type==='textarea') echo '<textarea maxlength="2000"'.$attr.'>'.e($value).'</textarea>';
    else echo '<input type="'.e($type).'"'.$attr.' value="'.e($value).'"'.($type==='number'?' min="1" step="1"':' maxlength="180"').'>';
    echo '</label>';
}
function adGroup($schema,$prefix,$values=[],$required=[],$defaults=[]){
    echo '<div class="grid">';
    foreach($schema as $label=>$type){
        $fixed=($defaults[$label]??'')!=='';
        adField($prefix.'['.$label.']',$label,$type,$fixed?$defaults[$label]:($values[$label]??''),$type==='check'||in_array($label,$required,true),$fixed);
    }
    echo '</div>';
}
function adShow(array $data){
    echo '<dl class="grid">';
    foreach($data as $key=>$v){
        if(is_array($v)) $v=implode(', ',$v);
        if($v!=='' && $v!==null) echo '<div><dt>'.e($key).'</dt><dd>'.e($v).'</dd></div>';
    }
    echo '</dl>';
}
function adForm($action,$line=0){
    global $url,$case;
    echo '<form method="post" action="'.e($url).'" enctype="multipart/form-data" data-confirm>'.csrf_field().
        '<input type="hidden" name="version" value="'.e($case['version_no']??0).'"><input type="hidden" name="line" value="'.e($line).'">
        <input type="hidden" name="action" value="'.e($action).'">';
}
function adButton($label){echo '<button class="btn btn-primary">'.e($label).'</button></form>';}
function adUpload(){
    global $requirements;
    echo '<p>PDF, JPEG or PNG · up to 5 MB per file. Missing documents can be verified later. Please omit unrelated medical records.</p><div class="grid">';
    foreach($requirements as $req) echo '<div><label>'.e($req['name']).($req['is_required']?' · required for review':'').'<input type="file" name="proof['.e($req['id']).']" accept="application/pdf,image/jpeg,image/png"></label><button type="button" data-remove>Remove</button> <a target="_blank" rel="noopener" hidden>Preview</a></div>';
    echo '</div>';
}
function adOptions(bool $physical=false){
    global $catalog;
    $options=[];
    foreach($catalog as $key=>$item) if($item['enabled'] && (!$physical||!$item['referral'])) $options[$key]=$item['item_name'].' · '.($item['referral']?'Referral':(int)$item['free'].' available');
    return $options;
}
?>
<link rel="stylesheet" href="<?=e(asset_url('assets/css/devices.css'))?>">
<main class="ad">
<header><strong>Senior Citizens &nbsp; / &nbsp; In-kind assistance</strong><h1>Assistive Devices</h1>
<?php if($id):?><a href="<?=e($base)?>">← <?= $portal?'My device applications':'Device queue'?></a><?php endif?></header>
<?php if($error):?><p class="alert alert-danger" role="alert"><?=e($error)?></p><?php endif?>
