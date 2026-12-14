<?php
$base        = '../../';
$agreementId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit      = $agreementId > 0;
$title       = ($isEdit ? 'Edit record' : 'New record') . ' · Lease agreements';
$activePage  = 'agreements';
$crumb       = 'Leasing';
$isEditor    = true;
$actionsHtml = '<a class="light-action" href="list.php">← Back</a>';

$agencies = [
    ['id' => 2, 'name' => 'Example Agency (AGT-002)'],
];

$drivers = [
    ['id' => 1, 'name' => 'Dattaraj (DRV-WN6AEGEKCS)'],
];

$vehicles = [
    ['id' => 1, 'name' => 'T123ABC · MM City E2 (VIN-TEST-001)'],
    ['id' => 2, 'name' => 'T3233ABC · MM Cargo E3 (VIN456434)'],
];

/* Static record for edit mode (aligned with reference fields + kasiev.leases) */
$agreementRecord = $isEdit ? [
    'id'                => $agreementId,
    'name'              => 'Dattaraj · MM City E2 Lease',
    'lease_number'      => 'LEASE-TEST-001',
    'agency_id'         => 2,
    'driver_id'         => 1,
    'vehicle_id'        => 1,
    'plan'              => 'Custom',
    'installment_count' => 10,
    'frequency'         => 'Daily',
    'date'              => '2026-12-08',
    'due'               => '2026-12-17',
    'start_date'        => '2026-12-08',
    'delivered_at'      => '2026-12-08',
    'total_amount'      => 10000,
    'deposit'           => 0,
    'daily_installment' => 1000,
    'graceDays'         => 3,
    'method'            => 'M-Pesa',
    'rationale'         => '10-day pilot daily collection schedule.',
    'disclosureVersion' => 'v1.2',
    'disclosureDate'    => '2026-12-08',
    'feeDisclosure'     => 'No hidden setup fees; late fee waived during 3-day grace window.',
    'ownershipTerms'    => 'Title transfers upon full settlement of all scheduled instalments.',
    'earlySettlement'   => 'Early settlement permitted at any time without penalty.',
    'defaultTerms'      => 'Missed payments beyond grace period trigger arrears follow-up.',
    'notes'             => 'Active lease agreement.',
] : [
    'id'                => 0,
    'name'              => '',
    'lease_number'      => 'LEASE-' . date('Y') . '-' . rand(100, 999),
    'agency_id'         => '',
    'driver_id'         => '',
    'vehicle_id'        => '',
    'plan'              => '24 months',
    'installment_count' => 24,
    'frequency'         => 'Monthly',
    'date'              => date('Y-m-d'),
    'due'               => date('Y-m-d', strtotime('+24 months')),
    'start_date'        => date('Y-m-d'),
    'delivered_at'      => '',
    'total_amount'      => '',
    'deposit'           => 0,
    'daily_installment' => '',
    'graceDays'         => 3,
    'method'            => 'M-Pesa',
    'rationale'         => '',
    'disclosureVersion' => 'v1.2',
    'disclosureDate'    => date('Y-m-d'),
    'feeDisclosure'     => '',
    'ownershipTerms'    => '',
    'earlySettlement'   => '',
    'defaultTerms'      => '',
    'notes'             => '',
];

include '../../includes/workspace-start.php';
?>

<section class="panel">
  <form id="editor" data-k="agreements" data-id="<?= (int) $agreementRecord['id'] ?>" data-step="0" novalidate enctype="multipart/form-data">
    <div class="editor-guidance">
      <span>Record itemised costs, repayment terms, early settlement and the ownership option before approval.</span>
      <a target="_blank" rel="noopener noreferrer" href="https://www.bot.go.tz/DFDI/ConsumerProtection?lang=en">Bank of Tanzania</a>
    </div>

    <div class="wizard-header" aria-label="Form steps">
      <span class="selected" aria-current="step"><b>1</b>Core details</span>
      <span><b>2</b>Terms and additional details</span>
      <span><b>3</b>Evidence and review</span>
    </div>

    <!-- Step 1: Core details -->
    <section class="wizard-page" data-page="0">
      <h2 tabindex="-1">Core details</h2>
      <div class="fields">
        <label>Name *
          <input type="text" name="name" maxlength="150" required value="<?= htmlspecialchars($agreementRecord['name']) ?>">
        </label>

        <label>Lease number *
          <input type="text" name="lease_number" maxlength="80" required value="<?= htmlspecialchars($agreementRecord['lease_number']) ?>">
        </label>

        <label>Agent application *
          <select name="agency_id" required>
            <option value="">—</option>
            <?php foreach ($agencies as $ag): ?>
              <option value="<?= (int) $ag['id'] ?>" <?= (string) $agreementRecord['agency_id'] === (string) $ag['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($ag['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Driver *
          <select name="driver_id" required>
            <option value="">—</option>
            <?php foreach ($drivers as $dr): ?>
              <option value="<?= (int) $dr['id'] ?>" <?= (string) $agreementRecord['driver_id'] === (string) $dr['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($dr['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Vehicle *
          <select name="vehicle_id" required>
            <option value="">—</option>
            <?php foreach ($vehicles as $vh): ?>
              <option value="<?= (int) $vh['id'] ?>" <?= (string) $agreementRecord['vehicle_id'] === (string) $vh['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($vh['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Payment plan *
          <select name="plan" id="leasePlan" required>
            <?php foreach (['Lump-sum purchase', '12 months', '24 months', '36 months', 'Custom'] as $p): ?>
              <option value="<?= $p ?>" <?= $agreementRecord['plan'] === $p ? 'selected' : '' ?>><?= $p ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Installment count / Term * (1–3660)
          <input type="number" name="installment_count" min="1" max="3660" required value="<?= (int) $agreementRecord['installment_count'] ?>">
        </label>

        <label>Frequency
          <select name="frequency">
            <?php foreach (['Daily', 'Weekly', 'Monthly'] as $freq): ?>
              <option value="<?= $freq ?>" <?= $agreementRecord['frequency'] === $freq ? 'selected' : '' ?>><?= $freq ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Date
          <input type="date" name="date" value="<?= htmlspecialchars($agreementRecord['date']) ?>">
        </label>

        <label>Due date *
          <input type="date" name="due" required value="<?= htmlspecialchars($agreementRecord['due']) ?>">
        </label>

        <label>Start date *
          <input type="date" name="start_date" required value="<?= htmlspecialchars($agreementRecord['start_date']) ?>">
        </label>

        <label>Signature / Delivery date
          <input type="date" name="delivered_at" value="<?= htmlspecialchars($agreementRecord['delivered_at']) ?>">
        </label>
      </div>
    </section>

    <!-- Step 2: Terms and additional details -->
    <section class="wizard-page" data-page="1" hidden>
      <h2 tabindex="-1">Terms and additional details</h2>
      <div class="fields">
        <label>Amount (TZS) *
          <input type="number" name="total_amount" min="1" max="999999999999" required value="<?= htmlspecialchars((string) $agreementRecord['total_amount']) ?>">
        </label>

        <label>Deposit (TZS)
          <input type="number" name="deposit" min="0" value="<?= htmlspecialchars((string) $agreementRecord['deposit']) ?>">
        </label>

        <label>Instalment (TZS) *
          <input type="number" name="daily_installment" min="1" max="9999999999" required value="<?= htmlspecialchars((string) $agreementRecord['daily_installment']) ?>">
        </label>

        <label>Grace days (0–90)
          <input type="number" name="graceDays" min="0" max="90" value="<?= (int) $agreementRecord['graceDays'] ?>">
        </label>

        <label>Method
          <select name="method">
            <?php foreach (['M-Pesa', 'Airtel Money', 'Mixx by Yas', 'Bank Transfer', 'Cash'] as $m): ?>
              <option value="<?= $m ?>" <?= $agreementRecord['method'] === $m ? 'selected' : '' ?>><?= $m ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Custom term rationale
          <input type="text" name="rationale" maxlength="150" value="<?= htmlspecialchars($agreementRecord['rationale']) ?>">
        </label>

        <label>Disclosure document version
          <input type="text" name="disclosureVersion" maxlength="100" value="<?= htmlspecialchars($agreementRecord['disclosureVersion']) ?>">
        </label>

        <label>Disclosure delivered on
          <input type="date" name="disclosureDate" value="<?= htmlspecialchars($agreementRecord['disclosureDate']) ?>">
        </label>

        <label class="span">Itemised interest, fees and charges
          <textarea name="feeDisclosure" rows="2" maxlength="700"><?= htmlspecialchars($agreementRecord['feeDisclosure']) ?></textarea>
        </label>

        <label class="span">Purchase option and ownership transfer terms
          <textarea name="ownershipTerms" rows="2" maxlength="700"><?= htmlspecialchars($agreementRecord['ownershipTerms']) ?></textarea>
        </label>

        <label class="span">Early settlement terms
          <textarea name="earlySettlement" rows="2" maxlength="700"><?= htmlspecialchars($agreementRecord['earlySettlement']) ?></textarea>
        </label>

        <label class="span">Default and termination terms
          <textarea name="defaultTerms" rows="2" maxlength="700"><?= htmlspecialchars($agreementRecord['defaultTerms']) ?></textarea>
        </label>
      </div>
    </section>

    <!-- Step 3: Evidence and review -->
    <section class="wizard-page" data-page="2" hidden>
      <h2 tabindex="-1">Evidence and review</h2>
      <div class="fields">
        <label class="span">Notes / Reason
          <textarea name="notes" rows="3" maxlength="700"><?= htmlspecialchars($agreementRecord['notes']) ?></textarea>
        </label>

        <label class="span">Attachment
          <input type="file" name="attachment" accept="image/*,.pdf">
          <small>PDF / JPEG / PNG · 2 MB</small>
        </label>

        <div class="span wizard-review" id="wizardReview"></div>
      </div>
    </section>

    <div class="wizard-footer">
      <a class="inline" href="<?= $isEdit ? 'view.php?id=' . (int) $agreementRecord['id'] : 'list.php' ?>">Cancel</a>
      <div class="row">
        <button type="button" id="wizardPrev" hidden>Back</button>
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
  const $msg = $('#formMessage');
  let step = 0;

  function showError(text, field) {
    $msg.attr('class', 'notice danger').text(text);
    if (field) field.focus();
  }

  function clearError() {
    $msg.attr('class', '').text('');
  }

  function validateStep(currentStep) {
    clearError();
    if (currentStep === 0) {
      if (!form.elements.name.value.trim()) { showError('Name is required.', form.elements.name); return false; }
      if (!form.elements.lease_number.value.trim()) { showError('Lease number is required.', form.elements.lease_number); return false; }
      if (!form.elements.agency_id.value) { showError('Agent application is required.', form.elements.agency_id); return false; }
      if (!form.elements.driver_id.value) { showError('Driver is required.', form.elements.driver_id); return false; }
      if (!form.elements.vehicle_id.value) { showError('Vehicle is required.', form.elements.vehicle_id); return false; }
      const cnt = Number(form.elements.installment_count.value);
      if (!cnt || cnt < 1 || cnt > 3660) { showError('Installment count must be between 1 and 3660.', form.elements.installment_count); return false; }
      if (!form.elements.due.value) { showError('Due date is required.', form.elements.due); return false; }
      if (!form.elements.start_date.value) { showError('Start date is required.', form.elements.start_date); return false; }
    }

    if (currentStep === 1) {
      const total = Number(form.elements.total_amount.value);
      const deposit = Number(form.elements.deposit.value || 0);
      const inst = Number(form.elements.daily_installment.value);
      const plan = form.elements.plan.value;
      const rationale = form.elements.rationale.value.trim();
      const discDate = form.elements.disclosureDate.value;
      const signedDate = form.elements.delivered_at.value;

      if (!total || total <= 0) { showError('Amount (TZS) must be positive.', form.elements.total_amount); return false; }
      if (deposit < 0 || deposit >= total) { showError('Deposit must be nonnegative and less than total amount.', form.elements.deposit); return false; }
      if (!inst || inst <= 0) { showError('Instalment (TZS) must be positive.', form.elements.daily_installment); return false; }
      if (plan === 'Custom' && !rationale) { showError('Custom term rationale is required for Custom plan.', form.elements.rationale); return false; }
      if (discDate && signedDate && discDate > signedDate) {
        showError('Disclosure must be delivered on or before signature.', form.elements.disclosureDate);
        return false;
      }
    }

    if (currentStep === 2) {
      const file = form.elements.attachment.files[0];
      if (file) {
        const okTypes = ['image/jpeg', 'image/png', 'application/pdf'];
        if (!okTypes.includes(file.type) || file.size > 2 * 1024 * 1024) {
          showError('Attachment must be JPG, PNG, or PDF up to 2 MB.', form.elements.attachment);
          return false;
        }
      }
    }
    return true;
  }

  function setStep(nextStep) {
    step = nextStep;
    form.dataset.step = String(step);
    $('.wizard-page').attr('hidden', true).eq(step).removeAttr('hidden');
    $('.wizard-header span').removeClass('selected').removeAttr('aria-current')
      .eq(step).addClass('selected').attr('aria-current', 'step');
    $('#wizardPrev').prop('hidden', step === 0);
    $('#wizardNext').prop('hidden', step === 2);
    $('#wizardSave').prop('hidden', step !== 2);

    if (step === 2) {
      const items = [
        ['Lease number', form.elements.lease_number.value.trim()],
        ['Driver', form.elements.driver_id.selectedOptions[0]?.text || '—'],
        ['Vehicle', form.elements.vehicle_id.selectedOptions[0]?.text || '—'],
        ['Plan', form.elements.plan.value],
        ['Amount (TZS)', form.elements.total_amount.value],
        ['Instalment (TZS)', form.elements.daily_installment.value],
      ];
      $('#wizardReview').html(items.map(function (p) {
        return '<div><small>' + $('<div>').text(p[0]).html() + '</small><b>' + $('<div>').text(p[1]).html() + '</b></div>';
      }).join(''));
    }
  }

  $('#wizardNext').on('click', function () { if (validateStep(step)) setStep(step + 1); });
  $('#wizardPrev').on('click', function () { clearError(); setStep(Math.max(0, step - 1)); });
  $(form).on('input change', clearError);

  $(form).on('submit', function (e) {
    e.preventDefault();
    if (!validateStep(0) || !validateStep(1) || !validateStep(2)) return;

    const agencyId = form.elements.agency_id.value;
    const driverId = form.elements.driver_id.value;
    /* Payload aligned to POST /api/v1/admin/agencies/{agency}/drivers/{driver}/lease */
    const payload = {
      lease_number: form.elements.lease_number.value.trim(),
      vehicle_id: Number(form.elements.vehicle_id.value),
      total_amount: Number(form.elements.total_amount.value),
      daily_installment: Number(form.elements.daily_installment.value),
      installment_count: Number(form.elements.installment_count.value),
      start_date: form.elements.start_date.value,
      delivered_at: form.elements.delivered_at.value || null
    };

    console.log('POST /api/v1/admin/agencies/' + agencyId + '/drivers/' + driverId + '/lease payload:', payload);
    $msg.attr('class', 'notice success').text('Lease agreement validated & payload ready (static demo mode).');
    $('#toast').text('Lease agreement validated.');
  });

  setStep(0);
});
</script>
</body>
</html>

