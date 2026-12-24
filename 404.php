<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

http_response_code(404);
$pageTitle = '404 Halaman Tidak Ditemukan — ' . APP_NAME;
$activeNav = 'home';

require __DIR__ . '/includes/header.php';
?>
<main class="auth-wrap">
  <div class="auth-card" style="text-align:center; max-width:480px;">
    <img src="<?= ikiw_e(ikiw_url('assets/logo-ikiw.png')) ?>?v=2" alt="Logo <?= ikiw_e(APP_NAME) ?>" class="auth-logo" width="78" height="78">
    <div style="font-family:var(--font-display); font-size:3.2rem; font-weight:800; color:var(--gold-300); line-height:1;">404</div>
    <h1 class="section-title" style="font-size:1.35rem; margin:10px 0 8px;">Halaman Tidak Ditemukan</h1>
    <p class="section-desc" style="margin-bottom:22px;">
      Maaf, halaman yang Anda cari mungkin sudah dipindahkan atau alamatnya kurang tepat.
    </p>
    <div style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap;">
      <a href="<?= ikiw_e(ikiw_url('index.php')) ?>" class="btn btn-gold">Kembali ke Beranda</a>
      <a href="<?= ikiw_e(ikiw_url('index.php#cek-status')) ?>" class="btn btn-outline-gold">Cek Status Booking</a>
    </div>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
