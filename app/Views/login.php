<div class="login-shell">
    <section class="login-panel">
        <div class="brand brand-dark login-brand">
            <div class="brand-mark logo-mark"><img src="<?=e(asset_url('assets/images/logo.png'))?>" alt="MSWD Mahayag logo"></div>
            <div><strong>MSWD</strong><small>MAHAYAG</small></div>
        </div>

        <div class="login-copy">
            <div class="eyebrow">SECURE STAFF ACCESS</div>
            <h1>Welcome Back!</h1>
            <p>Sign in to your MSWD Mahayag Staff Portal</p>
        </div>

        <form method="post" class="login-form">
            <?=csrf_field()?>
            <div class="login-field">
                <label for="username">Email address</label>
                <div class="login-input-wrap">
                    <span class="login-input-icon" aria-hidden="true">&#9993;</span>
                    <input id="username" class="form-control form-control-lg" name="username" type="email" autocomplete="username" placeholder="Email address" required>
                </div>
            </div>
            <div class="login-field">
                <label for="password">Password</label>
                <div class="login-input-wrap">
                    <span class="login-input-icon" aria-hidden="true">&#128274;</span>
                    <input id="password" class="form-control form-control-lg" name="password" type="password" autocomplete="current-password" placeholder="Password" required>
                    <span class="login-password-icon" aria-hidden="true">&#128065;</span>
                </div>
            </div>
            <div class="login-options"><label class="remember-option"><input type="checkbox" name="remember"><span></span>Remember me</label><a href="#" class="forgot-link">Forgot password?</a></div>
            <button class="btn login-submit" type="submit"><span>Sign In Securely</span><span class="login-arrow" aria-hidden="true">&#8594;</span></button>
            <div class="login-meta"><span class="meta-item"><span class="meta-icon">&#10003;</span>Authorized Personnel Only</span><span class="meta-divider"></span><span class="meta-item"><span class="meta-icon">&#128274;</span>Secure Access</span></div>
        </form>
    </section>

    <aside class="login-art" style="background-image:linear-gradient(90deg,rgba(255,255,255,.04),rgba(5,38,80,.18)),url('<?=e(asset_url('assets/images/mahayag.jpg'))?>')">
        <div class="art-overlay"></div>
        <div class="art-content">
            <div class="art-brand"><img src="<?=e(asset_url('assets/images/logo.png'))?>" alt=""><div><strong>MSWD</strong><strong>MAHAYAG</strong><small>Municipal Social Welfare &amp;<br>Development Office</small></div></div>
            <div class="art-kicker">Service with Compassion</div>
            <h2>for a Stronger Mahayag</h2>
        </div>
        <div class="art-stat-row"><div><strong>&#9822;</strong><small>Beneficiary<br>Management</small></div><div><strong>&#9745;</strong><small>Case<br>Monitoring</small></div><div><strong>&#9825;</strong><small>Program &amp;<br>Assistance</small></div></div>
        <div class="art-footer"><span>Municipal Social Welfare &amp; Development Office</span></div>
    </aside>
</div>
