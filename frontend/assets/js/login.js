/* Sign-in validation, AJAX call and demo role picker. */
$(function () {
  const form = document.getElementById('loginForm');
  const $message = $('#formMessage');
  let users = [];
  $.getJSON('mock/users.json').done(function (data) { users = data; });

  function showError(text, field) {
    $message.attr('class', 'notice danger').text(text);
    if (field) field.focus();
  }

  $('#demo-role').on('change', function () {
    $('#open-demo').prop('disabled', !this.value);
  });

  $('#open-demo').on('click', function () {
    const user = users.find(function (u) { return u.role === $('#demo-role').val(); });
    if (!user) return;
    form.elements.email.value = user.email;
    form.elements.password.value = user.password;
    $(form).trigger('submit');
  });

  $(form).on('input', function () { $message.attr('class', '').text(''); });

  $(form).on('submit', function (e) {
    e.preventDefault();
    const email = form.elements.email.value.trim().toLowerCase();
    const password = form.elements.password.value;

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      return showError(KV.tr('Weka barua pepe sahihi.', 'Enter a valid email address.', 'Saisissez un courriel valide.'), form.elements.email);
    }
    if (!password) {
      return showError(KV.tr('Weka nenosiri.', 'Enter your password.', 'Saisissez votre mot de passe.'), form.elements.password);
    }

    KV.login(email, password)
      .done(function (data) {
        KV.setAuth(data.token, data.user);
        location.href = 'frontend/modules/dashboard/index.php';
      })
      .fail(function (xhr) {
        showError(xhr.status === 401
          ? KV.tr('Kitambulisho si sahihi.', 'These demo credentials are invalid.', 'Ces identifiants de démonstration sont incorrects.')
          : KV.tr('Imeshindikana kuingia. Jaribu tena.', 'Could not sign in. Try again.', 'Connexion impossible. Réessayez.'));
      });
  });
});
