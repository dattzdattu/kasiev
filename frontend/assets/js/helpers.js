/* Shared API, authentication, and global 401 handler. */
(function () {
  const cfg = window.KV_CONFIG || KV.config || {};
  const API = (cfg.apiBase ? String(cfg.apiBase).replace(/\/+$/, '') : '') || (location.origin + '/kasiev_be/public/api/v1');
  const TOKEN_KEY = cfg.tokenKey || 'kasiev-token';
  const USER_KEY = cfg.userKey || 'kasiev-user';
  const DEVICE_NAME = cfg.deviceName || 'KasiEV Web Portal';
  const DEFAULT_PER_PAGE = Number(cfg.defaultPerPage) || 10;
  KV.apiBase = API;

  KV.getToken = function () {
    return localStorage.getItem(TOKEN_KEY) || '';
  };

  KV.getUser = function () {
    try {
      return JSON.parse(localStorage.getItem(USER_KEY) || 'null');
    } catch (e) {
      return null;
    }
  };

  KV.hasPermission = function (code) {
    const user = KV.getUser();
    if (!user) return false;
    if (user.roleSlug === 'superadmin') return true;
    if (!Array.isArray(user.permissions)) return true;
    return user.permissions.includes(code);
  };

  KV.can = function (module, action) {
    const user = KV.getUser();
    if (!user) return false;
    if (user.roleSlug === 'superadmin') return true;
    if (!Array.isArray(user.permissions)) return true;
    if (user.permissions.includes('manage_organisations')) return true;
    return user.permissions.includes(String(module) + '.' + String(action || 'read'));
  };

  KV.isSuperadmin = function () {
    const user = KV.getUser();
    return Boolean(user && user.roleSlug === 'superadmin');
  };

  KV.isDriver = function () {
    const user = KV.getUser();
    return Boolean(user && user.roleSlug === 'driver');
  };

  KV.escapeHtml = function (str) {
    return String(str ?? '').replace(/[&<>"']/g, function (ch) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
    });
  };

  KV.errorMessage = function (xhr, fallback) {
    const res = xhr && xhr.responseJSON;
    if (res && res.errors) {
      const firstKey = Object.keys(res.errors)[0];
      if (firstKey && Array.isArray(res.errors[firstKey]) && res.errors[firstKey][0]) {
        return res.errors[firstKey][0];
      }
    }
    return (res && res.message) || fallback || 'Request failed. Please try again.';
  };

  /* Global 401 handler for all jQuery $.ajax calls */
  $(document).ajaxError(function (_event, xhr, settings) {
    if (xhr && xhr.status === 401 && !(settings && settings.skipAuthRedirect)) {
      localStorage.removeItem(TOKEN_KEY);
      localStorage.removeItem(USER_KEY);
      location.replace(KV.loginUrl);
    }
  });

  // Remove dashes from dropdown labels
  KV.cleanLabel = function (value) {
    return String(value ?? '').replace(/^[\s\-\u2010-\u2015\u2212]+|[\s\-\u2010-\u2015\u2212]+$/g, '').trim();
  };

  // Fill a select from API rows
  KV.fillSelect = function (selector, rows, options) {
    const o = options || {};
    const valueOf = o.value || function (r) { return r.id; };
    const labelOf = o.label || function (r) { return r.name; };
    const $sel = $(selector);
    const seen = {};
    let html = o.placeholder === false ? '' : '<option value="">' + KV.escapeHtml(KV.cleanLabel(o.placeholder || 'Select')) + '</option>';
    (rows || []).forEach(function (row) {
      const label = KV.cleanLabel(labelOf(row));
      const value = String(valueOf(row) ?? '');
      if (!label || !value || seen[value]) return;
      seen[value] = true;
      html += '<option value="' + KV.escapeHtml(value) + '">' + KV.escapeHtml(label) + '</option>';
    });
    $sel.html(html);
    if (o.selected != null && o.selected !== '') {
      if (!seen[String(o.selected)] && o.selectedLabel) {
        $sel.append('<option value="' + KV.escapeHtml(o.selected) + '">' + KV.escapeHtml(KV.cleanLabel(o.selectedLabel)) + '</option>');
      }
      $sel.val(String(o.selected));
    }
    $sel.trigger('change.select2');
  };

  KV.login = function (email, password) {
    return $.ajax({
      url: API + '/auth/login',
      method: 'POST',
      contentType: 'application/json',
      dataType: 'json',
      skipAuthRedirect: true,
      headers: { Accept: 'application/json' },
      data: JSON.stringify({
        email: email,
        password: password,
        device_name: DEVICE_NAME
      })
    });
  };

  KV.me = function () {
    return $.ajax({
      url: API + '/auth/me',
      method: 'GET',
      dataType: 'json',
      headers: {
        Accept: 'application/json',
        Authorization: 'Bearer ' + KV.getToken()
      }
    });
  };

  KV.setAuth = function (token, user) {
    const primaryRole = user?.memberships?.[0]?.roles?.[0] || null;
    const normalizedUser = $.extend({}, user, {
      role: primaryRole ? primaryRole.name : (user?.role || ''),
      roleSlug: primaryRole ? primaryRole.slug : (user?.roleSlug || '')
    });
    localStorage.setItem(TOKEN_KEY, token);
    localStorage.setItem(USER_KEY, JSON.stringify(normalizedUser));
  };

  KV.logout = function () {
    const token = KV.getToken();
    const finish = function () {
      $.ajax({
        url: String(cfg.siteUrl || '').replace(/\/+$/, '') + '/frontend/includes/auth-session.php',
        method: 'POST',
        data: { token: '' }
      });
      localStorage.removeItem(TOKEN_KEY);
      localStorage.removeItem(USER_KEY);
      location.href = KV.loginUrl;
    };

    if (!token) {
      finish();
      return;
    }

    $.ajax({
      url: API + '/auth/logout',
      method: 'POST',
      dataType: 'json',
      skipAuthRedirect: true,
      headers: {
        Accept: 'application/json',
        Authorization: 'Bearer ' + token
      }
    }).always(finish);
  };

  KV.paginateArray = function (rows, page, perPage) {
    const list = Array.isArray(rows) ? rows : [];
    const size = Math.max(1, Number(perPage) || DEFAULT_PER_PAGE);
    const total = list.length;
    const lastPage = Math.max(1, Math.ceil(total / size));
    const current = Math.min(Math.max(1, Number(page) || 1), lastPage);
    const start = (current - 1) * size;
    const items = list.slice(start, start + size);
    return {
      items: items,
      meta: {
        current_page: current,
        last_page: lastPage,
        per_page: size,
        total: total,
        from: total ? start + 1 : 0,
        to: total ? start + items.length : 0
      }
    };
  };

  KV.renderPagination = function (selector, meta, onPageChange) {
    const $el = $(selector);
    if (!$el.length) return;
    if (!meta || !meta.total) {
      $el.html('<span class="pagination-info">Showing 0 of 0</span><div class="pagination-controls"></div>');
      return;
    }

    const current = Number(meta.current_page) || 1;
    const last = Math.max(1, Number(meta.last_page) || 1);
    const perPage = Number(meta.per_page) || DEFAULT_PER_PAGE;
    const total = Number(meta.total) || 0;
    const from = meta.from != null ? Number(meta.from) : ((current - 1) * perPage + 1);
    const to = meta.to != null ? Number(meta.to) : Math.min(total, current * perPage);

    const pages = [];
    if (last <= 7) {
      for (let i = 1; i <= last; i++) pages.push(i);
    } else {
      pages.push(1);
      if (current > 3) pages.push('...');
      const start = Math.max(2, current - 1);
      const end = Math.min(last - 1, current + 1);
      for (let i = start; i <= end; i++) pages.push(i);
      if (current < last - 2) pages.push('...');
      pages.push(last);
    }

    const btns = ['<button type="button" class="page-btn" data-page="' + (current - 1) + '"' + (current <= 1 ? ' disabled' : '') + '>Prev</button>']
      .concat(pages.map(function (p) {
        if (p === '...') return '<span class="page-ellipsis">…</span>';
        return '<button type="button" class="page-btn' + (p === current ? ' active' : '') + '" data-page="' + p + '">' + p + '</button>';
      }))
      .concat(['<button type="button" class="page-btn" data-page="' + (current + 1) + '"' + (current >= last ? ' disabled' : '') + '>Next</button>']);

    $el.html(
      '<span class="pagination-info">Showing ' + from + ' to ' + to + ' of ' + total + '</span>'
      + '<div class="pagination-controls">' + btns.join('') + '</div>'
    );

    $el.off('click.kvPage').on('click.kvPage', '.page-btn:not(:disabled)', function () {
      const next = Number(this.dataset.page);
      if (next && next !== current && typeof onPageChange === 'function') {
        onPageChange(next);
      }
    });
  };
})();
