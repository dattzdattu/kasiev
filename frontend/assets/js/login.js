/* Sign-in validation and live API authentication. */
$(function () {
  const form = document.getElementById('loginForm');
  const $message = $('#formMessage');
  const $submitBtn = $(form).find('button.primary');

  function showError(text, field) {
    $message.attr('class', 'notice danger').text(text);
    if (field) field.focus();
  }

  $(form).on('input', function () {
    $message.attr('class', '').text('');
  });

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

    $submitBtn.prop('disabled', true);

    KV.login(email, password)
      .done(function (res) {
        const payload = res && res.data ? res.data : res;
        if (!payload || !payload.token || !payload.user) {
          showError(KV.tr('Majibu ya seva si sahihi.', 'Unexpected server response.', 'Réponse serveur inattendue.'));
          return;
        }
        KV.setAuth(payload.token, payload.user);
        location.href = 'frontend/modules/dashboard/index.php';
      })
      .fail(function (xhr) {
        const err = xhr.responseJSON;
        const apiMsg = err?.errors?.email?.[0] || err?.errors?.password?.[0] || err?.message;

        if (xhr.status === 429) {
          showError(KV.tr('Majaribio mengi sana. Subiri kidogo kabla ya kujaribu tena.', 'Too many login attempts. Please wait a minute and try again.', 'Trop de tentatives. Veuillez réessayer dans une minute.'));
        } else if (xhr.status === 401 || xhr.status === 422) {
          showError(apiMsg || KV.tr('Kitambulisho si sahihi.', 'The provided credentials are incorrect.', 'Identifiants incorrects.'));
        } else {
          showError(apiMsg || KV.tr('Imeshindikana kuingia. Jaribu tena.', 'Could not sign in. Try again.', 'Connexion impossible. Réessayez.'));
        }
      })
      .always(function () {
        $submitBtn.prop('disabled', false);
      });
  });
});
