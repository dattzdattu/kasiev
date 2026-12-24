<?php
$base = '../../';
$userId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit = $userId > 0;
$title = ($isEdit ? 'Edit record' : 'New record') . ' · Users';
$activePage = 'users';
$crumb = 'Administration';
$isEditor = true;
$actionsHtml = '';

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="users" data-id="<?= (int) $userId ?>" data-step="0" novalidate>
    <div class="editor-guidance">
      <span>Create user membership, assign a role, and enforce unique normalised email.</span>
    </div>

    <div class="wizard-header" aria-label="Form steps">
      <span class="selected" aria-current="step"><b>1</b>Core details</span>
      <span><b>2</b>Evidence and review</span>
    </div>

    <!-- Step 1: Core details -->
    <section class="wizard-page" data-page="0">
      <h2 tabindex="-1">Core details</h2>
      <div class="fields">
        <label>Employee ID
          <input type="text" name="employeeId" maxlength="150">
        </label>
        <label>Name *
          <input type="text" name="name" maxlength="180" required>
        </label>
        <label>Last name
          <input type="text" name="lastName" maxlength="150">
        </label>
        <label>Email *
          <input type="email" name="email" maxlength="255" required>
        </label>
        <label>Role *
          <select name="role" id="roleSelect" required><option value="">Select role</option></select>
        </label>
        <label>Region *
          <select name="region" id="regionSelect" required><option value="">Select region</option></select>
        </label>
        <label>Contact
          <input type="tel" name="contact" maxlength="30" placeholder="+255712345678">
        </label>
        <label id="organizationField">Organisation *
          <select name="organization" id="organizationSelect"><option value="">Select organisation</option></select>
        </label>
        <label>Department<input type="text" name="department" maxlength="150"></label>
        <label>Job title<input type="text" name="jobTitle" maxlength="150"></label>
        <label>Branch<input type="text" name="branch" maxlength="150"></label>
        <label>Manager<input type="text" name="manager" maxlength="150"></label>
        <label>Time zone
          <input type="text" name="timezone" maxlength="150" value="Africa/Dar_es_Salaam">
        </label>
        <fieldset class="preferred-languages-field">
          <legend>Preferred languages <span class="req-star required-asterisk" aria-hidden="true">*</span></legend>
          <span class="language-field-hint">Select all that apply</span>
          <div class="preferred-language-options">
            <label><input type="checkbox" class="preferred-language-choice" value="Kiswahili" checked> Kiswahili</label>
            <label><input type="checkbox" class="preferred-language-choice" value="English"> English</label>
            <label><input type="checkbox" class="preferred-language-choice" value="French"> Français</label>
          </div>
          <select name="preferredLanguage" class="no-select2" multiple required hidden>
            <option value="Kiswahili" selected>Kiswahili</option>
            <option value="English">English</option>
            <option value="French">Français</option>
          </select>
        </fieldset>
        <label>Account locked
          <select name="locked"><option value="No" selected>No</option><option value="Yes">Yes</option></select>
        </label>
        <?php if (!$isEdit): ?>
          <label id="passwordField" hidden>Password * (min 12 chars)
            <input type="password" name="password" minlength="12" required autocomplete="new-password">
          </label>
          <label id="passwordConfirmField" hidden>Confirm password *
            <input type="password" name="password_confirmation" minlength="12" required autocomplete="new-password">
          </label>
        <?php endif; ?>
      </div>
    </section>

    <!-- Step 2: Evidence and review -->
    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span">Notes / Reason
          <textarea name="notes" rows="3" maxlength="700"></textarea>
        </label>
        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">

      <div class="row">
        <button type="button" id="wizardPrev" data-back-url="<?= $isEdit ? 'view.php?id=' . (int) $userId : 'list.php' ?>">Cancel</button>
        <button type="button" class="primary" id="wizardNext">Continue</button>
        <button type="submit" class="primary wizard-save" id="wizardSave" hidden>Save record</button>
      </div>
    </div>

    <p id="formMessage" role="alert"></p>
  </form>
</section>

<?php include '../../includes/workspace-end.php'; ?>
<script>
  $(function () {
    const form = document.getElementById('editor');
    const editId = Number(form.dataset.id || 0);
    const isEdit = editId > 0;
    const apiBase = KV.apiBase;
    const authHeaders = { Accept: 'application/json', Authorization: 'Bearer ' + KV.getToken() };
    const esc = KV.escapeHtml;
    const $msg = $('#formMessage');
    let step = 0;
    let canPickAgency = false;
    let original = null;

    function markInvalid(field) {
      if (!field) return;
      const $f = $(field);
      $f.addClass('is-invalid');
      const $s2 = $f.next('.select2-container');
      if ($s2.length) $s2.addClass('is-invalid');
    }

    function clearFieldInvalid(field) {
      if (!field) return;
      const $f = $(field);
      $f.removeClass('is-invalid');
      const $s2 = $f.next('.select2-container');
      if ($s2.length) $s2.removeClass('is-invalid');
    }

    function showError(text, field) {
      $msg.attr('class', 'notice danger').text(text);
      if (field) {
        if ($(field).hasClass('select2-hidden-accessible')) {
          $(field).next('.select2-container').find('.select2-selection').trigger('focus');
        } else {
          field.focus();
        }
      }
    }

    function clearError() {
      $msg.attr('class', '').text('');
      $(form).find('.is-invalid').removeClass('is-invalid');
    }

    function setDateVal(el, iso) {
      if (!el) return;
      if (el._flatpickr) el._flatpickr.setDate(iso || '', false);
      else el.value = iso || '';
    }

    const agencyRoleSlugs = ['agent-admin-owner', 'agent-manager', 'collection-agent', 'driver'];

    function roleNeedsAgency() {
      return canPickAgency && agencyRoleSlugs.includes(form.elements.role.value);
    }

    function syncOrganizationField() {
      const needsAgency = roleNeedsAgency();
      const show = canPickAgency && needsAgency;
      const disabled = !show || isEdit;
      $('#organizationField').prop('hidden', !show);
      $('#organizationSelect').prop('disabled', disabled).trigger('change.select2');
    }

    // Load roles, regions and agencies
    function loadOptions() {
      return $.ajax({
        url: apiBase + '/workspace/users/options',
        method: 'GET',
        dataType: 'json',
        headers: authHeaders
      }).done(function (res) {
        const d = (res && res.data) || {};
        canPickAgency = d.superadmin === true;
        $('#passwordField, #passwordConfirmField').prop('hidden', isEdit || !canPickAgency);

        KV.fillSelect('#roleSelect', d.roles || [], {
          placeholder: 'Select role',
          value: function (r) { return r.slug; },
          label: function (r) { return r.name; }
        });
        KV.fillSelect('#regionSelect', d.regions || [], {
          placeholder: 'Select region',
          value: function (r) { return r.name; },
          label: function (r) { return r.name; }
        });
        KV.fillSelect('#organizationSelect', d.agencies || [], {
          placeholder: 'Select organisation',
          value: function (a) { return a.name; },
          label: function (a) { return a.name; }
        });
        syncOrganizationField();
      }).fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Could not load role, region and organisation lists.'));
      });
    }

    // Fill form in edit mode
    function populateForm(u) {
      original = u;
      form.elements.name.value = u.name || '';
      form.elements.email.value = u.email || '';
      form.elements.contact.value = u.contact || '';
      form.elements.lastName.value = u.lastName || '';
      form.elements.employeeId.value = u.employeeId || '';
      form.elements.department.value = u.department || '';
      form.elements.jobTitle.value = u.jobTitle || '';
      form.elements.branch.value = u.branch || '';
      form.elements.manager.value = u.manager || '';
      form.elements.timezone.value = u.timezone || 'Africa/Dar_es_Salaam';
      form.elements.notes.value = u.notes || '';
      const savedLanguages = Array.isArray(u.preferredLanguages) ? u.preferredLanguages : [u.preferredLanguage || 'Kiswahili'];
      setPreferredLanguages(savedLanguages);
      $(form.elements.locked).val(u.locked || 'No').trigger('change.select2');

      // Keep saved value if not in the options list
      ensureOption(form.elements.role, u.role, u.role);
      ensureOption(form.elements.region, u.region, u.region);
      $(form.elements.role).val(u.role || '').trigger('change.select2');
      $(form.elements.region).val(u.region || '').trigger('change.select2');
      if (canPickAgency) {
        ensureOption(form.elements.organization, u.agency || u.organization, u.agency || u.organization);
        $(form.elements.organization).val(u.agency || u.organization || '').trigger('change.select2');
      }
      syncOrganizationField();
    }

    function ensureOption(selectEl, value, label) {
      if (!value) return;
      const exists = $(selectEl).find('option').filter(function () { return this.value === String(value); }).length;
      if (!exists) $(selectEl).append('<option value="' + esc(value) + '">' + esc(KV.cleanLabel(label)) + '</option>');
    }

    function setPreferredLanguages(languages) {
      const selected = Array.isArray(languages) ? languages : [];
      $(form.elements.preferredLanguage).val(selected).trigger('change');
      $('.preferred-language-choice').each(function () {
        this.checked = selected.includes(this.value);
      });
    }

    $('.preferred-language-choice').on('change', function () {
      const selected = $('.preferred-language-choice:checked').map(function () { return this.value; }).get();
      $(form.elements.preferredLanguage).val(selected).trigger('change');
      $('.preferred-languages-field').toggleClass('is-invalid', selected.length === 0);
    });

    loadOptions().always(function () {
      if (!isEdit) return;
      $.ajax({
        url: apiBase + '/workspace/users/' + editId,
        method: 'GET',
        dataType: 'json',
        headers: authHeaders
      }).done(function (res) {
        if (res && res.data) populateForm(res.data);
      }).fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Failed to load user details.'));
      });
    });

    $('#roleSelect').on('change', syncOrganizationField);

    function validateStep(currentStep) {
      clearError();
      const errors = [];

      if (currentStep === 0) {
        const name = form.elements.name.value.trim();
        const email = form.elements.email.value.trim().toLowerCase();
        const contact = form.elements.contact.value.trim();

        if (!name || name.length > 180) {
          errors.push({ field: form.elements.name, msg: 'Name is required (max 180 characters).' });
        }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) || email.length > 255) {
          errors.push({ field: form.elements.email, msg: 'Enter a valid email address.' });
        }
        if (!form.elements.role.value) {
          errors.push({ field: form.elements.role, msg: 'Role is required.' });
        }
        if (!form.elements.region.value) {
          errors.push({ field: form.elements.region, msg: 'Region is required.' });
        }
        if (!form.elements.preferredLanguage.selectedOptions.length) {
          errors.push({ field: $('.preferred-language-choice').first()[0], msg: 'Select at least one preferred language.' });
        }
        if (!isEdit && roleNeedsAgency() && !form.elements.organization.value) {
          errors.push({ field: form.elements.organization, msg: 'Organisation is required for this role.' });
        }
        if (contact && (contact.length > 30 || contact.replace(/\D/g, '').length < 7)) {
          errors.push({ field: form.elements.contact, msg: 'Contact phone must have 7–30 characters and at least 7 digits.' });
        }
        if (!isEdit && canPickAgency) {
          const pw = form.elements.password.value;
          const pwc = form.elements.password_confirmation.value;
          if (pw.length < 12) {
            errors.push({ field: form.elements.password, msg: 'Password must be at least 12 characters.' });
          }
          if (pw !== pwc) {
            errors.push({ field: form.elements.password_confirmation, msg: 'Passwords do not match.' });
          }
        }
      }

      if (currentStep === 1 && form.elements.notes.value.length > 700) {
        errors.push({ field: form.elements.notes, msg: 'Notes must be 700 characters or fewer.' });
      }

      if (errors.length) {
        errors.forEach(function (err) { markInvalid(err.field); });
        const summary = errors.length > 1
          ? errors[0].msg + ' (' + errors.length + ' fields need attention.)'
          : errors[0].msg;
        showError(summary, errors[0].field);
        return false;
      }
      return true;
    }

    function selectedText(el) {
      return el.value ? KV.cleanLabel(el.selectedOptions[0]?.text || '') || '—' : '—';
    }

    function renderReview() {
      const items = [
        ['Name', form.elements.name.value.trim() || '—'],
        ['Email', form.elements.email.value.trim().toLowerCase() || '—'],
        ['Role', selectedText(form.elements.role)],
        ['Region', selectedText(form.elements.region)]
      ];
      if (canPickAgency && form.elements.role.value !== 'superadmin') {
        items.push(['Organisation', selectedText(form.elements.organization)]);
      }
      items.push(['Employee ID', form.elements.employeeId.value.trim() || '—']);
      items.push(['Last name', form.elements.lastName.value.trim() || '—']);
      items.push(['Time zone', form.elements.timezone.value.trim() || 'Africa/Dar_es_Salaam']);
      items.push(['Preferred languages', Array.from(form.elements.preferredLanguage.selectedOptions).map(function (option) { return option.text; }).join(', ') || '—']);
      $('#wizardReview').html(items.map(function (pair) {
        return '<div><small>' + esc(pair[0]) + '</small><b>' + esc(pair[1]) + '</b></div>';
      }).join(''));
    }

    function setStep(nextStep) {
      step = nextStep;
      form.dataset.step = String(step);
      $('.wizard-page').attr('hidden', true).eq(step).removeAttr('hidden');
      $('.wizard-header span').removeClass('selected').removeAttr('aria-current')
        .eq(step).addClass('selected').attr('aria-current', 'step');
      $('#wizardPrev').prop('hidden', false);
      $('#wizardNext').prop('hidden', step === 1);
      $('#wizardSave').prop('hidden', step !== 1);
      if (step === 1) renderReview();
    }

    $('#wizardNext').on('click', function () { if (validateStep(step)) setStep(step + 1); });
    $('#wizardPrev').on('click', function () { if (step === 0) { window.location.href = this.dataset.backUrl; return; } clearError(); setStep(step - 1); });
    $(form).on('input change', 'input, select, textarea', function () {
      clearFieldInvalid(this);
      if (!$(form).find('.is-invalid').length) $msg.attr('class', '').text('');
    });

    // Build API payload
    function buildPayload() {
      const f = form.elements;
      const payload = {
        name: f.name.value.trim(),
        email: f.email.value.trim().toLowerCase(),
        contact: f.contact.value.trim() || null,
        lastName: f.lastName.value.trim() || null,
        employeeId: f.employeeId.value.trim() || null,
        department: f.department.value.trim() || null,
        jobTitle: f.jobTitle.value.trim() || null,
        branch: f.branch.value.trim() || null,
        manager: f.manager.value.trim() || null,
        timezone: f.timezone.value.trim() || null,
        preferredLanguages: Array.from(f.preferredLanguage.selectedOptions).map(function (option) { return option.value; }),
        locked: f.locked.value,
        notes: f.notes.value.trim() || null
      };

      if (!isEdit) {
        payload.role = f.role.value;
        payload.region = f.region.value;
        if (canPickAgency && f.role.value !== 'superadmin') payload.organization = f.organization.value;
        if (canPickAgency) {
          payload.password = f.password.value;
          payload.password_confirmation = f.password_confirmation.value;
        }
      } else {
        // Send role and region only when changed
        if (!original || f.role.value !== (original.role || '')) payload.role = f.role.value;
        if (!original || f.region.value !== (original.region || '')) payload.region = f.region.value;
      }
      return payload;
    }

    $(form).on('submit', function (e) {
      e.preventDefault();
      if (!validateStep(0) || !validateStep(1)) return;

      const $btn = $('#wizardSave').prop('disabled', true);

      const inviteStaff = !isEdit && !canPickAgency;
      $.ajax({
        url: apiBase + (inviteStaff ? '/workspace/users/invitations' : '/workspace/users' + (isEdit ? '/' + editId : '')),
        method: isEdit ? 'PATCH' : 'POST',
        contentType: 'application/json',
        dataType: 'json',
        headers: authHeaders,
        data: JSON.stringify(buildPayload())
      })
        .done(function (res) {
          KV.notify(res?.message || (isEdit ? 'User account updated.' : (inviteStaff ? 'Invitation sent.' : 'User account created.')), 'success');
          const newId = (res && res.data && res.data.membership_id) || editId;
          setTimeout(function () { location.href = newId && !inviteStaff ? 'view.php?id=' + newId : 'list.php'; }, 900);
        })
        .fail(function (xhr) {
          const errs = xhr.responseJSON && xhr.responseJSON.errors;
          let firstField = null;
          if (errs) {
            Object.keys(errs).forEach(function (key) {
              const el = form.elements[key];
              if (el) { markInvalid(el); if (!firstField) firstField = el; }
            });

            if (firstField) setStep($(firstField).closest('.wizard-page').data('page') || 0);
          }
          showError(KV.errorMessage(xhr, isEdit ? 'Could not update user.' : 'Could not create user.'), firstField);
        })
        .always(function () { $btn.prop('disabled', false); });
    });

    setStep(0);
  });
</script>
</body>

</html>
