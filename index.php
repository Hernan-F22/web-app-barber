<?php

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = APP_NAME . ' — Barber Studio, Home Service & PPOB';
$activeNav = 'home';

$barberServices = [];
$ppobServices = [];
$ppobCategories = [];
$recentBookings = [];
$recentPpob = [];
$galleryItems = [];
$testimonials = [];
$settings = [
  'store_open'    => '1',
  'closed_note'   => '',
  'open_time'     => '09:00',
  'close_time'    => '21:00',
  'slot_interval' => '30',
];
$dbError = null;

try {
  $pdo = get_db();
  $settings = ikiw_get_settings($pdo);

  $svcStmt = $pdo->query(
    'SELECT id, group_type, category, service_mode, name, description, price, duration_minutes, badge
         FROM services
         WHERE is_active = 1
         ORDER BY sort_order ASC, id ASC'
  );
  foreach ($svcStmt->fetchAll() as $row) {
    if ($row['group_type'] === 'barber') {
      $barberServices[] = $row;
    } else {
      $ppobServices[] = $row;
      if (!in_array($row['category'], $ppobCategories, true)) {
        $ppobCategories[] = (string)$row['category'];
      }
    }
  }

  $recentBookings = $pdo->query(
    'SELECT booking_code, service_name, customer_name, service_type, booking_date, booking_time, status
         FROM bookings
         ORDER BY FIELD(status, "proses", "dikonfirmasi", "menunggu", "selesai", "batal"), booking_date DESC, booking_time ASC, id DESC
         LIMIT 12'
  )->fetchAll();

  $recentPpob = $pdo->query(
    'SELECT order_code, category, product_name, target_number, total_amount, status, created_at
         FROM ppob_orders
         ORDER BY id DESC
         LIMIT 12'
  )->fetchAll();

  try {
    $galleryItems = $pdo->query('SELECT * FROM gallery WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
  } catch (Throwable) {
  }

  try {
    $testimonials = $pdo->query('SELECT * FROM testimonials WHERE is_approved = 1 ORDER BY id DESC LIMIT 9')->fetchAll();
  } catch (Throwable) {
  }
} catch (Throwable $e) {
  $dbError = $e->getMessage();
}

$isStoreOpen = ($settings['store_open'] ?? '1') === '1';
$extraScripts = [ikiw_url('assets/js/app.js')];
$todayDate = date('Y-m-d');
$waNumber = preg_replace('/\D+/', '', APP_WA);
$heroWaHref = "https://wa.me/{$waNumber}?text=" . rawurlencode("Halo " . APP_NAME . ", saya ingin booking pangkas rambut / tanya layanan PPOB.");

require __DIR__ . '/includes/header.php';
?>

<main>
  <!-- HERO SECTION -->
  <section class="hero">
    <div class="container hero-grid">
      <div class="hero-content">
        <div class="hero-pill <?= $isStoreOpen ? '' : 'closed' ?>">
          <span class="dot" aria-hidden="true"></span>
          <?php if ($isStoreOpen): ?>
            BUKA • <?= ikiw_e($settings['open_time']) ?> - <?= ikiw_e($settings['close_time']) ?> WIB
          <?php else: ?>
            TUTUP SEMENTARA • Chat WA untuk info
          <?php endif; ?>
        </div>
        <h1 class="hero-title">
          <span class="gold-text">PANGKAS RAMBUT IKIW</span><br>
          &amp; Layanan PPOB
        </h1>
        <p class="hero-lead">
          Potong rambut rapi dan kekinian langsung di studio atau <strong>Siap Panggilan ke rumah/kos Anda</strong>. Sekaligus bayar pulsa, token listrik, voucher game, e-wallet, dan tagihan harian tanpa ribet.
        </p>

        <div class="hero-actions">
          <a href="#booking" class="btn btn-gold btn-lg">Booking Pangkas</a>
          <a href="#ppob" class="btn btn-outline-gold btn-lg">Order PPOB</a>
          <a href="<?= ikiw_e($heroWaHref) ?>" target="_blank" rel="noopener" class="btn btn-wa btn-lg">WhatsApp Cepat</a>
        </div>

        <div class="hero-stats">
          <div class="stat-chip">
            <strong>Studio &amp; Panggil</strong>
            <span>Fleksibel ke lokasi</span>
          </div>
          <div class="stat-chip">
            <strong>Slot Anti-Bentrok</strong>
            <span>Pilih jam kosong</span>
          </div>
          <div class="stat-chip">
            <strong>PPOB Lengkap</strong>
            <span>Pulsa, PLN, Voucher</span>
          </div>
        </div>
      </div>

      <div class="hero-visual">
        <div class="emblem-card">
          <img src="<?= ikiw_e(ikiw_url('assets/logo-ikiw.png')) ?>?v=2" alt="Logo <?= ikiw_e(APP_NAME) ?>" class="emblem-img" width="190" height="190">
          <div class="emblem-meta">
            <div class="emblem-title"><?= ikiw_e(APP_NAME) ?></div>
            <span class="brand-sub"><?= ikiw_e(APP_ADDRESS) ?></span>
            <div class="emblem-badges">
              <span class="mini-pill red">Home Service</span>
              <span class="mini-pill gold">Fade &amp; Reguler</span>
              <span class="mini-pill blue">Loket PPOB</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <?php if (!$isStoreOpen): ?>
    <div class="container">
      <div class="db-alert" style="border-color:rgba(245,158,11,0.55); background:rgba(245,158,11,0.14); color:#FDE68A;">
        <strong>Toko Sedang Tutup Sementara:</strong> <?= ikiw_e($settings['closed_note']) ?>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($dbError !== null): ?>
    <div class="container">
      <div class="db-alert">
        <strong>Perhatian Database:</strong> <?= ikiw_e($dbError) ?>
      </div>
    </div>
  <?php endif; ?>

  <!-- CEK STATUS VIA KODE -->
  <section class="section" id="cek-status" style="padding: 28px 0 24px;">
    <div class="container">
      <div class="panel-card lookup-box">
        <div class="panel-head" style="margin-bottom:12px;">
          <h3>Cek Status Booking / Order PPOB</h3>
          <span class="mini-pill gold">Cepat via Kode</span>
        </div>
        <form id="lookupForm" class="lookup-form">
          <input type="text" id="lookupCode" class="form-control" placeholder="Masukkan kode (mis. BK-IKIW-103 atau PP-IKIW-201)" required>
          <button type="submit" class="btn btn-gold">Cek Status</button>
        </form>
        <div id="lookupResult" class="lookup-result"></div>
      </div>
    </div>
  </section>

  <!-- PAKET PANGKAS & HOME SERVICE -->
  <section class="section" id="layanan">
    <div class="container">
      <div class="section-head">
        <div class="section-eyebrow">Layanan Pangkas</div>
        <h2 class="section-title">Paket Studio &amp; Siap Panggilan</h2>
        <p class="section-desc">Pilih mode layanan di bawah untuk memfilter paket pangkas yang paling pas untuk Anda.</p>
      </div>

      <div class="tabs-wrap">
        <div class="segmented-tabs" role="tablist" aria-label="Filter layanan pangkas">
          <button type="button" class="seg-btn active" data-barber-filter="all" role="tab" aria-selected="true">Semua Paket</button>
          <button type="button" class="seg-btn" data-barber-filter="studio" role="tab" aria-selected="false">Pangkas Studio</button>
          <button type="button" class="seg-btn" data-barber-filter="home_service" role="tab" aria-selected="false">Siap Panggilan</button>
        </div>
      </div>

      <div class="card-grid" id="barberGrid">
        <?php foreach ($barberServices as $svc): ?>
          <?php
          $mode = (string)$svc['service_mode'];
          $modeBadge = $mode === 'home_service' ? 'Siap Panggilan' : ($mode === 'both' ? 'Studio / Panggil' : 'Studio');
          $isHome = $mode === 'home_service';
          ?>
          <article class="service-card" data-mode="<?= ikiw_e($mode) ?>">
            <div>
              <div class="card-top">
                <span class="cat-tag <?= $isHome ? 'home' : '' ?>"><?= ikiw_e($modeBadge) ?></span>
                <?php if (!empty($svc['badge'])): ?>
                  <span class="promo-badge"><?= ikiw_e($svc['badge']) ?></span>
                <?php endif; ?>
              </div>
              <h3><?= ikiw_e($svc['name']) ?></h3>
              <p class="service-desc"><?= ikiw_e($svc['description'] ?: $svc['category']) ?></p>
            </div>
            <div class="card-bottom">
              <div class="price-block">
                <strong><?= ikiw_e(ikiw_rupiah((int)$svc['price'])) ?></strong>
                <span><?= !empty($svc['duration_minutes']) ? 'Estimasi ± ' . (int)$svc['duration_minutes'] . ' menit' : 'Layanan rapi' ?></span>
              </div>
              <button
                type="button"
                class="btn btn-outline-gold btn-sm js-pick-barber"
                data-id="<?= (int)$svc['id'] ?>"
                data-name="<?= ikiw_e($svc['name']) ?>"
                data-price="<?= (int)$svc['price'] ?>"
                data-mode="<?= ikiw_e($isHome ? 'home_service' : 'studio') ?>">
                Pilih Paket
              </button>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- GALERI MODEL RAMBUT -->
  <?php if (!empty($galleryItems)): ?>
    <section class="section section-alt" id="galeri">
      <div class="container">
        <div class="section-head">
          <div class="section-eyebrow">Inspirasi Gaya</div>
          <h2 class="section-title">Galeri Model Rambut</h2>
          <p class="section-desc">Referensi potongan favorit pelanggan Pangkas Rambut IKIW. Tunjukkan model yang Anda suka saat booking!</p>
        </div>
        <div class="gallery-grid">
          <?php foreach ($galleryItems as $item): ?>
            <article class="gallery-card">
              <div class="gallery-thumb">
                <?php if (!empty($item['image_url'])): ?>
                  <img src="<?= ikiw_e($item['image_url']) ?>" alt="<?= ikiw_e($item['title']) ?>" loading="lazy">
                <?php else: ?>
                  <div class="gallery-thumb-placeholder">
                    <span class="icon" aria-hidden="true">✂️</span>
                    <strong><?= ikiw_e($item['category']) ?></strong>
                  </div>
                <?php endif; ?>
              </div>
              <div class="gallery-body">
                <span class="cat-tag ppob"><?= ikiw_e($item['category']) ?></span>
                <h3><?= ikiw_e($item['title']) ?></h3>
                <p><?= ikiw_e($item['description'] ?? 'Potongan rapi & presisi.') ?></p>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <!-- KATALOG PPOB DENGAN LIVE FILTER -->
  <section class="section" id="ppob">
    <div class="container">
      <div class="section-head">
        <div class="section-eyebrow">Loket Digital</div>
        <h2 class="section-title">Katalog PPOB Lengkap</h2>
        <p class="section-desc">Filter cepat berdasarkan kategori atau cari produk Pulsa, Token Listrik, Voucher Game, E-Wallet &amp; Tagihan.</p>
      </div>

      <div class="filter-bar">
        <div class="filter-chips" id="ppobFilterChips">
          <button type="button" class="chip-btn active" data-ppob-cat="all">Semua</button>
          <?php foreach ($ppobCategories as $cat): ?>
            <button type="button" class="chip-btn" data-ppob-cat="<?= ikiw_e(strtolower($cat)) ?>"><?= ikiw_e($cat) ?></button>
          <?php endforeach; ?>
        </div>
        <div class="search-box">
          <input type="search" id="ppobSearch" class="form-control" placeholder="Cari produk PPOB... (mis. PLN, Pulsa, DANA, ML)">
        </div>
      </div>

      <div class="card-grid" id="ppobGrid">
        <?php foreach ($ppobServices as $svc): ?>
          <article
            class="service-card js-ppob-card"
            data-cat="<?= ikiw_e(strtolower((string)$svc['category'])) ?>"
            data-search="<?= ikiw_e(strtolower($svc['category'] . ' ' . $svc['name'] . ' ' . ($svc['description'] ?? ''))) ?>">
            <div>
              <div class="card-top">
                <span class="cat-tag ppob"><?= ikiw_e($svc['category']) ?></span>
                <?php if (!empty($svc['badge'])): ?>
                  <span class="promo-badge"><?= ikiw_e($svc['badge']) ?></span>
                <?php endif; ?>
              </div>
              <h3><?= ikiw_e($svc['name']) ?></h3>
              <p class="service-desc"><?= ikiw_e($svc['description'] ?: 'Proses cepat dan aman.') ?></p>
            </div>
            <div class="card-bottom">
              <div class="price-block">
                <strong><?= ikiw_e(ikiw_rupiah((int)$svc['price'])) ?></strong>
                <span>Estimasi harga</span>
              </div>
              <button
                type="button"
                class="btn btn-gold btn-sm js-pick-ppob"
                data-id="<?= (int)$svc['id'] ?>"
                data-cat="<?= ikiw_e($svc['category']) ?>"
                data-name="<?= ikiw_e($svc['name']) ?>"
                data-price="<?= (int)$svc['price'] ?>">
                Pesan
              </button>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- FORM BOOKING PANGKAS & ORDER PPOB -->
  <section class="section section-alt" id="booking">
    <div class="container">
      <div class="section-head">
        <div class="section-eyebrow">Pesan Sekarang</div>
        <h2 class="section-title">Booking Pangkas &amp; Order PPOB</h2>
        <p class="section-desc">Pilih slot jam kosong anti-bentrok dan estimasi ongkir otomatis untuk layanan Siap Panggilan.</p>
      </div>

      <div class="split-grid">
        <!-- Form Booking Pangkas -->
        <div class="panel-card">
          <div class="panel-head">
            <h3>Form Booking Pangkas</h3>
            <span class="mini-pill red">Studio / Panggil</span>
          </div>

          <form id="bookingForm" class="form-grid" novalidate>
            <div class="segmented-tabs" style="width:100%; margin:0 0 4px;">
              <button type="button" class="seg-btn active" style="flex:1;" data-service-type="studio">Di Studio</button>
              <button type="button" class="seg-btn" style="flex:1;" data-service-type="home_service">Siap Panggilan</button>
            </div>
            <input type="hidden" name="service_type" id="bookingServiceType" value="studio">

            <div class="form-grid two-col">
              <div class="form-group">
                <label for="bkName">Nama Lengkap <span class="req">*</span></label>
                <input type="text" id="bkName" name="customer_name" class="form-control" placeholder="Contoh: Andi Saputra" required>
              </div>
              <div class="form-group">
                <label for="bkWa">No. WhatsApp <span class="req">*</span></label>
                <input type="tel" id="bkWa" name="customer_wa" class="form-control" placeholder="08xxxxxxxxxx" required>
              </div>
            </div>

            <div class="form-group">
              <label for="bkService">Pilih Paket Pangkas</label>
              <select id="bkService" name="service_id" class="form-control">
                <?php foreach ($barberServices as $svc): ?>
                  <option
                    value="<?= (int)$svc['id'] ?>"
                    data-price="<?= (int)$svc['price'] ?>"
                    data-mode="<?= ikiw_e($svc['service_mode']) ?>">
                    <?= ikiw_e($svc['name']) ?> — <?= ikiw_e(ikiw_rupiah((int)$svc['price'])) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <!-- Auto-show when Siap Panggilan selected -->
            <div class="home-fields" id="homeServiceFields">
              <div class="form-group">
                <label for="bkAddress">Alamat Lengkap Panggilan <span class="req">*</span></label>
                <textarea id="bkAddress" name="address" class="form-control" placeholder="Nama jalan, nomor rumah/kos, RT/RW, patokan warna pagar..."></textarea>
              </div>
              <div class="form-grid two-col">
                <div class="form-group">
                  <label for="bkDistanceTier">Estimasi Jarak &amp; Ongkir</label>
                  <select id="bkDistanceTier" name="distance_tier" class="form-control">
                    <option value="under_2" data-fee="0">&lt; 2 km — Gratis Ongkir</option>
                    <option value="2_to_5" data-fee="5000">2 – 5 km — +Rp 5.000</option>
                    <option value="over_5" data-fee="10000">&gt; 5 km — +Rp 10.000</option>
                  </select>
                </div>
                <div class="form-group">
                  <label for="bkDistance">Patokan Lokasi</label>
                  <input type="text" id="bkDistance" name="distance_note" class="form-control" placeholder="Dekat Masjid / Pagar hitam">
                </div>
              </div>
            </div>

            <div class="form-group">
              <label for="bkDate">Tanggal Booking <span class="req">*</span></label>
              <input type="date" id="bkDate" name="booking_date" class="form-control" value="<?= ikiw_e($todayDate) ?>" min="<?= ikiw_e($todayDate) ?>" required>
            </div>

            <div class="form-group">
              <label>Pilih Slot Jam Tersedia (Anti-Bentrok) <span class="req">*</span></label>
              <input type="hidden" id="bkTime" name="booking_time" value="">
              <div class="slot-grid" id="slotGrid">
                <span class="form-hint" style="grid-column: 1 / -1;">Memuat slot jam...</span>
              </div>
              <span class="form-hint">Jam yang dicoret sudah dibooking pelanggan lain.</span>
            </div>

            <div class="form-group">
              <label for="bkNotes">Catatan Gaya Rambut (Opsional)</label>
              <input type="text" id="bkNotes" name="notes" class="form-control" placeholder="Mis. mid fade tipis, atas rapi saja">
            </div>

            <div class="estimate-box">
              <span id="bkEstimateLabel">Estimasi Biaya</span>
              <strong id="bkEstimateText">Rp 20.000</strong>
            </div>

            <div class="form-actions">
              <button type="submit" class="btn btn-gold btn-block" id="bkSubmitBtn" <?= $isStoreOpen ? '' : 'disabled' ?>>
                <?= $isStoreOpen ? 'Simpan Booking' : 'Toko Tutup Sementara' ?>
              </button>
              <button type="button" class="btn btn-wa" id="bkWaDirectBtn">Kirim WA</button>
            </div>
          </form>
        </div>

        <!-- Form Order PPOB -->
        <div class="panel-card" id="order-ppob">
          <div class="panel-head">
            <h3>Form Order PPOB</h3>
            <span class="mini-pill gold">Respon Cepat</span>
          </div>

          <form id="ppobForm" class="form-grid" novalidate>
            <div class="form-grid two-col">
              <div class="form-group">
                <label for="ppCat">Kategori <span class="req">*</span></label>
                <select id="ppCat" name="category" class="form-control" required>
                  <option value="">-- Pilih Kategori --</option>
                  <?php foreach ($ppobCategories as $cat): ?>
                    <option value="<?= ikiw_e($cat) ?>"><?= ikiw_e($cat) ?></option>
                  <?php endforeach; ?>
                  <option value="Lainnya">Lainnya</option>
                </select>
              </div>
              <div class="form-group">
                <label for="ppService">Pilih Produk Cepat</label>
                <select id="ppService" name="service_id" class="form-control">
                  <option value="">-- Pilih atau isi manual --</option>
                  <?php foreach ($ppobServices as $svc): ?>
                    <option
                      value="<?= (int)$svc['id'] ?>"
                      data-cat="<?= ikiw_e($svc['category']) ?>"
                      data-name="<?= ikiw_e($svc['name']) ?>"
                      data-price="<?= (int)$svc['price'] ?>">
                      <?= ikiw_e($svc['name']) ?> (<?= ikiw_e(ikiw_rupiah((int)$svc['price'])) ?>)
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="form-group">
              <label for="ppProductName">Nama Produk / Layanan <span class="req">*</span></label>
              <input type="text" id="ppProductName" name="product_name" class="form-control" placeholder="Contoh: Token PLN 50.000 / Pulsa Telkomsel 25K" required>
            </div>

            <div class="form-group">
              <label for="ppTarget">Nomor Tujuan / ID Pelanggan <span class="req">*</span></label>
              <input type="text" id="ppTarget" name="target_number" class="form-control" placeholder="No. HP / No. Meter PLN / ID Game + Server" required>
            </div>

            <div class="form-grid two-col">
              <div class="form-group">
                <label for="ppAmount">Nominal (Opsional)</label>
                <input type="number" id="ppAmount" name="amount" class="form-control" min="0" step="500" placeholder="Mis. 50000">
              </div>
              <div class="form-group">
                <label for="ppName">Nama Pemesan</label>
                <input type="text" id="ppName" name="customer_name" class="form-control" placeholder="Opsional">
              </div>
            </div>

            <div class="form-grid two-col">
              <div class="form-group">
                <label for="ppWa">No. WA (Opsional)</label>
                <input type="tel" id="ppWa" name="customer_wa" class="form-control" placeholder="Untuk kirim struk/token">
              </div>
              <div class="form-group">
                <label for="ppNotes">Catatan</label>
                <input type="text" id="ppNotes" name="notes" class="form-control" placeholder="Mis. Operator / Server game">
              </div>
            </div>

            <div class="estimate-box">
              <span>Estimasi Total (+ Admin Rp 2.500)</span>
              <strong id="ppEstimateText">Rp 2.500</strong>
            </div>

            <div class="form-actions">
              <button type="submit" class="btn btn-gold btn-block" id="ppSubmitBtn">Kirim Order PPOB</button>
              <button type="button" class="btn btn-wa" id="ppWaDirectBtn">Kirim WA</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </section>

  <!-- ANTREAN BOOKING & RIWAYAT PPOB -->
  <section class="section" id="antrean">
    <div class="container">
      <div class="section-head">
        <div class="section-eyebrow">Live Tracking</div>
        <h2 class="section-title">Antrean Pangkas &amp; Riwayat PPOB</h2>
        <p class="section-desc">Pantau status antrean pangkas rambut dan transaksi PPOB terbaru secara real-time.</p>
      </div>

      <div class="split-grid">
        <div class="panel-card">
          <div class="panel-head">
            <h3>Daftar Antrean Booking</h3>
            <button type="button" class="btn btn-ghost btn-sm" id="refreshQueuesBtn">Segarkan</button>
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Kode</th>
                  <th>Pelanggan</th>
                  <th>Layanan</th>
                  <th>Jadwal</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody id="bookingQueueBody">
                <?php if (empty($recentBookings)): ?>
                  <tr>
                    <td colspan="5" class="empty-state">Belum ada antrean booking.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($recentBookings as $b): ?>
                    <?php
                    $parts = preg_split('/\s+/', trim((string)$b['customer_name'])) ?: [];
                    $masked = ($parts[0] ?? 'Pelanggan') . (count($parts) > 1 ? ' ' . strtoupper(substr($parts[1], 0, 1)) . '.' : '');
                    $st = ikiw_status_meta((string)$b['status']);
                    ?>
                    <tr>
                      <td class="mono"><?= ikiw_e($b['booking_code']) ?></td>
                      <td><?= ikiw_e($masked) ?></td>
                      <td>
                        <?= ikiw_e($b['service_name']) ?>
                        <div class="form-hint"><?= $b['service_type'] === 'home_service' ? 'Siap Panggilan' : 'Studio' ?></div>
                      </td>
                      <td><?= ikiw_e($b['booking_date']) ?><div class="form-hint"><?= ikiw_e($b['booking_time']) ?> WIB</div>
                      </td>
                      <td><span class="badge <?= ikiw_e($st['class']) ?>"><?= ikiw_e($st['label']) ?></span></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="panel-card">
          <div class="panel-head">
            <h3>Riwayat Pesanan PPOB</h3>
            <span class="mini-pill blue">Nomor disamarkan</span>
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Kode</th>
                  <th>Produk</th>
                  <th>Tujuan</th>
                  <th>Total</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody id="ppobHistoryBody">
                <?php if (empty($recentPpob)): ?>
                  <tr>
                    <td colspan="5" class="empty-state">Belum ada riwayat pesanan PPOB.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($recentPpob as $p): ?>
                    <?php $st = ikiw_status_meta((string)$p['status']); ?>
                    <tr>
                      <td class="mono"><?= ikiw_e($p['order_code']) ?></td>
                      <td>
                        <?= ikiw_e($p['product_name']) ?>
                        <div class="form-hint"><?= ikiw_e($p['category']) ?></div>
                      </td>
                      <td class="mono"><?= ikiw_e(ikiw_mask_target((string)$p['target_number'])) ?></td>
                      <td><?= ikiw_e(ikiw_rupiah((int)$p['total_amount'])) ?></td>
                      <td><span class="badge <?= ikiw_e($st['class']) ?>"><?= ikiw_e($st['label']) ?></span></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- TESTIMONI & FORM ULASAN -->
  <section class="section section-alt" id="testimoni">
    <div class="container">
      <div class="section-head">
        <div class="section-eyebrow">Kata Pelanggan</div>
        <h2 class="section-title">Testimoni &amp; Rating</h2>
        <p class="section-desc">Cerita pelanggan yang sudah mencoba layanan pangkas studio, panggilan, maupun PPOB di IKIW.</p>
      </div>

      <div class="review-grid" id="reviewGrid" style="margin-bottom:26px;">
        <?php foreach ($testimonials as $rev): ?>
          <article class="review-card">
            <div class="review-stars"><?= str_repeat('★', (int)$rev['rating']) . str_repeat('☆', max(0, 5 - (int)$rev['rating'])) ?></div>
            <p class="review-comment">"<?= ikiw_e($rev['comment']) ?>"</p>
            <div class="review-author">
              <strong><?= ikiw_e($rev['customer_name']) ?></strong>
              <span class="mini-pill"><?= ikiw_e($rev['service_type']) ?></span>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <div class="panel-card" style="max-width:680px; margin:0 auto;">
        <div class="panel-head">
          <h3>Tulis Ulasan Singkat</h3>
          <span class="mini-pill gold">Bagikan Pengalaman</span>
        </div>
        <form id="reviewForm" class="form-grid">
          <div class="form-grid two-col">
            <div class="form-group">
              <label for="revName">Nama Anda <span class="req">*</span></label>
              <input type="text" id="revName" name="customer_name" class="form-control" placeholder="Contoh: Hendra W." required>
            </div>
            <div class="form-group">
              <label for="revRating">Rating</label>
              <select id="revRating" name="rating" class="form-control">
                <option value="5">★★★★★ (5 - Sangat Puas)</option>
                <option value="4">★★★★☆ (4 - Puas)</option>
                <option value="3">★★★☆☆ (3 - Cukup)</option>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label for="revService">Layanan yang Dipakai</label>
            <select id="revService" name="service_type" class="form-control">
              <option value="Pangkas Studio">Pangkas Studio</option>
              <option value="Siap Panggilan">Siap Panggilan</option>
              <option value="PPOB">PPOB</option>
            </select>
          </div>
          <div class="form-group">
            <label for="revComment">Komentar <span class="req">*</span></label>
            <textarea id="revComment" name="comment" class="form-control" placeholder="Ceritakan pengalaman pangkas atau transaksi PPOB Anda..." required></textarea>
          </div>
          <button type="submit" class="btn btn-gold">Kirim Ulasan</button>
        </form>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>