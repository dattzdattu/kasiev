<?php
$base = 'frontend/';
$title = 'Sign In';
$public = true;
include 'frontend/includes/header.php';
?>
<div id="app">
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
    <main class="access-page">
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
                <p class="muted">Tumia akaunti yako au chagua jukumu la onyesho.</p>
                <form id="loginForm" novalidate>
                    <div class="fields">
                        <label>Barua pepe<input autocomplete="username" type="email" required="" name="email">
                        </label>
                        <label>Nenosiri<input autocomplete="current-password" type="password" required="" name="password">
                        </label>
                    </div>
                    <div class="row">
                        <button class="primary">Ingia →</button>
                        <button type="button" class="inline" data-act="go" data-route="#forgot" title="">Umesahau nenosiri?</button>
                    </div>
                    <p id="formMessage" role="alert">
                    </p>
                </form>
                <div class="demo-picker">
                    <label for="demo-role">Jukumu la onyesho</label>
                    <select id="demo-role">
                        <option value="">Chagua jukumu</option>
                        <optgroup label="ENERSCI">
                            <option value="admin">Msimamizi mkuu</option>
                            <option value="management">Uongozi wa ENERSCI</option>
                            <option value="commercial">Afisa wa mauzo</option>
                            <option value="reviewer">Afisa wa uhakiki</option>
                            <option value="finance">Afisa wa fedha</option>
                            <option value="fleet">Msimamizi wa magari</option>
                            <option value="support">Afisa wa msaada</option>
                            <option value="auditor">Mkaguzi</option>
                        </optgroup>
                        <optgroup label="Mawakala na madereva">
                            <option value="agent">Mkurugenzi / Meneja wa wakala</option>
                            <option value="driver">Dereva</option>
                        </optgroup>
                    </select>
                    <button type="button" class="primary" data-act="role" id="open-demo" data-role="" disabled="">Fungua onyesho ↗</button>
                </div>
            </section>
        </div>
        <nav class="access-links" aria-label="Usajili">
            <button type="button" class="inline" data-act="go" data-route="#" title="">← Mwanzo</button>
            <button type="button" class="inline" data-act="go" data-route="#apply" title="">Omba kuwa wakala</button>
            <button type="button" class="inline" data-act="go" data-route="#driver-apply" title="">Sajili dereva</button>
        </nav>
    </main>
</div>
<div id="toast" role="status"></div>
<?php include 'frontend/includes/footer.php'; ?>
<script src="frontend/assets/js/login.js"></script>
</body>

</html>