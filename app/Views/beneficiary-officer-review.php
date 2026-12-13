<?php $review=$data['beneficiary_review']; ?>
<div class="card-panel">
    <a href="?route=beneficiary-applications">← Back to applications</a>
    <div class="panel-heading mt-3"><div><span class="eyebrow">MEMBERSHIP REVIEW</span><h3><?=e(trim($review['first_name'].' '.($review['middle_name']??'').' '.$review['last_name']))?></h3><p><?=e($review['reference_no'])?> · <?=e($review['category_name'])?></p></div><span class="badge-soft warning"><?=e($review['status'])?></span></div>
    <div class="row g-4">
        <div class="col-md-7"><dl class="profile-details">
            <div><dt>Date of birth</dt><dd><?=e($review['date_of_birth']?:'—')?></dd></div>
            <div><dt>Place of birth</dt><dd><?=e($review['place_of_birth']?:'—')?></dd></div>
            <div><dt>Nationality</dt><dd><?=e($review['nationality']?:'—')?></dd></div>
            <div><dt>Religion</dt><dd><?=e($review['religion']?:'—')?></dd></div>
            <div><dt>Registration filled by</dt><dd><?=e($review['application_filled_by']?:'—')?></dd></div>
            <div><dt>Assisting person</dt><dd><?=e($review['assister_name']?:'—')?></dd></div>
            <div><dt>Relationship</dt><dd><?=e($review['assister_relationship']?:'—')?></dd></div>
            <div><dt>Assister contact</dt><dd><?=e($review['assister_contact']?:'—')?></dd></div>
            <div class="wide"><dt>Assistance notes</dt><dd><?=e($review['assistance_notes']?:'—')?></dd></div>
            <div><dt>Sex</dt><dd><?=e($review['sex']?:'—')?></dd></div>
            <div><dt>Civil status</dt><dd><?=e($review['civil_status']?:'—')?></dd></div>
            <div><dt>Father's name</dt><dd><?=e($review['father_name']?:'—')?></dd></div>
            <div><dt>Mother's maiden name</dt><dd><?=e($review['mother_name']?:'—')?></dd></div>
            <div><dt>Spouse's name</dt><dd><?=e($review['spouse_name']?:'—')?></dd></div>
            <div><dt>Contact</dt><dd><?=e($review['contact_no']?:'—')?></dd></div>
            <div><dt>Barangay / Purok</dt><dd><?=e(($review['barangay']?:'—').' / '.($review['purok']?:'—'))?></dd></div>
            <div><dt>Occupation / livelihood</dt><dd><?=e($review['occupation']?:'—')?></dd></div>
            <div><dt>Employer / business</dt><dd><?=e($review['employer_business']?:'—')?></dd></div>
            <div><dt>Employment status</dt><dd><?=e($review['employment_status']?:'—')?></dd></div>
            <div><dt>Estimated monthly income</dt><dd><?=e($review['monthly_income']!==null&&$review['monthly_income']!==''?number_format((float)$review['monthly_income'],2):'—')?></dd></div>
            <div class="wide"><dt>Occupation details</dt><dd><?=e($review['occupation_details']?:'—')?></dd></div>
            <div class="wide"><dt>Address</dt><dd><?=e($review['address']?:'—')?></dd></div>
        </dl></div>
        <div class="col-md-5"><h5>Valid ID</h5><?php foreach($review['documents'] as $document): ?><a class="d-block mb-2" href="?route=document-view&amp;id=<?=e($document['id'])?>" target="_blank" rel="noopener"><?=e($document['original_name'])?> · View</a><?php endforeach; ?><?php if(!$review['documents']): ?><p class="text-muted">No valid ID uploaded.</p><?php endif; ?></div>
    </div>
    <hr><form method="post" action="?route=beneficiary-applications" class="row g-3"><?=csrf_field()?><input type="hidden" name="request_id" value="<?=e($review['id'])?>"><div class="col-12"><label>Remarks<textarea class="form-control" name="remarks" rows="3" placeholder="Required for revision or rejection"></textarea></label></div><div class="col-12"><button class="btn btn-primary" name="decision" value="Approved">Approve membership</button> <button class="btn btn-light" name="decision" value="For Revision">Return for revision</button> <button class="btn btn-outline-danger" name="decision" value="Rejected">Reject</button></div></form>
</div>
