<?php
$base   = 'frontend/';
$title  = 'Agent registration';
$public = true;
include 'frontend/includes/header.php';
?>
<style>
  .apply-access-page {
    box-sizing: border-box;
    height: calc(100vh - 66px);
    min-height: 0;
    padding: 10px 2vw;
    align-content: start;
    overflow-y: auto;
  }
  .top.site-top.apply-site-top {
    box-sizing: border-box;
    height: 66px;
    min-height: 66px;
    padding: 4px 4vw;
  }
  .apply-site-top .brand {
    width: 150px;
  }
  .apply-site-top .tools select {
    box-sizing: border-box;
    min-height: 40px;
    height: 40px;
    padding: 6px 28px 6px 12px;
    line-height: 1.2;
    vertical-align: middle;
  }
  .apply-card {
    max-width: 1280px;
    width: 100%;
    margin: 0 auto;
    padding: 10px 18px;
    background: #fff;
    border: 1px solid #dce5ee;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(23, 41, 66, .05);
  }
  .apply-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding-bottom: 8px;
    margin-bottom: 8px;
    border-bottom: 1px solid #e6edf4;
  }
  .apply-head .eyebrow {
    color: #367b79;
    font-size: .68rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .08em;
  }
  .apply-head h1 {
    margin: 3px 0 2px;
    font-size: 1.18rem;
    line-height: 1.2;
    color: #172942;
  }
  .apply-head p.muted {
    font-size: .82rem;
    line-height: 1.45;
  }
  .apply-section-title {
    margin: 9px 0 5px;
    font-size: .76rem;
    font-weight: 700;
    color: #526178;
  }
  .apply-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 7px 10px;
  }
  .apply-grid label,
  .apply-grid .apply-field {
    display: block;
    font-size: .72rem;
    line-height: 1.35;
    font-weight: 600;
    color: #526178;
    margin: 0;
  }
  .apply-grid label input,
  .apply-grid label select:not(.select2-hidden-accessible),
  .apply-grid .apply-field select:not(.select2-hidden-accessible),
  .apply-grid label textarea,
  .apply-grid label .select2-container,
  .apply-grid .apply-field .select2-container {
    margin-top: 3px;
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
  .apply-card .credentials-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .apply-card .credentials-grid > .span-all {
    grid-column: auto;
  }
  .apply-card input:not([type="file"]),
  .apply-card select:not(.select2-hidden-accessible),
  .apply-card textarea,
  .apply-card .select2-container--default .select2-selection--single {
    min-height: 32px;
    border-radius: 6px;
    font-size: .76rem;
    color: #526178;
  }
  .apply-card input:not([type="file"]),
  .apply-card select:not(.select2-hidden-accessible),
  .apply-card textarea {
    padding: 6px 8px;
  }
  .apply-card .select2-container--default .select2-selection--single {
    height: 32px;
  }
  .apply-card .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 30px;
    padding-left: 8px;
    font-size: .76rem;
    color: #526178;
  }
  .apply-card .select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 30px;
  }
  .apply-card input[type="file"],
  .apply-card small.muted {
    font-size: .76rem;
  }
  .apply-card input[type="file"] {
    max-height: 34px;
    padding: 4px;
  }
  .apply-card textarea {
    min-height: 44px;
  }
  .req-star {
    color: #dc2626;
    font-weight: 700;
  }
  .apply-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    margin-top: 9px;
    padding-top: 8px;
    border-top: 1px solid #e6edf4;
  }
  .apply-card .primary,
  .apply-card .light-action,
  .apply-card .inline {
    min-height: 32px;
    padding: 6px 10px;
    border-radius: 7px;
    font-size: .74rem;
  }
  .apply-card .primary[aria-busy="true"] {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    opacity: .82;
    cursor: wait;
  }
  .apply-submit-spinner {
    width: 13px;
    height: 13px;
    border: 2px solid rgba(255, 255, 255, .5);
    border-top-color: #fff;
    border-radius: 50%;
    animation: apply-submit-spin .7s linear infinite;
  }
  @keyframes apply-submit-spin {
    to { transform: rotate(360deg); }
  }
  .apply-card .inline {
    padding-inline: 4px;
  }
  .apply-card #applyMessage {
    font-size: .8rem;
    line-height: 1.45;
  }
  .password-help {
    position: relative;
    display: inline-flex;
    width: 15px;
    height: 15px;
    align-items: center;
    justify-content: center;
    margin-left: 3px;
    border: 1px solid #9aa9bb;
    border-radius: 50%;
    color: #526178;
    font-size: .62rem;
    font-weight: 700;
    cursor: help;
    vertical-align: 1px;
  }
  .password-help-text {
    position: absolute;
    z-index: 20;
    left: 50%;
    bottom: calc(100% + 7px);
    width: 250px;
    padding: 8px 10px;
    border-radius: 6px;
    background: #253954;
    color: #fff;
    font-size: .7rem;
    font-weight: 500;
    line-height: 1.4;
    text-align: left;
    box-shadow: 0 5px 14px rgba(23, 41, 66, .2);
    opacity: 0;
    visibility: hidden;
    transform: translate(-50%, 3px);
    transition: opacity .15s ease, transform .15s ease, visibility .15s ease;
  }
  .password-help:hover .password-help-text,
  .password-help:focus .password-help-text,
  .password-help:focus-within .password-help-text {
    opacity: 1;
    visibility: visible;
    transform: translate(-50%, 0);
  }
  .apply-card .flatpickr-calendar {
    max-width: min(315px, calc(100vw - 24px));
    font-size: .76rem;
    box-shadow: 0 8px 24px rgba(23, 41, 66, .16);
  }
  .apply-card .is-invalid,
  .apply-card .select2-container.is-invalid .select2-selection {
    border-color: #dc2626 !important;
    box-shadow: 0 0 0 2px rgba(220, 38, 38, .12);
  }
  @media (max-width: 700px) {
    .apply-access-page {
      height: auto;
      min-height: 0;
      padding: 8px 12px 12px;
      align-content: start;
    }
    .apply-card {
      margin: 0 auto;
      padding: 12px;
      border-radius: 12px;
    }
    .apply-head {
      align-items: flex-start;
    }
    .apply-head h1 {
      font-size: 1.2rem;
    }
    .apply-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 7px;
    }
    .apply-card .credentials-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
  @media (max-width: 480px) {
    .apply-grid,
    .apply-card .credentials-grid {
      grid-template-columns: minmax(0, 1fr);
    }
    .apply-grid .span-all,
    .apply-card .credentials-grid > .span-all {
      grid-column: 1;
    }
  }
</style>
<div id="app">
  <header class="top site-top apply-site-top">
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

  <main class="access-page apply-access-page">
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

          <label>Address <span class="req-star">*</span>
            <input type="text" name="address" maxlength="1000" required placeholder="Street, building, city">
          </label>
        </div>

        <div class="apply-section-title">Account credentials &amp; supporting document</div>
        <div class="apply-grid credentials-grid">
          <label>Email <span class="req-star">*</span>
            <input type="email" name="email" maxlength="255" required placeholder="owner@agency.co.tz">
          </label>

          <label>Password <span class="req-star">*</span><span class="password-help" tabindex="0" aria-label="Password guidance">?<span class="password-help-text" role="tooltip">Use at least 12 characters. A mix of uppercase and lowercase letters, numbers, and symbols is recommended.</span></span>
            <input type="password" name="password" minlength="12" maxlength="255" required autocomplete="new-password" placeholder="Minimum 12 characters" title="Use at least 12 characters. A mix of uppercase and lowercase letters, numbers, and symbols is recommended.">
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
  const todayInTanzania = new Intl.DateTimeFormat('en-CA', { timeZone: 'Africa/Dar_es_Salaam' }).format(new Date());
  form.elements.permit_expiry.min = todayInTanzania;

  if ($.fn.select2) {
    $(form).find('select').select2({ width: '100%', minimumResultsForSearch: 0 });
  }
  if (typeof flatpickr === 'function') {
    $(form).find('input[type="date"]').each(function () {
      flatpickr(this, {
        altInput: true,
        altFormat: 'd-M-Y',
        dateFormat: 'Y-m-d',
        allowInput: true,
        disableMobile: true,
        static: false,
        position: 'auto'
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
    const permitExpiry = form.elements.permit_expiry.value;

    if (!name) errors.push({ field: form.elements.name, msg: 'Agency / Business name is required.' });
    if (!license) errors.push({ field: form.elements.license, msg: 'Licence / ID is required.' });
    if (!regionId) errors.push({ field: form.elements.region_id, msg: 'Region is required.' });
    if (!contact || contact.replace(/\D/g, '').length < 7) errors.push({ field: form.elements.contact, msg: 'Contact phone is required (min 7 digits).' });
    if (!address) errors.push({ field: form.elements.address, msg: 'Address is required.' });
    if (permitExpiry && permitExpiry < todayInTanzania) errors.push({ field: form.elements.permit_expiry, msg: 'Permit expiry must be today or a future date.' });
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

    const $btn = $('#submitApplyBtn');
    const originalButtonHtml = $btn.html();
    $btn.prop('disabled', true)
      .attr('aria-busy', 'true')
      .html('<span class="apply-submit-spinner" aria-hidden="true"></span><span>Submitting...</span>');
    let applicationSubmitted = false;
    $.ajax({
      url: apiBase + '/agent-applications',
      method: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      dataType: 'json',
      headers: { Accept: 'application/json' }
    }).done(function (res) {
      applicationSubmitted = true;
      form.reset();
      $('#businessTypeSelect, #regionSelect, #districtSelect').val('').trigger('change.select2');
      $(form).find('input[type="date"]').each(function () { if (this._flatpickr) this._flatpickr.clear(); });
      $msg.attr('class', 'notice').text(
        (res?.message || 'Agent application submitted.') + ' Once approved by ENERSCI, you can sign in using your email and password.'
      );
      setTimeout(function () {
        window.location.href = new URL('index.php', window.location.href).href;
      }, 1200);
      KV.notify('Application submitted for review.', 'success');
    }).fail(function (xhr) {
      $btn.html(originalButtonHtml).removeAttr('aria-busy');
      $msg.attr('class', 'notice danger').text(KV.errorMessage(xhr, 'Could not submit agent application.'));
    }).always(function () {
      if (!applicationSubmitted) $btn.prop('disabled', false);
    });
  });
});
</script>
</body>
</html>

