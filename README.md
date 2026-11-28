# LaundryCare Backend - REST API Laravel 12

> **Kelompok 7 - Mobile Programming 2026**
> Backend REST API untuk aplikasi layanan laundry laundry menggunakan Laravel 11 + Sanctum + MySQL.

![Laravel](https://img.shields.io/badge/Laravel-11-red)
![PHP](https://img.shields.io/badge/PHP-8.2+-blue)
![MySQL](https://img.shields.io/badge/MySQL-8.0-orange)
![Sanctum](https://img.shields.io/badge/Auth-Sanctum-green)

---

## Daftar Isi

- [Spesifikasi](#spesifikasi)
- [Fitur API](#fitur-api-10-kelompok-endpoint)
- [Struktur Database](#struktur-database-6-tabel)
- [Instalasi](#instalasi)
- [Menjalankan dengan Laravel Sail](#menjalankan-dengan-laravel-sail-docker)
- [Menjalankan tanpa Docker](#menjalankan-tanpa-docker)
- [Akun Default](#akun-default)
- [Dokumentasi Endpoint](#dokumentasi-endpoint)
- [Pengujian dengan Postman](#pengujian-dengan-postman)
- [Struktur Folder](#struktur-folder)
- [Tim Kelompok 7](#tim-kelompok-7)

---

## Spesifikasi

| Komponen | Versi / Detail |
|----------|----------------|
| Framework | Laravel 12.x |
| PHP | 8.2+ |
| Database | MySQL 8.0 |
| Autentikasi | Laravel Sanctum (Bearer Token) |
| Container | Laravel Sail (Docker) |
| Roles | Admin, User |
| Tabel Database | 6 (users, categories, services, orders, order_items, notifications) |

---

## Fitur API (10 Kelompok Endpoint)

Sesuai **Target Backend Sesi 13 - Kelompok 7 (LaundryCare)**:

| # | Endpoint Group | Method & Path |
|---|----------------|---------------|
| 60 | Register, Login, Logout | `POST /api/register`, `POST /api/login`, `POST /api/logout`, `GET /api/me` |
| 61 | Dashboard Layanan Laundry | `GET /api/dashboard` |
| 62 | Kategori Layanan Laundry | `GET /api/categories`, `GET /api/categories/{id}`, `POST /api/categories`, `PUT /api/categories/{id}`, `DELETE /api/categories/{id}` |
| 63 | CRUD Layanan dan Harga | `GET /api/services`, `POST /api/services`, `GET /api/services/{id}`, `PUT /api/services/{id}`, `DELETE /api/services/{id}` |
| 64 | Search, Filter, dan Detail Layanan | `GET /api/services?q=&category_id=&min_price=&max_price=&sort=`, `GET /api/services/search` |
| 65 | Pemesanan Laundry & Input Berat Cucian | `POST /api/orders`, `GET /api/orders`, `GET /api/orders/{id}`, `PUT /api/orders/{order}/items/{item}` |
| 66 | Penerimaan & Penolakan Pesanan | `POST /api/orders/{order}/accept`, `POST /api/orders/{order}/reject` |
| 67 | Status Pencucian & Pembayaran | `PUT /api/orders/{order}/status`, `POST /api/orders/{order}/payment` |
| 68 | Notifikasi & Riwayat Transaksi | `GET /api/notifications`, `POST /api/notifications/{id}/read`, `POST /api/notifications/read-all`, `GET /api/history/transactions` |
| 69 | Profil Pengguna | `GET /api/profile`, `PUT /api/profile`, `POST /api/profile/avatar`, `DELETE /api/profile` |

Total: **30+ endpoint** mencakup semua kebutuhan LaundryCare.

---

## Struktur Database (6 Tabel)

```
┌─────────────┐       ┌─────────────┐       ┌─────────────┐
│   users     │       │  categories │       │  services   │
├─────────────┤       ├─────────────┤       ├─────────────┤
│ id (PK)     │       │ id (PK)     │◄──┐   │ id (PK)     │
│ name        │       │ name        │   │   │ category_id │
│ email       │       │ slug        │   └───┤ name        │
│ phone       │       │ description │       │ price_per_kg│
│ role        │       │ icon        │       │ is_available│
│ password    │       │ is_active   │       └──────┬──────┘
└──────┬──────┘       └─────────────┘              │
       │                                            │
       │  ┌──────────────────────────┐             │
       │  │         orders           │             │
       │  ├──────────────────────────┤             │
       └─►│ user_id (FK)             │             │
          │ admin_id (FK->users)     │             │
          │ status (enum)            │             │
          │ payment_status (enum)    │             │
          │ total_weight_kg          │             │
          │ total_amount             │             │
          └─────────┬────────────────┘             │
                    │                              │
                    │  ┌────────────────┐         │
                    │  │  order_items   │         │
                    └─►├────────────────┤         │
                       │ order_id (FK)  │◄────────┘
                       │ service_id(FK) │
                       │ weight_kg      │
                       │ subtotal       │
                       └────────────────┘

┌──────────────────────┐
│   notifications      │
├──────────────────────┤
│ id (UUID)            │
│ user_id (FK)         │
│ order_id (FK)        │
│ title, message       │
│ type, is_read        │
│ data (JSON)          │
└──────────────────────┘
```

**Status Pesanan (Enum):**
- `pending` - Menunggu persetujuan admin
- `accepted` - Diterima admin
- `rejected` - Ditolak admin
- `in_process` - Sedang diproses
- `washing` - Sedang dicuci
- `drying` - Sedang dikeringkan
- `ironing` - Sedang disetrika
- `ready` - Siap diambil
- `completed` - Selesai
- `cancelled` - Dibatalkan

---

## Instalasi

### Prasyarat

- PHP 8.2+
- Composer 2.5+
- MySQL 8.0+
- (Opsional) Docker + Laravel Sail

### Langkah Instalasi

```bash
# 1. Clone repository
git clone https://github.com/kelompok7/laundrycare-backend.git
cd laundrycare-backend

# 2. Install dependencies
composer install

# 3. Copy environment file
cp .env.example .env

# 4. Generate application key
php artisan key:generate

# 5. Konfigurasi database di .env (lihat langkah berikutnya)

# 6. Jalankan migration & seeder
php artisan migrate --seed

# 7. (Opsional) Buat storage link untuk upload file
php artisan storage:link

# 8. Jalankan server
php artisan serve
```

Server akan berjalan di `http://localhost:8000`.

---

## Menjalankan dengan Laravel Sail (Docker)

### Instalasi Sail pertama kali

```bash
# Jika belum ada vendor folder setelah composer install
composer require laravel/sail --dev
php artisan sail:install

# Pilih: mysql (0) lalu enter
```

### Jalankan Sail

```bash
# Copy env sail
cp .env.sail.example .env.sail

# Start container (MySQL + PHP + Redis + phpMyAdmin + Mailpit)
./vendor/bin/sail up -d

# Jalankan migration
./vendor/bin/sail artisan migrate --seed

# Storage link
./vendor/bin/sail artisan storage:link

# Stop container
./vendor/bin/sail stop
```

### Akses tambahan dengan Sail

- **phpMyAdmin**: http://localhost:8080
- **Mailpit (email testing)**: http://localhost:8025
- **MySQL host**: `mysql` (dalam container) atau `127.0.0.1:3306` (host)

---

## Menjalankan tanpa Docker

### Setup MySQL manual

```sql
CREATE DATABASE laundrycare CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'laundry'@'localhost' IDENTIFIED BY 'laundrypass';
GRANT ALL ON laundrycare.* TO 'laundry'@'localhost';
FLUSH PRIVILEGES;
```

### Update `.env`

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laundrycare
DB_USERNAME=laundry
DB_PASSWORD=laundrypass
```

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

---

## Akun Default

Setelah menjalankan seeder (`php artisan db:seed`), akun berikut tersedia:

| Role  | Email                      | Password    |
|-------|----------------------------|-------------|
| Admin | admin@laundrycare.test     | admin123    |
| User  | user@laundrycare.test      | user123     |
| User  | siti@laundrycare.test      | user123     |

---

## Dokumentasi Endpoint

### Format Response (Sukses)

```json
{
    "success": true,
    "message": "Berhasil",
    "status_code": 200,
    "data": { ... }
}
```

### Format Response (Error)

```json
{
    "success": false,
    "message": "Validasi gagal.",
    "status_code": 422,
    "errors": {
        "email": ["Email wajib diisi."]
    }
}
```

### Format Response (Paginated)

```json
{
    "success": true,
    "message": "Daftar layanan.",
    "status_code": 200,
    "data": [ ... ],
    "meta": {
        "current_page": 1,
        "per_page": 12,
        "total": 50,
        "last_page": 5
    },
    "links": {
        "first": "...",
        "next": "...",
        "prev": null
    }
}
```

### Autentikasi

Setelah login, gunakan token di header setiap request terproteksi:

```
Authorization: Bearer 1|abc123def456ghi789...
Accept: application/json
```

---

## Pengujian dengan Postman

### Import Collection & Environment

1. Buka Postman
2. Klik **Import**
3. Import file berikut dari folder `postman/`:
   - `LaundryCare.postman_collection.json` - Kumpulan semua endpoint
   -LaundryCare-Local.postman_environment.json` - Environment variabel
4. Pilih environment **LaundryCare Local**
5. Jalankan endpoint **Login** terlebih dahulu - token akan otomatis tersimpan ke variabel `{{token}}`
6. Endpoint lain akan otomatis menggunakan token

### Variabel Environment

| Variable | Initial Value | Description |
|----------|---------------|-------------|
| `base_url` | `http://localhost:8000/api` | Base URL API |
| `token` | (kosong) | Akan diisi otomatis dari login |
| `user_token` | (kosong) | Token user biasa |
| `admin_token` | (kosong) | Token admin |
| `order_id` | (kosong) | ID pesanan untuk testing |
| `service_id` | (kosong) | ID layanan untuk testing |

### Urutan Pengujian Rekomendasi

1. **Auth**: Register → Login (admin) → Login (user)
2. **Master Data**: Categories (list) → Services (list) → Services (search)
3. **CRUD (Admin)**: Create Category → Create Service → Update → Delete
4. **Transaksi**: Create Order → Accept Order → Update Status → Payment
5. **Notifikasi**: List Notifications → Mark Read → History

---

## Struktur Folder

```
laundrycare-backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/Api/
│   │   │   ├── AuthController.php              # API #60
│   │   │   ├── DashboardController.php         # API #61
│   │   │   ├── CategoryController.php          # API #62
│   │   │   ├── ServiceController.php           # API #63 & #64
│   │   │   ├── OrderController.php             # API #65, #66, #67
│   │   │   ├── NotificationController.php      # API #68
│   │   │   └── ProfileController.php           # API #69
│   │   ├── Middleware/
│   │   │   └── IsAdmin.php
│   │   ├── Requests/Api/                       # Validasi (12 files)
│   │   └── Resources/                          # API Resources (6 files)
│   ├── Models/                                 # 6 Model utama
│   ├── Services/
│   │   └── NotificationService.php
│   ├── Providers/
│   │   └── AppServiceProvider.php
│   └── Traits/
│       └── ApiResponse.php
├── bootstrap/
│   └── app.php                                 # Laravel 11 bootstrap
├── config/                                     # 8 file konfigurasi
├── database/
│   ├── factories/                              # 6 factories
│   ├── migrations/                             # 7 migration files
│   └── seeders/
│       └── DatabaseSeeder.php                  # Admin, kategori, layanan, sample order
├── postman/                                    # Postman collection & environment
├── public/
│   └── index.php
├── routes/
│   ├── api.php                                 # Semua API routes
│   ├── web.php
│   └── console.php
├── storage/
├── tests/
├── .env.example
├── .env.sail.example
├── artisan
├── composer.json
├── docker-compose.yml                          # Laravel Sail
└── README.md
```

---

## Testing Otomatis

```bash
# Jalankan test suite
php artisan test

# Atau dengan coverage
php artisan test --coverage
```

---

## Troubleshooting

### Error: `SQLSTATE[HY000] [2002] Connection refused`
- MySQL belum berjalan. Jalankan: `sudo service mysql start` atau gunakan Sail `./vendor/bin/sail up -d`

### Error: `No application encryption key has been specified`
- Jalankan: `php artisan key:generate`

### Error: `Class "Laravel\Sanctum\SanctumServiceProvider" not found`
- Jalankan: `composer require laravel/sanctum` lalu `php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"`

### Storage link tidak berfungsi
- Jalankan: `php artisan storage:link`

### Token expired
- Logout dan login ulang untuk mendapatkan token baru

---

## Lisensi

MIT License - bebas digunakan untuk keperluan akademik.

---

## Tim Kelompok 7

**Mata Kuliah**: Mobile Programming 2026
**Sesi**: 13 - Praktikum Projek Kelompok
**Tema**: LaundryCare

> Anggota kelompok dapat diisi di bagian ini:
> - [Nama Anggota 1] - [NIM]
> - [Nama Anggota 2] - [NIM]
> - [Nama Anggota 3] - [NIM]
> - [Nama Anggota 4] - [NIM]
> - [Nama Anggota 5] - [NIM]

**GitHub Repository**: https://github.com/kelompok7/laundrycare-backend

---

> Dokumentasi lengkap endpoint dan contoh request/response ada di folder `postman/` (import ke Postman) dan `docs/` (laporan pengujian PDF).
