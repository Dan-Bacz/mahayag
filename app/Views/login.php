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
                    <span class="login-input-icon" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M4 6.5h16v11H4z"></path><path d="m4 7 8 6 8-6"></path></svg></span>
                    <input id="username" class="form-control form-control-lg" name="username" type="email" autocomplete="username" placeholder="Email address" required>
                </div>
            </div>
            <div class="login-field">
                <label for="password">Password</label>
                <div class="login-input-wrap">
                    <span class="login-input-icon" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><rect x="5" y="10" width="14" height="10" rx="2"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3"></path></svg></span>
                    <input id="password" class="form-control form-control-lg" name="password" type="password" autocomplete="current-password" placeholder="Password" required>
                    <button class="login-password-toggle" type="button" aria-label="Show password" aria-pressed="false"><svg class="eye-open" viewBox="0 0 24 24" focusable="false"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"></path><circle cx="12" cy="12" r="2.5"></circle></svg><svg class="eye-closed" viewBox="0 0 24 24" focusable="false"><path d="m4 4 16 16"></path><path d="M9.6 5.9A10.5 10.5 0 0 1 12 5.6c6 0 9.5 6.4 9.5 6.4a17 17 0 0 1-3.2 3.7M6.7 6.8C4 8.5 2.5 12 2.5 12s3.5 6.4 9.5 6.4c1.2 0 2.3-.2 3.3-.6"></path></svg></button>
                </div>
            </div>
            <div class="login-options"><label class="remember-option"><input type="checkbox" name="remember"><span></span>Remember me</label><span class="forgot-link" aria-disabled="true">Forgot password?</span></div>
            <button class="btn login-submit" type="submit"><span>Sign In Securely</span><svg class="login-arrow" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 12h15"></path><path d="m13 6 6 6-6 6"></path></svg></button>
            <div class="login-meta"><span class="meta-item"><svg class="meta-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3 5 6v5c0 4.5 3 8 7 10 4-2 7-5.5 7-10V6z"></path><path d="m9 12 2 2 4-4"></path></svg>Authorized Personnel Only</span><span class="meta-divider"></span><span class="meta-item"><svg class="meta-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="5" y="10" width="14" height="10" rx="2"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3"></path></svg>Secure Access</span></div>
        </form>
    </section>

    <aside class="login-art" style="background-image:linear-gradient(90deg,rgba(255,255,255,.04),rgba(5,38,80,.18)),url('<?=e(asset_url('assets/images/mahayag.jpg'))?>')">
        <div class="art-overlay"></div>
        <div class="art-content">
            <div class="art-brand"><img src="<?=e(asset_url('assets/images/logo.png'))?>" alt=""><div><strong>MSWD</strong><strong>MAHAYAG</strong><small>Municipal Social Welfare &amp;<br>Development Office</small></div></div>
            <div class="art-kicker">Service with Compassion</div>
            <h2>for a Stronger Mahayag</h2>
        </div>
        <div class="art-stat-row"><div><svg class="feature-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="9" cy="8" r="3"></circle><circle cx="17" cy="9" r="2.5"></circle><path d="M3 19c.7-3 2.7-4.5 6-4.5s5.3 1.5 6 4.5M15 14.8c2.9-.1 4.8 1.3 5.5 4.2"></path></svg><small>Beneficiary<br>Management</small></div><div><svg class="feature-icon feature-icon-red" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="6" y="4" width="12" height="17" rx="2"></rect><path d="M9 4.5V3h6v1.5M9 10h6M9 14h4M9 18h3"></path></svg><small>Case<br>Monitoring</small></div><div><svg class="feature-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 20s-7-4.2-7-9.5A3.5 3.5 0 0 1 12 8a3.5 3.5 0 0 1 7 2.5C19 15.8 12 20 12 20Z"></path><path d="M8 12h2l1-2 2 4 1-2h2"></path></svg><small>Program &amp;<br>Assistance</small></div></div>
        <div class="art-footer"><span>Municipal Social Welfare &amp; Development Office</span></div>
    </aside>
</div>
