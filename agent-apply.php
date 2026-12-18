<?php
$base   = 'frontend/';
$title  = 'Agent registration';
$public = true;
include 'frontend/includes/header.php';
?>
<style>
  .apply-card {
    max-width: 880px;
    width: 100%;
    margin: 22px auto;
    padding: 26px 30px;
    background: #fff;
    border: 1px solid #dce5ee;
    border-radius: 14px;
    box-shadow: 0 2px 8px rgba(23, 41, 66, .05);
  }
  .apply-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding-bottom: 16px;
    margin-bottom: 18px;
    border-bottom: 1px solid #e6edf4;
  }
  .apply-head .eyebrow {
    color: #367b79;
    font-size: .75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .08em;
  }
  .apply-head h1 {
    margin: 4px 0 2px;
    font-size: 1.55rem;
    color: #172942;
  }
  .apply-section-title {
    margin: 18px 0 10px;
    font-size: .92rem;
    font-weight: 700;
    color: #172942;
  }
  .apply-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 14px;
  }
  .apply-grid label,
  .apply-grid .apply-field {
    display: block;
    font-size: .84rem;
    font-weight: 600;
    color: #24364d;
    margin: 0;
  }
  .apply-grid label input,
  .apply-grid label select:not(.select2-hidden-accessible),
  .apply-grid .apply-field select:not(.select2-hidden-accessible),
  .apply-grid label textarea,
  .apply-grid label .select2-container,
  .apply-grid .apply-field .select2-container {
    margin-top: 5px;
    width: 100%;
  }
  .apply-grid label select.select2-hidden-accessible,
  .apply-grid .apply-field select.select2-hidden-accessible {
    position: absolute !important;
    width: 1px !important;
    height: 1px !important;
    margin: 0 !important;
    padding: 0 !important;
    overflow: hidden !important;
    clip: rect(0, 0, 0, 0) !important;
    pointer-events: none !important;
  }
  .apply-grid .span-all {
    grid-column: 1 / -1;
  }
  .req-star {
    color: #dc2626;
    font-weight: 700;
  }
  .apply-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px solid #e6edf4;
  }
  .apply-card .is-invalid,
  .apply-card .select2-container.is-invalid .select2-selection {
    border-color: #dc2626 !important;
    box-shadow: 0 0 0 2px rgba(220, 38, 38, .12);
  }
</style>
<div id="app">
  <header class="top site-top">
    <a href="index.php" aria-label="KasiEV">
      <img class="brand" src="frontend/assets/images/brand.webp" alt="Kasi EV, powered by ENERSCI Ltd">
    </a>
    <div class="tools">
      <select id="language" aria-label="Language">
        <option value="0" selected="">🇹🇿 &nbsp; Kiswahili</option>
        <option value="1">🇬🇧 &nbsp; English</option>
        <option value="2">🇫🇷 &nbsp; Français</option>
      </select>
    </div>
  </header>

  <main class="access-page">
    <section class="apply-card">
      <div class="apply-head">
        <div>
          <div class="eyebrow">KasiEV · Agency onboarding</div>
          <h1>Apply as an Agent</h1>
          <p class="muted" style="margin:0;">Submit your business details to partner with ENERSCI as an approved Agent.</p>
        </div>
        <a class="light-action" href="login.php" style="text-decoration:none;">← Back to sign in</a>
      </div>

      <form id="agentApplyForm" novalidate enctype="multipart/form-data">
        <div class="apply-section-title" style="margin-top:0;">Business &amp; registration details</div>
        <div class="apply-grid">
          <label>Agency / Business name <span class="req-star">*</span>
            <input type="text" name="name" maxlength="150" required placeholder="e.g. Kijani Mobility Ltd">
          </label>

          <div class="apply-field">
            <label for="businessTypeSelect">Business structure</label>
            <select name="business_type" id="businessTypeSelect">
              <option value="">Select business structure</option>
              <option value="Sole proprietor">Sole proprietor</option>
              <option value="Partnership">Partnership</option>
              <option value="Company">Company</option>
              <option value="Other">Other</option>
            </select>
          </div>

          <label>Registration authority
            <input type="text" name="registration_authority" maxlength="120" placeholder="e.g. BRELA">
          </label>

          <label>Business registration
            <input type="text" name="business_id" maxlength="150" placeholder="e.g. TZ-BIZ-0042">
          </label>

          <label>Tax ID (TIN)
            <input type="text" name="tax_id" maxlength="150" placeholder="e.g. TZ-TAX-8871">
          </label>

          <label>Licence / ID <span class="req-star">*</span>
            <input type="text" name="license" maxlength="150" required placeholder="e.g. LIC-2026-014">
          </label>

          <label>Business permit reference
            <input type="text" name="permit_reference" maxlength="120" placeholder="e.g. PERMIT-123">
          </label>

          <label>Permit expiry
            <input type="date" name="permit_expiry" placeholder="DD-MMM-YYYY">
          </label>
        </div>

        <div class="apply-section-title">Location &amp; contact details</div>
        <div class="apply-grid">
          <div class="apply-field">
            <label for="regionSelect">Region <span class="req-star">*</span></label>
            <select name="region_id" id="regionSelect" required>
              <option value="">Select region</option>
            </select>
          </div>

          <div class="apply-field">
            <label for="districtSelect">District</label>
            <select name="district" id="districtSelect">
              <option value="">Select district</option>
            </select>
          </div>

          <label>Ward
            <input type="text" name="ward" maxlength="120" placeholder="e.g. Upanga">
          </label>

          <label>Contact person
            <input type="text" name="contact_name" maxlength="180" placeholder="e.g. Amina Juma">
          </label>

          <label>Contact phone <span class="req-star">*</span>
            <input type="tel" name="contact" maxlength="30" required placeholder="+255712345678">
          </label>

          <label class="span-all">Address <span class="req-star">*</span>
            <input type="text" name="address" maxlength="1000" required placeholder="Street, building, city">
          </label>
        </div>

        <div class="apply-section-title">Account credentials &amp; supporting document</div>
        <div class="apply-grid">
          <label>Email <span class="req-star">*</span>
            <input type="email" name="email" maxlength="255" required placeholder="owner@agency.co.tz">
          </label>

          <label>Password <span class="req-star">*</span>
            <input type="password" name="password" minlength="12" maxlength="255" required autocomplete="new-password" placeholder="Minimum 12 characters">
          </label>

          <label>Confirm password <span class="req-star">*</span>
            <input type="password" name="password_confirmation" minlength="12" maxlength="255" required autocomplete="new-password" placeholder="Repeat password">
          </label>

          <label class="span-all">Notes
            <textarea name="notes" rows="2" maxlength="700"></textarea>
          </label>

          <label class="span-all">Business licence / registration document
            <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf">
            <small class="muted">JPEG, PNG, WebP or PDF up to 2 MB</small>
          </label>
        </div>

        <div class="apply-actions">
          <button type="submit" class="primary" id="submitApplyBtn">Submit application</button>
          <a class="inline" href="login.php">Already have an account? Sign in</a>
        </div>

        <p id="applyMessage" role="alert" style="margin-top:12px;"></p>
      </form>
    </section>
  </main>
</div>
<div id="toast" role="status"></div>
<?php include 'frontend/includes/footer.php'; ?>
<script>
$(function () {
  const form = document.getElementById('agentApplyForm');
  const apiBase = KV.apiBase;
  const $msg = $('#applyMessage');

  if ($.fn.select2) {
    $(form).find('select').select2({ width: '100%', minimumResultsForSearch: 0 });
  }
  if (typeof flatpickr === 'function') {
    $(form).find('input[type="date"]').each(function () {
      flatpickr(this, {
        altInput: true,
        altFormat: 'd-M-Y',
        dateFormat: 'Y-m-d',
        allowInput: true
      });
    });
  }

  function markInvalid(field) {
    if (!field) return;
    $(field).addClass('is-invalid');
    const $s2 = $(field).next('.select2-container');
    if ($s2.length) $s2.addClass('is-invalid');
  }

  function clearInvalid() {
    $msg.attr('class', '').text('');
    $(form).find('.is-invalid').removeClass('is-invalid');
  }

  $.ajax({
    url: apiBase + '/regions',
    method: 'GET',
    dataType: 'json',
    headers: { Accept: 'application/json' }
  }).done(function (res) {
    KV.fillSelect('#regionSelect', res?.data || [], {
      placeholder: 'Select region',
      value: function (r) { return r.id; },
      label: function (r) { return r.name; }
    });
  });

  $.ajax({
    url: apiBase + '/districts',
    method: 'GET',
    dataType: 'json',
    headers: { Accept: 'application/json' }
  }).done(function (res) {
    KV.fillSelect('#districtSelect', res?.data || [], {
      placeholder: 'Select district',
      value: function (d) { return d.name; },
      label: function (d) { return d.name; }
    });
  });

  $(form).on('input change', 'input, select, textarea', function () {
    $(this).removeClass('is-invalid');
    $(this).next('.select2-container').removeClass('is-invalid');
  });

  $(form).on('submit', function (e) {
    e.preventDefault();
    clearInvalid();

    const errors = [];
    const name = form.elements.name.value.trim();
    const license = form.elements.license.value.trim();
    const regionId = form.elements.region_id.value;
    const contact = form.elements.contact.value.trim();
    const address = form.elements.address.value.trim();
    const email = form.elements.email.value.trim().toLowerCase();
    const password = form.elements.password.value;
    const confirm = form.elements.password_confirmation.value;
    const file = form.elements.attachment.files[0];

    if (!name) errors.push({ field: form.elements.name, msg: 'Agency / Business name is required.' });
    if (!license) errors.push({ field: form.elements.license, msg: 'Licence / ID is required.' });
    if (!regionId) errors.push({ field: form.elements.region_id, msg: 'Region is required.' });
    if (!contact || contact.replace(/\D/g, '').length < 7) errors.push({ field: form.elements.contact, msg: 'Contact phone is required (min 7 digits).' });
    if (!address) errors.push({ field: form.elements.address, msg: 'Address is required.' });
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errors.push({ field: form.elements.email, msg: 'Enter a valid email address.' });
    if (password.length < 12) errors.push({ field: form.elements.password, msg: 'Password must be at least 12 characters.' });
    if (password !== confirm) errors.push({ field: form.elements.password_confirmation, msg: 'Password confirmation does not match.' });
    if (file) {
      const okTypes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
      if (!okTypes.includes(file.type) || file.size > 2 * 1024 * 1024) {
        errors.push({ field: form.elements.attachment, msg: 'Attachment must be JPG, PNG, WebP or PDF up to 2 MB.' });
      }
    }

    if (errors.length) {
      errors.forEach(function (err) { markInvalid(err.field); });
      $msg.attr('class', 'notice danger').text(errors.length > 1 ? errors[0].msg + ' (' + errors.length + ' fields need attention.)' : errors[0].msg);
      errors[0].field.focus();
      return;
    }

    const fd = new FormData();
    fd.append('name', name);
    fd.append('region_id', regionId);
    fd.append('contact', contact);
    fd.append('email', email);
    fd.append('password', password);
    fd.append('password_confirmation', confirm);
    fd.append('address', address);
    fd.append('license', license);
    if (form.elements.business_type.value) fd.append('business_type', form.elements.business_type.value);
    if (form.elements.registration_authority.value.trim()) fd.append('registration_authority', form.elements.registration_authority.value.trim());
    if (form.elements.business_id.value.trim()) fd.append('business_id', form.elements.business_id.value.trim());
    if (form.elements.tax_id.value.trim()) fd.append('tax_id', form.elements.tax_id.value.trim());
    if (form.elements.permit_reference.value.trim()) fd.append('permit_reference', form.elements.permit_reference.value.trim());
    if (form.elements.permit_expiry.value) fd.append('permit_expiry', form.elements.permit_expiry.value);
    if (form.elements.district.value.trim()) fd.append('district', form.elements.district.value.trim());
    if (form.elements.ward.value.trim()) fd.append('ward', form.elements.ward.value.trim());
    if (form.elements.contact_name.value.trim()) fd.append('contact_name', form.elements.contact_name.value.trim());
    if (form.elements.notes.value.trim()) fd.append('notes', form.elements.notes.value.trim());
    if (file) fd.append('attachment', file);

    const $btn = $('#submitApplyBtn').prop('disabled', true);
    $.ajax({
      url: apiBase + '/agent-applications',
      method: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      dataType: 'json',
      headers: { Accept: 'application/json' }
    }).done(function (res) {
      form.reset();
      $('#businessTypeSelect, #regionSelect, #districtSelect').val('').trigger('change.select2');
      $(form).find('input[type="date"]').each(function () { if (this._flatpickr) this._flatpickr.clear(); });
      $msg.attr('class', 'notice').text(
        (res?.message || 'Agent application submitted.') + ' Once approved by ENERSCI, you can sign in using your email and password.'
      );
      KV.notify('Application submitted for review.', 'success');
    }).fail(function (xhr) {
      $msg.attr('class', 'notice danger').text(KV.errorMessage(xhr, 'Could not submit agent application.'));
    }).always(function () {
      $btn.prop('disabled', false);
    });
  });
});
</script>
</body>
</html>

