# TIKETIN — Online Ticket Booking & Management System (CodeIgniter 4)

![CodeIgniter](https://img.shields.io/badge/CodeIgniter-4.7.6-EF4223?style=flat-square&logo=codeigniter&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3.3-7952B3?style=flat-square&logo=bootstrap&logoColor=white)
![MySQL](https://img.shields.io/badge/Database-MySQL%208%20%2F%20MariaDB-4479A1?style=flat-square&logo=mysql&logoColor=white)
![PHPUnit](https://img.shields.io/badge/PHPUnit-5%20Tests%20%7C%2068%20Assertions%20PASS-059669?style=flat-square)

Aplikasi web pemesanan dan pengelolaan tiket acara online berbasis **CodeIgniter 4**, **MySQL**, dan **Bootstrap 5** untuk mata kuliah **PBKK (Pemrograman Berbasis Kerangka Kerja)** — Dosen Pengampu **Fajar Baskoro** — berdasarkan dokumen `PRD_Aplikasi_TIKETIN_CodeIgniter4.pdf`.

- **Nama:** Farrel Prastita Ramadhan
- **NRP:** `5025241219`
- **Kelas:** PBKK D
- **Repository:** [https://github.com/Parellllll/TIiketin-](https://github.com/Parellllll/TIiketin-)

> 📄 **Laporan Lengkap + 24 Screenshot + Hasil Uji Coba:** baca **[`LAPORAN.md`](LAPORAN.md)**, unduh PDF siap kumpul **[`docs/Laporan_TIKETIN_PBKK_D_5025241219.pdf`](docs/Laporan_TIKETIN_PBKK_D_5025241219.pdf)**, atau buka **[`docs/laporan.html`](docs/laporan.html)**.

---

## Pratinjau Aplikasi

| Beranda Publik (`/`) | Dashboard Super Admin (`/admin/dashboard`) |
| :---: | :---: |
| ![Homepage TIKETIN](docs/screenshots/01_homepage.png) | ![Dashboard Admin TIKETIN](docs/screenshots/12_admin_dashboard.png) |

| E-Ticket PDF + QR Code (`Dompdf`) | Validasi QR Check-In (`Ticket Officer`) |
| :---: | :---: |
| ![E-Ticket PDF](docs/screenshots/10_eticket_pdf_output.png) | ![Check-In QR Berhasil](docs/screenshots/21_officer_checkin_success.png) |

*(Lihat seluruh **24 screenshot lengkap** — termasuk uji penolakan scan duplikat `ALREADY_USED`, ekspor laporan PDF, dan hasil terminal PHPUnit — di [`LAPORAN.md`](LAPORAN.md)).*

---

## Fitur Utama (68 Functional Requirements — PRD v1.0)

- **5 Kategori Tiket Acara:** Seminar & Workshop, Konser & Pertunjukan, Kegiatan Pendidikan, Festival & Pameran, Kegiatan Komunitas.
- **4 Role Pengguna (RBAC):** `Super Admin`, `Event Organizer`, `Ticket Officer`, `Customer` (dengan `AuthFilter`, `RoleFilter`, dan otorisasi kepemilikan data).
- **Booking & Reservasi Stok Atomik (`BookingService`):**
  - Rumus stok: `Available = Quota - Reserved Qty - Sold Qty` (menggunakan transaksi DB & `SELECT ... FOR UPDATE` pada MySQL).
  - Batas waktu bayar **15 menit** (countdown live) + pelepasan stok otomatis saat *expired*.
  - Rumus total: `Total = (Harga × Qty) + Admin Fee - Discount` + snapshot harga di `booking_items`.
- **Pembayaran & Webhook (`PaymentService`):**
  - **Payment Gateway Sandbox** (QRIS, VA BCA, VA Mandiri, GoPay, OVO) dengan verifikasi **HMAC-SHA256** (`X-Tiketin-Signature`) dan **idempotency** (`payment_logs`).
  - **Transfer Bank Manual + Upload Bukti** dengan verifikasi Approve/Tolak oleh Admin/Organizer.
- **E-Ticket PDF & QR Validation (`TicketService` & `QRCodeService`):**
  - Penerbitan E-Ticket otomatis setelah `Paid` dengan `qr_token` acak 32 karakter (`chillerlan/php-qrcode` v6).
  - Unduh **E-Ticket PDF** (`dompdf/dompdf` v3.1).
  - Scanner kamera QR (`html5-qrcode`) + input manual & validasi check-in atomik (`Valid` → `Used`) anti-penggunaan ulang.
- **Dashboard Analitik & 7 Laporan (`ReportService`):**
  - Grafik **Chart.js** + tabel **DataTables**.
  - 7 jenis laporan (`FR-061`–`FR-067`) siap ekspor ke **PDF (Dompdf)** dan **Excel `.xlsx` (PhpSpreadsheet v5.12)**.
- **Keamanan & Audit:** Bcrypt password hashing, CSRF protection, `esc()` anti-XSS, lupa/reset password (`FR-004`), upload poster aman (nama acak, validasi MIME, `.htaccess` anti-PHP), dan audit trail (`activity_logs`).

---

## Cara Menjalankan di Lokal (Windows + MySQL + XAMPP PHP 8.2)

### 1. Clone, Instal Dependensi & Salin `.env`
```powershell
git clone https://github.com/Parellllll/TIiketin-.git
cd TIiketin-
composer install
Copy-Item .env.example .env
```
*(Jika folder `vendor/` dan `.env` sudah ada di lokal, langsung lanjut ke langkah 2.)*

### 2. Buat Database MySQL & Isi Password di `.env`
```sql
CREATE DATABASE tiketin_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
*(Struktur SQL DDL lengkap juga tersedia di [`database/tiketin_mysql.sql`](database/tiketin_mysql.sql)).*

Buka `.env` lalu isi `database.default.password`:
```env
database.default.hostname = 127.0.0.1
database.default.database = tiketin_db
database.default.username = root
database.default.password = ISI_PASSWORD_MYSQL_ANDA
database.default.DBDriver = MySQLi
database.default.port = 3306
```

### 3. Jalankan Migrasi (15 Tabel) & Seeder Awal
Klik dua kali **`setup-mysql.bat`** atau jalankan:
```powershell
& "C:\xampp\php\php.exe" -d extension=intl -d extension=gd -d extension=zip spark migrate
& "C:\xampp\php\php.exe" -d extension=intl -d extension=gd -d extension=zip spark db:seed TiketinSeeder
```

### 4. Jalankan Server
Klik dua kali **`run-tiketin.bat`** lalu buka **`http://localhost:8080`**.

---

## Akun Demo Siap Pakai

Password seluruh akun demo: **`password123`** *(tersedia tombol isi cepat di halaman `/login`)*:

| Role | Nama Akun | Email | Password | Portal Tujuan |
| :--- | :--- | :--- | :--- | :--- |
| **Super Admin** | Admin TIKETIN | `admin@tiketin.id` | `password123` | `/admin/dashboard` |
| **Event Organizer** | Nusantara Events | `organizer@tiketin.id` | `password123` | `/organizer/dashboard` |
| **Ticket Officer** | Hendra Check-In | `officer@tiketin.id` | `password123` | `/officer/checkin` |
| **Customer** | Raka Pratama | `customer@tiketin.id` | `password123` | `/customer/dashboard` |
| **Customer 2** | Nadia Kusuma | `nadia@tiketin.id` | `password123` | `/customer/dashboard` |

---

## Hasil Pengujian Otomatis (`PHPUnit`)

```powershell
& "C:\xampp\php\php.exe" -d extension=intl -d extension=gd -d extension=zip -d extension=sqlite3 vendor\phpunit\phpunit\phpunit --no-coverage --testdox tests\feature\TiketinEndToEndTest.php
```

- **PHPUnit 10.5.67:** `OK (5 tests, 68 assertions, 0 errors)`
- **Live HTTP E2E Trial:** `27 / 27 checks passed` (termasuk pembuatan booking, HMAC webhook callback, unduh PDF, ekspor Excel, scan check-in berhasil, tolak scan duplikat `ALREADY_USED`, tolak RBAC `302`, dan tolak webhook signature palsu `401`).

![Bukti PHPUnit](docs/screenshots/23_phpunit_test_result.png)

---

## Dokumentasi Terkait
- **[`LAPORAN.md`](LAPORAN.md)** — Laporan lengkap tugas PBKK (Arsitektur Mermaid, ERD, 15 tabel, daftar endpoint, 24 screenshot, tabel UAT, keamanan, & panduan push GitHub).
- **[`docs/laporan.html`](docs/laporan.html)** — Versi laporan web siap cetak/ekspor PDF.
- **[`database/tiketin_mysql.sql`](database/tiketin_mysql.sql)** — Skema DDL MySQL 8 / MariaDB.
- **[`.env.example`](.env.example)** — Template konfigurasi environment aman.
