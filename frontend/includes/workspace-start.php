<?php
$base = $base ?? '../../';
$title = $title ?? 'Workspace';
$activePage = $activePage ?? 'dashboard';
$crumb = $crumb ?? $title;
$actionsHtml = $actionsHtml ?? '';
$isListing = $isListing ?? false;
$isEditor = $isEditor ?? false;
$isDashboard = $isDashboard ?? false;
$guideHtml = $guideHtml ?? '';
$bannerImage = $bannerImage ?? ($base . 'assets/images/hero.webp');

include __DIR__ . '/header.php';

$navGroups = [
  'Commercial' => [
    ['key' => 'agents', 'label' => 'Agent applications', 'href' => $base . 'modules/agents/list.php', 'icon' => '◎'],
    ['key' => 'vehicles', 'label' => 'Vehicle inventory', 'href' => $base . 'modules/vehicles/list.php', 'icon' => '◈'],
    ['key' => 'quotes', 'label' => 'Quotations', 'href' => $base . 'modules/quotes/list.php', 'icon' => '▤'],
    ['key' => 'sales', 'label' => 'Sales orders', 'href' => $base . 'modules/sales/list.php', 'icon' => '▣'],
    ['key' => 'invoices', 'label' => 'Invoices', 'href' => $base . 'modules/invoices/list.php', 'icon' => '◩'],
  ],
  'Leasing' => [
    ['key' => 'drivers', 'label' => 'Drivers and verification', 'href' => $base . 'modules/drivers/list.php', 'icon' => '♙'],
    ['key' => 'agreements', 'label' => 'Lease agreements', 'href' => $base . 'modules/agreements/list.php', 'icon' => '▧'],
    ['key' => 'handovers', 'label' => 'Vehicle handovers', 'href' => $base . 'modules/handovers/list.php', 'icon' => '⇄'],
    ['key' => 'clearance', 'label' => 'Clearance and ownership', 'href' => $base . 'modules/clearance/list.php', 'icon' => '✓'],
    ['key' => 'contracts', 'label' => 'ENERSCI–Agent contracts', 'href' => $base . 'modules/contracts/list.php', 'icon' => '▤'],
  ],
  'Finance' => [
    ['key' => 'installments', 'label' => 'Instalment schedule', 'href' => $base . 'modules/installments/list.php', 'icon' => '◷'],
    ['key' => 'payments', 'label' => 'Payments and receipts', 'href' => $base . 'modules/payments/list.php', 'icon' => '▰'],
    ['key' => 'reconciliation', 'label' => 'Reconciliation', 'href' => $base . 'modules/reconciliation/list.php', 'icon' => '≋'],
    ['key' => 'arrears', 'label' => 'Arrears and recovery', 'href' => $base . 'modules/arrears/list.php', 'icon' => '⚑'],
  ],
  'Reports' => [
    ['key' => 'reports', 'label' => 'Reports', 'href' => $base . 'modules/reports/list.php', 'icon' => '↗', 'permission' => 'manage_organisations'],
  ],
  'Administration' => [
    ['key' => 'support', 'label' => 'Support tickets', 'href' => $base . 'modules/support/list.php', 'icon' => '◌'],
    ['key' => 'masters', 'label' => 'Master data', 'href' => $base . 'modules/masters/list.php', 'icon' => '▤'],
    ['key' => 'users', 'label' => 'Users', 'href' => $base . 'modules/users/list.php', 'icon' => '♙'],
    ['key' => 'audit', 'label' => 'Audit trail', 'href' => $base . 'modules/audit/list.php', 'icon' => '≡'],
    ['key' => 'access-control', 'label' => 'Access controls', 'href' => $base . 'modules/access-control/list.php', 'icon' => '⚙', 'permission' => 'manage_organisations'],
    ['key' => 'notification-settings', 'label' => 'Notification templates', 'href' => $base . 'modules/notifications/settings.php', 'icon' => '✉', 'permission' => 'manage_organisations'],
  ],
];

$mainClass = 'content ops-content'
  . ($isEditor ? ' ops-edit' : '')
  . ($isDashboard ? ' ops-dashboard' : '');
?>
<div class="app-loading-overlay is-visible" id="appLoadingOverlay" role="status" aria-live="polite" aria-atomic="true"
  aria-label="Loading workspace data">
  <div class="app-loading-card">
    <span class="app-loading-spinner" aria-hidden="true"></span>
    <span>Loading your workspace...</span>
  </div>
</div>
<div class="layout ops-layout">
  <aside class="side" id="ops-sidebar" aria-label="Main navigation">
    <a href="<?= $base ?>modules/dashboard/index.php" aria-label="KasiEV">
      <img class="brand" src="<?= $base ?>assets/images/brand.webp" alt="KasiEV">
    </a>

    <a class="side-link <?= $activePage === 'dashboard' ? 'active' : '' ?>"
      href="<?= $base ?>modules/dashboard/index.php">◫ &nbsp; Dashboard</a>

    <?php foreach ($navGroups as $groupName => $items):
      $groupOpen = false;
      foreach ($items as $it) {
        if ($it['key'] === $activePage) {
          $groupOpen = true;
          break;
        }
      }
      ?>
      <details <?= $groupOpen ? 'open' : '' ?>>
        <summary><?= htmlspecialchars($groupName) ?></summary>
        <?php foreach ($items as $item): ?>
          <a class="side-link <?= $activePage === $item['key'] ? 'active' : '' ?>" <?= isset($item['permission'])
                    ? 'data-perm-code="' . htmlspecialchars($item['permission']) . '"'
                    : 'data-perm-module="' . htmlspecialchars($item['key']) . '"' ?> href="<?= htmlspecialchars($item['href']) ?>"><?= $item['icon'] ?>
            &nbsp; <?= htmlspecialchars($item['label']) ?></a>
        <?php endforeach; ?>
      </details>
    <?php endforeach; ?>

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
        <div class="notif-wrap" id="notifWrap">
          <button type="button" class="notif-bell" id="notifBellBtn" aria-label="Notifications" title="Notifications">
            <span aria-hidden="true">🔔</span>
            <span class="notif-badge" id="notifBadge" hidden>0</span>
          </button>
          <div class="notif-menu" id="notifMenu" hidden>
            <div class="notif-menu-head">
              <strong>Notifications</strong>
              <button type="button" id="notifMarkAllBtn">Mark all read</button>
            </div>
            <div class="notif-menu-list" id="notifList">
              <div class="notif-empty">No notifications yet.</div>
            </div>
          </div>
        </div>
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
            <div>
              <h1><?= htmlspecialchars($title) ?></h1>
            </div>
            <div class="row ops-heading-actions"><?= $actionsHtml ?></div>
          </div>
        </div>
      <?php else: ?>
        <div class="ops-heading">
          <div>
            <h1><?= htmlspecialchars($title) ?></h1>
          </div>
          <div class="row ops-heading-actions"><?= $actionsHtml ?></div>
        </div>
      <?php endif; ?>

      <div class="grid<?= $guideHtml ? ' detail-grid' : '' ?>">
        <div class="main">