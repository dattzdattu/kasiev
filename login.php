<?php
$base = 'frontend/';
$title = 'Sign In';
$public = true;
include 'frontend/includes/header.php';
?>
<div id="app" class="login-page">
    <header class="top site-top">
        <a href="index.php" aria-label="KasiEV">
            <img class="brand" src="frontend/assets/images/brand.webp" alt="Kasi EV, powered by ENERSCI Ltd">
        </a>
        <div class="tools">
            <select id="language" aria-label="Language">
                <option value="0" selected="">🇹🇿 &nbsp; Kiswahili</option>
                <option value="1">🇬🇧 &nbsp; English</option>
                <option value="2">🇫🇷 &nbsp; Français</option>
            </select>
        </div>
    </header>
    <main class="access-page login-access">
        <div class="access-shell">
            <section class="access-story">
                <div class="eyebrow">KasiEV · ENERSCI</div>
                <h2>Ufadhili na uendeshaji wa magari pamoja.</h2>
                <div class="access-story-links">
                    <span>
                        <b aria-hidden="true">▧</b> Mikataba</span><span>
                        <b aria-hidden="true">▰</b> Makusanyo</span><span>
                        <b aria-hidden="true">⌖</b> Magari na GPS</span>
                </div>
            </section>
            <section class="access-card">
                <h1>Ingia katika nafasi yako</h1>
                <p class="muted">Tumia akaunti yako.</p>
                <form id="loginForm" novalidate>
                    <div class="fields">
                        <label>Barua pepe<input autocomplete="username" type="email" required="" name="email">
                        </label>
                        <label>Nenosiri
                            <span class="pw-wrap" style="position:relative;display:block;">
                                <input autocomplete="current-password" type="password" required="" name="password" style="padding-right:38px;">
                                <button type="button" class="pw-toggle" aria-label="Show password" style="position:absolute;right:8px;top:50%;transform:translateY(-50%);border:0;background:transparent;padding:4px;min-height:0;cursor:pointer;color:#53657a;display:inline-flex;align-items:center;">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </span>
                        </label>
                    </div>
                    <div class="row">
                        <button class="primary">Ingia →</button>
                        <button type="button" class="inline" data-act="go" data-route="#forgot" title="">Umesahau nenosiri?</button>
                    </div>
                    <p id="formMessage" role="alert">
                    </p>
                </form>
            </section>
        </div>
        <nav class="access-links" aria-label="Usajili">
            <button type="button" class="inline" data-act="go" data-route="#" title="">← Mwanzo</button>
            <a class="inline" href="agent-apply.php" style="color:#fff;text-decoration:none;">Omba kuwa wakala</a>
            <a class="inline" href="driver-apply.php" style="color:#fff;text-decoration:none;">Sajili dereva</a>
        </nav>
    </main>
</div>
<div class="app-loading-overlay" id="loginLoadingOverlay" role="status" aria-live="polite" aria-atomic="true" aria-label="Signing in" hidden>
  <div class="app-loading-card"><span class="app-loading-spinner" aria-hidden="true"></span><span>Signing in...</span></div>
</div>
<div id="toast" role="status"></div>
<?php include 'frontend/includes/footer.php'; ?>
<script src="frontend/assets/js/login.js"></script>
<script>
$(document).on('click', '.pw-toggle', function () {
  const $wrap = $(this).closest('.pw-wrap');
  const $inp = $wrap.find('input');
  const show = $inp.attr('type') === 'password';
  $inp.attr('type', show ? 'text' : 'password');
  $(this).attr('aria-label', show ? 'Hide password' : 'Show password');
  $(this).html(show
    ? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>'
    : '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>');
});
</script>
</body>

</html>
