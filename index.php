<?php
$base = 'frontend/';
$title = 'Home';
$public = true;
include 'frontend/includes/header.php';
?>
<div id="app">
<header class="top site-top">
<a href="index.php" aria-label="KasiEV">
<img class="brand" src="frontend/assets/images/brand.webp" alt="Kasi EV, powered by ENERSCI Ltd">
</a>
<nav class="product-nav" aria-label="Urambazaji">
<a href="#platform" data-section="platform">Jukwaa</a><a href="#how" data-section="how">Jinsi inavyofanya kazi</a><a href="#teams" data-section="teams">Nafasi za kazi</a>
</nav>
<div class="tools">
<select id="language" aria-label="Language">
<option value="0" selected="">🇹🇿 &nbsp; Kiswahili</option>
<option value="1">🇬🇧 &nbsp; English</option>
<option value="2">🇫🇷 &nbsp; Français</option>
</select>
<button type="button" class="mint" data-act="go" data-route="#login" title="">Ingia</button>
</div>
</header>
<main class="public-home">
<div class="public-hero">
<picture class="mobility-photo">
<img class="" src="frontend/assets/images/hero.webp" alt="">
</picture>
<div class="shell hero">
<section class="pitch">
<div class="eyebrow">Uhamaji wa umeme · Tanzania</div>
<h1>Ufadhili wa magari.<br>
<em>Umiliki kwa awamu.</em>
</h1>
<p>KasiEV inaunganisha mauzo ya ENERSCI, ukodishaji wa magari kwa madereva, makusanyo na usimamizi wa magari katika mfumo mmoja.</p>
<div class="row">
<a class="ghost" href="driver-apply.php" style="display:inline-flex;align-items:center;text-decoration:none;">Sajili dereva</a>
<button type="button" class="mint" data-act="go" data-route="#login" title="">Ingia →</button>
<a class="ghost" href="agent-apply.php" style="display:inline-flex;align-items:center;text-decoration:none;">Omba kuwa wakala</a>
</div>
</section>
</div>
</div>
<div class="strip">
<strong>ENERSCI · Tanzania</strong><span>Mauzo → Ukodishaji → Malipo → Umiliki</span><span>Kiswahili · English · Français</span>
</div>
<section class="section shell" id="platform">
<div class="eyebrow">KasiEV</div>
<h2>Safari nzima ya gari</h2>
<div class="cards">
<article class="card">
<img class="" src="frontend/assets/images/person0.webp" alt="">
<div>
<h3>Maombi ya mawakala</h3>
<p>Hakiki mawakala na uza magari ya umeme.</p>
</div>
</article>
<article class="card">
<img class="" src="frontend/assets/images/person1.webp" alt="">
<div>
<h3>Mikataba ya kukodisha</h3>
<p>Sajili madereva, saini mikataba na kabidhi magari.</p>
</div>
</article>
<article class="card">
<img class="" src="frontend/assets/images/person2.webp" alt="">
<div>
<h3>Malipo na risiti</h3>
<p>Fuatilia awamu, linganisha malipo na toa risiti.</p>
</div>
</article>
<article class="card">
<img class="" src="frontend/assets/images/hero.webp" alt="">
<div>
<h3>Ramani ya magari</h3>
<p>Simamia magari, huduma na uhamisho wa umiliki.</p>
</div>
</article>
</div>
</section>
<section class="section home-how" id="how">
<div class="shell">
<div class="section-title">
<div class="eyebrow">ENERSCI</div>
<h2>Jinsi inavyofanya kazi</h2>
</div>
<div class="cards journey">
<article class="panel">
<div class="journey-icon">
<span>◎</span><small>01</small>
</div>
<h3>Thibitisha na uza</h3>
<p class="muted">Hakiki ombi la wakala. Andaa nukuu, hifadhi gari na thibitisha mauzo.</p>
</article>
<article class="panel">
<div class="journey-icon">
<span>▧</span><small>02</small>
</div>
<h3>Saini na kabidhi</h3>
<p class="muted">Hakiki dereva, idhinisha mkataba na rekodi ushahidi wa makabidhiano.</p>
</article>
<article class="panel">
<div class="journey-icon">
<span>▰</span><small>03</small>
</div>
<h3>Kusanya na linganisha</h3>
<p class="muted">Fuatilia awamu, linganisha taarifa na toa risiti.</p>
</article>
<article class="panel">
<div class="journey-icon">
<span>✓</span><small>04</small>
</div>
<h3>Funga na hamisha</h3>
<p class="muted">Hakiki salio, andaa hati na uhamishe umiliki.</p>
</article>
</div>
</div>
</section>
 <section class="section shell" id="teams">
<div class="section-title">
<div class="eyebrow">KasiEV</div>
<h2>Nafasi za kazi</h2>
</div>
<div class="cards personas">
<article class="card">
<img class="" src="frontend/assets/images/person3.webp" alt="">
<div>
<h3>Uongozi wa ENERSCI</h3>
<p>Idhini, fedha na shughuli za magari.</p>
</div>
</article>
<article class="card">
<img class="" src="frontend/assets/images/person1.webp" alt="">
<div>
<h3>Mkurugenzi / Meneja wa wakala</h3>
<p>Magari, madereva na makabidhiano.</p>
</div>
</article>
<article class="card">
<img class="" src="frontend/assets/images/person2.webp" alt="">
<div>
<h3>Dereva</h3>
<p>Gari lako, ratiba na risiti.</p>
</div>
</article>
</div>
</section>
 <section class="home-fleet dark">
<div class="section shell fleet-grid">
<div>
<div class="section-title">
<div class="eyebrow">Tanzania</div>
<h2>Magari na uendeshaji</h2>
<p class="muted">Fuatilia betri, matengenezo, maeneo ya uendeshaji na arifa kutoka kwenye dashibodi.</p>
</div>
<div class="home-stats">
<div>
<b>2,440</b><span>Magari ya mfano</span>
</div>
<div>
<b>24</b><span>Miezi ya data</span>
</div>
<div>
<b>3</b><span>Lugha</span>
</div>
</div>
</div>
<div class="product-stage">
<div class="product-window">
<div class="product-bar">
<span>KasiEV <small>· ENERSCI</small>
</span><span class="product-dots" aria-hidden="true">•••</span>
</div>
<div class="product-cover" role="img" aria-label="Magari ya umeme ya KasiEV">
</div>
<div class="product-body">
<h2>Muhtasari wa uendeshaji</h2>
<div class="product-grid">
<div>
<span aria-hidden="true">◈</span><strong>Orodha ya magari</strong>
</div>
<div>
<span aria-hidden="true">▧</span><strong>Mikataba ya kukodisha</strong>
</div>
<div>
<span aria-hidden="true">▰</span><strong>Malipo na risiti</strong>
</div>
<div>
<span aria-hidden="true">⌖</span><strong>Ramani ya magari</strong>
</div>
</div>
</div>
</div>
</div>
</div>
</section>
 <section class="section shell">
<div class="section-title">
<div class="eyebrow">
</div>
<h2>Maswali ya kawaida</h2>
</div>
<div class="faq">
<details>
<summary>Ninawezaje kuingia?</summary>
<p>Chagua Ingia, kisha chagua jukumu la onyesho.</p>
</details>
<details>
<summary>Wakala anaanzia wapi?</summary>
<p>Jaza ombi la wakala kwenye ukurasa huu.</p>
</details>
<details>
<summary>Naweza kuona malipo na GPS?</summary>
<p>Chagua jukumu la fedha au usimamizi wa magari.</p>
</details>
</div>
</section>
 <section class="section dark final-cta">
<h2>Fungua nafasi yako ya kazi</h2>
<button type="button" class="mint" data-act="go" data-route="#login" title="">Ingia →</button>
</section>
</main>
<footer class="footer">© 2026 KasiEV by ENERSCI · Onyesho · Data za mfano</footer>
</div>
<div id="toast" role="status"></div>
<?php include 'frontend/includes/footer.php'; ?>
</body>
</html>
