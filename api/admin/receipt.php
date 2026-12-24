<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/includes/helpers.php';

ikiw_start_session();
if (!ikiw_is_admin()) {
  header('Location: ' . ikiw_url('admin/login.php'));
  exit;
}

$type = trim((string)($_GET['type'] ?? 'booking'));
$id = (int)($_GET['id'] ?? 0);
$pdo = get_db();

$row = null;
if ($type === 'ppob') {
  $stmt = $pdo->prepare('SELECT * FROM ppob_orders WHERE id = :id LIMIT 1');
  $stmt->execute([':id' => $id]);
  $row = $stmt->fetch();
} else {
  $type = 'booking';
  $stmt = $pdo->prepare('SELECT * FROM bookings WHERE id = :id LIMIT 1');
  $stmt->execute([':id' => $id]);
  $row = $stmt->fetch();
}

if (!$row) {
  http_response_code(404);
  exit('Data transaksi tidak ditemukan.');
}

$waLines = [
  "STRUK " . APP_NAME,
  "----------------------------",
];
$customerWa = preg_replace('/\D+/', '', (string)($row['customer_wa'] ?? ''));

if ($type === 'booking') {
  $waLines[] = "Kode: " . $row['booking_code'];
  $waLines[] = "Pelanggan: " . $row['customer_name'];
  $waLines[] = "Layanan: " . $row['service_name'];
  $waLines[] = "Mode: " . ($row['service_type'] === 'home_service' ? 'Siap Panggilan' : 'Studio');
  $waLines[] = "Jadwal: " . $row['booking_date'] . " • " . $row['booking_time'] . " WIB";
  if ((int)$row['shipping_fee'] > 0) {
    $waLines[] = "Ongkir: " . ikiw_rupiah((int)$row['shipping_fee']);
  }
  $waLines[] = "Total: " . ikiw_rupiah((int)$row['estimated_price']);
  $waLines[] = "Status: " . strtoupper((string)$row['status']);
} else {
  $waLines[] = "Kode: " . $row['order_code'];
  $waLines[] = "Kategori: " . $row['category'];
  $waLines[] = "Produk: " . $row['product_name'];
  $waLines[] = "No. Tujuan/ID: " . $row['target_number'];
  $waLines[] = "Nominal: " . ikiw_rupiah((int)$row['amount']);
  $waLines[] = "Admin: " . ikiw_rupiah((int)$row['admin_fee']);
  $waLines[] = "Total: " . ikiw_rupiah((int)$row['total_amount']);
  $waLines[] = "Status: " . strtoupper((string)$row['status']);
}
$waLines[] = "----------------------------";
$waLines[] = "Terima kasih telah menggunakan layanan kami!";

$waHref = $customerWa !== ''
  ? 'https://wa.me/' . $customerWa . '?text=' . rawurlencode(implode("\n", $waLines))
  : '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Struk <?= ikiw_e($type === 'booking' ? $row['booking_code'] : $row['order_code']) ?> — <?= ikiw_e(APP_NAME) ?></title>
  <style>
    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      padding: 24px 12px;
      font-family: 'Courier New', Courier, monospace;
      background: #0F2238;
      color: #111;
    }

    .receipt {
      width: 300px;
      max-width: 100%;
      margin: 0 auto;
      background: #fff;
      padding: 18px 16px;
      border-radius: 6px;
      box-shadow: 0 12px 32px rgba(0, 0, 0, 0.35);
      font-size: 12px;
      line-height: 1.5;
    }

    .center {
      text-align: center;
    }

    .logo {
      width: 58px;
      height: 58px;
      border-radius: 50%;
      margin: 0 auto 6px;
      display: block;
      object-fit: cover;
    }

    h1 {
      font-size: 14px;
      margin: 0 0 2px;
    }

    .muted {
      color: #555;
      font-size: 11px;
    }

    .line {
      border-top: 1px dashed #333;
      margin: 10px 0;
    }

    .row {
      display: flex;
      justify-content: space-between;
      gap: 8px;
      padding: 2px 0;
    }

    .row strong {
      text-align: right;
    }

    .total {
      font-size: 14px;
      font-weight: bold;
    }

    .actions {
      width: 300px;
      max-width: 100%;
      margin: 14px auto 0;
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
      justify-content: center;
    }

    .btn {
      padding: 9px 14px;
      border-radius: 8px;
      border: none;
      cursor: pointer;
      text-decoration: none;
      font-family: system-ui, sans-serif;
      font-size: 13px;
      font-weight: 700;
    }

    .btn-print {
      background: #D4AF37;
      color: #0F2238;
    }

    .btn-wa {
      background: #16A34A;
      color: #fff;
    }

    .btn-back {
      background: #1E3A5F;
      color: #fff;
    }

    @media print {
      body {
        background: #fff;
        padding: 0;
      }

      .receipt {
        box-shadow: none;
        width: 58mm;
        padding: 4mm;
      }

      .actions {
        display: none;
      }
    }
  </style>
</head>

<body>
  <div class="receipt">
    <div class="center">
      <img src="<?= ikiw_e(ikiw_url('assets/logo-ikiw.png')) ?>?v=2" alt="Logo" class="logo">
      <h1><?= ikiw_e(APP_NAME) ?></h1>
      <div class="muted"><?= ikiw_e(APP_ADDRESS) ?></div>
      <div class="muted">WA: +<?= ikiw_e(preg_replace('/\D+/', '', APP_WA)) ?></div>
    </div>

    <div class="line"></div>

    <?php if ($type === 'booking'): ?>
      <div class="row"><span>Kode</span><strong><?= ikiw_e($row['booking_code']) ?></strong></div>
      <div class="row"><span>Tanggal</span><strong><?= ikiw_e($row['booking_date']) ?> <?= ikiw_e($row['booking_time']) ?></strong></div>
      <div class="row"><span>Pelanggan</span><strong><?= ikiw_e($row['customer_name']) ?></strong></div>
      <div class="row"><span>Mode</span><strong><?= $row['service_type'] === 'home_service' ? 'Siap Panggilan' : 'Studio' ?></strong></div>
      <div class="row"><span>Layanan</span><strong><?= ikiw_e($row['service_name']) ?></strong></div>
      <?php if (!empty($row['address'])): ?>
        <div class="row"><span>Alamat</span><strong><?= ikiw_e($row['address']) ?></strong></div>
      <?php endif; ?>
      <div class="line"></div>
      <?php if ((int)$row['shipping_fee'] > 0): ?>
        <div class="row"><span>Paket</span><span><?= ikiw_e(ikiw_rupiah((int)$row['estimated_price'] - (int)$row['shipping_fee'])) ?></span></div>
        <div class="row"><span>Ongkir</span><span><?= ikiw_e(ikiw_rupiah((int)$row['shipping_fee'])) ?></span></div>
      <?php endif; ?>
      <div class="row total"><span>TOTAL</span><strong><?= ikiw_e(ikiw_rupiah((int)$row['estimated_price'])) ?></strong></div>
      <div class="row"><span>Status</span><strong><?= strtoupper(ikiw_e($row['status'])) ?></strong></div>
    <?php else: ?>
      <div class="row"><span>Kode</span><strong><?= ikiw_e($row['order_code']) ?></strong></div>
      <div class="row"><span>Waktu</span><strong><?= ikiw_e(substr((string)$row['created_at'], 0, 16)) ?></strong></div>
      <div class="row"><span>Kategori</span><strong><?= ikiw_e($row['category']) ?></strong></div>
      <div class="row"><span>Produk</span><strong><?= ikiw_e($row['product_name']) ?></strong></div>
      <div class="row"><span>Tujuan/ID</span><strong><?= ikiw_e($row['target_number']) ?></strong></div>
      <?php if (!empty($row['customer_name'])): ?>
        <div class="row"><span>Pemesan</span><strong><?= ikiw_e($row['customer_name']) ?></strong></div>
      <?php endif; ?>
      <div class="line"></div>
      <div class="row"><span>Nominal</span><span><?= ikiw_e(ikiw_rupiah((int)$row['amount'])) ?></span></div>
      <div class="row"><span>Biaya Admin</span><span><?= ikiw_e(ikiw_rupiah((int)$row['admin_fee'])) ?></span></div>
      <div class="row total"><span>TOTAL</span><strong><?= ikiw_e(ikiw_rupiah((int)$row['total_amount'])) ?></strong></div>
      <div class="row"><span>Status</span><strong><?= strtoupper(ikiw_e($row['status'])) ?></strong></div>
    <?php endif; ?>

    <div class="line"></div>
    <div class="center muted">
      Terima kasih telah mempercayakan<br>
      kebutuhan pangkas &amp; PPOB kepada kami.<br>
      Simpan struk ini sebagai bukti transaksi.
    </div>
  </div>

  <div class="actions">
    <button type="button" class="btn btn-print" onclick="window.print()">Cetak Struk</button>
    <?php if ($waHref !== ''): ?>
      <a href="<?= ikiw_e($waHref) ?>" target="_blank" rel="noopener" class="btn btn-wa">Kirim ke WA</a>
    <?php endif; ?>
    <a href="<?= ikiw_e(ikiw_url('admin/dashboard.php')) ?>" class="btn btn-back">Kembali</a>
  </div>
</body>

</html>