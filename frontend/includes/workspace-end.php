        </div>
        <?php if (!empty($guideHtml)): ?>
          <aside class="panel listing-guide">
            <?= $guideHtml ?>
          </aside>
        <?php endif; ?>
      </div>
    </main>
  </div>
</div>
<div id="toast" role="status" style="display:none;"></div>
<?php include __DIR__ . '/footer.php'; ?>
<script>
(function () {
  try {
    const user = JSON.parse(localStorage.getItem('kasiev-user') || 'null');
    if (user && user.name) {
      $('#header-user-name').text(user.name + (user.role ? ' · ' + user.role : ''));
      if (user.role) $('#side-role').text(user.role);
    }
  } catch (e) {}

  $('#logout').on('click', KV.logout);
  $('#mobileMenu').on('click', function () {
    $('#ops-sidebar').toggleClass('open');
  });

  KV.initSelect2 = function (root) {
    if (!$.fn.select2) return;
    $(root || document).find('select:not(#language):not(.no-select2)').each(function () {
      const $sel = $(this);
      if ($sel.hasClass('select2-hidden-accessible')) return;
      $sel.select2({
        width: '100%',
        minimumResultsForSearch: 0
      });
    });
  };

  KV.formatDate = function (isoStr) {
    const m = /^(\d{4})-(\d{2})-(\d{2})(.*)$/.exec(String(isoStr || '').trim());
    if (!m) return isoStr;
    const months = [
      'January', 'February', 'March', 'April', 'May', 'June',
      'July', 'August', 'September', 'October', 'November', 'December'
    ];
    const monthName = months[parseInt(m[2], 10) - 1];
    if (!monthName) return isoStr;
    return m[3] + '-' + monthName + '-' + m[1] + (m[4] || '');
  };

  KV.initDates = function (root) {
    if (window.flatpickr) {
      $(root || document).find('input[type="date"]').each(function () {
        if (this._flatpickr) return;
        flatpickr(this, {
          dateFormat: 'Y-m-d',
          altInput: true,
          altFormat: 'd-F-Y',
          allowInput: true
        });
      });
    }

    $(root || document).find('.date-cell, .audit-cell, .record-facts dd').each(function () {
      const txt = $(this).text().trim();
      if (/^\d{4}-\d{2}-\d{2}(\s|$)/.test(txt)) {
        $(this).text(KV.formatDate(txt));
      }
    });
  };

  KV.notify = function (message, icon) {
    if (!message) return;
    if (window.Swal) {
      Swal.fire({
        icon: icon || 'success',
        title: message,
        confirmButtonColor: '#244e77',
        timer: 2600,
        timerProgressBar: true
      });
    } else {
      alert(message);
    }
  };

  const toastEl = document.getElementById('toast');
  if (toastEl && window.MutationObserver) {
    const obs = new MutationObserver(function () {
      const msg = (toastEl.textContent || '').trim();
      if (!msg) return;
      toastEl.textContent = '';
      const isErr = /error|invalid|required|must|fail/i.test(msg);
      KV.notify(msg, isErr ? 'warning' : 'success');
    });
    obs.observe(toastEl, { childList: true, characterData: true, subtree: true });
  }

  $(function () {
    KV.initSelect2(document);
    KV.initDates(document);
  });
})();
</script>
