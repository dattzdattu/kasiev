<?php
$base = 'frontend/';
$title = 'Set Driver Password';
$public = true;
include 'frontend/includes/header.php';
?>
<div id="app">
    <header class="top site-top">
        <a href="index.php" aria-label="KasiEV">
            <img class="brand" src="frontend/assets/images/brand.webp" alt="Kasi EV, powered by ENERSCI Ltd">
        </a>
    </header>
    <main class="access-page">
        <div class="access-shell">
            <section class="access-story">
                <div class="eyebrow">KasiEV · Driver enrollment</div>
                <h2>Finish setting up your driver account.</h2>
                <p class="muted">Choose a password to activate your account.</p>
            </section>
            <section class="access-card">
                <h1>Set your password</h1>
                <p class="muted">Your enrollment code was included in the approval email.</p>
                <form id="driverEnrollmentForm" novalidate>
                    <input type="hidden" name="enrollment_code" id="enrollmentCode">
                    <div class="fields">
                        <label>Password
                            <span class="pw-wrap" style="position:relative;display:block;">
                                <input type="password" name="password" autocomplete="new-password" minlength="8" required style="padding-right:38px;">
                                <button type="button" class="pw-toggle" aria-label="Show password" style="position:absolute;right:8px;top:50%;transform:translateY(-50%);border:0;background:transparent;padding:4px;min-height:0;cursor:pointer;color:#53657a;display:inline-flex;align-items:center;">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </span>
                        </label>
                        <label>Confirm password
                            <span class="pw-wrap" style="position:relative;display:block;">
                                <input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required style="padding-right:38px;">
                                <button type="button" class="pw-toggle" aria-label="Show password" style="position:absolute;right:8px;top:50%;transform:translateY(-50%);border:0;background:transparent;padding:4px;min-height:0;cursor:pointer;color:#53657a;display:inline-flex;align-items:center;">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </span>
                        </label>
                    </div>
                    <div class="row">
                        <button class="primary" type="submit">Activate account</button>
                    </div>
                    <p id="enrollmentMessage" role="alert"></p>
                </form>
            </section>
        </div>
    </main>
</div>
<div id="toast" role="status"></div>
<?php include 'frontend/includes/footer.php'; ?>
<script>
(function () {
  const eyeSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
  const eyeOffSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';
  document.addEventListener('click', function (e) {
    const btn = e.target.closest('.pw-toggle');
    if (!btn) return;
    const inp = btn.closest('.pw-wrap').querySelector('input');
    const show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    btn.innerHTML = show ? eyeOffSvg : eyeSvg;
  });

  const form = document.getElementById('driverEnrollmentForm');
  const message = document.getElementById('enrollmentMessage');
  const code = new URLSearchParams(window.location.search).get('code') || '';
  document.getElementById('enrollmentCode').value = code;

  if (!code) {
    message.className = 'notice danger';
    message.textContent = 'The enrollment link is missing its code. Please use the complete link from your email.';
    form.querySelector('button[type="submit"]').disabled = true;
    return;
  }

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    message.className = '';
    message.textContent = '';
    const values = new FormData(form);

    try {
      const response = await fetch(KV.apiBase + '/driver-enrollments/claim', {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify({
          enrollment_code: values.get('enrollment_code'),
          password: values.get('password'),
          password_confirmation: values.get('password_confirmation')
        })
      });
      const result = await response.json();
      if (!response.ok) {
        const firstError = result.errors ? Object.values(result.errors).flat()[0] : null;
        throw new Error(firstError || result.message || 'Could not activate your account.');
      }

      message.className = 'notice';
      message.textContent = 'Your account is active. Redirecting to sign in...';
      form.reset();
      document.getElementById('enrollmentCode').value = '';
      setTimeout(function () { location.href = 'login.php'; }, 1200);
    } catch (error) {
      message.className = 'notice danger';
      message.textContent = error.message || 'Could not activate your account. Please try again.';
    }
  });
})();
</script>
</body>
</html>
