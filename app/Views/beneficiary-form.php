<div class="card-panel form-panel"><form method="post" enctype="multipart/form-data"><?=csrf_field()?>
    <div class="section-title"><span>01</span><div><h3>Personal information</h3><p>Collect only information needed for legitimate MSWD operations.</p></div></div>
    <div class="row g-3">
        <div class="col-md-3"><label>First name *<input class="form-control" name="first_name" required></label></div>
        <div class="col-md-3"><label>Middle name<input class="form-control" name="middle_name"></label></div>
        <div class="col-md-3"><label>Last name *<input class="form-control" name="last_name" required></label></div>
        <div class="col-md-3"><label>Suffix<input class="form-control" name="suffix"></label></div>
        <div class="col-md-4"><label>Father's name<input class="form-control" name="father_name"></label></div>
        <div class="col-md-4"><label>Mother's maiden name<input class="form-control" name="mother_name"></label></div>
        <div class="col-md-4"><label>Spouse's name <span class="text-muted">(if married)</span><input class="form-control" name="spouse_name"></label></div>
        <div class="col-md-3"><label>Date of birth<input type="date" class="form-control" name="date_of_birth"></label></div>
        <div class="col-md-3"><label>Sex<select class="form-select" name="sex"><option value="">Select</option><option>Female</option><option>Male</option><option>Prefer not to say</option></select></label></div>
        <div class="col-md-3"><label>Civil status<select class="form-select" name="civil_status"><option value="">Select</option><option>Single</option><option>Married</option><option>Widowed</option><option>Separated</option></select></label></div>
        <div class="col-md-3"><label>Contact number<input class="form-control" name="contact_no"></label></div>
        <div class="col-md-6"><label>MSWD category *<select class="form-select" name="category_id" required><option value="">Select official category</option><?php foreach($data['categories'] as $category): ?><option value="<?=e($category['id'])?>" <?=((int)($data['selected_category_id']??0)===(int)$category['id'])?'selected':''?>><?=e($category['name'])?></option><?php endforeach; ?></select></label></div>
        <div class="col-md-6"><label>Supporting document<input class="form-control" type="file" name="supporting_document" accept="application/pdf,image/jpeg,image/png"><small class="text-muted">Optional PDF, JPG, or PNG; maximum 5 MB.</small></label></div>
    </div>
    <div class="section-title mt-5"><span>02</span><div><h3>Address and background</h3><p>Use the current official barangay name and complete address.</p></div></div>
    <div class="row g-3">
        <div class="col-md-4"><label>Barangay<select class="form-select" name="barangay"><option value="">Select barangay</option><?php foreach(($data['barangays']??[]) as $barangay): ?><option><?=e($barangay)?></option><?php endforeach; ?></select></label></div>
        <div class="col-md-4"><label>Purok / Sitio<input class="form-control" name="purok"></label></div>
        <div class="col-md-4"><label>Occupation<input class="form-control" name="occupation"></label></div>
        <div class="col-md-6"><label>Complete address<textarea class="form-control" name="address" rows="2"></textarea></label></div>
        <div class="col-md-6"><label>Educational attainment<input class="form-control" name="educational_attainment"></label></div>
    </div>
    <div class="form-actions"><a class="btn btn-light" href="?route=beneficiaries">Cancel</a><button class="btn btn-primary">Save beneficiary →</button></div>
</form></div>
