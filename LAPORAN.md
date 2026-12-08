# Laporan Implementasi & Pengujian Aplikasi **TIKETIN**
### *Online Ticket Booking & Management System — Berbasis CodeIgniter 4, PHP 8.2, MySQL & Bootstrap 5*

---

## Identitas Tugas

| Atribut | Keterangan |
| :--- | :--- |
| **Mata Kuliah** | Pemrograman Berbasis Kerangka Kerja (PBKK) |
| **Tugas / Latihan** | Latihan Web Framework Ticketin CodeIgniter 4 |
| **Dosen Pengampu** | Fajar Baskoro |
| **Nama Mahasiswa** | Farrel Prastita Ramadhan |
| **NRP / NIM** | 5025241219 |
| **Kelas** | PBKK D |
| **Repository GitHub** | [https://github.com/Parellllll/TIiketin-](https://github.com/Parellllll/TIiketin-) |
| **Nama Aplikasi** | **TIKETIN** — Online Ticket Booking & Management System |
| **Dokumen Acuan** | `PRD_Aplikasi_TIKETIN_CodeIgniter4.pdf` (Versi 1.0, 20 halaman) |
| **Tanggal Laporan** | 8 Desember 2026 |
| **Versi Printable PDF** | Unduh [`docs/Laporan_TIKETIN_PBKK_D_5025241219.pdf`](docs/Laporan_TIKETIN_PBKK_D_5025241219.pdf) atau buka [`docs/laporan.html`](docs/laporan.html) |

---

## Daftar Isi

1. [Pendahuluan & Gambaran Umum](#1-pendahuluan--gambaran-umum)
2. [Analisis Kebutuhan, Role (RBAC) & Daftar Akun Uji Coba](#2-analisis-kebutuhan-role-rbac--daftar-akun-uji-coba)
3. [Arsitektur Sistem, Technology Stack & Struktur Folder](#3-arsitektur-sistem-technology-stack--struktur-folder)
4. [Perancangan Basis Data (15 Tabel & ERD)](#4-perancangan-basis-data-15-tabel--erd)
5. [Daftar Endpoint & Routing CodeIgniter 4](#5-daftar-endpoint--routing-codeigniter-4)
6. [Hasil Implementasi & Dokumentasi Tangkapan Layar (24 Screenshot)](#6-hasil-implementasi--dokumentasi-tangkapan-layar-24-screenshot)
7. [Hasil Pengujian & Uji Coba (PHPUnit, E2E HTTP, UAT & Security)](#7-hasil-pengujian--uji-coba-phpunit-e2e-http-uat--security)
8. [Panduan Instalasi, Pengujian & Push ke GitHub](#8-panduan-instalasi-pengujian--push-ke-github)
9. [Kesimpulan & Pengembangan Lanjutan](#9-kesimpulan--pengembangan-lanjutan)

---

## 1. Pendahuluan & Gambaran Umum

### 1.1 Latar Belakang
Pemesanan tiket acara secara konvensional memiliki berbagai kendala, antara lain proses transaksi manual, keterbatasan informasi ketersediaan tiket secara *real-time*, kesulitan mengelola data pemesanan serta laporan keuangan, hingga proses validasi tiket fisik di lokasi acara yang lambat dan rawan duplikasi.

### 1.2 Deskripsi Produk
**TIKETIN** adalah aplikasi web pemesanan dan pengelolaan tiket acara online dengan arsitektur *client-server* berbasis **CodeIgniter 4 (PHP 8.2+)** sebagai *backend framework*, **MySQL 8 / MariaDB** sebagai basis data relasional, dan **Bootstrap 5** sebagai antarmuka pengguna responsif.

Sesuai soal PBKK dan PRD Bab 1.3, versi awal mengelola **5 jenis tiket acara**:
1. **Seminar & Workshop** (`seminar-workshop`)
2. **Konser & Pertunjukan** (`konser-pertunjukan`)
3. **Kegiatan Pendidikan** (`kegiatan-pendidikan`)
4. **Festival & Pameran** (`festival-pameran`)
5. **Kegiatan Komunitas** (`kegiatan-komunitas`)

### 1.3 Tujuan & Target KPI (PRD Bab 2)
- Mempermudah masyarakat mencari acara, memeriksa sisa kuota, dan memesan tiket secara daring.
- Menjaga **akurasi stok 100%** menggunakan reservasi stok atomik (`Available = Quota - Reserved - Sold`) dan batas bayar 15 menit.
- Menerbitkan **E-Ticket PDF** dilengkapi **QR Code bertoken acak 32 karakter** otomatis setelah pembayaran terverifikasi (`Paid`).
- Mencegah tiket ganda (*double entry*) melalui validasi check-in atomik (`Valid` → `Used`) oleh **Ticket Officer**.
- Menyediakan dashboard analitik (**Chart.js**) dan 7 laporan yang dapat diekspor langsung ke **PDF (Dompdf)** dan **Excel `.xlsx` (PhpSpreadsheet)**.

---

## 2. Analisis Kebutuhan, Role (RBAC) & Daftar Akun Uji Coba

### 2.1 Daftar Akun Demo Siap Pakai (Hasil Seeder)
Setelah menjalankan `TiketinSeeder`, tersedia **5 akun demo** yang mewakili seluruh 4 role pada PRD. Di halaman `/login` juga tersedia **tombol isi cepat (1 klik)** untuk mempermudah pengujian.

> **Password seluruh akun demo:** `password123` (disimpan dalam bentuk *hash* aman menggunakan `password_hash(..., PASSWORD_DEFAULT)` / Bcrypt).

| No | Role (Slug) | Nama Akun | Email Login | Password | Portal Tujuan Setelah Login | Keterangan Akses |
| :---: | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | **Super Admin** (`admin`) | Admin TIKETIN | `admin@tiketin.id` | `password123` | `/admin/dashboard` | Akses penuh ke seluruh 11 modul manajemen, pengguna, penugasan officer, kategori acara, dan pengaturan sistem. |
| 2 | **Event Organizer** (`organizer`) | Nusantara Events | `organizer@tiketin.id` | `password123` | `/organizer/dashboard` | Mengelola acara, kategori tiket, booking, pembayaran, check-in, dan laporan khusus acara miliknya. |
| 3 | **Ticket Officer** (`officer`) | Hendra Check-In | `officer@tiketin.id` | `password123` | `/officer/checkin` | Memindai kamera QR / input token QR manual, memvalidasi tiket, dan melihat log check-in acara yang ditugaskan. |
| 4 | **Customer** (`customer`) | Raka Pratama | `customer@tiketin.id` | `password123` | `/customer/dashboard` | Memiliki data awal booking `Paid` (`TKT-20261202-0001`), booking `Pending` (`TKT-20261202-0003`), dan 2 E-Ticket awal. |
| 5 | **Customer** (`customer`) | Nadia Kusuma | `nadia@tiketin.id` | `password123` | `/customer/dashboard` | Memiliki data awal booking `Paid` (`TKT-20261202-0002`, `TKT-20261202-0004`) dan 3 E-Ticket awal. |

### 2.2 Konfigurasi Lingkungan & Kredensial Integrasi
Konfigurasi penting pada file `.env` (template tersedia di [`.env.example`](.env.example)):

| Key `.env` | Nilai Default Lokal | Fungsi |
| :--- | :--- | :--- |
| `app.baseURL` | `http://localhost:8080/` | Base URL aplikasi CI4 |
| `database.default.DBDriver` | `MySQLi` | Driver database MySQL 8 / MariaDB |
| `database.default.database` | `tiketin_db` | Nama skema database utama |
| `database.default.username` | `root` | User MySQL lokal |
| `database.default.password` | *(isi sesuai MySQL Anda)* | Password MySQL (tidak di-commit ke GitHub!) |
| `tiketin.adminFee` | `5000` | Biaya admin default per transaksi (Rp 5.000) |
| `tiketin.bookingExpiryMinutes` | `15` | Batas waktu reservasi stok booking (menit) |
| `tiketin.webhookSecret` | `tiketin_pbkk_webhook_secret_2026` | Secret key HMAC-SHA256 untuk header `X-Tiketin-Signature` pada `POST /webhooks/payment` |

### 2.3 Matriks Hak Akses (Role-Based Access Control / RBAC)

| Modul / Fitur | Super Admin | Event Organizer | Ticket Officer | Customer | Pengunjung (Guest) |
| :--- | :---: | :---: | :---: | :---: | :---: |
| Beranda, Katalog & Detail Acara | ✅ | ✅ | ✅ | ✅ | ✅ |
| Registrasi, Login, Lupa/Reset Password | ✅ | ✅ | ✅ | ✅ | ✅ |
| Pesan Tiket, Bayar & Unduh E-Ticket PDF | ✅ | ✅ | ✅ | ✅ | ❌ |
| Profil & Riwayat Aktivitas Sendiri | ✅ | ✅ | ✅ | ✅ | ❌ |
| Dashboard Analitik (KPI & Chart.js) | ✅ (Semua) | ✅ (Milik sendiri) | ❌ | ✅ (Ringkasan) | ❌ |
| CRUD Kategori Acara | ✅ | ❌ | ❌ | ❌ | ❌ |
| CRUD Acara & Poster | ✅ (Semua) | ✅ (Milik sendiri) | ❌ | ❌ | ❌ |
| CRUD Kategori Tiket & Kuota | ✅ (Semua) | ✅ (Milik sendiri) | ❌ | ❌ | ❌ |
| Kelola Booking & Verifikasi Pembayaran | ✅ (Semua) | ✅ (Milik sendiri) | ❌ | ❌ | ❌ |
| Validasi QR Code & Check-In | ✅ (Semua) | ✅ (Milik sendiri) | ✅ (Ditugaskan) | ❌ | ❌ |
| Laporan PDF & Excel (FR-061..067) | ✅ (Semua) | ✅ (Milik sendiri) | ❌ | ❌ | ❌ |
| Manajemen Pengguna & Penugasan Officer | ✅ | ❌ | ❌ | ❌ | ❌ |
| Pengaturan Aplikasi & Audit Log | ✅ | ❌ | ❌ | ❌ | ❌ |

### 2.4 Cakupan Functional Requirements (68 FR) & Penyempurnaan Gap PRD
Seluruh 8 modul utama pada PRD Bab 4 (**FR-001 s.d. FR-068**) telah diimplementasikan, termasuk melengkapi beberapa *gap* yang ditemukan saat audit dokumen PRD:
- **Tabel `password_resets`** ditambahkan untuk mendukung penuh **FR-004 (Lupa & Reset Password)**.
- **Kolom `sender_name`, `sender_bank`, `sender_account`, `proof_file`, `verified_by`** ditambahkan pada tabel `payments` untuk mendukung opsi **Transfer Bank Manual + upload bukti bayar** selain Payment Gateway Sandbox.
- **Tabel `app_settings`** ditambahkan untuk mendukung halaman *Settings* Super Admin (PRD 9.3).
- **Route `/organizer/*`, `/officer/*`, `/customer/profile`, `/admin/categories`, `/admin/tickets`, `/forgot-password`** ditambahkan lengkap dengan filter RBAC (`AuthFilter` & `RoleFilter`).

---

## 3. Arsitektur Sistem, Technology Stack & Struktur Folder

### 3.1 Diagram Arsitektur MVC + Service Layer

```mermaid
flowchart TD
    U["Client Browser (Customer / Admin / Organizer / Officer)"] --> V["Presentation Layer: Bootstrap 5, Chart.js, DataTables, html5-qrcode"]
    V --> F["CI4 Filters: CSRF (kecuali Webhook), AuthFilter, RoleFilter, SecureHeaders"]
    F --> C["Controllers Layer (14 Controllers)"]
    C --> S["Service Layer (Business Logic & DB Transactions)"]
    S --> S1["BookingService (Stok Atomik & Expiry)"]
    S --> S2["PaymentService (HMAC Webhook & Manual Verify)"]
    S --> S3["TicketService (Issue E-Ticket & Atomic Check-In)"]
    S --> S4["QRCodeService (chillerlan/php-qrcode)"]
    S --> S5["ReportService (Dompdf & PhpSpreadsheet)"]
    S --> S6["ActivityLogService (Audit Log)"]
    S --> M["Models Layer (15 CI4 Models)"]
    M --> DB[("MySQL 8 / MariaDB (SQLite3 utk Testing)")]
```

### 3.2 Alur Transaksi Booking, Pembayaran & Check-In

```mermaid
sequenceDiagram
    actor C as Customer
    participant App as TIKETIN (CI4)
    participant DB as MySQL DB
    participant GW as Payment Gateway / Webhook
    actor O as Ticket Officer

    C->>App: POST /customer/bookings (Pilih tiket & qty)
    App->>DB: BEGIN TX + SELECT ... FOR UPDATE (Cek Available)
    DB-->>App: Stok cukup -> reserved_qty += qty, Status = Pending (+15 mnt)
    App-->>C: Redirect ke detail booking + countdown 15 menit
    C->>App: POST /customer/payments (QRIS / VA / E-Wallet / Transfer)
    GW->>App: POST /webhooks/payment + X-Tiketin-Signature (HMAC-SHA256)
    App->>App: Verifikasi signature & cek idempotency (payment_logs)
    App->>DB: BEGIN TX -> reserved_qty -= qty, sold_qty += qty, Status = Paid
    App->>DB: Generate e_tickets + qr_token acak (32 hex)
    C->>App: GET /customer/tickets/{code}/pdf
    App-->>C: File PDF E-Ticket (Dompdf + QR Code PNG)
    O->>App: POST /officer/checkin/scan (Scan QR Token)
    App->>DB: Atomic UPDATE e_tickets SET status='Used' WHERE status='Valid'
    App-->>O: Valid -> Check-In Sukses (Scan ulang ditolak: ALREADY_USED)
```

### 3.3 Technology Stack (Versi Terpasang)

| Komponen | Teknologi / Library | Versi Terpasang |
| :--- | :--- | :--- |
| Backend Framework | CodeIgniter 4 (`codeigniter4/framework`) | `v4.7.6` |
| Bahasa Pemrograman | PHP (XAMPP) | `8.2.12` |
| Database Utama | MySQL / MariaDB (SQLite3 untuk PHPUnit) | MySQL `9.1` / `8.x` |
| Frontend & UI | Bootstrap 5 + Bootstrap Icons + Inter/Poppins | `5.3.3` / `1.11.3` |
| Tabel & Grafik | DataTables + Chart.js | `1.13.8` / `4.4.4` |
| QR Code Generator | `chillerlan/php-qrcode` | `v6.0.1` |
| QR Camera Scanner | `html5-qrcode` | `v2.3.8` |
| Ekspor PDF | `dompdf/dompdf` | `v3.1.6` |
| Ekspor Excel | `phpoffice/phpspreadsheet` | `v5.12.0` |
| Automated Testing | `phpunit/phpunit` | `v10.5.67` |

### 3.4 Struktur Direktori Proyek (`tiketin/`)

```text
tiketin/
├── app/
│   ├── Config/         (App.php, Database.php, Filters.php, Routes.php, Security.php)
│   ├── Controllers/    (14 Controllers: Home, Auth, Event, EventCategory, Ticket,
│   │                    Customer, Booking, Payment, ETicket, Validation, Dashboard,
│   │                    User, Report, Setting)
│   ├── Database/
│   │   ├── Migrations/ (2026-12-02-000001_CreateTiketinTables.php)
│   │   └── Seeds/      (TiketinSeeder.php)
│   ├── Filters/        (AuthFilter.php, RoleFilter.php)
│   ├── Helpers/        (tiketin_helper.php)
│   ├── Models/         (15 Models relasional + soft delete master data)
│   ├── Services/       (6 Services: Booking, Payment, Ticket, QRCode, Report, ActivityLog)
│   └── Views/          (layouts, home, events, auth, customer, tickets/pdf, admin/*)
├── database/
│   └── tiketin_mysql.sql   (Skema DDL SQL siap import phpMyAdmin / MySQL Workbench)
├── docs/
│   ├── laporan.html        (Versi laporan web siap cetak PDF)
│   └── screenshots/        (24 tangkapan layar asli aplikasi & bukti testing)
├── public/
│   ├── assets/css/tiketin.css
│   └── uploads/            (.htaccess anti-eksekusi skrip, posters/*.svg, proofs/)
├── tests/feature/
│   └── TiketinEndToEndTest.php
├── .env.example            (Template environment aman untuk GitHub)
├── LAPORAN.md              (Dokumen laporan ini)
├── README.md               (Ringkasan & quickstart GitHub)
├── setup-mysql.bat         (Skrip 1-klik migrasi & seeder MySQL)
└── run-tiketin.bat         (Skrip 1-klik jalankan server lokal)
```

---

## 4. Perancangan Basis Data (15 Tabel & ERD)

### 4.1 Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    ROLES ||--o{ USERS : "memiliki"
    USERS ||--o{ EVENTS : "menyelenggarakan"
    EVENT_CATEGORIES ||--o{ EVENTS : "mengelompokkan"
    EVENTS ||--o{ TICKET_CATEGORIES : "memiliki"
    USERS ||--o{ BOOKINGS : "membuat"
    EVENTS ||--o{ BOOKINGS : "dipesan_pada"
    BOOKINGS ||--o{ BOOKING_ITEMS : "berisi"
    TICKET_CATEGORIES ||--o{ BOOKING_ITEMS : "merujuk"
    BOOKINGS ||--o{ PAYMENTS : "dibayar_via"
    PAYMENTS ||--o{ PAYMENT_LOGS : "mencatat"
    BOOKING_ITEMS ||--o{ E_TICKETS : "menerbitkan"
    E_TICKETS ||--o{ CHECK_INS : "divalidasi"
    USERS ||--o{ CHECK_INS : "dipindai_oleh"
    EVENTS ||--o{ EVENT_OFFICERS : "ditugaskan_ke"
    USERS ||--o{ EVENT_OFFICERS : "bertugas_di"
    USERS ||--o{ ACTIVITY_LOGS : "mencatat"
```

### 4.2 Ringkasan 15 Tabel Basis Data

| No | Nama Tabel | Fungsi | Index / Aturan Penting |
| :---: | :--- | :--- | :--- |
| 1 | `roles` | Master hak akses (4 role) | `UNIQUE(slug)` |
| 2 | `users` | Akun pengguna semua role | `UNIQUE(email)`, soft delete (`deleted_at`), Bcrypt password |
| 3 | `password_resets` | Token reset password (**FR-004**) | `UNIQUE(token)`, berlaku 30 menit, sekali pakai (`used_at`) |
| 4 | `event_categories` | 5 kategori acara | `UNIQUE(slug)`, soft delete |
| 5 | `events` | Data acara, jadwal, lokasi, poster | `UNIQUE(slug)`, FK `organizer_id` & `category_id`, soft delete |
| 6 | `ticket_categories` | Kategori tiket, harga, kuota, periode jual | Menyimpan `quota`, `reserved_qty`, `sold_qty`, `max_per_order`, soft delete |
| 7 | `bookings` | Header transaksi pemesanan | `UNIQUE(booking_code)`, index `(user_id, event_id, status)`, `expired_at` |
| 8 | `booking_items` | Detail item tiket per booking | Snapshot `unit_price` & `subtotal` saat transaksi dibuat |
| 9 | `payments` | Transaksi pembayaran (gateway & manual) | `UNIQUE(payment_reference)`, kolom `proof_file` & `verified_by` |
| 10 | `e_tickets` | Tiket elektronik per peserta | `UNIQUE(ticket_code)`, `UNIQUE(qr_token)` (32 hex acak) |
| 11 | `check_ins` | Riwayat pemindaian & kehadiran | FK `e_ticket_id` & `officer_id`, mencatat `checkin_time` |
| 12 | `payment_logs` | Log audit webhook callback | `UNIQUE(gateway_event_id)` (menjamin *idempotency*) |
| 13 | `activity_logs` | Audit trail aktivitas sistem (**NFR-015**) | Mencatat `user_id`, `activity`, `description`, `ip_address` |
| 14 | `event_officers` | Relasi penugasan Ticket Officer per acara | Index komposit `(event_id, officer_id)` |
| 15 | `app_settings` | Konfigurasi aplikasi (`admin_fee`, expiry, bank) | `UNIQUE(setting_key)` |

### 4.3 Aturan Bisnis & Formula Inti
- **Ketersediaan Stok:** `Available = Quota - Reserved Qty - Sold Qty` (menggunakan transaksi DB & row locking `SELECT ... FOR UPDATE` pada MySQL untuk mencegah *overselling*).
- **Perhitungan Harga:** `Total = (Harga × Quantity) + Admin Fee - Discount`. Contoh: `2 × Rp 125.000 + Rp 5.000 - Rp 0 = Rp 255.000`.
- **Status Booking:** `Pending` → `Paid` | `Expired` (otomatis lepas stok setelah 15 menit) | `Cancelled` | `Refunded`.
- **Status Tiket:** `Valid` → `Used` (atomik sekali pakai) | `Cancelled`.

---

## 5. Daftar Endpoint & Routing CodeIgniter 4

Didefinisikan eksplisit pada [`app/Config/Routes.php`](app/Config/Routes.php) (`$autoRoute = false`):

| Grup | Method | Endpoint | Controller::Method | Filter |
| :--- | :--- | :--- | :--- | :--- |
| **Publik** | `GET` | `/` | `HomeController::index` | — |
| | `GET` | `/events` | `EventController::index` | — |
| | `GET` | `/events/{slug}` | `EventController::show` | — |
| **Auth** | `GET`/`POST` | `/login`, `/auth/login` | `AuthController::login`, `processLogin` | CSRF |
| | `GET`/`POST` | `/register`, `/auth/register` | `AuthController::register`, `processRegister` | CSRF |
| | `POST` | `/logout` | `AuthController::logout` | CSRF |
| | `GET`/`POST` | `/forgot-password`, `/reset-password/{token}` | `AuthController::forgotPassword`, `resetPasswordForm` | CSRF |
| **Customer** | `GET` | `/customer/dashboard` | `CustomerController::index` | `auth` |
| | `GET`/`POST` | `/customer/profile`, `/customer/profile/password` | `CustomerController::profile`, `updateProfile`, `changePassword` | `auth` |
| | `GET`/`POST` | `/customer/bookings`, `/customer/bookings/{code}` | `BookingController::index`, `store`, `show`, `cancel` | `auth` |
| | `POST` | `/customer/payments`, `/customer/payments/{ref}/simulate` | `PaymentController::store`, `simulateGateway` | `auth` |
| | `GET` | `/customer/tickets`, `/customer/tickets/{code}/pdf` | `ETicketController::index`, `pdf` | `auth` |
| **Admin & Org** | `GET` | `/admin/dashboard`, `/organizer/dashboard` | `DashboardController::admin`, `organizer` | `role:admin,organizer` |
| | `GET`/`POST`/`PUT`/`DELETE` | `/admin/events`, `/admin/events/create`, `/admin/events/{id}/*` | `EventController::*` | `role:admin,organizer` |
| | `GET`/`POST` | `/admin/tickets`, `/admin/tickets/{id}/*` | `TicketController::*` | `role:admin,organizer` |
| | `GET`/`POST` | `/admin/bookings`, `/admin/bookings/{code}`, `/release-expired` | `BookingController::*` | `role:admin,organizer` |
| | `GET`/`POST` | `/admin/payments`, `/admin/payments/{id}/verify` | `PaymentController::adminIndex`, `verify` | `role:admin,organizer` |
| | `GET` | `/admin/etickets`, `/admin/etickets/{code}/pdf` | `ETicketController::adminIndex`, `pdf` | `role:admin,organizer` |
| | `GET` | `/admin/reports`, `/reports/export/pdf`, `/reports/export/excel` | `ReportController::*` | `role:admin,organizer` |
| **Admin Only** | `GET`/`POST` | `/admin/users`, `/admin/users/assign-officer` | `UserController::*` | `role:admin` |
| | `GET`/`POST` | `/admin/categories`, `/admin/settings` | `EventCategoryController::*`, `SettingController::*` | `role:admin` |
| **Officer** | `GET`/`POST` | `/officer/checkin`, `/officer/checkin/scan` | `ValidationController::index`, `scan` | `role:officer,organizer,admin` |
| **Webhook** | `POST` | `/webhooks/payment` | `PaymentController::webhook` | HMAC-SHA256 |

---

## 6. Hasil Implementasi & Dokumentasi Tangkapan Layar (24 Screenshot)

Seluruh antarmuka dibangun menggunakan **Bootstrap 5** mengikuti *Design System* PRD Bab 9.1:
- **Primary:** `#123B72` (Deep Navy) | **Secondary:** `#2563EB` (Royal Blue) | **Accent:** `#F59E0B` (Amber) | **Background:** `#F1F5F9` | **Font:** `Poppins` & `Inter`.

### 6.1 Portal Publik & Autentikasi

#### Gambar 1 — Halaman Beranda (`/`)
Menampilkan *hero section*, kotak pencarian cepat (kata kunci, kategori, tanggal), 5 kategori tiket acara, serta daftar acara populer dan terbaru.
![Halaman Beranda TIKETIN](docs/screenshots/01_homepage.png)

#### Gambar 2 — Katalog Jelajah & Filter Acara (`/events`)
Menampilkan 6 acara *published* dengan poster SVG khusus, filter kategori/tanggal, lencana sisa tiket *real-time*, dan harga mulai dari termurah.
![Katalog Jelajah Acara](docs/screenshots/02_events_catalog.png)

#### Gambar 3 — Detail Acara & Pilihan Kategori Tiket (`/events/{slug}`)
Menampilkan detail jadwal, lokasi, penyelenggara, pilihan kategori tiket (`Early Bird`, `Regular`, `VIP`) lengkap dengan sisa stok, form identitas pemesan, serta ringkasan kalkulasi biaya otomatis (`Subtotal + Biaya Admin Rp 5.000`).
![Detail Acara dan Pilihan Tiket](docs/screenshots/03_event_detail_booking.png)

#### Gambar 4 — Halaman Login (`/login`)
Dilengkapi tautan *Lupa Password* (FR-004), proteksi CSRF, dan tombol isi cepat untuk 4 role demo (`Customer`, `Super Admin`, `Event Organizer`, `Ticket Officer`).
![Halaman Login TIKETIN](docs/screenshots/04_login_page.png)

#### Gambar 5 — Halaman Registrasi Customer (`/register`)
Validasi *server-side* untuk nama lengkap, email unik (`is_unique[users.email]`), nomor HP, serta konfirmasi password minimal 6 karakter.
![Halaman Registrasi Customer](docs/screenshots/05_register_page.png)

---

### 6.2 Portal Customer & Alur Transaksi Hingga E-Ticket PDF

#### Gambar 6 — Dashboard Customer & Riwayat Pemesanan (`/customer/dashboard`)
Menampilkan ringkasan total pemesanan, booking lunas (`Paid`), booking menunggu bayar (`Pending`), serta tabel riwayat transaksi lengkap.
![Dashboard Customer](docs/screenshots/06_customer_dashboard.png)

#### Gambar 7 — Uji Coba Pembuatan Booking Baru (`Pending` + Countdown 15 Menit)
Hasil nyata pembuatan booking **`TKT-20261208-D6FDB4`** (2 × Early Bird Rp 125.000 + Admin Fee Rp 5.000 = **Rp 255.000**). Menampilkan timer hitung mundur 15 menit, tombol batalkan booking, dan pilihan metode pembayaran (*Payment Gateway Sandbox* QRIS/VA/E-Wallet atau *Transfer Bank Manual*).
![Detail Booking Pending dan Pembayaran](docs/screenshots/07_booking_checkout_pending.png)

#### Gambar 8 — Status Booking Berubah `Paid` & E-Ticket Terbit Otomatis
Setelah memproses pembayaran **QRIS Sandbox** (terverifikasi *callback* HMAC-SHA256), status booking otomatis berubah menjadi **`Paid`**, stok berpindah dari `reserved_qty` → `sold_qty`, dan 2 E-Ticket (`ETK-20261208-ADDD10` & `ETK-20261208-FCE29F`) langsung diterbitkan.
![Booking Paid dan E-Ticket Terbit](docs/screenshots/08_booking_paid_success.png)

#### Gambar 9 — Halaman Tiket Saya & QR Code PNG (`/customer/tickets`)
Setiap E-Ticket memiliki kode tiket unik, token QR acak 32 karakter (`qr_token`), gambar QR Code PNG hasil `chillerlan/php-qrcode`, status (`Valid`/`Used`), dan tombol unduh PDF.
![Halaman Tiket Saya dengan QR Code](docs/screenshots/09_customer_etickets_qr.png)

#### Gambar 10 — Output E-Ticket Resmi Format PDF (`Dompdf`)
Dihasilkan dari endpoint `GET /customer/tickets/ETK-20261208-ADDD10/pdf` (`29.574 bytes`, valid `%PDF-`). Memuat seluruh atribut wajib PRD 4.6: nomor tiket, nomor booking, nama & email peserta, nama acara, jadwal, lokasi, kategori tiket, QR Code, dan status validasi.
![Output E-Ticket PDF](docs/screenshots/10_eticket_pdf_output.png)

#### Gambar 11 — Profil Customer, Ubah Password & Riwayat Aktivitas (`/customer/profile`)
Memungkinkan pembaruan data profil, perubahan password dengan verifikasi password lama, dan pemantauan log aktivitas akun sendiri.
![Profil Customer dan Riwayat Aktivitas](docs/screenshots/11_customer_profile.png)

---

### 6.3 Panel Super Admin

#### Gambar 12 — Dashboard Super Admin (`/admin/dashboard`)
Menampilkan 4 kartu KPI (Total Pendapatan **Rp 1.370.000**, Tiket Terjual **7 / 1660**, Total Acara **6**, Rekap Check-In **1 / 7**), grafik batang **Chart.js** pendapatan per acara, daftar acara populer, transaksi terbaru (termasuk booking baru `TKT-20261208-D6FDB4`), dan log check-in terbaru.
![Dashboard Super Admin](docs/screenshots/12_admin_dashboard.png)

#### Gambar 13 — Manajemen Acara CRUD (`/admin/events`)
Tabel interaktif berbasis **DataTables** untuk menambah, mengedit, mengunggah poster aman (nama acak & validasi MIME), mempublikasikan, dan mengarsipkan acara (*soft delete*).
![Manajemen Acara Admin](docs/screenshots/13_admin_events.png)

#### Gambar 14 — Manajemen Kategori Tiket & Kuota (`/admin/tickets`)
Memantau rincian `Quota`, `Reserved`, `Sold`, dan `Avail` setiap kategori tiket beserta tombol aktif/nonaktif dan pengaturan periode penjualan.
![Manajemen Kategori Tiket](docs/screenshots/14_admin_tickets.png)

#### Gambar 15 — Kelola Pemesanan / Bookings (`/admin/bookings`)
Dilengkapi filter status (`Pending`, `Paid`, `Expired`, `Cancelled`, `Refunded`), filter acara, serta tombol **Lepas Stok Expired** untuk membersihkan booking kedaluwarsa secara manual selain mekanisme otomatis.
![Kelola Pemesanan Admin](docs/screenshots/15_admin_bookings.png)

#### Gambar 16 — Data & Verifikasi Pembayaran (`/admin/payments`)
Mencatat seluruh referensi pembayaran (`PAY-...`), metode, nominal, bukti transfer manual (jika ada), serta tombol **Approve / Tolak** untuk pembayaran manual `Pending`.
![Data Pembayaran Admin](docs/screenshots/16_admin_payments.png)

#### Gambar 17 — Manajemen Pengguna (RBAC) & Penugasan Officer (`/admin/users`)
Hanya dapat diakses oleh `Super Admin` (`FR-005`–`FR-007`). Menyediakan CRUD pengguna semua role, tombol aktif/nonaktif akun, serta panel penugasan **Ticket Officer** ke acara (`event_officers`).
![Manajemen Pengguna dan Penugasan Officer](docs/screenshots/17_admin_users_officers.png)

#### Gambar 18 — Halaman Laporan & Ekspor PDF / Excel (`/admin/reports`)
Mendukung seluruh **7 jenis laporan PRD 4.8** (`FR-061` s.d. `FR-067`) dengan filter acara dan rentang tanggal, serta ekspor langsung ke **PDF (Dompdf)** dan **Excel `.xlsx` (PhpSpreadsheet)**.
![Halaman Laporan Admin](docs/screenshots/18_admin_reports.png)

#### Gambar 19 — Pratinjau Hasil Ekspor Laporan Penjualan PDF (`Dompdf`)
Output `GET /admin/reports/export/pdf?type=sales` (`23.457 bytes`, valid `%PDF-`, orientasi *landscape* A4).
![Pratinjau Laporan PDF](docs/screenshots/24_report_pdf_output.png)

#### Gambar 20 — Pengaturan Aplikasi & Audit Log Sistem (`/admin/settings`)
Mengatur nama aplikasi, biaya admin default, batas waktu booking (menit), informasi rekening transfer bank manual, serta menampilkan jejak audit aktivitas penting (**NFR-015**).
![Pengaturan dan Audit Log Sistem](docs/screenshots/19_admin_settings_audit.png)

---

### 6.4 Panel Event Organizer

#### Gambar 21 — Dashboard Event Organizer (`/organizer/dashboard`)
Terbatas hanya pada acara yang dimiliki organizer (`organizer_id`). Menu administrasi sensitif (`Pengguna`, `Kategori Acara`, `Pengaturan`) disembunyikan dan diblokir oleh `RoleFilter`.
![Dashboard Event Organizer](docs/screenshots/20_organizer_dashboard.png)

---

### 6.5 Portal Ticket Officer — Validasi QR & Anti-Duplikasi

#### Gambar 22 — Validasi QR Check-In Pertama: **BERHASIL** (`/officer/checkin`)
Ticket Officer (`officer@tiketin.id`) memindai tiket **`ETK-20261208-ADDD10`** yang baru diterbitkan. Sistem memverifikasi penugasan acara, status booking `Paid`, dan mengubah status tiket secara atomik dari `Valid` → `Used` serta mencatat log check-in.
![Check-In QR Berhasil](docs/screenshots/21_officer_checkin_success.png)

#### Gambar 23 — Uji Keamanan Scan Ulang Tiket yang Sama: **DITOLAK (`ALREADY_USED`)**
Saat tiket **`ETK-20261208-ADDD10`** dipindai untuk kedua kalinya, sistem langsung **MENOLAK** dengan pesan merah lengkap menampilkan waktu check-in sebelumnya (`2026-12-08 18:55:10`), mencegah tiket ganda/dipinjamkan.
![Check-In QR Duplikat Ditolak](docs/screenshots/22_officer_checkin_duplicate_rejected.png)

---

## 7. Hasil Pengujian & Uji Coba (PHPUnit, E2E HTTP, UAT & Security)

### 7.1 Bukti Pengujian Otomatis (`PHPUnit 10.5.67`) & Log Uji Coba HTTP E2E

#### Gambar 24 — Screenshot Output Terminal PHPUnit & 27 Live HTTP E2E Checks
![Hasil Pengujian PHPUnit dan HTTP E2E](docs/screenshots/23_phpunit_test_result.png)

**Perintah yang dijalankan:**
```powershell
& "C:\xampp\php\php.exe" -d extension=intl -d extension=gd -d extension=zip -d extension=sqlite3 vendor\phpunit\phpunit\phpunit --no-coverage --testdox tests\feature\TiketinEndToEndTest.php
```

**Ringkasan Test Suite ([`tests/feature/TiketinEndToEndTest.php`](tests/feature/TiketinEndToEndTest.php)):**

| No | Nama Test Case | Skenario yang Diuji | Hasil |
| :---: | :--- | :--- | :---: |
| 1 | `testPublicPagesReturnHttp200` | Render `/`, `/events`, `/events/{slug}`, `/login`, `/register`, `/forgot-password` tanpa error | ✅ PASS |
| 2 | `testAuthRbacAndAllRoleDashboardsRenderCleanly` | Redirect guest, blokir Customer/Organizer ke `/admin/users`, render 13 halaman Admin, 4 halaman Customer, PDF E-Ticket (`%PDF-`), Organizer & Officer | ✅ PASS |
| 3 | `testBookingStockReservationPaymentWebhookEticketAndCheckIn` | Reservasi stok atomik, kalkulasi total, tolak signature webhook palsu (`HTTP 401`), terima webhook HMAC valid (`HTTP 200`), *idempotency* callback berulang, 2 `qr_token` unik 32-hex, generate QR PNG, check-in sukses, tolak scan ulang (`ALREADY_USED`) | ✅ PASS |
| 4 | `testExpiredBookingReleasesReservedStock` | Booking melewati `expired_at` otomatis berubah `Expired` dan mengembalikan `reserved_qty` | ✅ PASS |
| 5 | `testReportExportsPdfAndExcel` | Ekspor laporan ke Dompdf (header `%PDF-`) dan PhpSpreadsheet (header ZIP `PK`) | ✅ PASS |

**Total:** **`OK (5 tests, 68 assertions, 0 errors, 0 failures)`** — Waktu eksekusi: `18.09s`, Memori: `66.00 MB`. *(Seluruh file PHP pada `app/` dan `tests/feature/` juga telah lolos `php -l` syntax lint dengan 0 error).*

### 7.2 Log Uji Coba End-to-End HTTP Langsung (27/27 Checks)

Uji coba nyata dilakukan terhadap server lokal CodeIgniter 4 menggunakan cookie sesi asli, token CSRF asli, dan *callback* webhook HMAC-SHA256:

| # | Tahap Uji | Method & Endpoint | HTTP | Hasil Aktual |
| :---: | :--- | :--- | :---: | :--- |
| 1–5 | Halaman Publik & Auth | `GET /`, `/events`, `/events/{slug}`, `/login`, `/register` | `200` | Seluruh halaman & 5 poster SVG termuat sempurna |
| 6 | Login Customer | `POST /auth/login` (`customer@tiketin.id`) | `200` | Masuk ke `/customer/dashboard` |
| 7 | Buat Booking Baru | `POST /customer/bookings` (2 × Early Bird) | `200` | Terbentuk **`TKT-20261208-D6FDB4`**, total `Rp 255.000`, status `Pending`, stok direservasi |
| 8 | Pembayaran QRIS Sandbox | `POST /customer/payments` (`instant_sandbox=1`) | `200` | Callback HMAC terverifikasi → status **`Paid`**, 2 E-Ticket terbit |
| 9 | Lihat E-Ticket & QR | `GET /customer/tickets` | `200` | QR Code PNG tampil untuk **`ETK-20261208-ADDD10`** & **`ETK-20261208-FCE29F`** |
| 10 | Unduh E-Ticket PDF | `GET /customer/tickets/ETK-20261208-ADDD10/pdf` | `200` | Valid PDF (`%PDF-`), ukuran **`29.574 bytes`** |
| 11 | Profil & Aktivitas | `GET /customer/profile` | `200` | Data profil & jejak aktivitas tampil |
| 12 | Uji RBAC Negatif | `GET /admin/users` (sesi Customer) | `302` | Ditolak & dialihkan kembali ke `/` |
| 13–20 | Login & 8 Modul Admin | `POST /auth/login` (`admin@tiketin.id`) + `GET /admin/*` | `200` | Dashboard Chart.js, Events, Tickets, Bookings, Payments, Users, Reports, Settings tampil normal |
| 21 | Ekspor Laporan PDF | `GET /admin/reports/export/pdf?type=sales` | `200` | Valid PDF (`%PDF-`), ukuran **`23.457 bytes`** |
| 22 | Ekspor Laporan Excel | `GET /admin/reports/export/excel?type=sales` | `200` | Valid XLSX (`PK`), ukuran **`6.683 bytes`** |
| 23 | Login Organizer | `POST /auth/login` (`organizer@tiketin.id`) | `200` | Masuk `/organizer/dashboard` (hanya acara milik sendiri) |
| 24 | Login Officer | `POST /auth/login` (`officer@tiketin.id`) | `200` | Masuk `/officer/checkin` |
| 25 | Scan Check-In #1 | `POST /officer/checkin/scan` (`ETK-20261208-ADDD10`) | `200` | **BERHASIL** (`Valid` → `Used`), log tercatat |
| 26 | Scan Check-In #2 (Duplikat) | `POST /officer/checkin/scan` (`ETK-20261208-ADDD10`) | `200` | **DITOLAK** (`ALREADY_USED`, menampilkan waktu scan #1) |
| 27 | Webhook Signature Palsu | `POST /webhooks/payment` (`X-Tiketin-Signature: fake`) | `401` | Ditolak JSON: `{"status":"error","message":"Signature webhook tidak valid."}` |

### 7.3 User Acceptance Testing / UAT (Sesuai PRD Bab 12.3)

| No | Skenario UAT | Hasil yang Diharapkan | Hasil Aktual | Status |
| :---: | :--- | :--- | :--- | :---: |
| 1 | Customer registrasi | Akun berhasil dibuat | Tersimpan dengan Bcrypt hash & role `customer` | ✅ PASS |
| 2 | Customer login | Berhasil masuk dashboard | Redirect ke `/customer/dashboard` + log aktivitas | ✅ PASS |
| 3 | Admin menambah acara | Acara tersimpan | Tersimpan + poster nama acak aman | ✅ PASS |
| 4 | Customer memesan tiket | Booking terbentuk & stok berkurang | Booking `TKT-20261208-D6FDB4` `Pending`, `reserved_qty +2` | ✅ PASS |
| 5 | Customer membayar | Status menjadi `Paid` setelah verifikasi | Callback HMAC mengubah status ke `Paid`, `sold_qty +2` | ✅ PASS |
| 6 | Pembayaran kedaluwarsa | Booking menjadi `Expired` & stok dilepas | `releaseExpiredBookings()` mengembalikan `reserved_qty` | ✅ PASS |
| 7 | Sistem membuat e-ticket | QR Code tersedia & PDF bisa diunduh | 2 tiket unik + QR PNG + PDF `29.574 bytes` | ✅ PASS |
| 8 | Petugas scan tiket valid | Check-in berhasil | Status berubah `Used`, tercatat di `check_ins` | ✅ PASS |
| 9 | Petugas scan tiket terpakai | Sistem menolak | Ditolak dengan kode `ALREADY_USED` | ✅ PASS |
| 10 | Admin mencetak laporan | PDF & Excel berhasil diunduh | PDF `23.457 bytes` & XLSX `6.683 bytes` valid | ✅ PASS |
| 11 | Customer akses halaman Admin | Akses ditolak (RBAC) | Redirect `HTTP 302` oleh `RoleFilter` | ✅ PASS |
| 12 | Webhook callback signature palsu | Callback ditolak | Ditolak `HTTP 401` dan dicatat ke `payment_logs` | ✅ PASS |

### 7.4 Pengujian Keamanan (PRD Bab 12.4)

| Aspek Keamanan | Mekanisme Implementasi di TIKETIN | Status |
| :--- | :--- | :---: |
| **SQL Injection** | Query Builder & parameterized bindings di seluruh Model & Service | ✅ Terlindungi |
| **XSS (Cross-Site Scripting)** | Seluruh output view menggunakan helper `esc()` CI4 | ✅ Terlindungi |
| **CSRF Protection** | Filter global `csrf` aktif (`session` mode) + `csrf_field()` di semua form (kecuali `/webhooks/payment`) | ✅ Terlindungi |
| **Password Hashing** | `password_hash()` / `password_verify()` standar PHP (`PASSWORD_DEFAULT`) | ✅ Terlindungi |
| **Session & RBAC** | `session()->regenerate(true)` saat login, `AuthFilter` cek status aktif, `RoleFilter` + cek kepemilikan `organizer_id` / `user_id` | ✅ Terlindungi |
| **Upload File Aman** | Nama file acak (`getRandomName()`), validasi MIME (`image/jpeg`, `image/png`, `image/webp`), maks 2 MB, `.htaccess` anti-eksekusi PHP di `public/uploads/` | ✅ Terlindungi |
| **Webhook Security & Replay** | Verifikasi `hash_equals()` HMAC-SHA256 + `UNIQUE(gateway_event_id)` di `payment_logs` | ✅ Terlindungi |
| **Concurrency / Race Condition** | DB Transaction + `SELECT ... FOR UPDATE` (MySQL) saat booking, serta conditional atomic `UPDATE ... WHERE status='Valid'` saat check-in | ✅ Terlindungi |

### 7.5 Catatan Perbaikan Selama Verifikasi Visual
Selama proses verifikasi screenshot asli, ditemukan dan langsung diperbaiki 2 masalah minor:
1. **Entitas XML `&bull;` pada 5 poster SVG (`public/uploads/posters/*.svg`)**: Standalone SVG memakai parser XML ketat sehingga `&bull;` (entitas HTML) menyebabkan gambar poster gagal dirender oleh browser. Diperbaiki menjadi entitas numerik XML `&#8226;` sehingga seluruh 5 poster tampil tajam.
2. **Tanda backtick literal `` `.xlsx` `` di `app/Views/admin/reports/index.php`**: Diperbaiki menjadi tag HTML `<code>.xlsx</code>`.

---

## 8. Panduan Instalasi, Pengujian & Push ke GitHub

### 8.1 Cara Menjalankan Aplikasi (Windows + MySQL + XAMPP PHP 8.2)
1. **Clone repository & masuk ke folder proyek:**
   ```powershell
   git clone https://github.com/Parellllll/TIiketin-.git
   cd TIiketin-
   composer install
   ```
2. **Salin konfigurasi environment:**
   ```powershell
   Copy-Item .env.example .env
   ```
   Buka `.env` dan isi `database.default.password` sesuai password root MySQL Anda.
3. **Buat database MySQL:**
   ```sql
   CREATE DATABASE tiketin_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   *(Alternatif: import file [`database/tiketin_mysql.sql`](database/tiketin_mysql.sql) lewat phpMyAdmin / MySQL Workbench).*
4. **Jalankan migrasi & seeder:**
   Klik dua kali **`setup-mysql.bat`** atau jalankan:
   ```powershell
   & "C:\xampp\php\php.exe" -d extension=intl -d extension=gd -d extension=zip spark migrate
   & "C:\xampp\php\php.exe" -d extension=intl -d extension=gd -d extension=zip spark db:seed TiketinSeeder
   ```
5. **Jalankan server pengembangan:**
   Klik dua kali **`run-tiketin.bat`** lalu buka **`http://localhost:8080`**.

### 8.2 Contoh Uji Coba Webhook Pembayaran Eksternal (PowerShell)
```powershell
$body = '{"gateway_event_id":"GW-MANUAL-001","payment_reference":"PAY-CONTOH","status":"Paid","amount":180000}'
$secret = "tiketin_pbkk_webhook_secret_2026"
$hmac = [System.Security.Cryptography.HMACSHA256]::new([Text.Encoding]::UTF8.GetBytes($secret))
$sig = ($hmac.ComputeHash([Text.Encoding]::UTF8.GetBytes($body)) | ForEach-Object { $_.ToString("x2") }) -join ""
Invoke-RestMethod -Uri "http://localhost:8080/webhooks/payment" -Method Post -ContentType "application/json" -Headers @{ "X-Tiketin-Signature" = $sig } -Body $body
```

### 8.3 Langkah Push Aman ke GitHub
File **`.gitignore`** sudah dikonfigurasi untuk mengecualikan **`.env`** (melindungi password database!), `vendor/`, `writable/logs/*`, `writable/*.sqlite`, dan `composer.phar`. Sementara `docs/screenshots/*.png`, `LAPORAN.md`, `README.md`, `database/tiketin_mysql.sql`, dan `.env.example` **ikut ter-upload** agar dokumentasi tampil lengkap di GitHub.

```powershell
cd d:\quizpbkk\tiketin
git init
git branch -M main
git add .
git status   # Pastikan .env dan vendor/ TIDAK muncul di daftar staged!
git commit -m "feat: implementasi lengkap TIKETIN CodeIgniter 4 + laporan & screenshot pengujian"
git remote add origin https://github.com/Parellllll/TIiketin-.git
git push -u origin main
```

---

## 9. Kesimpulan & Pengembangan Lanjutan

### Kesimpulan
Aplikasi **TIKETIN** telah berhasil diimplementasikan secara penuh menggunakan **CodeIgniter 4 (v4.7.6)**, **MySQL**, dan **Bootstrap 5** sesuai seluruh spesifikasi pada `PRD_Aplikasi_TIKETIN_CodeIgniter4.pdf`, mencakup 4 role RBAC, 5 jenis tiket acara, 15 tabel relasional, Service Layer atomik, integrasi Dompdf/QR Code/PhpSpreadsheet, serta telah lolos **100% pengujian otomatis PHPUnit (5 tests, 68 assertions)** dan **27 skenario uji coba HTTP end-to-end**.

### Pengembangan Lanjutan (PRD Bab 15.2)
- Integrasi langsung ke API *payment gateway* produksi (Midtrans / Xendit) dan pengiriman E-Ticket via SMTP email / WhatsApp.
- Fitur kode promo/voucher diskon, *refund* otomatis, serta *seating plan* visual.
- *Scheduled cron job* `spark` untuk pelepasan otomatis booking *expired* di background.
