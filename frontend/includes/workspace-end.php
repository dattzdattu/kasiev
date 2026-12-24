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
    if (typeof KV.formatDateTime !== 'function') {
      KV.formatDateTime = function (value) {
        if (!value) return '';

        const rawValue = String(value).trim();
        const normalizedValue = rawValue.includes('T') ? rawValue : rawValue.replace(' ', 'T');
        const hasTimezone = /(?:Z|[+-]\d{2}:?\d{2})$/i.test(normalizedValue);
        const date = new Date(hasTimezone ? normalizedValue : normalizedValue + 'Z');
        if (Number.isNaN(date.getTime())) return rawValue;

        const user = KV.getUser();
        const timezone = user && user.timezone ? user.timezone : Intl.DateTimeFormat().resolvedOptions().timeZone;
        const formatOptions = {
          timeZone: timezone,
          day: '2-digit',
          month: 'short',
          year: 'numeric',
          hour: '2-digit',
          minute: '2-digit',
          hourCycle: 'h23'
        };
        try {
          return new Intl.DateTimeFormat('en-GB', formatOptions).format(date);
        } catch (error) {
          delete formatOptions.timeZone;
          return new Intl.DateTimeFormat('en-GB', formatOptions).format(date);
        }
      };
    }

    const loadingOverlay = document.getElementById('appLoadingOverlay');
    let activeLoadingRequests = 0;
    let showLoadingTimer = null;
    let hideLoadingTimer = null;

    function beginLoading() {
      if (!loadingOverlay) return;
      activeLoadingRequests += 1;
      window.clearTimeout(showLoadingTimer);
      window.clearTimeout(hideLoadingTimer);
      loadingOverlay.hidden = false;
      showLoadingTimer = window.setTimeout(function () {
        loadingOverlay.classList.add('is-visible');
      }, 120);
    }

    function finishLoading() {
      if (!loadingOverlay) return;
      activeLoadingRequests = Math.max(0, activeLoadingRequests - 1);
      if (activeLoadingRequests > 0) return;

      window.clearTimeout(showLoadingTimer);
      loadingOverlay.classList.remove('is-visible');
      hideLoadingTimer = window.setTimeout(function () {
        if (activeLoadingRequests === 0) loadingOverlay.hidden = true;
      }, 220);
    }

    $(document).on('ajaxSend.appLoading', beginLoading);
    $(document).on('ajaxComplete.appLoading', finishLoading);

    if (window.fetch) {
      const nativeFetch = window.fetch.bind(window);
      window.fetch = function (input, init) {
        beginLoading();
        return nativeFetch(input, init).finally(finishLoading);
      };
    }

    $(function () {
      window.setTimeout(function () {
        if (activeLoadingRequests === 0 && $.active === 0) finishLoading();
      }, 450);
    });

    try {
      const user = KV.getUser();
      if (user && user.name) {
        $('#header-user-name').text(user.name + (user.role ? ' · ' + user.role : ''));
      }
    } catch (e) { }

    $('#logout').on('click', KV.logout);
    $('#mobileMenu').on('click', function () {
      $('#ops-sidebar').toggleClass('open');
    });
    $('#ops-sidebar details').on('toggle', function () {
      if (!this.open) return;
      const current = this;
      $('#ops-sidebar details').each(function () {
        if (this !== current && this.open) this.open = false;
      });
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
        $sel.attr('tabindex', '-1').on('mousedown.kvSelect2 click.kvSelect2', function (e) {
          e.preventDefault();
          e.stopPropagation();
        });
        const $s2 = $sel.next('.select2-container');
        $s2.on('click.kvSelect2', function (e) {
          e.stopPropagation();
        });
        const $lbl = $sel.closest('label');
        if ($lbl.length) {
          $lbl.off('click.kvSelect2').on('click.kvSelect2', function (e) {
            if ($(e.target).closest('.select2-container').length) return;
            e.preventDefault();
            $sel.select2('open');
          });
        }
      });
    };

    KV.styleRequiredStars = function (root) {
      $(root || document).find('label').each(function () {
        const el = this;
        if (el.querySelector('.req-star')) return;
        const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null);
        const nodes = [];
        let node;
        while ((node = walker.nextNode())) {
          if (node.parentElement && ['OPTION', 'SCRIPT', 'STYLE'].includes(node.parentElement.tagName)) continue;
          if (/(^|\s)\*(\s|$|\s*\()/.test(node.nodeValue || '')) {
            nodes.push(node);
          }
        }
        nodes.forEach(function (textNode) {
          const val = textNode.nodeValue;
          const idx = val.indexOf('*');
          if (idx === -1) return;
          const frag = document.createDocumentFragment();
          if (idx > 0) frag.appendChild(document.createTextNode(val.slice(0, idx)));
          const star = document.createElement('span');
          star.className = 'req-star';
          star.setAttribute('aria-hidden', 'true');
          star.textContent = '*';
          frag.appendChild(star);
          if (idx + 1 < val.length) frag.appendChild(document.createTextNode(val.slice(idx + 1)));
          if (textNode.parentNode && textNode.parentNode.tagName === 'LABEL') {
            const wrap = document.createElement('span');
            wrap.className = 'req-label';
            wrap.appendChild(frag);
            textNode.parentNode.replaceChild(wrap, textNode);
          } else {
            textNode.parentNode.replaceChild(frag, textNode);
          }
        });
      });
    };

    KV.formatDate = function (isoStr) {
      const m = /^(\d{4})-(\d{2})-(\d{2})(.*)$/.exec(String(isoStr || '').trim());
      if (!m) return isoStr;
      const months = [
        'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
        'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'
      ];
      const monthName = months[parseInt(m[2], 10) - 1];
      if (!monthName) return isoStr;
      return m[3] + '-' + monthName + '-' + m[1] + (m[4] || '');
    };

    KV.initDates = function (root) {
      if (window.flatpickr) {
        $(root || document).find('input[type="date"]').each(function () {
          if (this._flatpickr) return;
          if (!this.getAttribute('placeholder')) {
            this.setAttribute('placeholder', 'DD-MMM-YYYY');
          }
          flatpickr(this, {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd-M-Y',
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

    KV.refreshNotifications = function (loadList) {
      const token = KV.getToken();
      if (!token) return;
      const shouldLoadList = loadList === true;
      const cachedUser = KV.getUser() || {};
      const userCacheId = String(cachedUser.id || cachedUser.email || 'current').replace(/[^a-z0-9_-]/gi, '');
      const countCacheKey = 'kasiev-notification-count-v1-' + userCacheId;
      if (!shouldLoadList) {
        try {
          const cachedCount = JSON.parse(sessionStorage.getItem(countCacheKey) || 'null');
          if (cachedCount && Date.now() - Number(cachedCount.savedAt || 0) < 30000) {
            const unread = Number(cachedCount.unread || 0);
            if (unread > 0) {
              $('#notifBadge').text(unread > 99 ? '99+' : String(unread)).removeAttr('hidden');
            } else {
              $('#notifBadge').attr('hidden', true).text('0');
            }
            return;
          }
        } catch (e) { }
      }
      $.ajax({
        url: KV.apiBase + '/workspace/notifications',
        method: 'GET',
        dataType: 'json',
        headers: { Accept: 'application/json', Authorization: 'Bearer ' + token },
        data: { per_page: shouldLoadList ? 10 : 1 }
      }).done(function (res) {
        const rows = (res && res.data) || [];
        const unread = Number((res && res.unread_count) || 0);
        try {
          sessionStorage.setItem(countCacheKey, JSON.stringify({ unread: unread, savedAt: Date.now() }));
        } catch (e) { }
        if (unread > 0) {
          $('#notifBadge').text(unread > 99 ? '99+' : String(unread)).removeAttr('hidden');
        } else {
          $('#notifBadge').attr('hidden', true).text('0');
        }
        if (!shouldLoadList) return;
        if (!rows.length) {
          $('#notifList').html('<div class="notif-empty">No notifications yet.</div>');
          return;
        }
        const esc = KV.escapeHtml;
        const html = rows.map(function (n) {
          const d = n.data || {};
          const cls = n.read_at ? 'notif-item' : 'notif-item unread';
          return '<button type="button" class="' + cls + '" data-notif-id="' + esc(n.id) + '">'
            + '<strong>' + esc(d.title || 'Notification') + '</strong>'
            + '<span>' + esc(d.message || '') + '</span>'
            + '</button>';
        }).join('');
        $('#notifList').html(html);
      });
    };

    $(function () {
      KV.initSelect2(document);
      KV.initDates(document);
      KV.styleRequiredStars(document);
      KV.refreshNotifications(false);

      $('#notifBellBtn').on('click', function (e) {
        e.stopPropagation();
        const $menu = $('#notifMenu');
        if ($menu.attr('hidden') !== undefined) {
          $menu.removeAttr('hidden');
          KV.refreshNotifications(true);
        } else {
          $menu.attr('hidden', true);
        }
      });

      $(document).on('click', function (e) {
        if (!$(e.target).closest('#notifWrap').length) {
          $('#notifMenu').attr('hidden', true);
        }
      });

      $(document).on('click', '.notif-item[data-notif-id]', function () {
        const id = this.dataset.notifId;
        const token = KV.getToken();
        if (!id || !token) return;
        $.ajax({
          url: KV.apiBase + '/workspace/notifications/' + encodeURIComponent(id) + '/read',
          method: 'PATCH',
          dataType: 'json',
          headers: { Accept: 'application/json', Authorization: 'Bearer ' + token }
        }).done(function () {
          KV.refreshNotifications($('#notifMenu').attr('hidden') === undefined);
        });
      });

      $('#notifMarkAllBtn').on('click', function () {
        const token = KV.getToken();
        if (!token) return;
        $.ajax({
          url: KV.apiBase + '/workspace/notifications/read-all',
          method: 'POST',
          dataType: 'json',
          headers: { Accept: 'application/json', Authorization: 'Bearer ' + token }
        }).done(function () {
          KV.refreshNotifications($('#notifMenu').attr('hidden') === undefined);
        });
      });

      $(document).on('click', '#editor .wizard-header span', function () {
        const $form = $(this).closest('#editor');
        const target = $(this).index();
        let current = Number($form.attr('data-step') || 0);
        if (target === current) return;
        while (current < target) {
          $('#wizardNext').trigger('click');
          const next = Number($form.attr('data-step') || 0);
          if (next === current) break;
          current = next;
        }
        while (current > target) {
          $('#wizardPrev').trigger('click');
          const prev = Number($form.attr('data-step') || 0);
          if (prev === current) break;
          current = prev;
        }
      });
    });
  })();
</script>
