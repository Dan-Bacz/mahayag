<div class="login-shell">
    <section class="login-panel">
        <div class="brand brand-dark login-brand">
            <div class="brand-mark logo-mark"><img src="assets/images/logo.png" alt="MSWD Mahayag logo"></div>
            <div><strong>MSWD</strong><small>MAHAYAG</small></div>
        </div>

        <div class="login-copy">
            <div class="eyebrow">SECURE STAFF ACCESS</div>
            <h1>Welcome <em>back.</em></h1>
            <p>Sign in to manage beneficiary records, cases, and assistance with care.</p>
        </div>

        <form method="post" class="login-form">
            <?=csrf_field()?>
            <div class="login-field">
                <label for="username">Email address</label>
                <div class="login-input-wrap">
                    <span class="login-input-icon" aria-hidden="true">@</span>
                    <input id="username" class="form-control form-control-lg" name="username" type="email" autocomplete="username" placeholder="you@mswd.gov.ph" required>
                </div>
            </div>
            <div class="login-field">
                <label for="password">Password</label>
                <div class="login-input-wrap">
                    <span class="login-input-icon" aria-hidden="true">&#9679;</span>
                    <input id="password" class="form-control form-control-lg" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
                </div>
            </div>
            <button class="btn login-submit" type="submit"><span>Sign in securely</span><span class="login-arrow" aria-hidden="true">&#8594;</span></button>
            <div class="login-meta"><span class="secure-dot"></span><span>Protected staff portal</span><span class="meta-divider"></span><span>Authorized personnel only</span></div>
        </form>
    </section>

    <aside class="login-art">
        <div class="art-glow art-glow-one"></div>
        <div class="art-glow art-glow-two"></div>
        <div class="art-grid"></div>
        <div class="art-content">
            <div class="art-kicker"><span class="kicker-line"></span>MSWD MAHAYAG</div>
            <h2>Care begins with <span>being seen.</span></h2>
            <p>A calmer, more connected workspace for the people serving Mahayag families every day.</p>
            <div class="art-stat-row"><div><strong>01</strong><small>People first</small></div><div><strong>24/7</strong><small>Records ready</small></div><div><strong>100%</strong><small>Accountable</small></div></div>
        </div>
        <div class="art-footer"><span class="footer-mark">M</span><span>Municipal Social Welfare &amp; Development Office</span></div>
    </aside>
</div>
