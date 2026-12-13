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
        <div class="col-md-6"><label>Who filled out this registration?<select class="form-select" name="application_filled_by"><option value="">Select one</option><option>Beneficiary personally</option><option>Parent or guardian</option><option>Spouse</option><option>Child</option><option>Other family member</option><option>Authorized representative</option><option>MSWD staff</option></select></label></div>
        <div class="col-md-6"><label>Assisting person's full name<input class="form-control" name="assister_name"></label></div>
        <div class="col-md-6"><label>Relationship to beneficiary<input class="form-control" name="assister_relationship"></label></div>
        <div class="col-md-6"><label>Assisting person's contact number<input class="form-control" name="assister_contact"></label></div>
        <div class="col-12"><label>Assistance notes<textarea class="form-control" name="assistance_notes" rows="2"></textarea></label></div>
        <div class="col-md-3"><label>Date of birth<input type="date" class="form-control" name="date_of_birth" data-age-from-dob data-age-output="#officer-beneficiary-age"></label></div>
        <div class="col-md-2"><label>Age<input id="officer-beneficiary-age" class="form-control" name="age" data-age-output-field readonly placeholder="Auto"></label><small class="text-muted">From birth date</small></div>
        <div class="col-md-4"><label>Place of birth<input class="form-control" name="place_of_birth" maxlength="255"></label></div>
        <div class="col-md-3"><label>Sex<select class="form-select" name="sex"><option value="">Select</option><option>Female</option><option>Male</option><option>Prefer not to say</option></select></label></div>
        <div class="col-md-3"><label>Civil status<select class="form-select" name="civil_status"><option value="">Select</option><option>Single</option><option>Married</option><option>Widowed</option><option>Separated</option></select></label></div>
        <div class="col-md-3"><label>Contact number<input class="form-control" name="contact_no"></label></div>
        <div class="col-md-3"><label>Nationality<input class="form-control" name="nationality" maxlength="80"></label></div>
        <div class="col-md-3"><label>Religion<input class="form-control" name="religion" maxlength="120"></label></div>
        <div class="col-md-6"><label>MSWD category *<select class="form-select" name="category_id" required><option value="">Select official category</option><?php foreach($data['categories'] as $category): ?><option value="<?=e($category['id'])?>" <?=((int)($data['selected_category_id']??0)===(int)$category['id'])?'selected':''?>><?=e($category['name'])?></option><?php endforeach; ?></select></label></div>
        <div class="col-md-6"><label>Supporting document<input class="form-control" type="file" name="supporting_document" accept="application/pdf,image/jpeg,image/png"><small class="text-muted">Optional PDF, JPG, or PNG; maximum 5 MB.</small></label></div>
    </div>
    <div class="section-title mt-5"><span>02</span><div><h3>Address and background</h3><p>Use the current official barangay name and complete address.</p></div></div>
    <div class="row g-3">
        <div class="col-md-4"><label>Barangay<select class="form-select" name="barangay"><option value="">Select barangay</option><?php foreach(($data['barangays']??[]) as $barangay): ?><option><?=e($barangay)?></option><?php endforeach; ?></select></label></div>
        <div class="col-md-4"><label>Purok / Sitio<input class="form-control" name="purok"></label></div>
        <div class="col-md-6"><label>Occupation / livelihood<input class="form-control" name="occupation" maxlength="255"></label></div>
        <div class="col-md-6"><label>Employer or business name<input class="form-control" name="employer_business" maxlength="255"></label></div>
        <div class="col-md-4"><label>Employment status<select class="form-select" name="employment_status"><option value="">Select status</option><option>Employed</option><option>Self-employed</option><option>Employer / business owner</option><option>Unemployed</option><option>Student</option><option>Retired</option><option>Unable to work</option></select></label></div>
        <div class="col-md-4"><label>Estimated monthly income<input class="form-control" name="monthly_income" inputmode="decimal"></label></div>
        <div class="col-md-4"><label>Educational attainment<input class="form-control" name="educational_attainment" maxlength="255"></label></div>
        <div class="col-12"><label>Occupation and livelihood details<textarea class="form-control" name="occupation_details" rows="3" maxlength="5000"></textarea></label></div>
        <div class="col-12"><label>Complete address<textarea class="form-control" name="address" rows="3" placeholder="Include barangay, Mahayag, Zamboanga del Sur or ZDS"></textarea></label></div>
    </div>
    <div class="form-actions"><a class="btn btn-light" href="?route=beneficiaries">Cancel</a><button class="btn btn-primary">Save beneficiary →</button></div>
</form></div>
