/* Buttons and menu links shared by the home and sign-in pages. */
(function () {
  const PAGES = { '#': 'index.php', '#login': 'login.php' };
  let timer;

  $(document).on('click', '[data-act="go"]', function () {
    const page = PAGES[this.dataset.route];
    if (page) {
      location.href = page;
      return;
    }
    $('#toast').text(KV.tr('Ukurasa huu bado haujajengwa.', 'This page is not built yet.', 'Cette page n’est pas encore créée.'));
    clearTimeout(timer);
    timer = setTimeout(function () { $('#toast').text(''); }, 3000);
  });

  $(document).on('click', '[data-section]', function (e) {
    e.preventDefault();
    document.getElementById(this.dataset.section).scrollIntoView({ behavior: 'smooth' });
  });
})();
