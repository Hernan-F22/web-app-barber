# PANGKAS RAMBUT IKIW & PPOB

Web aplikasi berbasis **PHP Native (PDO MySQL + dukungan SSL)**, **HTML5**, **CSS3**, dan **Vanilla JavaScript** tanpa build step rumit. Dirancang **lokal-first untuk XAMPP / Apache** agar tampilan dan alur UI/UX bisa langsung dicek di browser, sekaligus siap dipindahkan ke **Vercel + TiDB Cloud**.

---

## Fitur Utama
- **Landing Page Modern** (Navy `#0F2238 / #132940`, Emas Metalik `#D4AF37 / #F3D06B`, aksen Barber Pole Merah-Biru):
  - Hero dengan logo `assets/logo-ikiw.png` (juga dipakai di navbar, favicon, dan footer).
  - Paket Pangkas Studio & Siap Panggilan (*Home Service*) dengan tab filter & kartu hover.
  - Katalog PPOB dengan **live filter** kategori + pencarian cepat (Pulsa, Token Listrik, Voucher, Tagihan, Paket Data).
  - Tombol WhatsApp otomatis ke `wa.me/6282148761927` dengan format pesan terisi otomatis dari formulir.
- **Booking Pangkas Rambut**:
  - Toggle **Studio vs Siap Panggilan** (otomatis menampilkan input **Alamat** & **Estimasi Jarak/Patokan** jika memilih panggilan).
  - Simpan ke database `bookings`, tampilkan modal konfirmasi + link WA, dan daftar antrean/status publik.
- **Order PPOB**:
  - Form kategori, produk cepat / manual, nomor tujuan / ID pelanggan, nominal, dan estimasi total (+ biaya admin).
  - Simpan ke database `ppob_orders` dan tampilkan riwayat pesanan (nomor disamarkan untuk privasi publik).
- **Admin Panel** (`admin/login.php`, `admin/dashboard.php`):
  - Login berbasis session + proteksi CSRF & `password_hash()` / `password_verify()`.
  - Rekap ringkas harian (booking hari ini, antrean aktif, order PPOB, omzet selesai).
  - Ubah status booking & PPOB secara langsung + hapus data.
  - CRUD layanan pangkas & produk PPOB.

---

## Struktur Folder
```text
barber_ikiw/
├── .env.example          # Template konfigurasi lokal XAMPP & TiDB Cloud
├── .gitignore
├── vercel.json           # Konfigurasi routing & runtime vercel-php
├── index.php             # Halaman utama (landing + booking + PPOB + antrean)
├── config/
│   └── db.php            # Dual-mode PDO MySQL (local XAMPP & TiDB Cloud SSL)
├── includes/
│   ├── helpers.php       # Escaping, rupiah, WA normalizer, session, CSRF
│   ├── header.php        # Komponen header & navbar
│   └── footer.php        # Komponen footer, floating WA, modal & toast
├── api/
│   ├── bootstrap.php     # Helper JSON & validasi metode
│   ├── services.php      # GET daftar paket pangkas / produk PPOB
│   ├── bookings.php      # GET antrean / POST booking baru
│   ├── ppob.php          # GET riwayat / POST order PPOB baru
│   └── admin.php         # Endpoint admin (session + CSRF): CRUD & update status
├── admin/
│   ├── login.php         # Login admin
│   ├── logout.php        # Logout admin
│   └── dashboard.php     # Dashboard rekap harian, antrean, PPOB & CRUD layanan
├── database/
│   ├── schema.sql        # Tabel admins, services, bookings, ppob_orders
│   └── seed.sql          # Data awal contoh + admin default
└── assets/
    ├── logo-ikiw.png     # Aset logo utama (bisa diganti file logo sendiri)
    ├── css/style.css     # Stylesheet mobile-first
    └── js/
        ├── app.js        # Interaksi halaman publik
        └── admin.js      # Interaksi dashboard admin
```

---

## 1. Menjalankan di Lokal (XAMPP / Apache)

1. Pastikan folder project berada di dalam `htdocs` (saat ini: `D:\xampp\htdocs\barber_ikiw`).
2. Buka **XAMPP Control Panel**, nyalakan **Apache** dan **MySQL**.
3. Import database melalui **phpMyAdmin** (`http://localhost/phpmyadmin`):
   - Import `database/schema.sql`
   - Import `database/seed.sql`
   *(Atau jalankan lewat CLI MySQL XAMPP).*
4. (Opsional) Salin `.env.example` menjadi `.env` jika ingin mengubah nama database, password, alamat toko, atau nomor WA. Secara default `config/db.php` sudah memakai mode `local` (`127.0.0.1:3306`, DB `pangkas_ikiw`, user `root`, password kosong).
5. Buka di browser:
   - Halaman Utama: `http://localhost/barber_ikiw/`
   - Panel Admin: `http://localhost/barber_ikiw/admin/login.php`
   - Login default lokal: **Username:** `admin` | **Password:** `ikiwadmin123` *(wajib diganti sebelum online!)*.

> **Catatan Logo:** File `assets/logo-ikiw.png` sudah tersedia sebagai logo emblem navy-emas. Jika Anda memiliki file logo sendiri, cukup timpa `assets/logo-ikiw.png` dengan file Anda tanpa perlu mengubah kode.

---

## 2. Migrasi Database ke TiDB Cloud Serverless

1. Buat cluster baru di [TiDB Cloud](https://tidbcloud.com/).
2. Import `database/schema.sql` lalu `database/seed.sql` melalui SQL Editor TiDB Cloud atau klien MySQL yang mendukung SSL.
3. Ganti password admin default dengan hash bcrypt baru (jalankan `php -r "echo password_hash('PASSWORD_BARU', PASSWORD_DEFAULT);"` lalu update kolom `password_hash` di tabel `admins`).
4. Catat detail koneksi dari TiDB Cloud:
   - `DB_MODE=tidb`
   - `DB_HOST=<gateway>.tidbcloud.com`
   - `DB_PORT=4000`
   - `DB_NAME=pangkas_ikiw`
   - `DB_USER=<user>.root`
   - `DB_PASS=<password>`
   - `DB_SSL_CA=/etc/ssl/certs/ca-certificates.crt` (di Linux/Vercel) atau path CA bundle lokal Windows (`D:/xampp/apache/bin/curl-ca-bundle.crt`).

---

## 3. Deploy ke Vercel & Batasan Penting (Jujur)

Project ini menyertakan `vercel.json` menggunakan community runtime `vercel-php`. Sebelum deploy ke produksi, pahami beberapa batasan PHP di Vercel Serverless:

1. **Session PHP bersifat *ephemeral*:**
   - Secara default, PHP menyimpan session di filesystem (`/tmp`). Di lingkungan serverless Vercel, container dapat berganti (*cold start*) sehingga admin bisa ter-logout secara acak.
   - **Solusi jika produksi ramai:** pindahkan session handler ke database (TiDB Cloud) atau Redis (Upstash), atau gunakan host PHP tradisional (shared hosting / VPS / Railway) yang mendukung session & Apache secara native.
2. **Tidak cocok untuk upload file permanen:**
   - Filesystem Vercel bersifat *read-only* (kecuali `/tmp` sementara). Jika kelak butuh fitur upload foto bukti bayar atau foto katalog, gunakan object storage (Cloudflare R2, S3, Cloudinary, atau Supabase Storage).
3. **Versi Runtime `vercel-php`:**
   - `vercel-php` adalah runtime komunitas, bukan runtime resmi Vercel. Pastikan mengecek versi Node/PHP yang didukung di repository `vercel-community/php` jika terjadi build error.
4. **Checklist IP & SSL TiDB Cloud:**
   - Pastikan **IP Allowlist / Public Access** di TiDB Cloud mengizinkan koneksi dari Vercel (karena IP serverless bersifat dinamis, biasanya harus membuka akses `0.0.0.0/0` **dengan password kuat + SSL wajib**).
   - Pastikan Environment Variables di Vercel Dashboard sudah diisi lengkap (`DB_MODE`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_SSL_VERIFY=true`, `DB_SSL_CA=/etc/ssl/certs/ca-certificates.crt`, `STORE_WA`).
   - Pastikan `PDO::MYSQL_ATTR_SSL_CA` / `Pdo\Mysql::ATTR_SSL_CA` aktif pada mode `tidb` (sudah ditangani otomatis di `config/db.php`).
