/* Runs in <head>: sends visitors who are not signed in to the login page. */
(function () {
  const tag = document.currentScript;
  const base = tag.dataset.base || '';
  const cfg = window.KV_CONFIG || {};
  window.KV = {
    loginUrl: base === 'frontend/' ? 'login.php' : base + '../login.php',
    config: cfg
  };
  const tokenKey = cfg.tokenKey || 'kasiev-token';
  const userKey = cfg.userKey || 'kasiev-user';
  const activityKey = cfg.activityKey || 'kasiev-last-activity';
  const timeoutSeconds = Number(cfg.sessionIdleTimeoutSeconds) || 1800;
  const timeoutMs = timeoutSeconds * 1000;
  let token = localStorage.getItem(tokenKey);

  function clearExpiredSession() {
    const expiredToken = token;
    token = '';
    localStorage.removeItem(tokenKey);
    localStorage.removeItem(userKey);
    localStorage.removeItem(activityKey);

    if (expiredToken) {
      const apiBase = String(cfg.apiBase || '').replace(/\/+$/, '');
      if (apiBase) {
        fetch(apiBase + '/auth/logout', {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            Authorization: 'Bearer ' + expiredToken
          },
          keepalive: true
        }).catch(function () {});
      }
    }

    fetch(base + 'includes/auth-session.php', {
      method: 'POST',
      body: new URLSearchParams({ token: '' }),
      keepalive: true
    }).catch(function () {});
    location.replace(KV.loginUrl);
  }

  if (token) {
    let lastActivity = Number(localStorage.getItem(activityKey));
    if (!Number.isFinite(lastActivity) || lastActivity <= 0) {
      lastActivity = Date.now();
      localStorage.setItem(activityKey, String(lastActivity));
    }

    function checkSessionTimeout() {
      const latestActivity = Number(localStorage.getItem(activityKey)) || lastActivity;
      lastActivity = latestActivity;
      if (Date.now() - latestActivity >= timeoutMs) {
        clearExpiredSession();
      }
    }

    let lastActivityWrite = 0;
    function recordActivity() {
      checkSessionTimeout();
      if (!token) return;

      const now = Date.now();
      if (now - lastActivityWrite < 5000) return;
      lastActivityWrite = now;
      lastActivity = now;
      localStorage.setItem(activityKey, String(now));
    }

    ['click', 'keydown', 'pointerdown', 'scroll', 'touchstart'].forEach(function (eventName) {
      document.addEventListener(eventName, recordActivity, { passive: true });
    });
    window.addEventListener('storage', function (event) {
      if (event.key === activityKey) checkSessionTimeout();
      if (event.key === tokenKey && !event.newValue) location.replace(KV.loginUrl);
    });
    window.setInterval(checkSessionTimeout, Math.min(timeoutMs, 15000));
    checkSessionTimeout();
  }

  if (token && /login\.php$/.test(location.pathname)) {
    location.replace('frontend/modules/dashboard/index.php');
  }
  if (tag.dataset.public !== '1' && !token) {
    location.replace(KV.loginUrl);
  }
})();
