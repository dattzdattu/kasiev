<?php
$base = '../../';
$ticketId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit = $ticketId > 0;
$title = ($isEdit ? 'Edit record' : 'New record') . ' · Support tickets';
$activePage = 'support';
$crumb = 'Administration';
$isEditor = true;
$actionsHtml = '';

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="support" data-id="<?= (int) $ticketId ?>" data-step="0" novalidate
    enctype="multipart/form-data">
    <div class="editor-guidance">
      <span>Open, assign, respond, and resolve support tickets and driver incident reports.</span>
    </div>

    <div class="wizard-header" aria-label="Form steps">
      <span class="selected" aria-current="step"><b>1</b>Core details</span>
      <span><b>2</b>Evidence and review</span>
    </div>

    <!-- Step 1: Core details -->
    <section class="wizard-page" data-page="0">
      <h2 tabindex="-1">Core details</h2>
      <div class="fields">
        <label id="agencyField" hidden>Agency *
          <select name="agency_id" id="agencySelect">
            <option value="">Select agency</option>
          </select>
        </label>
        <label id="nameField">Name *
          <input type="text" name="name" maxlength="150" required>
        </label>
        <label id="categoryField">Category *
          <select name="category_id" id="categorySelect" required>
            <option value="">Select category</option>
          </select>
        </label>
        <label id="contactField">Contact *
          <input type="tel" name="contact" maxlength="30" required placeholder="+255700000000">
        </label>
        <label id="dueField">Due date *
          <input type="date" name="due" required value="<?= date('Y-m-d', strtotime('+2 days')) ?>">
        </label>

        <!-- Driver-only support/incident fields -->
        <label class="driver-field" hidden>Request type *
          <select name="driver_type" id="driverTypeSelect" required>
            <option value="support">Support request</option>
            <option value="incident">Incident report</option>
          </select>
        </label>
        <label class="driver-field" hidden>Topic *
          <select name="driver_topic" id="driverTopicSelect" required>
            <option value="">Select topic</option>
          </select>
        </label>
        <label class="driver-field driver-incident-field" hidden>Incident date &amp; time *
          <input type="datetime-local" name="incident_at" max="<?= date('Y-m-d\TH:i') ?>">
        </label>
        <label class="driver-field driver-incident-field" hidden>Location *
          <input type="text" name="location" maxlength="180" placeholder="Where did the incident occur?">
        </label>
        <label class="span driver-field" hidden>Message *
          <textarea name="driver_message" rows="3" minlength="5" maxlength="400" placeholder="Describe your request or incident (5–400 characters)..."></textarea>
        </label>
        <label id="priorityField">Priority
          <select name="priority">
            <option value="Low">Low</option>
            <option value="Medium" selected>Medium</option>
            <option value="High">High</option>
            <option value="Critical">Critical</option>
          </select>
        </label>
        <label id="sourceField">Source
          <input type="text" name="source" maxlength="150" value="Web portal">
        </label>
        <label id="assigneeField">Assigned to
          <select name="assignee" id="assigneeSelect">
            <option value="">Select assignee</option>
          </select>
        </label>
        <label id="resolvedDateField">Resolved date
          <input type="date" name="resolvedDate">
        </label>
        <label class="span" id="responseField">Response
          <textarea name="response" rows="2" maxlength="700"></textarea>
        </label>
      </div>
    </section>

    <!-- Step 2: Evidence and review -->
    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span" id="notesField">Notes / Reason
          <textarea name="notes" rows="3" maxlength="700"></textarea>
        </label>
        <label class="span" id="attachmentField">Attachment
          <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf">
          <small>PDF / JPEG / PNG / WebP · 2 MB</small>
        </label>
        <label class="span driver-field" hidden>Photo (optional)
          <input type="file" name="driver_photo" accept=".jpg,.jpeg,.png,.webp">
          <small>JPEG / PNG / WebP · 1 MB</small>
        </label>
        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">

      <div class="row">
        <button type="button" id="wizardPrev" data-back-url="<?= $isEdit ? 'view.php?id=' . (int) $ticketId : 'list.php' ?>">Cancel</button>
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
    const user = KV.getUser() || {};
    const isDriver = user.roleSlug === 'driver';
    let step = 0;

    function syncDriverFields() {
      const t = $('#driverTypeSelect').val() || 'support';
      const isIncident = isDriver && t === 'incident';
      $('.driver-incident-field').prop('hidden', !isIncident);
      form.elements.incident_at.required = isIncident;
      form.elements.location.required = isIncident;
      form.elements.driver_type.required = isDriver;
      form.elements.driver_topic.required = isDriver;
      form.elements.driver_message.required = isDriver;
    }

    if (isDriver) {
      $('#agencyField, #nameField, #categoryField, #contactField, #dueField, #priorityField, #sourceField, #assigneeField, #resolvedDateField, #responseField, #notesField, #attachmentField').prop('hidden', true);
      $('.driver-field').prop('hidden', false);
      $('#driverTypeSelect').on('change', syncDriverFields);
      syncDriverFields();
      $.ajax({
        url: apiBase + '/driver/support-categories',
        method: 'GET',
        dataType: 'json',
        headers: authHeaders
      }).done(function (res) {
        KV.fillSelect('#driverTopicSelect', res?.data || [], {
          placeholder: 'Select topic',
          value: function (x) { return x.name; },
          label: function (x) { return x.name; }
        });
      });
    } else {
      if (!isEdit) {
        $('#resolvedDateField').prop('hidden', true);
      }
      $('#driverTypeSelect, #driverTopicSelect, [name="incident_at"], [name="location"], [name="driver_message"]').prop('required', false);
    }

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

    function fillAssignees(list) {
      const prev = $('#assigneeSelect').val() || '';
      KV.fillSelect('#assigneeSelect', list || [], {
        placeholder: 'Select assignee',
        value: function (u) { return u.name; },
        label: function (u) { return u.role ? (u.name + ' · ' + u.role) : u.name; },
        selected: prev,
        selectedLabel: prev
      });
    }

    // Load categories, agencies, and assignees
    function loadOptions() {
      return $.ajax({
        url: apiBase + '/workspace/options',
        method: 'GET',
        dataType: 'json',
        headers: authHeaders
      }).done(function (res) {
        const d = (res && res.data) || {};
        KV.fillSelect('#categorySelect', d.support_categories || [], {
          placeholder: 'Select category',
          value: function (c) { return c.id; },
          label: function (c) { return c.name; }
        });

        const agencies = d.agencies || [];
        KV.fillSelect('#agencySelect', agencies, {
          placeholder: 'Select agency',
          value: function (a) { return a.id; },
          label: function (a) { return a.name; },
          selected: agencies.length === 1 ? agencies[0].id : ''
        });
        // Agency is only chosen on create when more than one is available (hidden for drivers)
        $('#agencyField').prop('hidden', isDriver || isEdit || agencies.length <= 1);

        if (Array.isArray(d.assignees) && d.assignees.length) {
          fillAssignees(d.assignees);
        } else if (!isDriver) {
          $.ajax({
            url: apiBase + '/workspace/users',
            method: 'GET',
            dataType: 'json',
            headers: authHeaders,
            data: { status: 'active', per_page: 100 }
          }).done(function (uRes) {
            const users = ((uRes && uRes.data) || []).map(function (u) {
              return { name: u.name, role: (u.roles && u.roles[0] && u.roles[0].name) || '' };
            });
            fillAssignees(users);
          });
        }
      }).fail(function (xhr) {
        showError(KV.errorMessage(xhr, 'Could not load categories.'));
      });
    }

    // Fill form in edit mode
    function populateForm(t) {
      if (t.status === 'complete') {
        showError('Completed support tickets cannot be edited.');
        $('#wizardNext, #wizardSave').prop('disabled', true);
      }
      form.elements.name.value = t.name || '';
      form.elements.contact.value = t.contact || '';
      form.elements.source.value = t.source || '';
      form.elements.response.value = t.response || '';
      form.elements.notes.value = t.notes || '';
      setDateVal(form.elements.due, t.due || '');
      setDateVal(form.elements.resolvedDate, t.resolvedDate || '');
      $(form.elements.priority).val(t.priority || 'Medium').trigger('change.select2');

      const $asg = $(form.elements.assignee);
      if (t.assignee && !$asg.find('option').filter(function () { return this.value === t.assignee; }).length) {
        $asg.append('<option value="' + esc(t.assignee) + '">' + esc(t.assignee) + '</option>');
      }
      $asg.val(t.assignee || '').trigger('change.select2');

      const $cat = $(form.elements.category_id);
      if (t.category_id && !$cat.find('option[value="' + t.category_id + '"]').length) {
        $cat.append('<option value="' + esc(t.category_id) + '">' + esc(KV.cleanLabel(t.category)) + '</option>');
      }
      $cat.val(String(t.category_id || '')).trigger('change.select2');
    }

    if (!isDriver) {
      loadOptions().always(function () {
        if (!isEdit) return;
        $.ajax({
          url: apiBase + '/workspace/support/' + editId,
          method: 'GET',
          dataType: 'json',
          headers: authHeaders
        }).done(function (res) {
          if (res && res.data) populateForm(res.data);
        }).fail(function (xhr) {
          showError(KV.errorMessage(xhr, 'Failed to load support ticket.'));
        });
      });
    }

    function validateStep(currentStep) {
      clearError();
      const errors = [];

      if (isDriver) {
        if (currentStep === 0) {
          const dtype = form.elements.driver_type.value;
          const dtopic = form.elements.driver_topic.value;
          const dmsg = form.elements.driver_message.value.trim();
          if (!dtype) errors.push({ field: form.elements.driver_type, msg: 'Request type is required.' });
          if (!dtopic) errors.push({ field: form.elements.driver_topic, msg: 'Topic is required.' });
          if (dtype === 'incident') {
            if (!form.elements.incident_at.value) {
              errors.push({ field: form.elements.incident_at, msg: 'Incident date and time is required.' });
            }
            if (!form.elements.location.value.trim()) {
              errors.push({ field: form.elements.location, msg: 'Location is required for incident reports.' });
            }
          }
          if (dmsg.length < 5 || dmsg.length > 400) {
            errors.push({ field: form.elements.driver_message, msg: 'Message must be between 5 and 400 characters.' });
          }
        }
        if (currentStep === 1) {
          const photo = form.elements.driver_photo.files[0];
          if (photo) {
            const okTypes = ['image/jpeg', 'image/png', 'image/webp'];
            if (!okTypes.includes(photo.type) || photo.size > 1024 * 1024) {
              errors.push({ field: form.elements.driver_photo, msg: 'Photo must be JPG, PNG, or WebP up to 1 MB.' });
            }
          }
        }
        if (errors.length) {
          errors.forEach(function (err) { markInvalid(err.field); });
          showError(errors.length > 1 ? errors[0].msg + ' (' + errors.length + ' fields need attention.)' : errors[0].msg, errors[0].field);
          return false;
        }
        return true;
      }

      if (currentStep === 0) {
        const name = form.elements.name.value.trim();
        const contact = form.elements.contact.value.trim();

        if (!isEdit && !$('#agencyField').prop('hidden') && !form.elements.agency_id.value) {
          errors.push({ field: form.elements.agency_id, msg: 'Agency is required.' });
        }
        if (!isEdit && $('#agencyField').prop('hidden') && !form.elements.agency_id.value) {
          errors.push({ field: null, msg: 'No active agency is available for this account.' });
        }
        if (!name || name.length > 150) {
          errors.push({ field: form.elements.name, msg: 'Name is required (max 150 characters).' });
        }
        if (!form.elements.category_id.value) {
          errors.push({ field: form.elements.category_id, msg: 'Category is required.' });
        }
        if (!contact || contact.length > 30 || contact.replace(/\D/g, '').length < 7) {
          errors.push({ field: form.elements.contact, msg: 'Contact phone is required (min 7 digits).' });
        }
        if (!form.elements.due.value) {
          errors.push({ field: form.elements.due, msg: 'Due date is required.' });
        }
        if (form.elements.response.value.length > 700) {
          errors.push({ field: form.elements.response, msg: 'Response must be 700 characters or fewer.' });
        }
      }

      if (currentStep === 1) {
        if (form.elements.notes.value.length > 700) {
          errors.push({ field: form.elements.notes, msg: 'Notes must be 700 characters or fewer.' });
        }
        const file = form.elements.attachment.files[0];
        if (file) {
          const okTypes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
          if (!okTypes.includes(file.type) || file.size > 2 * 1024 * 1024) {
            errors.push({ field: form.elements.attachment, msg: 'Attachment must be JPG, PNG, WebP, or PDF up to 2 MB.' });
          }
        }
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

    function renderReview() {
      if (isDriver) {
        const dType = form.elements.driver_type.value;
        const dTopicText = form.elements.driver_topic.value
          ? (form.elements.driver_topic.selectedOptions[0]?.text || '—')
          : '—';
        const dItems = [
          ['Request type', dType === 'incident' ? 'Incident report' : 'Support request'],
          ['Topic', dTopicText],
          ['Message', form.elements.driver_message.value.trim() || '—']
        ];
        if (dType === 'incident') {
          dItems.push(['Incident date & time', form.elements.incident_at.value || '—']);
          dItems.push(['Location', form.elements.location.value.trim() || '—']);
        }
        $('#wizardReview').html(dItems.map(function (pair) {
          return '<div><small>' + esc(pair[0]) + '</small><b>' + esc(pair[1]) + '</b></div>';
        }).join(''));
        return;
      }
      const catText = form.elements.category_id.value
        ? (KV.cleanLabel(form.elements.category_id.selectedOptions[0]?.text) || '—')
        : '—';
      const items = [
        ['Name', form.elements.name.value.trim() || '—'],
        ['Category', catText]
      ];
      if (!isDriver) {
        items.push(['Priority', form.elements.priority.value || '—']);
      }
      items.push(['Due date', form.elements.due.value || '—']);
      if (!isDriver) {
        items.push(['Assigned to', form.elements.assignee.value.trim() || '—']);
      }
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

    $(form).on('submit', function (e) {
      e.preventDefault();
      if (!validateStep(0) || !validateStep(1)) return;

      const $btn = $('#wizardSave').prop('disabled', true);
      const f = form.elements;

      if (isDriver) {
        const dfd = new FormData();
        dfd.append('type', f.driver_type.value);
        dfd.append('topic', f.driver_topic.value);
        dfd.append('message', f.driver_message.value.trim());
        if (f.driver_type.value === 'incident') {
          dfd.append('incident_at', f.incident_at.value.replace('T', ' '));
          dfd.append('location', f.location.value.trim());
        }
        if (f.driver_photo.files[0]) dfd.append('photo', f.driver_photo.files[0]);

        $.ajax({
          url: apiBase + '/driver/support-requests',
          method: 'POST',
          data: dfd,
          processData: false,
          contentType: false,
          dataType: 'json',
          headers: authHeaders
        })
          .done(function (res) {
            KV.notify(res?.message || 'Support request submitted.', 'success');
            const newId = res && res.data && res.data.id;
            setTimeout(function () { location.href = newId ? 'view.php?id=' + newId : 'list.php'; }, 900);
          })
          .fail(function (xhr) {
            showError(KV.errorMessage(xhr, 'Could not submit support request.'));
          })
          .always(function () { $btn.prop('disabled', false); });
        return;
      }

      const fd = new FormData();
      if (isEdit) fd.append('_method', 'PATCH');
      fd.append('name', f.name.value.trim());
      fd.append('category_id', f.category_id.value);
      fd.append('contact', f.contact.value.trim());
      fd.append('due', f.due.value);
      fd.append('priority', f.priority.value);
      fd.append('source', f.source.value.trim());
      fd.append('assignee', f.assignee.value.trim());
      fd.append('resolvedDate', f.resolvedDate.value);
      fd.append('response', f.response.value.trim());
      fd.append('notes', f.notes.value.trim());
      if (!isEdit) fd.append('agency_id', f.agency_id.value);
      if (f.attachment.files[0]) fd.append('attachment', f.attachment.files[0]);

      $.ajax({
        url: apiBase + '/workspace/support' + (isEdit ? '/' + editId : ''),
        method: 'POST',
        data: fd,
        processData: false,
        contentType: false,
        dataType: 'json',
        headers: authHeaders
      })
        .done(function (res) {
          KV.notify(res?.message || (isEdit ? 'Support ticket updated.' : 'Support ticket created.'), 'success');
          const newId = (res && res.data && res.data.id) || editId;
          setTimeout(function () { location.href = newId ? 'view.php?id=' + newId : 'list.php'; }, 900);
        })
        .fail(function (xhr) {
          const errs = xhr.responseJSON && xhr.responseJSON.errors;
          let firstField = null;
          if (errs) {
            Object.keys(errs).forEach(function (key) {
              const el = f[key === 'due_date' ? 'due' : key];
              if (el) { markInvalid(el); if (!firstField) firstField = el; }
            });
            // Go to the step with the failing field
            if (firstField) setStep($(firstField).closest('.wizard-page').data('page') || 0);
          }
          showError(KV.errorMessage(xhr, 'Could not save support ticket.'), firstField);
        })
        .always(function () { $btn.prop('disabled', false); });
    });

    setStep(0);
  });
</script>
</body>

</html>
