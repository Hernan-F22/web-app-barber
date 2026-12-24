<?php

/** @var string $pageTitle */
/** @var string $activeNav */
$pageTitle = $pageTitle ?? APP_NAME;
$activeNav = $activeNav ?? 'home';
$logoUrl = ikiw_url('assets/logo-ikiw.png') . '?v=2';
$cssUrl = ikiw_url('assets/css/style.css');
$waNumber = preg_replace('/\D+/', '', APP_WA);
$defaultWaText = rawurlencode("Halo " . APP_NAME . ", saya ingin tanya jadwal pangkas atau layanan PPOB.");
$waHref = "https://wa.me/{$waNumber}?text={$defaultWaText}";
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= ikiw_e($pageTitle) ?></title>
  <meta name="description" content="Pangkas Rambut IKIW &amp; PPOB — Layanan pangkas rambut studio, siap panggilan (home service), serta pembayaran digital Pulsa, Token Listrik, Voucher, dan Tagihan.">
  <meta name="theme-color" content="#0F2238">
  <link rel="icon" type="image/png" href="<?= ikiw_e($logoUrl) ?>">
  <link rel="apple-touch-icon" href="<?= ikiw_e($logoUrl) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= ikiw_e($cssUrl) ?>?v=2.0">
</head>

<body class="<?= ikiw_e($bodyClass ?? '') ?>">
  <!-- Animated Barber Pole Top Ribbon -->
  <div class="barber-pole-strip" aria-hidden="true"></div>

  <header class="site-header" id="siteHeader">
    <div class="container nav-inner">
      <a href="<?= ikiw_e(ikiw_url('index.php')) ?>" class="brand" aria-label="<?= ikiw_e(APP_NAME) ?>">
        <img src="<?= ikiw_e($logoUrl) ?>" alt="Logo <?= ikiw_e(APP_NAME) ?>" class="brand-logo" width="44" height="44">
        <div class="brand-text">
          <span class="brand-title">IKIW BARBER</span>
          <span class="brand-sub">Pangkas Rambut &amp; PPOB</span>
        </div>
      </a>

      <nav class="nav-links" id="navLinks" aria-label="Navigasi Utama">
        <?php if (($activeNav ?? '') === 'admin'): ?>
          <a href="<?= ikiw_e(ikiw_url('index.php')) ?>" class="nav-link">Beranda</a>
          <a href="<?= ikiw_e(ikiw_url('admin/dashboard.php')) ?>" class="nav-link active">Dashboard</a>
          <a href="<?= ikiw_e(ikiw_url('admin/logout.php')) ?>" class="btn btn-outline-gold btn-sm js-logout-link">Logout</a>
        <?php else: ?>
          <a href="#layanan" class="nav-link">Paket Pangkas</a>
          <a href="#ppob" class="nav-link">Katalog PPOB</a>
          <a href="#booking" class="nav-link">Booking</a>
          <a href="#antrean" class="nav-link">Antrean</a>
          <a href="<?= ikiw_e(ikiw_url('admin/login.php')) ?>" class="nav-link nav-admin">Admin</a>
          <a href="<?= ikiw_e($waHref) ?>" target="_blank" rel="noopener" class="btn btn-gold btn-sm">Chat WA</a>
        <?php endif; ?>
      </nav>

      <button type="button" class="nav-toggle" id="navToggle" aria-label="Buka menu navigasi" aria-expanded="false">
        <span></span>
        <span></span>
        <span></span>
      </button>
    </div>
  </header>