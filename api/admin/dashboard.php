<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/includes/helpers.php';

ikiw_start_session();
if (!ikiw_is_admin()) {
  header('Location: ' . ikiw_url('admin/login.php'));
  exit;
}

$pageTitle = 'Dashboard Admin — ' . APP_NAME;
$activeNav = 'admin';
$extraScripts = [ikiw_url('assets/js/admin.js')];

$flashWelcome = $_SESSION['flash_welcome'] ?? null;
unset($_SESSION['flash_welcome']);

$today = date('Y-m-d');
$weekStart = date('Y-m-d', strtotime('-6 days'));
$monthStart = date('Y-m-01');

$summary = [
  'bookings_today' => 0,
  'bookings_pending' => 0,
  'studio_rev_today' => 0,
  'home_rev_today' => 0,
  'ppob_today' => 0,
  'ppob_rev_today' => 0,
  'ppob_fee_today' => 0,
  'rev_week' => 0,
  'rev_month' => 0,
  'ppob_fee_month' => 0,
];
$services = [];
$bookings = [];
$ppobOrders = [];
$gallery = [];
$testimonials = [];
$logs = [];
$settings = [
  'store_open' => '1',
  'closed_note' => '',
  'open_time' => '09:00',
  'close_time' => '21:00',
  'slot_interval' => '30',
];
$dbError = null;

try {
  $pdo = get_db();
  $settings = ikiw_get_settings($pdo);

  $summary['bookings_today'] = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_date = '{$today}'")->fetchColumn();
  $summary['bookings_pending'] = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status IN ('menunggu','dikonfirmasi','proses')")->fetchColumn();
  $summary['studio_rev_today'] = (int)$pdo->query("SELECT COALESCE(SUM(estimated_price),0) FROM bookings WHERE booking_date = '{$today}' AND status = 'selesai' AND service_type = 'studio'")->fetchColumn();
  $summary['home_rev_today'] = (int)$pdo->query("SELECT COALESCE(SUM(estimated_price),0) FROM bookings WHERE booking_date = '{$today}' AND status = 'selesai' AND service_type = 'home_service'")->fetchColumn();

  $summary['ppob_today'] = (int)$pdo->query("SELECT COUNT(*) FROM ppob_orders WHERE DATE(created_at) = '{$today}'")->fetchColumn();
  $summary['ppob_rev_today'] = (int)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM ppob_orders WHERE DATE(created_at) = '{$today}' AND status = 'sukses'")->fetchColumn();
  $summary['ppob_fee_today'] = (int)$pdo->query("SELECT COALESCE(SUM(admin_fee),0) FROM ppob_orders WHERE DATE(created_at) = '{$today}' AND status = 'sukses'")->fetchColumn();

  $bkWeek = (int)$pdo->query("SELECT COALESCE(SUM(estimated_price),0) FROM bookings WHERE booking_date >= '{$weekStart}' AND status = 'selesai'")->fetchColumn();
  $ppWeek = (int)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM ppob_orders WHERE DATE(created_at) >= '{$weekStart}' AND status = 'sukses'")->fetchColumn();
  $summary['rev_week'] = $bkWeek + $ppWeek;

  $bkMonth = (int)$pdo->query("SELECT COALESCE(SUM(estimated_price),0) FROM bookings WHERE booking_date >= '{$monthStart}' AND status = 'selesai'")->fetchColumn();
  $ppMonth = (int)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM ppob_orders WHERE DATE(created_at) >= '{$monthStart}' AND status = 'sukses'")->fetchColumn();
  $summary['rev_month'] = $bkMonth + $ppMonth;
  $summary['ppob_fee_month'] = (int)$pdo->query("SELECT COALESCE(SUM(admin_fee),0) FROM ppob_orders WHERE DATE(created_at) >= '{$monthStart}' AND status = 'sukses'")->fetchColumn();

  $services = $pdo->query('SELECT * FROM services ORDER BY group_type ASC, sort_order ASC, id ASC')->fetchAll();
  $bookings = $pdo->query('SELECT * FROM bookings ORDER BY FIELD(status, "proses", "dikonfirmasi", "menunggu", "selesai", "batal"), booking_date DESC, booking_time ASC, id DESC LIMIT 150')->fetchAll();
  $ppobOrders = $pdo->query('SELECT * FROM ppob_orders ORDER BY id DESC LIMIT 150')->fetchAll();
  try {
    $gallery = $pdo->query('SELECT * FROM gallery ORDER BY sort_order ASC, id ASC')->fetchAll();
  } catch (Throwable) {
  }
  try {
    $testimonials = $pdo->query('SELECT * FROM testimonials ORDER BY id DESC LIMIT 100')->fetchAll();
  } catch (Throwable) {
  }
  try {
    $logs = $pdo->query('SELECT * FROM activity_logs ORDER BY id DESC LIMIT 40')->fetchAll();
  } catch (Throwable) {
  }
} catch (Throwable $e) {
  $dbError = $e->getMessage();
}

$totalRevToday = $summary['studio_rev_today'] + $summary['home_rev_today'] + $summary['ppob_rev_today'];
require dirname(__DIR__, 2) . '/includes/header.php';
?>

<main class="section" style="padding-top:34px;">
  <div class="container">
    <div class="panel-head" style="border-bottom:none; padding-bottom:0; margin-bottom:20px; flex-wrap:wrap;">
      <div>
        <div class="section-eyebrow" style="text-align:left;">Panel Pengelola</div>
        <h1 class="section-title" style="text-align:left; font-size:1.75rem; margin-bottom:4px;">
          Dashboard <?= ikiw_e($_SESSION['admin_name'] ?? 'Admin') ?>
        </h1>
        <p class="section-desc" style="text-align:left;">
          <?= ikiw_e($today) ?> • Toko: <strong><?= ($settings['store_open'] ?? '1') === '1' ? 'BUKA' : 'TUTUP SEMENTARA' ?></strong> • DB: <strong><?= DB_MODE === 'tidb' ? 'TiDB Cloud (SSL)' : 'Lokal (XAMPP)' ?></strong>
        </p>
      </div>
      <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <button type="button" class="btn btn-gold btn-sm" id="addServiceBtn">+ Tambah Layanan</button>
        <a href="<?= ikiw_e(ikiw_url('admin/logout.php')) ?>" class="btn btn-outline-gold btn-sm js-logout-link">Logout</a>
      </div>
    </div>

    <?php if ($flashWelcome !== null): ?>
      <div class="db-alert" id="flashWelcomeBanner" data-message="<?= ikiw_e($flashWelcome) ?>" style="margin:0 0 18px; background:rgba(34,197,94,0.14); border-color:rgba(34,197,94,0.5); color:#BBF7D0; display:flex; align-items:center; justify-content:space-between; gap:12px;">
        <span>✓ <?= ikiw_e($flashWelcome) ?></span>
        <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup notifikasi" style="background:none; border:none; color:#BBF7D0; font-size:1.2rem; line-height:1; cursor:pointer;">&times;</button>
      </div>
    <?php endif; ?>

    <?php if ($dbError !== null): ?>
      <div class="db-alert"><?= ikiw_e($dbError) ?></div>
    <?php endif; ?>

    <!-- KPI Primary -->
    <div class="kpi-grid">
      <div class="kpi-card">
        <span>Booking Hari Ini / Aktif</span>
        <strong><span id="kpiBkToday"><?= $summary['bookings_today'] ?></span> <small style="color:var(--text-muted); font-size:0.85rem;">/ <span id="kpiBkPending"><?= $summary['bookings_pending'] ?></span> aktif</small></strong>
      </div>
      <div class="kpi-card">
        <span>Omzet Hari Ini</span>
        <strong id="kpiRevToday"><?= ikiw_e(ikiw_rupiah($totalRevToday)) ?></strong>
      </div>
      <div class="kpi-card">
        <span>Omzet 7 Hari Terakhir</span>
        <strong id="kpiRevWeek"><?= ikiw_e(ikiw_rupiah($summary['rev_week'])) ?></strong>
      </div>
      <div class="kpi-card">
        <span>Omzet Bulan Ini</span>
        <strong id="kpiRevMonth"><?= ikiw_e(ikiw_rupiah($summary['rev_month'])) ?></strong>
      </div>
    </div>

    <!-- KPI Breakdown -->
    <div class="kpi-subgrid">
      <div class="kpi-mini"><span>Studio Hari Ini</span><strong id="kpiStudioToday"><?= ikiw_e(ikiw_rupiah($summary['studio_rev_today'])) ?></strong></div>
      <div class="kpi-mini"><span>Home Service Hari Ini</span><strong id="kpiHomeToday"><?= ikiw_e(ikiw_rupiah($summary['home_rev_today'])) ?></strong></div>
      <div class="kpi-mini"><span>PPOB Hari Ini (<?= $summary['ppob_today'] ?>x)</span><strong id="kpiPpRevToday"><?= ikiw_e(ikiw_rupiah($summary['ppob_rev_today'])) ?></strong></div>
      <div class="kpi-mini"><span>Profit Admin PPOB (Bulan)</span><strong id="kpiPpFeeMonth"><?= ikiw_e(ikiw_rupiah($summary['ppob_fee_month'])) ?></strong></div>
    </div>

    <!-- Admin Tabs -->
    <div class="admin-tabs">
      <button type="button" class="seg-btn active" data-admin-tab="tab-bookings">Booking (<?= count($bookings) ?>)</button>
      <button type="button" class="seg-btn" data-admin-tab="tab-ppob">PPOB (<?= count($ppobOrders) ?>)</button>
      <button type="button" class="seg-btn" data-admin-tab="tab-services">Layanan &amp; Produk (<?= count($services) ?>)</button>
      <button type="button" class="seg-btn" data-admin-tab="tab-community">Galeri &amp; Testimoni</button>
      <button type="button" class="seg-btn" data-admin-tab="tab-settings">Pengaturan &amp; Akun</button>
      <button type="button" class="seg-btn" data-admin-tab="tab-logs">Log Aktivitas</button>
    </div>

    <!-- Pane: Bookings -->
    <div class="admin-pane active panel-card" id="tab-bookings">
      <div class="panel-head" style="flex-wrap:wrap;">
        <h3>Kelola Antrean Booking</h3>
        <a href="<?= ikiw_e(ikiw_url('api/export.php?type=bookings')) ?>" class="btn btn-outline-gold btn-sm">Export CSV</a>
      </div>
      <div class="admin-toolbar">
        <input type="search" id="bkSearchInput" class="form-control" placeholder="Cari kode / nama / layanan...">
        <select id="bkStatusFilter" class="form-control">
          <option value="all">Semua Status</option>
          <option value="menunggu">Menunggu</option>
          <option value="dikonfirmasi">Dikonfirmasi</option>
          <option value="proses">Proses</option>
          <option value="selesai">Selesai</option>
          <option value="batal">Batal</option>
        </select>
        <input type="date" id="bkDateFilter" class="form-control">
      </div>
      <div class="table-wrap">
        <table class="data-table" id="bkAdminTable">
          <thead>
            <tr>
              <th>Kode</th>
              <th>Pelanggan &amp; WA</th>
              <th>Layanan / Alamat</th>
              <th>Jadwal</th>
              <th>Total</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($bookings)): ?>
              <tr>
                <td colspan="7" class="empty-state">Belum ada data booking.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($bookings as $b): ?>
                <?php
                $cleanWa = preg_replace('/\D+/', '', (string)$b['customer_wa']);
                $waMsg = rawurlencode("Halo {$b['customer_name']}, update booking {$b['booking_code']} ({$b['service_name']} pada {$b['booking_date']} {$b['booking_time']} WIB): Status saat ini *" . strtoupper($b['status']) . "*. Total: " . ikiw_rupiah((int)$b['estimated_price']) . ". Terima kasih — " . APP_NAME);
                $waHref = "https://wa.me/{$cleanWa}?text={$waMsg}";
                $receiptUrl = ikiw_url('admin/receipt.php?type=booking&id=' . (int)$b['id']);
                ?>
                <tr
                  data-row-id="<?= (int)$b['id'] ?>"
                  data-search="<?= ikiw_e(strtolower($b['booking_code'] . ' ' . $b['customer_name'] . ' ' . $b['service_name'] . ' ' . ($b['address'] ?? ''))) ?>"
                  data-status="<?= ikiw_e($b['status']) ?>"
                  data-date="<?= ikiw_e($b['booking_date']) ?>">
                  <td class="mono"><?= ikiw_e($b['booking_code']) ?></td>
                  <td>
                    <strong><?= ikiw_e($b['customer_name']) ?></strong>
                    <div class="form-hint"><a href="<?= ikiw_e($waHref) ?>" target="_blank" rel="noopener" style="color:var(--gold-300);"><?= ikiw_e($b['customer_wa']) ?></a></div>
                  </td>
                  <td>
                    <?= ikiw_e($b['service_name']) ?>
                    <div class="form-hint">
                      <?= $b['service_type'] === 'home_service' ? 'Home: ' . ikiw_e($b['address'] ?: '-') : 'Studio' ?>
                      <?= (int)$b['shipping_fee'] > 0 ? ' (+Ongkir ' . ikiw_e(ikiw_rupiah((int)$b['shipping_fee'])) . ')' : '' ?>
                    </div>
                  </td>
                  <td><?= ikiw_e($b['booking_date']) ?><div class="form-hint"><?= ikiw_e($b['booking_time']) ?> WIB</div>
                  </td>
                  <td><?= ikiw_e(ikiw_rupiah((int)$b['estimated_price'])) ?></td>
                  <td>
                    <select class="status-select js-bk-status" data-id="<?= (int)$b['id'] ?>">
                      <?php foreach (['menunggu', 'dikonfirmasi', 'proses', 'selesai', 'batal'] as $st): ?>
                        <option value="<?= $st ?>" <?= $b['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </td>
                  <td>
                    <div class="action-row">
                      <a href="<?= ikiw_e($receiptUrl) ?>" target="_blank" class="btn btn-outline-gold btn-sm" title="Cetak Struk">Struk</a>
                      <a href="<?= ikiw_e($waHref) ?>" target="_blank" rel="noopener" class="btn btn-wa btn-sm" title="Kirim WA">WA</a>
                      <button type="button" class="btn btn-danger btn-sm js-bk-delete" data-id="<?= (int)$b['id'] ?>">Hapus</button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Pane: PPOB Orders -->
    <div class="admin-pane panel-card" id="tab-ppob">
      <div class="panel-head" style="flex-wrap:wrap;">
        <h3>Kelola Pesanan PPOB</h3>
        <a href="<?= ikiw_e(ikiw_url('api/export.php?type=ppob')) ?>" class="btn btn-outline-gold btn-sm">Export CSV</a>
      </div>
      <div class="admin-toolbar">
        <input type="search" id="ppSearchInput" class="form-control" placeholder="Cari kode / produk / tujuan...">
        <select id="ppStatusFilter" class="form-control">
          <option value="all">Semua Status</option>
          <option value="menunggu">Menunggu</option>
          <option value="diproses">Diproses</option>
          <option value="sukses">Sukses</option>
          <option value="gagal">Gagal</option>
        </select>
      </div>
      <div class="table-wrap">
        <table class="data-table" id="ppAdminTable">
          <thead>
            <tr>
              <th>Kode</th>
              <th>Kategori &amp; Produk</th>
              <th>No. Tujuan / ID</th>
              <th>Pemesan</th>
              <th>Total</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($ppobOrders)): ?>
              <tr>
                <td colspan="7" class="empty-state">Belum ada pesanan PPOB.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($ppobOrders as $p): ?>
                <?php
                $cleanWa = preg_replace('/\D+/', '', (string)($p['customer_wa'] ?? ''));
                $receiptUrl = ikiw_url('admin/receipt.php?type=ppob&id=' . (int)$p['id']);
                $waMsg = rawurlencode("Halo, update pesanan PPOB {$p['order_code']} ({$p['product_name']} - {$p['target_number']}): Status *" . strtoupper($p['status']) . "*. Total: " . ikiw_rupiah((int)$p['total_amount']) . ". Terima kasih — " . APP_NAME);
                $waHref = $cleanWa !== '' ? "https://wa.me/{$cleanWa}?text={$waMsg}" : '';
                ?>
                <tr
                  data-row-id="<?= (int)$p['id'] ?>"
                  data-search="<?= ikiw_e(strtolower($p['order_code'] . ' ' . $p['product_name'] . ' ' . $p['target_number'] . ' ' . ($p['customer_name'] ?? ''))) ?>"
                  data-status="<?= ikiw_e($p['status']) ?>">
                  <td class="mono"><?= ikiw_e($p['order_code']) ?></td>
                  <td>
                    <strong><?= ikiw_e($p['product_name']) ?></strong>
                    <div class="form-hint"><?= ikiw_e($p['category']) ?></div>
                  </td>
                  <td class="mono"><?= ikiw_e($p['target_number']) ?></td>
                  <td>
                    <?= ikiw_e($p['customer_name'] ?: '-') ?>
                    <?php if (!empty($p['customer_wa'])): ?><div class="form-hint"><?= ikiw_e($p['customer_wa']) ?></div><?php endif; ?>
                  </td>
                  <td><?= ikiw_e(ikiw_rupiah((int)$p['total_amount'])) ?></td>
                  <td>
                    <select class="status-select js-pp-status" data-id="<?= (int)$p['id'] ?>">
                      <?php foreach (['menunggu', 'diproses', 'sukses', 'gagal'] as $st): ?>
                        <option value="<?= $st ?>" <?= $p['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </td>
                  <td>
                    <div class="action-row">
                      <a href="<?= ikiw_e($receiptUrl) ?>" target="_blank" class="btn btn-outline-gold btn-sm">Struk</a>
                      <?php if ($waHref !== ''): ?><a href="<?= ikiw_e($waHref) ?>" target="_blank" rel="noopener" class="btn btn-wa btn-sm">WA</a><?php endif; ?>
                      <button type="button" class="btn btn-danger btn-sm js-pp-delete" data-id="<?= (int)$p['id'] ?>">Hapus</button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Pane: Services CRUD -->
    <div class="admin-pane panel-card" id="tab-services">
      <div class="panel-head">
        <h3>Kelola Paket Pangkas &amp; Katalog PPOB</h3>
        <button type="button" class="btn btn-gold btn-sm js-open-add-svc">+ Tambah Item</button>
      </div>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Grup</th>
              <th>Kategori</th>
              <th>Nama Item</th>
              <th>Mode</th>
              <th>Harga</th>
              <th>Aktif</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($services as $s): ?>
              <tr>
                <td><span class="badge <?= $s['group_type'] === 'barber' ? 'badge-confirm' : 'badge-wait' ?>"><?= strtoupper(ikiw_e($s['group_type'])) ?></span></td>
                <td><?= ikiw_e($s['category']) ?></td>
                <td>
                  <strong><?= ikiw_e($s['name']) ?></strong>
                  <?php if (!empty($s['badge'])): ?><span class="promo-badge" style="margin-left:6px;"><?= ikiw_e($s['badge']) ?></span><?php endif; ?>
                  <div class="form-hint"><?= ikiw_e($s['description'] ?? '') ?></div>
                </td>
                <td><?= ikiw_e($s['service_mode']) ?></td>
                <td><?= ikiw_e(ikiw_rupiah((int)$s['price'])) ?></td>
                <td><?= (int)$s['is_active'] === 1 ? '<span class="badge badge-done">Ya</span>' : '<span class="badge badge-cancel">Tidak</span>' ?></td>
                <td>
                  <div class="action-row">
                    <button type="button" class="btn btn-outline-gold btn-sm js-svc-edit" data-item='<?= ikiw_e(json_encode($s, JSON_UNESCAPED_UNICODE)) ?>'>Edit</button>
                    <button type="button" class="btn btn-danger btn-sm js-svc-delete" data-id="<?= (int)$s['id'] ?>">Hapus</button>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Pane: Galeri & Testimoni -->
    <div class="admin-pane" id="tab-community">
      <div class="split-grid">
        <div class="panel-card">
          <div class="panel-head">
            <h3>Galeri Model Rambut</h3>
            <span class="mini-pill gold"><?= count($gallery) ?> item</span>
          </div>
          <form id="galleryForm" class="form-grid" style="margin-bottom:16px;">
            <input type="hidden" name="id" id="galId" value="0">
            <div class="form-grid two-col">
              <div class="form-group">
                <label>Judul Model</label>
                <input type="text" name="title" id="galTitle" class="form-control" placeholder="Mis. Low Taper Fade" required>
              </div>
              <div class="form-group">
                <label>Kategori</label>
                <input type="text" name="category" id="galCategory" class="form-control" value="Fade" required>
              </div>
            </div>
            <div class="form-group">
              <label>URL Gambar (Opsional)</label>
              <input type="text" name="image_url" id="galImage" class="form-control" placeholder="https://... atau assets/foto.jpg">
            </div>
            <div class="form-group">
              <label>Deskripsi Singkat</label>
              <input type="text" name="description" id="galDesc" class="form-control" placeholder="Keterangan potongan">
            </div>
            <button type="submit" class="btn btn-gold btn-sm">Simpan Model Galeri</button>
          </form>

          <div class="table-wrap">
            <table class="data-table" style="min-width:420px;">
              <thead>
                <tr>
                  <th>Model</th>
                  <th>Kategori</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($gallery as $g): ?>
                  <tr>
                    <td><strong><?= ikiw_e($g['title']) ?></strong>
                      <div class="form-hint"><?= ikiw_e($g['description'] ?? '') ?></div>
                    </td>
                    <td><?= ikiw_e($g['category']) ?></td>
                    <td><button type="button" class="btn btn-danger btn-sm js-gal-delete" data-id="<?= (int)$g['id'] ?>">Hapus</button></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="panel-card">
          <div class="panel-head">
            <h3>Moderasi Testimoni</h3>
            <span class="mini-pill blue"><?= count($testimonials) ?> ulasan</span>
          </div>
          <div class="table-wrap">
            <table class="data-table" style="min-width:420px;">
              <thead>
                <tr>
                  <th>Pelanggan &amp; Ulasan</th>
                  <th>Tampil</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($testimonials)): ?>
                  <tr>
                    <td colspan="3" class="empty-state">Belum ada testimoni.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($testimonials as $t): ?>
                    <tr>
                      <td>
                        <strong><?= ikiw_e($t['customer_name']) ?></strong> (<?= (int)$t['rating'] ?>★ • <?= ikiw_e($t['service_type']) ?>)
                        <div class="form-hint">"<?= ikiw_e($t['comment']) ?>"</div>
                      </td>
                      <td>
                        <button type="button" class="btn btn-sm <?= (int)$t['is_approved'] === 1 ? 'btn-outline-gold' : 'btn-ghost' ?> js-rev-toggle" data-id="<?= (int)$t['id'] ?>" data-approved="<?= (int)$t['is_approved'] === 1 ? '0' : '1' ?>">
                          <?= (int)$t['is_approved'] === 1 ? 'Tampil' : 'Sembunyi' ?>
                        </button>
                      </td>
                      <td><button type="button" class="btn btn-danger btn-sm js-rev-delete" data-id="<?= (int)$t['id'] ?>">Hapus</button></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- Pane: Pengaturan Toko, Profil & Ganti Password -->
    <div class="admin-pane" id="tab-settings">
      <div class="split-grid">
        <div class="panel-card">
          <div class="panel-head">
            <h3>Status Toko &amp; Slot Jam</h3>
            <span class="mini-pill <?= ($settings['store_open'] ?? '1') === '1' ? 'gold' : 'red' ?>">
              <?= ($settings['store_open'] ?? '1') === '1' ? 'BUKA' : 'TUTUP' ?>
            </span>
          </div>
          <form id="storeSettingsForm" class="form-grid">
            <div class="form-group">
              <label for="stOpen">Status Operasional Toko</label>
              <select id="stOpen" name="store_open" class="form-control">
                <option value="1" <?= ($settings['store_open'] ?? '1') === '1' ? 'selected' : '' ?>>BUKA (Terima Booking Online)</option>
                <option value="0" <?= ($settings['store_open'] ?? '1') === '0' ? 'selected' : '' ?>>TUTUP SEMENTARA / PENUH</option>
              </select>
            </div>
            <div class="form-grid two-col">
              <div class="form-group">
                <label for="stOpenTime">Jam Buka</label>
                <input type="time" id="stOpenTime" name="open_time" class="form-control" value="<?= ikiw_e($settings['open_time']) ?>" required>
              </div>
              <div class="form-group">
                <label for="stCloseTime">Jam Tutup</label>
                <input type="time" id="stCloseTime" name="close_time" class="form-control" value="<?= ikiw_e($settings['close_time']) ?>" required>
              </div>
            </div>
            <div class="form-group">
              <label for="stInterval">Interval Slot Jam Booking</label>
              <select id="stInterval" name="slot_interval" class="form-control">
                <option value="30" <?= ($settings['slot_interval'] ?? '30') === '30' ? 'selected' : '' ?>>Setiap 30 Menit</option>
                <option value="45" <?= ($settings['slot_interval'] ?? '30') === '45' ? 'selected' : '' ?>>Setiap 45 Menit</option>
                <option value="60" <?= ($settings['slot_interval'] ?? '30') === '60' ? 'selected' : '' ?>>Setiap 60 Menit</option>
              </select>
            </div>
            <div class="form-group">
              <label for="stClosedNote">Pesan Saat Toko Tutup</label>
              <textarea id="stClosedNote" name="closed_note" class="form-control"><?= ikiw_e($settings['closed_note']) ?></textarea>
            </div>
            <button type="submit" class="btn btn-gold">Simpan Pengaturan Toko</button>
          </form>
        </div>

        <div class="form-grid" style="gap:20px;">
          <div class="panel-card">
            <div class="panel-head">
              <h3>Profil Admin</h3>
            </div>
            <form id="profileForm" class="form-grid">
              <div class="form-group">
                <label for="profName">Nama Tampilan</label>
                <input type="text" id="profName" name="display_name" class="form-control" value="<?= ikiw_e($_SESSION['admin_name'] ?? 'Admin Ikiw') ?>" required>
              </div>
              <div class="form-group">
                <label for="profUser">Username Login</label>
                <input type="text" id="profUser" name="username" class="form-control" value="<?= ikiw_e($_SESSION['admin_username'] ?? 'admin') ?>" required>
              </div>
              <button type="submit" class="btn btn-outline-gold">Simpan Profil</button>
            </form>
          </div>

          <div class="panel-card">
            <div class="panel-head">
              <h3>Ganti Password Admin</h3>
            </div>
            <form id="changePasswordForm" class="form-grid" autocomplete="off">
              <div class="form-group">
                <label for="currentPassword">Password Lama <span class="req">*</span></label>
                <input type="password" id="currentPassword" name="current_password" class="form-control" required>
              </div>
              <div class="form-grid two-col">
                <div class="form-group">
                  <label for="newPassword">Password Baru <span class="req">*</span></label>
                  <input type="password" id="newPassword" name="new_password" class="form-control" minlength="8" placeholder="Min. 8 karakter" required>
                </div>
                <div class="form-group">
                  <label for="confirmPassword">Ulangi Password <span class="req">*</span></label>
                  <input type="password" id="confirmPassword" name="confirm_password" class="form-control" minlength="8" required>
                </div>
              </div>
              <button type="submit" class="btn btn-gold" id="changePasswordBtn">Simpan Password Baru</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- Pane: Activity Logs -->
    <div class="admin-pane panel-card" id="tab-logs">
      <div class="panel-head">
        <h3>Log Aktivitas Admin</h3>
        <span class="mini-pill blue">40 terbaru</span>
      </div>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Waktu</th>
              <th>Admin</th>
              <th>Aksi</th>
              <th>Detail</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($logs)): ?>
              <tr>
                <td colspan="4" class="empty-state">Belum ada log aktivitas tercatat.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($logs as $l): ?>
                <tr>
                  <td class="mono"><?= ikiw_e($l['created_at']) ?></td>
                  <td><?= ikiw_e($l['admin_username']) ?></td>
                  <td><span class="badge badge-confirm"><?= ikiw_e($l['action']) ?></span></td>
                  <td><?= ikiw_e($l['detail'] ?? '-') ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</main>

<!-- Service CRUD Modal -->
<div class="modal-backdrop" id="svcModal" aria-hidden="true" role="dialog" aria-modal="true">
  <div class="modal-card modal-wide">
    <button type="button" class="modal-close" id="svcModalClose" aria-label="Tutup">&times;</button>
    <h3 class="modal-title" id="svcModalTitle">Tambah Layanan / Produk PPOB</h3>
    <p class="modal-subtitle">Lengkapi detail di bawah lalu simpan.</p>
    <form id="svcForm" class="form-grid">
      <input type="hidden" name="id" id="svcId" value="0">
      <div class="form-grid two-col">
        <div class="form-group">
          <label for="svcGroup">Grup</label>
          <select id="svcGroup" name="group_type" class="form-control">
            <option value="barber">Pangkas Rambut (Barber)</option>
            <option value="ppob">Produk PPOB</option>
          </select>
        </div>
        <div class="form-group">
          <label for="svcMode">Mode Layanan</label>
          <select id="svcMode" name="service_mode" class="form-control">
            <option value="studio">Studio</option>
            <option value="home_service">Siap Panggilan</option>
            <option value="both">Keduanya</option>
            <option value="digital">Digital (PPOB)</option>
          </select>
        </div>
      </div>
      <div class="form-grid two-col">
        <div class="form-group">
          <label for="svcCategory">Kategori</label>
          <input type="text" id="svcCategory" name="category" class="form-control" required>
        </div>
        <div class="form-group">
          <label for="svcPrice">Harga (Rp)</label>
          <input type="number" id="svcPrice" name="price" class="form-control" min="0" required>
        </div>
      </div>
      <div class="form-group">
        <label for="svcName">Nama Layanan / Produk</label>
        <input type="text" id="svcName" name="name" class="form-control" required>
      </div>
      <div class="form-group">
        <label for="svcDesc">Deskripsi Singkat</label>
        <textarea id="svcDesc" name="description" class="form-control"></textarea>
      </div>
      <div class="form-grid two-col">
        <div class="form-group">
          <label for="svcDuration">Durasi Menit (Opsional)</label>
          <input type="number" id="svcDuration" name="duration_minutes" class="form-control" min="0">
        </div>
        <div class="form-group">
          <label for="svcBadge">Badge Promo (Opsional)</label>
          <input type="text" id="svcBadge" name="badge" class="form-control">
        </div>
      </div>
      <div class="form-grid two-col">
        <div class="form-group">
          <label for="svcSort">Urutan Tampil</label>
          <input type="number" id="svcSort" name="sort_order" class="form-control" value="0">
        </div>
        <div class="form-group">
          <label for="svcActive">Status Aktif</label>
          <select id="svcActive" name="is_active" class="form-control">
            <option value="1">Aktif</option>
            <option value="0">Nonaktif</option>
          </select>
        </div>
      </div>
      <div class="form-actions" style="margin-top:8px;">
        <button type="submit" class="btn btn-gold btn-block">Simpan Item</button>
        <button type="button" class="btn btn-outline-gold" id="svcCancelBtn">Batal</button>
      </div>
    </form>
  </div>
</div>

<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>