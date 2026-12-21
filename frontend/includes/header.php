<?php
require_once __DIR__ . '/config.php';
$base   = $base   ?? '';
$title  = $title  ?? 'Workspace';
$public = $public ?? false;
?>
<!doctype html>
<html lang="sw">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($title) ?> · KasiEV</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<?php foreach (['style', 'polish', 'editorial', 'workspace'] as $css): ?>
<link rel="stylesheet" href="<?= $base ?>assets/css/<?= $css ?>.css?v=<?= (int) filemtime(__DIR__ . '/../assets/css/' . $css . '.css') ?>">
<?php endforeach; ?>
<script>window.KV_CONFIG = <?= json_encode($kvConfig ?? [], JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= $base ?>assets/js/auth.js" data-base="<?= $base ?>" data-public="<?= $public ? '1' : '0' ?>"></script>
</head>
<body>
