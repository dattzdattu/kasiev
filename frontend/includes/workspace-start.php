<?php
$base        = $base ?? '../../';
$title       = $title ?? 'Workspace';
$activePage  = $activePage ?? 'dashboard';
$crumb       = $crumb ?? $title;
$actionsHtml = $actionsHtml ?? '';
$isListing   = $isListing ?? false;
$isEditor    = $isEditor ?? false;
$isDashboard = $isDashboard ?? false;
$guideHtml   = $guideHtml ?? '';
$bannerImage = $bannerImage ?? ($base . 'assets/images/hero.webp');

include __DIR__ . '/header.php';

$navGroups = [
    'Commercial' => [
        ['key' => 'agents',   'label' => 'Agent applications', 'href' => $base . 'modules/agents/list.php',   'icon' => '◎'],
        ['key' => 'vehicles', 'label' => 'Vehicle inventory',  'href' => $base . 'modules/vehicles/list.php', 'icon' => '◈'],
        ['key' => 'quotes',   'label' => 'Quotations',         'href' => $base . 'modules/quotes/list.php',   'icon' => '▤'],
        ['key' => 'sales',    'label' => 'Sales orders',       'href' => $base . 'modules/sales/list.php',    'icon' => '▣'],
        ['key' => 'invoices', 'label' => 'Invoices',           'href' => $base . 'modules/invoices/list.php', 'icon' => '◩'],
    ],
    'Leasing' => [
        ['key' => 'drivers',    'label' => 'Drivers and verification', 'href' => $base . 'modules/drivers/list.php',    'icon' => '♙'],
        ['key' => 'agreements', 'label' => 'Lease agreements',         'href' => $base . 'modules/agreements/list.php', 'icon' => '▧'],
        ['key' => 'handovers',  'label' => 'Vehicle handovers',        'href' => $base . 'modules/handovers/list.php',  'icon' => '⇄'],
        ['key' => 'clearance',  'label' => 'Clearance and ownership',  'href' => $base . 'modules/clearance/list.php',  'icon' => '✓'],
        ['key' => 'contracts',  'label' => 'ENERSCI–Agent contracts',  'href' => $base . 'modules/contracts/list.php',  'icon' => '▤'],
    ],
    'Finance' => [
        ['key' => 'installments',   'label' => 'Instalment schedule',   'href' => $base . 'modules/installments/list.php',   'icon' => '◷'],
        ['key' => 'payments',       'label' => 'Payments and receipts', 'href' => $base . 'modules/payments/list.php',       'icon' => '▰'],
        ['key' => 'reconciliation', 'label' => 'Reconciliation',        'href' => $base . 'modules/reconciliation/list.php', 'icon' => '≋'],
        ['key' => 'arrears',        'label' => 'Arrears and recovery',  'href' => $base . 'modules/arrears/list.php',        'icon' => '⚑'],
    ],
    'Administration' => [
        ['key' => 'support', 'label' => 'Support tickets', 'href' => $base . 'modules/support/list.php', 'icon' => '◌'],
        ['key' => 'masters', 'label' => 'Master data',     'href' => $base . 'modules/masters/list.php', 'icon' => '▤'],
        ['key' => 'users',   'label' => 'Users',           'href' => $base . 'modules/users/list.php',   'icon' => '♙'],
        ['key' => 'audit',   'label' => 'Audit trail',     'href' => $base . 'modules/audit/list.php',   'icon' => '≡'],
    ],
];

$mainClass = 'content ops-content'
    . ($isEditor ? ' ops-edit' : '')
    . ($isDashboard ? ' ops-dashboard' : '');
?>
<div class="layout ops-layout">
  <aside class="side" id="ops-sidebar" aria-label="Main navigation">
    <a href="<?= $base ?>modules/dashboard/index.php" aria-label="KasiEV">
      <img class="brand" src="<?= $base ?>assets/images/brand.webp" alt="KasiEV">
    </a>
    <div class="sideRole" id="side-role">ENERSCI Super Admin</div>

    <button
      type="button"
      class="<?= $activePage === 'dashboard' ? 'active' : '' ?>"
      onclick="location.href='<?= $base ?>modules/dashboard/index.php'"
    >◫ &nbsp; Dashboard</button>

    <?php foreach ($navGroups as $groupName => $items):
      $groupOpen = false;
      foreach ($items as $it) {
        if ($it['key'] === $activePage) { $groupOpen = true; break; }
      }
    ?>
      <details <?= $groupOpen ? 'open' : '' ?>>
        <summary><?= htmlspecialchars($groupName) ?></summary>
        <?php foreach ($items as $item): ?>
          <button
            type="button"
            class="<?= $activePage === $item['key'] ? 'active' : '' ?>"
            onclick="location.href='<?= htmlspecialchars($item['href']) ?>'"
          ><?= $item['icon'] ?> &nbsp; <?= htmlspecialchars($item['label']) ?></button>
        <?php endforeach; ?>
      </details>
    <?php endforeach; ?>

    <button
      type="button"
      class="<?= $activePage === 'reports' ? 'active' : '' ?>"
      onclick="location.href='<?= $base ?>modules/reports/list.php'"
    >↗ &nbsp; Reports</button>
    <button
      type="button"
      class="<?= $activePage === 'access-control' ? 'active' : '' ?>"
      onclick="location.href='<?= $base ?>modules/access-control/list.php'"
    >⚿ &nbsp; Access controls</button>
  </aside>

  <div class="workspace">
    <header class="bar ops-bar">
      <button type="button" class="mobileMenu" id="mobileMenu" aria-label="Menu">☰</button>
      <div class="ops-crumb">
        <?php if ($activePage === 'dashboard'): ?>
          <strong>KasiEV</strong>
        <?php else: ?>
          <a class="crumb" href="<?= $base ?>modules/dashboard/index.php">Dashboard</a>
          <span aria-hidden="true">/</span>
          <span><?= htmlspecialchars($crumb) ?></span>
        <?php endif; ?>
      </div>
      <div class="tools">
        <span class="demo-label" id="header-user-name">ENERSCI · Tanzania</span>
        <select id="language" aria-label="Language">
          <option value="0" selected>🇹🇿 &nbsp; Kiswahili</option>
          <option value="1">🇬🇧 &nbsp; English</option>
          <option value="2">🇫🇷 &nbsp; Français</option>
        </select>
        <button type="button" id="logout">Sign out</button>
      </div>
    </header>

    <main id="workspace-main" class="<?= $mainClass ?>">
      <?php if ($isListing): ?>
        <div class="listing-banner">
          <img class="listing-image" src="<?= htmlspecialchars($bannerImage) ?>" alt="">
          <div class="listing-banner-content">
            <div><h1><?= htmlspecialchars($title) ?></h1></div>
            <div class="row ops-heading-actions"><?= $actionsHtml ?></div>
          </div>
        </div>
      <?php else: ?>
        <div class="ops-heading">
          <div><h1><?= htmlspecialchars($title) ?></h1></div>
          <div class="row ops-heading-actions"><?= $actionsHtml ?></div>
        </div>
      <?php endif; ?>

      <div class="grid<?= $guideHtml ? ' detail-grid' : '' ?>">
        <div class="main">
