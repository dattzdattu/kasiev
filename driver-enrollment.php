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
                        <label>Password<input type="password" name="password" autocomplete="new-password" minlength="8" required></label>
                        <label>Confirm password<input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required></label>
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
