/* Shared functions. Set USE_MOCK to false when the API is ready. */
(function () {
  const USE_MOCK = true;
  const API = 'api/v1';

  KV.login = function (email, password) {
    if (!USE_MOCK) {
      return $.ajax({
        url: API + '/auth/login',
        method: 'POST',
        contentType: 'application/json',
        dataType: 'json',
        data: JSON.stringify({ email: email, password: password })
      });
    }
    return $.getJSON('mock/users.json').then(function (users) {
      const user = users.find(function (u) { return u.email === email && u.password === password; });
      if (user) return { token: 'demo-token', user: { name: user.name, role: user.role } };
      return $.Deferred().reject({ status: 401 });
    });
  };

  KV.setAuth = function (token, user) {
    localStorage.setItem('kasiev-token', token);
    localStorage.setItem('kasiev-user', JSON.stringify(user));
  };

  KV.logout = function () {
    localStorage.removeItem('kasiev-token');
    localStorage.removeItem('kasiev-user');
    location.href = KV.loginUrl;
  };
})();
