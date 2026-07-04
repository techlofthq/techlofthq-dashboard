<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../icons.php';

$pageTitle = $pageTitle ?? 'Sign In';
$brandName = setting('brand_name', 'Tech Loft HQ');
$favicon = setting('brand_favicon_url', '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0A0E1A">
<title><?= e($pageTitle) ?> — <?= e($brandName) ?></title>

<?php if ($favicon): ?>
  <link rel="icon" href="<?= e($favicon) ?>">
<?php else: ?>
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='22' fill='%2322D3EE'/><text x='50' y='68' font-family='Arial' font-size='60' font-weight='bold' text-anchor='middle' fill='%230A0E1A'>T</text></svg>">
<?php endif; ?>

<link rel="stylesheet" href="<?= asset('assets/css/tokens.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/base.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/components.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/layout.css') ?>">
</head>
<body>
<div class="preloader is-hidden" id="preloader">
  <div class="preloader-logo">T</div>
  <div class="preloader-brand">Tech<span>Loft</span></div>
  <div class="preloader-bar"></div>
</div>

<div class="auth-shell">