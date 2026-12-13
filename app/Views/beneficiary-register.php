<?php $step=$data['wizard_step'];$draft=$data['registration_draft'];$value=static fn(string $key): string=>e($draft[$key]??'');$selected=static fn(string $key,string $option): string=>(($draft[$key]??'')===$option?'selected':''); ?>
<div class="card-panel wizard-card" style="max-width:1000px;margin:auto">
    <div class="panel-heading">
        <div><span class="eyebrow">BENEFICIARY MEMBERSHIP</span><h3>Application step <?=$step?> of 3</h3><p>Complete each section carefully. Your account is created after the final step.</p></div>
        <a href="?route=beneficiary-login" class="btn btn-outline-secondary">Already registered?</a>
    </div>
    <div class="row g-2 mb-4">
        <div class="col"><div class="p-2 rounded <?=$step>=1?'bg-primary text-white':'bg-light'?>"><strong>1</strong> Personal information</div></div>
        <div class="col"><div class="p-2 rounded <?=$step>=2?'bg-primary text-white':'bg-light'?>"><strong>2</strong> Membership details</div></div>
        <div class="col"><div class="p-2 rounded <?=$step>=3?'bg-primary text-white':'bg-light'?>"><strong>3</strong> Create account</div></div>
    </div>
<?php if($step===1): ?>
    <form method="post"><?=csrf_field()?><input type="hidden" name="wizard_step" value="1">
        <div class="wizard-section">
            <div class="wizard-section-heading"><span class="wizard-section-number">01</span><div><h5>Identity information</h5><p>Enter the beneficiary's legal name and basic identifying details.</p></div></div>
            <div class="row g-3">
                <div class="col-md-3"><label>First name *<input class="form-control" name="first_name" value="<?=$value('first_name')?>" required></label></div>
                <div class="col-md-3"><label>Middle name<input class="form-control" name="middle_name" value="<?=$value('middle_name')?>"></label></div>
                <div class="col-md-3"><label>Last name *<input class="form-control" name="last_name" value="<?=$value('last_name')?>" required></label></div>
                <div class="col-md-3"><label>Suffix<input class="form-control" name="suffix" value="<?=$value('suffix')?>" placeholder="Jr., III"></label></div>
                <div class="col-md-3"><label>Date of birth *<input type="date" class="form-control" name="date_of_birth" value="<?=$value('date_of_birth')?>" data-age-from-dob data-age-output="#beneficiary-age" required></label></div>
                <div class="col-md-2"><label>Age<input id="beneficiary-age" class="form-control" name="age" data-age-output-field readonly placeholder="Auto"></label><small class="text-muted">From birth date</small></div>
                <div class="col-md-4"><label>Place of birth *<input class="form-control" name="place_of_birth" value="<?=$value('place_of_birth')?>" maxlength="255" placeholder="Municipality, province or hospital" required></label></div>
                <div class="col-md-4"><label>Sex *<select class="form-select" name="sex" required><option value="">Select sex</option><?php foreach(['Female','Male','Prefer not to say'] as $option): ?><option <?=$selected('sex',$option)?>><?=$option?></option><?php endforeach; ?></select></label></div>
                <div class="col-md-4"><label>Civil status *<select class="form-select" name="civil_status" required><option value="">Select civil status</option><?php foreach(['Single','Married','Widowed','Separated'] as $option): ?><option <?=$selected('civil_status',$option)?>><?=$option?></option><?php endforeach; ?></select></label></div>
                <div class="col-md-4"><label>Nationality<input class="form-control" name="nationality" value="<?=$value('nationality')?>" maxlength="80" placeholder="e.g., Filipino"></label></div>
                <div class="col-md-4"><label>Religion<input class="form-control" name="religion" value="<?=$value('religion')?>" maxlength="120"></label></div>
            </div>
        </div>
        <div class="wizard-section">
            <div class="wizard-section-heading"><span class="wizard-section-number">02</span><div><h5>Family information</h5><p>Provide immediate family details for identity verification and case records.</p></div></div>
            <div class="row g-3">
                <div class="col-md-4"><label>Father's name *<input class="form-control" name="father_name" value="<?=$value('father_name')?>" required></label></div>
                <div class="col-md-4"><label>Mother's maiden name *<input class="form-control" name="mother_name" value="<?=$value('mother_name')?>" required></label></div>
                <div class="col-md-4"><label>Spouse's name <span class="text-muted">(if married)</span><input class="form-control" name="spouse_name" value="<?=$value('spouse_name')?>" placeholder="Leave blank if not married"></label></div>
            </div>
        </div>
        <div class="wizard-section">
            <div class="wizard-section-heading"><span class="wizard-section-number">03</span><div><h5>Application assistance</h5><p>Tell us who completed this form or helped the beneficiary apply.</p></div></div>
            <div class="row g-3">
                <div class="col-md-6"><label>Who filled out this registration? *<select class="form-select" name="application_filled_by" required><option value="">Select one</option><?php foreach(['Beneficiary personally','Parent or guardian','Spouse','Child','Other family member','Authorized representative','MSWD staff'] as $option): ?><option <?=$selected('application_filled_by',$option)?>><?=$option?></option><?php endforeach; ?></select></label></div>
                <div class="col-md-6"><label>Assisting person's full name <span class="text-muted">(if applicable)</span><input class="form-control" name="assister_name" value="<?=$value('assister_name')?>" maxlength="200" placeholder="Full name of the person who assisted"></label></div>
                <div class="col-md-6"><label>Relationship to beneficiary <span class="text-muted">(if applicable)</span><input class="form-control" name="assister_relationship" value="<?=$value('assister_relationship')?>" maxlength="120" placeholder="Example: Daughter, caregiver, social worker"></label></div>
                <div class="col-md-6"><label>Assisting person's contact number <span class="text-muted">(if applicable)</span><input class="form-control" name="assister_contact" value="<?=$value('assister_contact')?>" maxlength="60"></label></div>
                <div class="col-12"><label>Assistance notes<textarea class="form-control" name="assistance_notes" rows="3" maxlength="5000" placeholder="Explain why assistance was needed or include any relevant support details."><?=$value('assistance_notes')?></textarea></label></div>
            </div>
        </div>
        <div class="wizard-section">
            <div class="wizard-section-heading"><span class="wizard-section-number">04</span><div><h5>Contact and address</h5><p>Select the official barangay, then complete the local address details.</p></div></div>
            <div class="row g-3">
                <div class="col-md-4"><label>Contact number *<input class="form-control" name="contact_no" value="<?=$value('contact_no')?>" required></label></div>
                <div class="col-md-5"><label>Barangay *<select class="form-select" name="barangay" required><option value="">Select barangay</option><?php foreach(($data['barangays']??[]) as $barangay): ?><option value="<?=e($barangay)?>" <?=($draft['barangay']??'')===$barangay?'selected':''?>><?=e($barangay)?></option><?php endforeach; ?></select></label><small class="text-muted">Mahayag has 29 current barangays.</small></div>
                <div class="col-md-3"><label>Purok / Sitio<input class="form-control" name="purok" value="<?=$value('purok')?>"></label></div>
                <div class="col-12"><label>Complete address *<textarea class="form-control" name="address" rows="4" required placeholder="House number, street or sitio, selected barangay, Mahayag, Zamboanga del Sur"><?=$value('address')?></textarea></label><small class="text-muted">Must include the selected barangay, Mahayag, and either “Zamboanga del Sur” or “ZDS”.</small></div>
            </div>
            <div class="wizard-note"><div><strong>Address reference</strong>Use the official Mahayag profile or current map to verify the selected barangay. <a href="https://www.mahayag.gov.ph/geographic-profile/" target="_blank" rel="noopener noreferrer">Official profile</a> <a href="https://www.google.com/maps/search/?api=1&amp;query=Mahayag%2C%20Zamboanga%20del%20Sur" target="_blank" rel="noopener noreferrer">Current map</a></div></div>
        </div>
        <div class="wizard-section">
            <div class="wizard-section-heading"><span class="wizard-section-number">05</span><div><h5>Background information</h5><p>These details help MSWD understand the beneficiary's circumstances.</p></div></div>
            <div class="row g-3">
                <div class="col-md-6"><label>Occupation / livelihood<input class="form-control" name="occupation" value="<?=$value('occupation')?>" maxlength="255" placeholder="Example: Rice farmer, vendor, driver, caregiver"></label></div>
                <div class="col-md-6"><label>Employer or business name<input class="form-control" name="employer_business" value="<?=$value('employer_business')?>" maxlength="255" placeholder="Company, farm, store, or self-employed"></label></div>
                <div class="col-md-4"><label>Employment status<select class="form-select" name="employment_status"><option value="">Select status</option><?php foreach(['Employed','Self-employed','Employer / business owner','Unemployed','Student','Retired','Unable to work'] as $option): ?><option <?=$selected('employment_status',$option)?>><?=$option?></option><?php endforeach; ?></select></label></div>
                <div class="col-md-4"><label>Estimated monthly income<input class="form-control" name="monthly_income" value="<?=$value('monthly_income')?>" inputmode="decimal" placeholder="Optional"></label></div>
                <div class="col-md-4"><label>Educational attainment<input class="form-control" name="educational_attainment" value="<?=$value('educational_attainment')?>" maxlength="255"></label></div>
                <div class="col-12"><label>Occupation and livelihood details<textarea class="form-control" name="occupation_details" rows="4" maxlength="5000" placeholder="Describe the work, livelihood, employer, business, or work limitations in detail."><?=$value('occupation_details')?></textarea></label></div>
            </div>
        </div>
        <div class="form-actions"><a class="btn btn-light" href="?route=beneficiary-login">Cancel</a><button class="btn btn-primary">Continue to membership details -&gt;</button></div>
    </form>
<?php elseif($step===2): ?>
    <form method="post" enctype="multipart/form-data"><?=csrf_field()?><input type="hidden" name="wizard_step" value="2">
        <div class="wizard-section">
            <div class="wizard-section-heading"><span class="wizard-section-number">01</span><div><h5>Membership category</h5><p>Select the official MSWD category that best describes your application.</p></div></div>
            <div class="wizard-choice-card"><label>Membership category *<select class="form-select" name="category_id" required><option value="">Choose a category</option><?php foreach($data['categories'] as $category): ?><option value="<?=e($category['id'])?>" <?=((int)($draft['category_id']??0)===(int)$category['id'])?'selected':''?>><?=e($category['name'])?></option><?php endforeach; ?></select></label></div>
        </div>
        <div class="wizard-section">
            <div class="wizard-section-heading"><span class="wizard-section-number">02</span><div><h5>Valid government ID</h5><p>Upload one clear, valid ID for identity verification.</p></div></div>
            <div class="wizard-choice-card"><label>Valid ID file *<input class="form-control" type="file" name="supporting_document" accept="application/pdf,image/jpeg,image/png" <?=empty($draft['supporting_document'])?'required':''?>><small class="text-muted">Accepted: PhilSys ID, driver's license, passport, UMID, senior citizen ID, PWD ID, or another valid government-issued ID. PDF, JPG, or PNG up to 5 MB.</small></label><label class="mt-3">ID type / description *<input class="form-control" name="document_description" value="<?=$value('document_description')?>" placeholder="Example: PhilSys ID, driver's license, passport" required></label></div>
        </div>
        <div class="form-actions"><a class="btn btn-light" href="?route=beneficiary-register&amp;step=1">&lt;- Back</a><button class="btn btn-primary">Continue to account creation -&gt;</button></div>
    </form>
<?php else: ?>
    <form method="post"><?=csrf_field()?><input type="hidden" name="wizard_step" value="3">
        <div class="wizard-section">
            <div class="wizard-section-heading"><span class="wizard-section-number">01</span><div><h5>Create your beneficiary account</h5><p>Use these credentials to securely check your application status.</p></div></div>
            <div class="row g-3">
                <div class="col-12"><label>Email address *<input class="form-control" type="email" name="email" autocomplete="email" placeholder="you@example.com" required></label></div>
                <div class="col-md-6"><label>Password *<input class="form-control" type="password" name="password" minlength="8" autocomplete="new-password" required><small class="text-muted">Use at least 8 characters.</small></label></div>
                <div class="col-md-6"><label>Confirm password *<input class="form-control" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required></label></div>
            </div>
            <div class="account-security"><strong>Your information is protected</strong>Your personal information, family details, membership category, and valid ID will be sent only to the assigned MSWD officer for review.</div>
        </div>
        <div class="form-actions"><a class="btn btn-light" href="?route=beneficiary-register&amp;step=2">&lt;- Back</a><button class="btn btn-primary">Create account and submit application</button></div>
    </form>
<?php endif; ?>
</div>
