<?php
if($portal) $policy['sections']['Representative']['Completed by']=array_values(array_diff($policy['sections']['Representative']['Completed by'],['MSWD Officer-Assisted Application']));
$draft=$post?$_POST:($_SESSION[$draftKey]['form']??[]);
if($portal){
    foreach(adQuery('SELECT a.id,a.reference_no,a.status FROM assistance_applications a JOIN senior_assistive_device_applications d ON d.application_id=a.id WHERE a.beneficiary_account_id=? AND a.beneficiary_id=? ORDER BY a.id DESC',[$account['id'],$profile['id']]) as $previous)
        echo '<p><a href="'.e($base.'&case='.$previous['id']).'">View '.e($previous['reference_no']).' · '.e($previous['status']).' →</a></p>';
}
?>
<form method="post" action="<?=e($url)?>" enctype="multipart/form-data" id="ad-wizard" novalidate>
<?=csrf_field()?><input type="hidden" name="token" value="<?=e($_SESSION[$draftKey]['token'])?>">
<p>Complete the starred fields (*). You may request an assessment without an ID or a professional recommendation. Staff will verify suitability and arrange any necessary fitting.</p>
<progress aria-label="Application progress" max="<?=count($policy['sections'])?>" value="1"></progress>
<?php foreach($policy['sections'] as $section=>$schema):?>
<section data-step><h2 tabindex="-1"><?=e($section)?></h2>
<?php if($section==='Representative'):?><p>When someone applies on your behalf, provide their full name, relationship, contact number and reason. Representation does not confer account access.</p><?php endif?>
<?php if($section==='Requested devices'):?>
<p>Choose one or more options. You can enter “Unsure” for a specification. Staff will confirm availability.</p>
<?php if(!adOptions()):?><p role="alert">No requests are enabled yet. Please contact MSWD.</p><?php endif?>
<?php foreach($policy['catalog'] as $family=>$names):
$items=array_filter($catalog,fn($c)=>$c['family']===$family && $c['enabled']);
if(!$items) continue;?>
<h3><?=e($family)?></h3><div class="cards">
<?php foreach($items as $key=>$c):$row=$draft['items'][$key]??[];$prefix="items[$key]";?>
<article><label class="tick"><input type="checkbox" data-device name="<?=$prefix?>[selected]" value="1" <?=isset($row['selected'])?'checked':''?>>
<span aria-hidden="true"><?= ['Wheelchair'=>'♿','Walking'=>'🚶','Hearing'=>'👂','Visual'=>'👓','Bathroom'=>'🚿','Positioning'=>'🛏'][$family]??'✚'?></span> <?=e($c['item_name'])?></label>
<p><?=e($c['description'])?></p><b class="status"><?= $c['referral']?'Professional referral':($c['free']>0?'Stock available':'Awaiting stock')?></b>
<fieldset <?=isset($row['selected'])?'':'disabled hidden'?>>
<?php adField($prefix.'[quantity]','Quantity · '.$c['default_unit'],'number',$row['quantity']??1,true,(bool)$c['referral']);
adGroup($policy['request']+($policy['specific'][$family]??[]),$prefix,$row,['Intended Use','Reason for Request']);?>
</fieldset></article>
<?php endforeach?></div><?php endforeach?>
<?php elseif($section==='Supporting documents'): adUpload();
elseif($section==='Review and submit'):?><div id="ad-summary"></div><p>MSWD uses this information to verify eligibility, coordinate professional services and document physical distribution. Only authorized personnel may access protected information.</p>
<?php endif;
adGroup($schema,"answers[$section]",$draft['answers'][$section]??[],['Senior Citizen Full Name','Application type','Barangay','Completed by','Mobility','Preferred method'],$defaults[$section]??[]);
if($section==='Senior citizen') echo '<output id="ad-age" aria-live="polite"></output>';
if($section==='Collection') echo '<p>Delivery and transport coordination are subject to MSWD confirmation. A representative cannot replace a required personal fitting.</p>';
?></section><?php endforeach?>
<p role="alert" id="ad-message"></p>
<footer><button type="button" data-prev>Previous</button><button name="action" value="Draft">Save draft for this session</button>
<button type="button" data-next>Continue →</button><button name="action" value="Submit" hidden>Submit application</button></footer>
</form>
