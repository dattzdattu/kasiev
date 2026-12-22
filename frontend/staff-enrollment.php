<?php
$base = '';
$title = 'Set up your staff account';
$public = true;
include 'includes/header.php';
?>
<main class="access-page">
  <div class="access-shell">
    <section class="access-card">
      <h1>Set your password</h1>
      <p id="invitationDetails" class="muted">Checking your invitation...</p>
      <form id="staffEnrollmentForm" novalidate hidden>
        <input type="hidden" name="enrollment_code" id="enrollmentCode">
        <div class="fields">
          <label>Password (minimum 12 characters)
            <input type="password" name="password" minlength="12" autocomplete="new-password" required>
          </label>
          <label>Confirm password
            <input type="password" name="password_confirmation" minlength="12" autocomplete="new-password" required>
          </label>
        </div>
        <div class="row"><button class="primary" type="submit">Create account</button></div>
      </form>
      <p id="enrollmentMessage" role="alert"></p>
    </section>
  </div>
</main>
<div id="toast" role="status"></div>
<?php include 'includes/footer.php'; ?>
<script>
(function () {
  const form = document.getElementById('staffEnrollmentForm');
  const details = document.getElementById('invitationDetails');
  const message = document.getElementById('enrollmentMessage');
  const code = new URLSearchParams(window.location.search).get('code') || '';
  const apiBase = window.KV_CONFIG && window.KV_CONFIG.apiBase;
  document.getElementById('enrollmentCode').value = code;

  function showMessage(text, isError) {
    message.className = isError ? 'notice danger' : 'notice success';
    message.textContent = text;
  }

  if (!code || !apiBase) {
    details.textContent = 'This invitation link is incomplete or unavailable.';
    showMessage('Open the complete invitation link from your email.', true);
    return;
  }

  fetch(apiBase + '/staff-enrollments/' + encodeURIComponent(code), { headers: { Accept: 'application/json' } })
    .then(function (response) {
      return response.json().then(function (body) {
        if (!response.ok) throw new Error(body.message || 'This invitation is invalid or expired.');
        return body;
      });
    })
    .then(function (body) {
      const invitation = body.data || {};
      details.textContent = 'Welcome, ' + (invitation.name || 'staff member') + '. Set a password to activate your ' + (invitation.role || 'staff') + ' account.';
      form.hidden = false;
    })
    .catch(function (error) {
      details.textContent = 'Invitation unavailable.';
      showMessage(error.message, true);
    });

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    const password = form.elements.password.value;
    const confirmation = form.elements.password_confirmation.value;
    if (password.length < 12) {
      showMessage('Password must be at least 12 characters.', true);
      form.elements.password.focus();
      return;
    }
    if (password !== confirmation) {
      showMessage('Passwords do not match.', true);
      form.elements.password_confirmation.focus();
      return;
    }

    const submit = form.querySelector('[type="submit"]');
    submit.disabled = true;
    fetch(apiBase + '/staff-enrollments/claim', {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify({ enrollment_code: code, password: password, password_confirmation: confirmation })
    })
      .then(function (response) {
        return response.json().then(function (body) {
          if (!response.ok) throw new Error(body.message || 'Could not finish setting up your account.');
          return body;
        });
      })
      .then(function (body) {
        form.hidden = true;
        details.textContent = 'Your account is ready.';
        showMessage(body.message || 'Password saved. You can now sign in.', false);
        window.setTimeout(function () { window.location.href = '../login.php'; }, 1800);
      })
      .catch(function (error) {
        showMessage(error.message, true);
        submit.disabled = false;
      });
  });
})();
</script>
</body>
</html>
