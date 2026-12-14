<?php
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
<?php foreach (['style', 'polish', 'editorial', 'workspace'] as $css): ?>
<link rel="stylesheet" href="<?= $base ?>assets/css/<?= $css ?>.css">
<?php endforeach; ?>
<style>.field-error{display:block;color:#b42318}</style>
<script src="<?= $base ?>assets/js/auth.js" data-base="<?= $base ?>" data-public="<?= $public ? '1' : '0' ?>"></script>
</head>
<body>
