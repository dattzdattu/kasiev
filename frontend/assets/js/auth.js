/* Runs in <head>: sends visitors who are not signed in to the login page. */
(function () {
  const tag = document.currentScript;
  const base = tag.dataset.base || '';
  window.KV = {
    loginUrl: base === 'frontend/' ? 'login.php' : base + '../login.php'
  };
  const token = localStorage.getItem('kasiev-token');
  if (token && /login\.php$/.test(location.pathname)) {
    location.replace('frontend/modules/dashboard/index.php');
  }
  if (tag.dataset.public !== '1' && !token) {
    location.replace(KV.loginUrl);
  }
})();
