<?php
$reporter=$admin||isset($officers[$uid]);
if(isset($_GET['report']) && $reporter){require __DIR__.'/report.php';return;}
if($reporter):?><a href="<?=e($base.'&report=1')?>">Monthly accomplishment report</a><?php endif?>
<?php if(isset($officers[$uid])):?>
<details><summary>Walk-in application</summary>
<p>Use an active Senior Citizens profile. <a href="?route=beneficiary-create">Register a new beneficiary</a></p>
<form method="get"><input type="hidden" name="route" value="assistance-applications"><input type="hidden" name="devices" value="1">
<label>Beneficiary reference<input name="senior" required></label><button>Start assisted application</button></form></details>
<?php endif?>
<h2>Device queue</h2>
<form method="get"><input type="hidden" name="route" value="assistance-applications"><input type="hidden" name="devices" value="1">
<div class="grid"><?php adField('search','Name or reference','search',$_GET['search']??'');adField('stage','Stage or waiting list','search',$_GET['stage']??'');?></div><button>Filter</button>
<a href="<?=e($base.'&stage=Waiting')?>">Waiting list</a> · <a href="<?=e($base)?>">All</a></form>
<div class="scroll"><table><thead><tr><th>Application</th><th>Officer</th><th>Device</th><th>Progress</th><th>Wait</th><th>Schedule</th></tr></thead><tbody>
<?php
$search='%'.trim($_GET['search']??'').'%';
$queue=adQuery("SELECT a.id,a.reference_no,d.officer_id,CONCAT_WS(' ',b.first_name,b.last_name) senior,r.*,DATEDIFF(CURRENT_DATE,r.waiting_since) days_waiting
    FROM assistance_applications a JOIN senior_assistive_device_applications d ON d.application_id=a.id
    JOIN beneficiaries b ON b.id=a.beneficiary_id JOIN senior_assistive_device_requests r ON r.application_id=a.id
    WHERE (a.reference_no LIKE ? OR CONCAT_WS(' ',b.first_name,b.last_name) LIKE ? OR b.reference_no LIKE ?) AND r.stage LIKE ?
    ORDER BY FIELD(r.priority,'Routine','Priority','High Priority','Urgent Support Needs') DESC,r.waiting_since,a.submitted_at",
    [$search,$search,$search,'%'.trim($_GET['stage']??'').'%']);
$calendar=[];
foreach($queue as $row){
    if(!($admin||($reporter && $row['officer_id']==$uid)||($inventory && $row['approved'])||($distribution && $row['distributor']==$uid)||
        ($professional && in_array($row['stage'],['Pending Professional Assessment','Awaiting Professional Fitting'],true)))) continue;
    if($row['appointment'] && $row['reserved']) $calendar[substr($row['appointment'],0,10)][]=substr($row['appointment'],11,5).' · '.$row['reference_no'].' · '.$row['location'];
    $c=$catalog[$row['item_id']];
    echo '<tr><td><a href="?route=assistance-application-review&amp;id='.(int)$row['application_id'].'">'.e($row['reference_no']).'</a><br>'.e($row['senior']).'</td><td>'.e($staff[$row['officer_id']]??'Unassigned').'</td>
        <td>'.e($c['item_name'].' · '.$row['specification'].' · '.$row['device_size']).'<br>'.e($row['priority']).'</td><td>'.e($row['stage']).'<br>'.e($row['released'].' / '.($row['approved']??'—')).'</td>
        <td>'.($row['waiting_since']?e($row['days_waiting'].' days · '.(int)$c['free'].' in stock'):'—').'</td><td>'.e($row['appointment']).'</td></tr>';
}
?></tbody></table></div>
<?php if($calendar):ksort($calendar);?><details><summary>Distribution calendar</summary><div class="grid">
<?php foreach($calendar as $day=>$list):sort($list);?><article><h3><?=e(date('D, j M Y',strtotime($day)))?></h3><?php foreach($list as $slot):?><p><?=e($slot)?></p><?php endforeach?></article><?php endforeach?>
</div></details><?php endif?>
<?php if($admin||$inventory):?>
<h2>Device inventory</h2>
<?php if($admin):?>
<details><summary>Authorize device or referral</summary>
<?php adForm('Catalog');?>
<div class="grid"><label>Category and device *<select name="name" required><option value="">Choose device</option>
<?php foreach($policy['catalog'] as $family=>$names):?><optgroup label="<?=e($family)?>"><?php foreach($names as $name):?><option><?=e($name)?></option><?php endforeach?></optgroup><?php endforeach?></select></label>

<?php adField('description','Description','text','',true);adField('unit','Unit',['Unit','Piece','Pair','Set'],'Unit',true);adField('threshold','Low-stock alert threshold','number',1,true);
foreach(['referral'=>'Referral only','professional'=>'Professional assessment required','fitting'=>'Personal fitting required','serialized'=>'Track each serial number'] as $key=>$label) adField($key,$label,'check',in_array($key,['professional','fitting'],true));?>
</div><?php adButton('Authorize');?></details>
<?php endif;
if($inventory):?>
<details><summary>Receive physical stock</summary><?php adForm('Stock');?>
<div class="grid">
<?php adField('item','Device',adOptions(true),'',true);
foreach(['model'=>'Brand and model','spec'=>'Exact specification','size'=>'Size','serial'=>'Serial number · one unit per serial','source'=>'Source of supply','donor'=>'Donor','location'=>'Storage location','warranty'=>'Warranty until','quantity'=>'Quantity received'] as $key=>$label)
    adField($key,$label,match($key){'quantity'=>'number','warranty'=>'date',default=>'text'},'',!in_array($key,['serial','size','donor','warranty'],true));
adField('condition','Condition',['New','Good Condition'],'New',true);?>
</div><?php adButton('Receive stock');?></details>
<?php endif;?>
<div class="scroll"><table><tr><th>Catalog</th><th>Availability</th><th>Requirements</th><th>Authorization</th></tr>
<?php foreach($catalog as $key=>$c):?>
<tr><td><?=e($c['family'].' · '.$c['item_name'])?></td><td><?= $c['referral']?'Referral':e((int)$c['free'].' '.$c['default_unit'].($c['free']<=$c['low_stock']?' · Low stock':''))?></td>
<td><?=($c['professional']?'Professional ':'').($c['fitting']?'Fitting ':'').($c['serialized']?'Serial':'')?></td><td>
<?php if($admin){adForm('Toggle');echo '<input type="hidden" name="item" value="'.(int)$key.'">';adButton($c['enabled']?'Disable':'Enable');
    echo '<details><summary>Future assessments</summary>';
    adForm('Policy');echo '<input type="hidden" name="item" value="'.(int)$key.'">';
    adField('professional','Professional assessment','check',$c['professional']);
    adField('fitting','Personal fitting','check',$c['fitting']);
    adField('threshold','Low stock threshold','number',$c['low_stock'],true);
    adButton('Save rules');echo '</details>';}else echo $c['enabled']?'Active':'Disabled';?></td></tr>
<?php endforeach?></table></div>
<details><summary>Assets, condition and maintenance</summary>
<?php foreach(adQuery('SELECT x.*,b.* FROM senior_device_assets x JOIN material_inventory_batches b ON x.batch_id=b.id ORDER BY b.id DESC') as $b){
    adShow(['Device'=>$catalog[$b['item_id']]['item_name'],'Reference'=>$b['asset_ref'],'Model'=>$b['model'],'Specification'=>$b['specification'],'Size'=>$b['device_size'],'Serial'=>$b['serial_no'],'On hand'=>$b['available_quantity'],'Reserved'=>$b['reserved_quantity'],'Issued'=>$b['distributed_quantity'],'Status'=>$b['status'],'Location'=>$b['storage_location'],'Source'=>$b['source_of_supplies'],'Warranty'=>$b['warranty']]);
    if($inventory && !$b['serial_no'] && $b['status']==='active'){
        adForm('Adjust');echo '<input type="hidden" name="batch" value="'.(int)$b['id'].'">';
        adField('direction','Physical count correction',['Increase','Decrease'],'',true);
        adField('quantity','Units to correct','number','',true);
        adField('reason','Reason for adjustment','text','',true);adButton('Record adjustment');
    }
    if($inventory && $b['available_quantity']>0){
        adForm('Condition');echo '<input type="hidden" name="batch" value="'.(int)$b['id'].'">';
        adField('condition','Availability',['active','damaged','recalled'],$b['status'],true);
        adField('reason','Inspection or maintenance notes','text','',true);adButton('Update condition');
    }
}?></details>
<details><summary>Inventory transaction history</summary>
<?php foreach(adQuery('SELECT x.asset_ref,t.reference_no,t.transaction_type,t.quantity,t.created_at,u.full_name,t.remarks FROM material_inventory_transactions t JOIN senior_device_assets x ON x.batch_id=t.batch_id JOIN users u ON u.id=t.created_by ORDER BY t.id DESC LIMIT 200') as $tx) adShow($tx);?>
</details><?php endif?>
