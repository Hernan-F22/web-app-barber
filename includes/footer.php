<?php
$logoUrl = ikiw_url('assets/logo-ikiw.png') . '?v=2';
$waNumber = preg_replace('/\D+/', '', APP_WA);
$waText = rawurlencode("Halo " . APP_NAME . ", saya mau tanya informasi layanan.");
$waHref = "https://wa.me/{$waNumber}?text={$waText}";
?>
  <footer class="site-footer">
    <div class="barber-pole-strip barber-pole-thin" aria-hidden="true"></div>
    <div class="container footer-grid">
      <div class="footer-brand">
        <div class="brand footer-brand-row">
          <img src="<?= ikiw_e($logoUrl) ?>" alt="Logo <?= ikiw_e(APP_NAME) ?>" class="brand-logo footer-logo" width="56" height="56">
          <div>
            <div class="brand-title"><?= ikiw_e(APP_NAME) ?></div>
            <div class="brand-sub">Gaya Rapi • Siap Panggilan • Transaksi Digital Cepat</div>
          </div>
        </div>
        <p class="footer-desc">
          Solusi potong rambut modern di studio maupun panggilan langsung ke rumah/kos Anda, dilengkapi loket PPOB praktis untuk kebutuhan harian.
        </p>
      </div>

      <div class="footer-col">
        <h4>Menu Cepat</h4>
        <ul>
          <li><a href="<?= ikiw_e(ikiw_url('index.php#layanan')) ?>">Paket Pangkas &amp; Home Service</a></li>
          <li><a href="<?= ikiw_e(ikiw_url('index.php#ppob')) ?>">Katalog PPOB</a></li>
          <li><a href="<?= ikiw_e(ikiw_url('index.php#booking')) ?>">Form Booking Online</a></li>
          <li><a href="<?= ikiw_e(ikiw_url('index.php#antrean')) ?>">Cek Antrean &amp; Riwayat</a></li>
          <li><a href="<?= ikiw_e(ikiw_url('admin/login.php')) ?>">Panel Admin</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Kontak &amp; Jam Buka</h4>
        <ul class="footer-contact">
          <li><strong>Jam:</strong> <?= ikiw_e(APP_HOURS) ?></li>
          <li><strong>WhatsApp:</strong> <a href="<?= ikiw_e($waHref) ?>" target="_blank" rel="noopener">+<?= ikiw_e($waNumber) ?></a></li>
          <li><strong>Lokasi:</strong> <?= ikiw_e(APP_ADDRESS) ?></li>
        </ul>
        <a href="<?= ikiw_e($waHref) ?>" target="_blank" rel="noopener" class="btn btn-gold btn-sm footer-wa-btn">
          Hubungi via WhatsApp
        </a>
      </div>
    </div>

    <div class="container footer-bottom">
      <span>&copy; <?= date('Y') ?> <?= ikiw_e(APP_NAME) ?>. All rights reserved.</span>
      <span class="footer-mode">
        Mode DB: <strong><?= DB_MODE === 'tidb' ? 'TiDB Cloud (SSL)' : 'Lokal (XAMPP)' ?></strong>
      </span>
    </div>
  </footer>

  <?php if (($activeNav ?? '') !== 'admin'): ?>
  <a href="<?= ikiw_e($waHref) ?>" class="wa-fab" target="_blank" rel="noopener" aria-label="Chat WhatsApp <?= ikiw_e(APP_NAME) ?>" title="Chat WhatsApp">
    <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true">
      <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2zm0 18.15c-1.48 0-2.93-.4-4.2-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.26 8.26 0 0 1-1.26-4.38c0-4.54 3.7-8.24 8.25-8.24 2.2 0 4.27.86 5.82 2.42a8.18 8.18 0 0 1 2.41 5.83c0 4.54-3.7 8.23-8.23 8.23zm4.52-6.16c-.25-.12-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.12-.17.25-.64.81-.78.97-.14.17-.29.19-.54.06-.25-.12-1.05-.39-1.99-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.02-.38.11-.5.11-.11.25-.29.37-.43.12-.15.17-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.41-.42-.56-.43h-.48c-.17 0-.43.06-.66.31-.23.25-.87.85-.87 2.07 0 1.22.89 2.4 1.01 2.57.12.17 1.75 2.67 4.23 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.67-1.18.21-.58.21-1.07.15-1.18-.06-.1-.23-.16-.48-.29z"/>
    </svg>
    <span class="wa-fab-text">WA Ikiw</span>
  </a>
  <?php endif; ?>

  <!-- Global Confirmation / Info Modal -->
  <div class="modal-backdrop" id="appModal" aria-hidden="true" role="dialog" aria-modal="true">
    <div class="modal-card">
      <button type="button" class="modal-close" id="modalClose" aria-label="Tutup modal">&times;</button>
      <div class="modal-icon" id="modalIcon">✓</div>
      <h3 class="modal-title" id="modalTitle">Berhasil!</h3>
      <p class="modal-subtitle" id="modalSubtitle"></p>
      <div class="modal-body" id="modalBody"></div>
      <div class="modal-actions" id="modalActions"></div>
    </div>
  </div>

  <!-- Toast Stack -->
  <div class="toast-stack" id="toastStack" aria-live="polite" aria-atomic="true"></div>

  <script>
    window.IKIW_CONFIG = {
      baseUrl: <?= json_encode(ikiw_base_path()) ?>,
      waNumber: <?= json_encode($waNumber) ?>,
      storeName: <?= json_encode(APP_NAME) ?>,
      csrfToken: <?= json_encode(ikiw_is_admin() ? ikiw_csrf_token() : '') ?>
    };
  </script>
  <?php if (!empty($extraScripts)): ?>
    <?php foreach ($extraScripts as $script): ?>
      <script src="<?= ikiw_e($script) ?>?v=2.0" defer></script>
    <?php endforeach; ?>
  <?php endif; ?>
</body>
</html>
