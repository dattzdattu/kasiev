<?php
$base       = '../../';
$title      = 'Access controls';
$activePage = 'access-control';
$crumb      = 'Administration';

$rolesList = [
    'admin'      => ['title' => 'ENERSCI Super Admin',       'scope' => 'Organisation records in authorised modules'],
    'management' => ['title' => 'ENERSCI Management',        'scope' => 'Organisation records in authorised modules'],
    'commercial' => ['title' => 'Sales Officer',             'scope' => 'Organisation records in authorised modules'],
    'reviewer'   => ['title' => 'Verification Officer',      'scope' => 'Organisation records in authorised modules'],
    'finance'    => ['title' => 'Finance Officer',           'scope' => 'Organisation records in authorised modules'],
    'fleet'      => ['title' => 'Fleet Supervisor',          'scope' => 'Organisation records in authorised modules'],
    'support'    => ['title' => 'Support Officer',           'scope' => 'Organisation records in authorised modules'],
    'auditor'    => ['title' => 'Auditor',                   'scope' => 'Organisation records in authorised modules'],
    'agent'      => ['title' => 'Agent Director / Manager',  'scope' => 'Own records only'],
    'driver'     => ['title' => 'Driver',                    'scope' => 'Own records only'],
];

$modulesMatrix = [
    ['key' => 'agents',         'icon' => '◎', 'label' => 'Agent applications',       'menu' => 'Commercial'],
    ['key' => 'vehicles',       'icon' => '◈', 'label' => 'Vehicle inventory',        'menu' => 'Commercial'],
    ['key' => 'quotes',         'icon' => '▤', 'label' => 'Quotations',               'menu' => 'Commercial'],
    ['key' => 'sales',          'icon' => '▣', 'label' => 'Sales orders',             'menu' => 'Commercial'],
    ['key' => 'invoices',       'icon' => '◩', 'label' => 'Invoices',                 'menu' => 'Commercial'],
    ['key' => 'drivers',        'icon' => '♙', 'label' => 'Drivers and verification', 'menu' => 'Leasing'],
    ['key' => 'agreements',     'icon' => '▧', 'label' => 'Lease agreements',         'menu' => 'Leasing'],
    ['key' => 'handovers',      'icon' => '⇄', 'label' => 'Vehicle handovers',        'menu' => 'Leasing'],
    ['key' => 'clearance',      'icon' => '✓', 'label' => 'Clearance and ownership',  'menu' => 'Leasing'],
    ['key' => 'contracts',      'icon' => '▤', 'label' => 'ENERSCI–Agent contracts',  'menu' => 'Leasing'],
    ['key' => 'installments',   'icon' => '◷', 'label' => 'Instalment schedule',      'menu' => 'Finance'],
    ['key' => 'payments',       'icon' => '▰', 'label' => 'Payments and receipts',    'menu' => 'Finance'],
    ['key' => 'reconciliation', 'icon' => '≋', 'label' => 'Reconciliation',           'menu' => 'Finance'],
    ['key' => 'arrears',        'icon' => '⚑', 'label' => 'Arrears and recovery',     'menu' => 'Finance'],
    ['key' => 'support',        'icon' => '◌', 'label' => 'Support tickets',          'menu' => 'Administration'],
    ['key' => 'users',          'icon' => '♙', 'label' => 'Users',                    'menu' => 'Administration'],
    ['key' => 'audit',          'icon' => '≡', 'label' => 'Audit trail',              'menu' => 'Administration'],
];

$defaults = [
    'admin'      => ['read' => '*', 'write' => '*'],
    'management' => ['read' => ['agents', 'vehicles', 'quotes', 'sales', 'invoices', 'drivers', 'agreements', 'payments', 'reconciliation', 'arrears'], 'write' => []],
    'commercial' => ['read' => ['agents', 'vehicles', 'quotes', 'sales', 'invoices'], 'write' => ['agents', 'vehicles', 'quotes', 'sales', 'invoices']],
    'reviewer'   => ['read' => ['agents', 'drivers', 'agreements', 'clearance', 'contracts'], 'write' => ['agents', 'drivers', 'clearance']],
    'finance'    => ['read' => ['installments', 'payments', 'reconciliation', 'arrears', 'sales', 'invoices'], 'write' => ['payments', 'reconciliation', 'arrears']],
    'fleet'      => ['read' => ['vehicles', 'handovers'], 'write' => ['vehicles', 'handovers']],
    'support'    => ['read' => ['support', 'drivers'], 'write' => ['support']],
    'auditor'    => ['read' => ['audit', 'sales', 'invoices', 'payments', 'reconciliation', 'agreements'], 'write' => []],
    'agent'      => ['read' => ['drivers', 'agreements', 'installments', 'payments', 'arrears', 'support'], 'write' => ['drivers', 'agreements', 'payments', 'arrears']],
    'driver'     => ['read' => ['agreements', 'installments', 'payments', 'support'], 'write' => ['payments', 'support']],
];

$activeRole = isset($_GET['role']) && array_key_exists($_GET['role'], $rolesList) ? $_GET['role'] : 'fleet';
$roleInfo   = $rolesList[$activeRole];
$roleDef    = $defaults[$activeRole];

include '../../includes/workspace-start.php';
?>

<div class="access-grid">
  <section class="panel">
    <div class="role-list">
      <?php foreach ($rolesList as $roleKey => $info): ?>
        <button
          type="button"
          class="<?= $roleKey === $activeRole ? 'chosen' : '' ?>"
          onclick="location.href='?role=<?= urlencode($roleKey) ?>'"
        ><?= htmlspecialchars($info['title']) ?></button>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="panel">
    <h3><?= htmlspecialchars($roleInfo['title']) ?></h3>
    <p class="muted"><?= htmlspecialchars($roleInfo['scope']) ?></p>

    <form id="permissionsForm" data-role="<?= htmlspecialchars($activeRole) ?>">
      <div class="tablebox">
        <table class="permission-table">
          <thead>
            <tr>
              <th>Module</th>
              <th>Menu</th>
              <th>View</th>
              <th>Create and edit</th>
              <th>Approve</th>
              <th>Export</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($modulesMatrix as $mod):
              $k = $mod['key'];
              $canRead = $roleDef['read'] === '*' || in_array($k, $roleDef['read'], true);
              $canWrite = $k !== 'audit' && ($roleDef['write'] === '*' || in_array($k, $roleDef['write'], true));
              $canApprove = $canWrite;
              $canExport = $canRead;
              $isAdmin = $activeRole === 'admin';
              $isAudit = $k === 'audit';
            ?>
              <tr data-module="<?= htmlspecialchars($k) ?>">
                <td><span class="table-icon"><?= $mod['icon'] ?></span> <?= htmlspecialchars($mod['label']) ?></td>
                <td><?= htmlspecialchars($mod['menu']) ?></td>
                <td><input type="checkbox" name="<?= $k ?>.read" aria-label="<?= htmlspecialchars($mod['label']) ?> View" <?= $canRead ? 'checked' : '' ?> <?= $isAdmin ? 'disabled' : '' ?>></td>
                <td><input type="checkbox" name="<?= $k ?>.write" aria-label="<?= htmlspecialchars($mod['label']) ?> Create and edit" <?= $canWrite ? 'checked' : '' ?> <?= ($isAdmin || $isAudit) ? 'disabled' : '' ?>></td>
                <td><input type="checkbox" name="<?= $k ?>.approve" aria-label="<?= htmlspecialchars($mod['label']) ?> Approve" <?= $canApprove ? 'checked' : '' ?> <?= ($isAdmin || $isAudit) ? 'disabled' : '' ?>></td>
                <td><input type="checkbox" name="<?= $k ?>.export" aria-label="<?= htmlspecialchars($mod['label']) ?> Export" <?= $canExport ? 'checked' : '' ?> <?= $isAdmin ? 'disabled' : '' ?>></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <?php if ($activeRole !== 'admin'): ?>
        <div class="row permission-save">
          <button type="submit" class="primary">Save permissions</button>
          <span class="muted">Changes apply in this browser demo.</span>
        </div>
      <?php endif; ?>
      <p id="formMessage" role="alert"></p>
    </form>
  </section>
</div>

<?php include '../../includes/workspace-end.php'; ?>
<script>
$(function () {
  const form = document.getElementById('permissionsForm');

  $(form).on('change', 'input[type="checkbox"]', function () {
    const $row = $(this).closest('tr');
    const mod = $row.data('module');
    const name = this.name;

    if (name.endsWith('.read') && !this.checked) {
      $row.find('input[name="' + mod + '.write"], input[name="' + mod + '.approve"], input[name="' + mod + '.export"]').prop('checked', false);
    }
    if (name.endsWith('.write')) {
      if (this.checked) {
        $row.find('input[name="' + mod + '.read"]').prop('checked', true);
      } else {
        $row.find('input[name="' + mod + '.approve"]').prop('checked', false);
      }
    }
    if (name.endsWith('.approve') && this.checked) {
      $row.find('input[name="' + mod + '.read"], input[name="' + mod + '.write"]').prop('checked', true);
    }
    if (name.endsWith('.export') && this.checked) {
      $row.find('input[name="' + mod + '.read"]').prop('checked', true);
    }
  });

  $(form).on('submit', function (e) {
    e.preventDefault();
    const role = form.dataset.role;
    const fd = new FormData(form);
    const permissions = {};

    $('#permissionsForm tbody tr').each(function () {
      const k = $(this).data('module');
      const rd = fd.has(k + '.read');
      const wr = rd && fd.has(k + '.write') && k !== 'audit';
      permissions[k] = {
        read: rd,
        write: wr,
        approve: wr && fd.has(k + '.approve'),
        export: rd && fd.has(k + '.export')
      };
    });

    console.log('PUT /api/v1/access-control/roles/' + role + ' payload:', permissions);
    $('#formMessage').attr('class', 'notice success').text('Permissions saved (static demo mode).');
    $('#toast').text('Permissions saved.');
  });
});
</script>
</body>
</html>

