# Elite Operates — Owner & Property Management Portal

Aplikasi web manajemen properti, pemesanan (booking), dan laporan pendapatan pemilik vila/properti berbasis **Laravel 13**, digunakan untuk operasional produksi di `https://owner.eliteoperates.com`.

Sistem ini memisahkan hak akses **Admin** (operasional penuh, properti multi-owner, booking, user, laporan penjualan, pengaturan kurs) dan **Client / Owner** (portal pemilik properti yang dioptimalkan untuk mobile maupun desktop 12-kolom).

---

## Tech Stack

- **Backend**: PHP `^8.3`, Laravel Framework `^13.17`
- **Database**: MySQL 8 / MariaDB (lokal dev dapat menggunakan SQLite atau MySQL)
- **Frontend**: Blade Templates, Tailwind CSS v4 (`@tailwindcss/vite`), Alpine.js `^3.17`, ApexCharts `^8.10`, Lucide Icons
- **Build Tool**: Vite `^8.0` (aset hasil build di `public/build/` sudah ikut di-track di Git sehingga server produksi tidak membutuhkan Node.js)
- **Testing**: PHPUnit `^12.5`

---

## Fitur Utama

### 1. Admin Portal (`/admin/*`)
- **Dashboard (`/admin/dashboard`)**: Ringkasan metrik portofolio, status booking, performa pendapatan, dan aktivitas terkini.
- **Manajemen Properti (`/admin/properties`)**:
  - CRUD properti lengkap dengan upload & manajemen foto properti (`public/uploads/properties/`).
  - Dukungan **Multi-Owner** (`property_owner` pivot table) sehingga 1 properti dapat terhubung ke lebih dari satu owner sekaligus menetapkan primary owner.
- **Manajemen Booking (`/admin/bookings`)**:
  - CRUD booking dengan validasi bentrok tanggal (*overlap validation*) dan integrasi kalender per properti.
- **Manajemen User (`/admin/users`)**:
  - Kelola akun `ADMIN` dan `CLIENT` (Owner), termasuk *safe primary-owner transfer* saat menghapus akun owner yang masih terhubung ke properti.
- **Laporan Penjualan (`/admin/reports/sales`)**:
  - Rekap pendapatan & payout berdasarkan rentang waktu, ekspor **CSV** (`/admin/reports/sales/csv`), dan halaman **Print** (`/admin/reports/sales/print`).
- **Pengaturan Sistem (`/admin/settings`)**:
  - Pengaturan kurs USD dinamis (`usd_rate`) yang langsung digunakan pada konversi tampilan IDR ↔ USD.

### 2. Owner / Client Portal (`/client/dashboard`)
- **Desain Mobile-First & Desktop 12-Kolom**: Navigasi responsif dengan bottom sheet akun di mobile dan sidebar di desktop.
- **Revenue Overview**: Filter `Year`, `Month`, dan `Total` dengan ringkasan Completed Payouts serta konversi IDR ↔ USD berdasarkan kurs dari pengaturan.
- **Revenue Trend Chart**: Grafik tren pendapatan interaktif dengan mode **Area** dan **Bar** (ApexCharts).
- **Booking Calendar & Transaction Ledger**: Kalender ketersediaan/booking interaktif per bulan dan daftar transaksi owner.
- **Notifikasi Payout (`/api/notifications/payouts`)**: Panel notifikasi real-time dengan status *Read/Unread* per item yang tersimpan di `localStorage` browser.

### 3. Keamanan & Performa
- **Role-Based Access Control (RBAC)**: Middleware role (`ADMIN`, `CLIENT`) dan Laravel Policies pada endpoint web maupun API.
- **Proteksi Login**: Rate limiting pada endpoint autentikasi (`POST /login`) dan session driver berbasis database (`SESSION_SECURE_COOKIE=true` di produksi).
- **Anti-Cache Halaman Dinamis**: Konfigurasi header pada [public/.htaccess](public/.htaccess) (`Cache-Control: no-store, no-cache, must-revalidate, max-age=0`, `Pragma: no-cache`, dan `X-LiteSpeed-Cache-Control: no-cache`) agar halaman PHP/HTML tidak terjebak cache CDN/LiteSpeed/browser.

---

## Struktur Direktori Utama

```text
app/
├── Http/
│   └── Controllers/
│       ├── Admin/          # Dashboard, Property, Booking, User, SalesReport, Setting
│       ├── Api/            # JSON API (Property, Booking, User, SalesReport, Upload, Notification)
│       ├── Auth/           # LoginController (login, logout, home redirect)
│       └── Client/         # DashboardController (Owner portal)
├── Models/                 # User, Property, Booking, Setting
└── Services/               # BookingService, PropertyService, SalesReportService, UserService
database/
├── migrations/             # Schema users, cache, jobs, properties, bookings, settings, property_owner
└── seeders/                # DatabaseSeeder, LegacyDatabaseSeeder
public/
├── build/                  # Aset produksi Vite terkompilasi (CSS/JS + manifest.json)
├── uploads/properties/     # Direktori upload foto properti
└── .htaccess               # Rewrite Laravel + header anti-cache PHP/HTML
resources/views/
├── admin/                  # View Admin (dashboard, properties, bookings, users, reports, settings)
├── auth/                   # Halaman login
├── client/                 # Portal Owner (dashboard)
├── components/             # Sidebar, metrics-card, status-badge, notification, toast, confirm-dialog
└── layouts/                # Layout utama (app, dashboard)
tests/Feature/              # Feature tests PHPUnit
```

---

## Skema Database

| Tabel | Keterangan |
| :--- | :--- |
| `users` | Akun pengguna dengan peran `ADMIN` atau `CLIENT` |
| `properties` | Data properti/vila, foto, dan relasi pemilik utama |
| `property_owner` | Tabel pivot relasi *many-to-many* antara `properties` dan `users` (Multi-Owner) |
| `bookings` | Data pemesanan, kode booking, tanggal check-in/out, status, dan nilai payout |
| `settings` | Pengaturan aplikasi key-value (termasuk `usd_rate`) |
| `sessions` | Penyimpanan sesi login (`SESSION_DRIVER=database`) |
| `cache` | Penyimpanan cache aplikasi (`CACHE_STORE=database`) |
| `jobs` | Antrean job background (`QUEUE_CONNECTION=database`) |

---

## Instalasi Lokal (Development)

### Prasyarat
- PHP `>= 8.3` (ekstensi `mbstring`, `pdo_mysql`, `zip`, `gd`/`imagick`, `openssl`, `tokenizer`)
- Composer
- Node.js & npm (untuk pengembangan aset Tailwind/Vite)
- MySQL / MariaDB (atau SQLite untuk pengujian cepat)

### Langkah Setup

```bash
# 1. Clone repository
git clone https://github.com/troybhareswara/php-ownereliteop.git
cd php-ownereliteop

# 2. Install dependency PHP dan JS
composer install
npm install

# 3. Salin environment dan generate APP_KEY
cp .env.example .env
php artisan key:generate
```

Sesuaikan kredensial database pada `.env` lokal Anda, misalnya untuk MySQL:

```env
APP_NAME="Elite Operates"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Makassar
APP_DISPLAY_TIMEZONE=Asia/Makassar
USD_RATE=17500

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_local_database
DB_USERNAME=your_local_user
DB_PASSWORD="your_local_password"
```

Lanjutkan migrasi dan build aset:

```bash
# 4. Jalankan migrasi database
php artisan migrate

# 5. Build aset frontend (atau gunakan `npm run dev` saat development)
npm run build

# 6. Pastikan folder upload tersedia
mkdir -p public/uploads/properties

# 7. Jalankan server lokal (upload limit 20M / post max 25M)
composer run serve
```

> **Opsional (Migrasi Data Legacy)**: Jika ingin mengimpor data dari dump database versi lama, letakkan file SQL di `database/seeders/data/legacy_u317479555_db_owner.sql` lalu jalankan `php artisan db:seed --class=LegacyDatabaseSeeder`.

---

## Variabel Environment Penting

| Variabel | Default / Contoh | Fungsi |
| :--- | :--- | :--- |
| `APP_URL` | `https://owner.eliteoperates.com` | URL dasar aplikasi untuk asset & redirect |
| `APP_TIMEZONE` | `Asia/Makassar` | Zona waktu internal PHP/Laravel & kalkulasi tanggal |
| `APP_DISPLAY_TIMEZONE` | `Asia/Makassar` | Zona waktu tampilan laporan & jadwal |
| `USD_RATE` | `17500` | Kurs default USD jika belum diatur di tabel `settings` |
| `DB_CONNECTION` | `mysql` | Driver database (`mysql` untuk produksi, `sqlite` tersedia untuk dev/test) |
| `DB_PASSWORD` | `"your_password"` | Bungkus dengan tanda kutip ganda jika mengandung karakter khusus (mis. `@`, `#`, `$`) |
| `SESSION_DRIVER` | `database` | Menyimpan sesi di tabel `sessions` |
| `SESSION_SECURE_COOKIE` | `true` | Wajib `true` pada HTTPS produksi (`false` pada HTTP lokal) |
| `CACHE_STORE` | `database` | Driver cache aplikasi |

---

## Pengujian (Testing)

Suite pengujian berada di `tests/Feature/`:
- `AuthAndRateLimitTest.php` — Autentikasi login/logout dan rate limiting.
- `AuthorizationAndSecurityTest.php` — Pembatasan akses RBAC Admin vs Client dan policy kepemilikan.
- `BookingValidationAndIssuesTest.php` — Validasi input booking dan deteksi bentrok tanggal.
- `SalesReportAndFileCleanupTest.php` — Kalkulasi laporan penjualan, pengaturan kurs, serta pembersihan file foto.
- `ExampleTest.php` — Smoke test dasar aplikasi.

Jalankan seluruh test dengan:

```bash
composer test
# atau
php artisan test
```

---

## Deployment di Hostinger (Shared Hosting PHP 8.3+)

Struktur deploy memisahkan folder Laravel di luar `public_html` agar file `.env` dan source code tidak dapat diakses publik:

```text
~/domains/<domain>/
├── laravel/                  # Clone repository Laravel
│   ├── .env                  # Konfigurasi produksi
│   └── public/               # Webroot Laravel
└── public_html -> laravel/public
```

### Setup Awal di Server
1. Buat website tipe **Empty PHP/HTML** di hPanel dan pastikan versi PHP diatur ke **PHP 8.3** atau **8.4** serta SSL aktif.
2. Buat database MySQL produksi di hPanel (dan import dump SQL jika migrasi data).
3. Clone repository dan install dependency via SSH:
   ```bash
   cd ~/domains/owner.eliteoperates.com
   git clone https://github.com/troybhareswara/php-ownereliteop.git laravel
   cd laravel

   # Catatan untuk Hostinger PHP 8.3 CLI (jika composer.lock lokal memakai PHP 8.4)
   # serta proc_open yang dinonaktifkan pada shared hosting:
   composer update --no-dev --optimize-autoloader
   php artisan package:discover --ansi
   ```
4. Buat `.env` produksi, generate `APP_KEY`, jalankan migrasi (jika DB kosong), dan cache konfigurasi:
   ```bash
   php artisan key:generate --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
5. Buat folder upload, arahkan `public_html` ke `laravel/public`, dan atur permission:
   ```bash
   mkdir -p ~/domains/owner.eliteoperates.com/laravel/public/uploads/properties
   cd ~/domains/owner.eliteoperates.com
   mv public_html public_html_backup
   ln -s ~/domains/owner.eliteoperates.com/laravel/public ~/domains/owner.eliteoperates.com/public_html
   chmod -R 775 ~/domains/owner.eliteoperates.com/laravel/storage \
                ~/domains/owner.eliteoperates.com/laravel/bootstrap/cache \
                ~/domains/owner.eliteoperates.com/laravel/public/uploads/properties
   ```

### Update Rutin ke Produksi
Setiap kali ada pembaruan kode yang sudah di-push ke `main`:

```bash
cd ~/domains/owner.eliteoperates.com/laravel
git pull origin main
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

*(Jalankan juga `php artisan migrate --force` jika terdapat file migrasi baru.)*

---

## Ringkasan Route Utama

### Web Routes
| Method | URI | Akses | Fungsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/` | Public / Auth | Redirect sesuai role (`ADMIN` / `CLIENT`) atau ke `/login` |
| `GET / POST` | `/login`, `/logout` | Public / Auth | Autentikasi sesi |
| `GET` | `/admin/dashboard` | `ADMIN` | Dashboard Admin |
| `Resource` | `/admin/properties` | `ADMIN` | CRUD Properti & Multi-Owner |
| `Resource` | `/admin/bookings` | `ADMIN` | CRUD Booking |
| `Resource` | `/admin/users` | `ADMIN` | CRUD User & Owner |
| `GET` | `/admin/reports/sales` (`.../csv`, `.../print`) | `ADMIN` | Laporan penjualan, CSV, dan cetak |
| `GET / PUT` | `/admin/settings` | `ADMIN` | Pengaturan kurs USD (`usd_rate`) |
| `GET` | `/client/dashboard` | `CLIENT` | Dashboard Owner |

### JSON API Routes (Session-Authenticated)
| Method | URI | Akses | Fungsi |
| :--- | :--- | :--- | :--- |
| `GET / POST / PUT / DELETE` | `/api/properties`, `/api/properties/{property}` | Auth (`ADMIN` untuk tulis) | Data properti |
| `GET / POST / PUT / DELETE` | `/api/bookings`, `/api/bookings/{booking}` | Auth (`ADMIN` untuk tulis) | Data booking |
| `GET` | `/api/bookings/property/{property}/calendar` | Auth + Policy | Data kalender booking per properti |
| `GET / POST / PUT / DELETE` | `/api/users`, `/api/users/{user}` | `ADMIN` | Manajemen user via API |
| `GET` | `/api/reports/sales` | `ADMIN` | Data JSON laporan penjualan |
| `POST` | `/api/upload` | `ADMIN` | Upload foto properti |
| `GET` | `/api/notifications/payouts` | Auth | Daftar notifikasi payout sesuai hak akses |
