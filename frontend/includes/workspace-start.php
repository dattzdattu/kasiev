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

require_once __DIR__ . '/config.php';
$moduleApiUrl = rtrim($kvConfig['apiBase'] ?? '', '/') . '/public/workspace/modules';
$serverPermissions = null;
$serverToken = (string) ($_SESSION['kasiev_api_token'] ?? '');
if ($serverToken !== '') {
    $tokenFingerprint = hash('sha256', $serverToken);
    $permissionCache = $_SESSION['kasiev_auth_permissions'] ?? null;
    $permissionCacheIsFresh = is_array($permissionCache)
        && ($permissionCache['token'] ?? '') === $tokenFingerprint
        && isset($permissionCache['cached_at'])
        && time() - (int) $permissionCache['cached_at'] < 60
        && is_array($permissionCache['permissions'] ?? null);

    if ($permissionCacheIsFresh) {
        $serverPermissions = $permissionCache['permissions'];
    } else {
        $authContext = stream_context_create(['http' => [
            'method' => 'GET',
            'header' => "Accept: application/json\r\nAuthorization: Bearer " . $serverToken . "\r\n",
            'timeout' => 3,
            'ignore_errors' => true,
        ]]);
        $authResponse = @file_get_contents(rtrim($kvConfig['apiBase'] ?? '', '/') . '/auth/me', false, $authContext);
        $authPayload = is_string($authResponse) ? json_decode($authResponse, true) : null;
        if (isset($authPayload['data']) && is_array($authPayload['data'])) {
            $serverPermissions = is_array($authPayload['data']['permissions'] ?? null)
                ? $authPayload['data']['permissions']
                : [];
            $_SESSION['kasiev_auth_permissions'] = [
                'token' => $tokenFingerprint,
                'cached_at' => time(),
                'permissions' => $serverPermissions,
            ];
        } else {
            unset($_SESSION['kasiev_api_token'], $_SESSION['kasiev_auth_permissions']);
            $serverToken = '';
        }
    }
}
$moduleResponse = false;
if ($moduleApiUrl !== '/public/workspace/modules') {
    $moduleContext = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "Accept: application/json\r\n",
            'timeout' => 3,
            'ignore_errors' => true,
        ],
    ]);
    $moduleResponse = @file_get_contents($moduleApiUrl, false, $moduleContext);
}
$modulePayload = is_string($moduleResponse) ? json_decode($moduleResponse, true) : null;
$workspaceModules = $modulePayload['data']['modules'] ?? [];
if (is_array($workspaceModules) && $workspaceModules !== []) {
    $_SESSION['kasiev_workspace_modules'] = $workspaceModules;
} else {
    $cachedModules = $_SESSION['kasiev_workspace_modules'] ?? [];
    $workspaceModules = is_array($cachedModules) ? $cachedModules : [];
}
$moduleGroups = [];
foreach ($workspaceModules as $workspaceModule) {
    if (! is_array($workspaceModule) || empty($workspaceModule['menu']) || empty($workspaceModule['href'])) {
        continue;
    }
    if (is_array($serverPermissions)) {
        $moduleKey = (string) ($workspaceModule['key'] ?? '');
        $requiredPermission = (string) ($workspaceModule['required_permission'] ?? '');
        $allowed = in_array('manage_organisations', $serverPermissions, true)
            || ($requiredPermission !== '' && in_array($requiredPermission, $serverPermissions, true))
            || ($requiredPermission === '' && in_array($moduleKey . '.read', $serverPermissions, true));
        if (! $allowed) {
            continue;
        }
    }
    $moduleGroups[$workspaceModule['menu']][] = $workspaceModule;
}

include __DIR__ . '/header.php';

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
  <aside class="side" id="ops-sidebar" aria-label="Main navigation" data-active-page="<?= htmlspecialchars($activePage) ?>" data-frontend-base="<?= htmlspecialchars($base) ?>">
    <a href="<?= $base ?>modules/dashboard/index.php" aria-label="KasiEV">
      <img class="brand" src="<?= $base ?>assets/images/brand.webp" alt="KasiEV">
    </a>

    <a class="side-link <?= $activePage === 'dashboard' ? 'active' : '' ?>"
      href="<?= $base ?>modules/dashboard/index.php">◫ &nbsp; Dashboard</a>

    <?php foreach ($moduleGroups as $groupName => $groupModules):
      $groupIsOpen = false;
      foreach ($groupModules as $groupModule) {
          if (($groupModule['key'] ?? '') === $activePage) {
              $groupIsOpen = true;
              break;
          }
      }
    ?>
      <details <?= $groupIsOpen ? 'open' : '' ?>>
          <summary data-i18n-text="<?= htmlspecialchars($groupName, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($groupName, ENT_QUOTES, 'UTF-8') ?></summary>
        <?php foreach ($groupModules as $workspaceModule):
          $moduleKey = (string) ($workspaceModule['key'] ?? '');
          $requiredPermission = (string) ($workspaceModule['required_permission'] ?? '');
          $moduleUrl = rtrim($base, '/') . '/' . ltrim((string) $workspaceModule['href'], '/');
          $modulePermissionAttribute = $requiredPermission === ''
              ? 'data-perm-module="' . htmlspecialchars($moduleKey, ENT_QUOTES, 'UTF-8') . '"'
              : 'data-perm-code="' . htmlspecialchars($requiredPermission, ENT_QUOTES, 'UTF-8') . '"';
        ?>
          <a class="side-link <?= $moduleKey === $activePage ? 'active' : '' ?>"
             <?= $modulePermissionAttribute ?>
             href="<?= htmlspecialchars($moduleUrl, ENT_QUOTES, 'UTF-8') ?>"><span aria-hidden="true"><?= htmlspecialchars((string) ($workspaceModule['icon'] ?? '•'), ENT_QUOTES, 'UTF-8') ?></span> &nbsp; <span data-i18n-text="<?= htmlspecialchars((string) ($workspaceModule['label'] ?? $moduleKey), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) ($workspaceModule['label'] ?? $moduleKey), ENT_QUOTES, 'UTF-8') ?></span></a>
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
              <div class="notif-empty">Open notifications to load recent updates.</div>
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
