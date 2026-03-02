# Optik Fadil — Sistem Manajemen Toko Kacamata

Aplikasi manajemen toko kacamata berbasis web dengan arsitektur **Laravel 12 REST API** (backend) dan **Vue 3 SPA** (frontend). Mendukung manajemen produk, transaksi POS, pelanggan, resep, karyawan, laporan, dan cetak label barcode/QR Code.

---

## Daftar Isi

- [Tech Stack](#tech-stack)
- [Fitur](#fitur)
- [Struktur Proyek](#struktur-proyek)
- [Prasyarat](#prasyarat)
- [Instalasi & Setup](#instalasi--setup)
- [Menjalankan Aplikasi](#menjalankan-aplikasi)
- [Kredensial Default](#kredensial-default)
- [Role & Akses](#role--akses)
- [API Endpoints](#api-endpoints)
- [Fitur Label Barcode/QR Code](#fitur-label-barcodeqr-code)

---

## Tech Stack

| Lapisan  | Teknologi                                                       |
| -------- | --------------------------------------------------------------- |
| Backend  | Laravel 12, PHP 8.2+, Laravel Sanctum, Spatie Permission        |
| Frontend | Vue 3, Vite, Pinia, Vue Router, Tailwind CSS                    |
| Database | MySQL / SQLite                                                  |
| Export   | maatwebsite/excel 3.x (memerlukan `ext-gd`)                     |
| Chart    | Chart.js 4                                                      |
| Barcode  | jsbarcode (generate), html5-qrcode (scan), qrcode (QR generate) |

---

## Fitur

### Autentikasi

- Login dengan nomor karyawan dan password
- Force password change pada login pertama
- Token-based auth (Bearer token via Laravel Sanctum)

### Dashboard

- Ringkasan penjualan hari ini, minggu ini, bulan ini
- Grafik penjualan (Chart.js)
- Notifikasi stok menipis

### Produk & Stok

- CRUD produk (nama, SKU, brand, kategori, harga beli/jual, stok)
- Filter berdasarkan kategori dan status stok menipis
- Penyesuaian stok (tambah/kurangi dengan keterangan)
- Cetak label **Barcode** atau **QR Code** (pilihan pengguna)
- Cetak label semua produk sekaligus

### POS (Point of Sale)

- Keranjang belanja dengan pencarian produk
- **Scan barcode/QR Code** via kamera
- Input SKU manual
- Pilih pelanggan (opsional)
- Input resep kacamata
- Metode pembayaran: Tunai / Transfer
- Cetak struk transaksi

### Pelanggan

- CRUD data pelanggan
- Riwayat transaksi pelanggan
- Riwayat resep kacamata per pelanggan

### Resep Kacamata

- Input resep: SPH, CYL, AXIS, ADD (mata kanan & kiri)
- Riwayat resep per pelanggan

### Karyawan (Admin only)

- CRUD karyawan
- Assign role (admin, gudang, staff)
- Reset password karyawan

### Laporan (Admin only)

- Laporan penjualan berdasarkan rentang tanggal
- Laporan produk terlaris
- Laporan performa karyawan
- Laporan stok produk
- Export ke Excel (`.xlsx`)

---

## Struktur Proyek

```
Optik Fadil/
├── backend/                        # Laravel 12 REST API
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/Api/    # Auth, Product, Transaction, Customer,
│   │   │   │                       # Prescription, Employee, Dashboard, Report
│   │   │   └── Middleware/         # CheckRole.php, ForcePasswordChange.php
│   │   ├── Exports/                # ReportExport.php (maatwebsite/excel)
│   │   └── Models/                 # User, Product, Transaction, Customer, dst
│   ├── database/
│   │   ├── migrations/             # Skema tabel
│   │   └── seeders/                # RoleSeeder, UserSeeder, ProductSeeder
│   └── routes/
│       └── api.php                 # 36 API endpoints
│
└── frontend/                       # Vue 3 SPA
    └── src/
        ├── components/
        │   └── BarcodeLabel.vue    # Komponen preview & cetak label
        ├── layouts/
        │   └── AppLayout.vue       # Sidebar + Topbar
        ├── router/
        │   └── index.ts            # Route guards (auth, role, force password)
        ├── services/
        │   └── api.js              # Axios instance (Bearer token injection)
        ├── stores/                 # Pinia stores (auth, product, transaction,
        │                           # customer, employee, notification)
        └── views/                  # Login, ChangePassword, Dashboard, Products,
                                    # POS, Transactions, Customers, Employees, Reports
```

---

## Prasyarat

- **PHP** 8.2+
- **Composer** 2.x
- **Node.js** 20+ / 22+
- **MySQL** 8+ (atau SQLite untuk development)
- **ext-gd** diaktifkan di `php.ini` (untuk ekspor Excel)

### Mengaktifkan ext-gd (Windows)

Buka `php.ini` dan hilangkan titik koma di depan baris:

```ini
extension=gd
```

---

## Instalasi & Setup

### 1. Clone / Ekstrak Proyek

```bash
cd "C:/Users/dispo/Desktop/Optik Fadil"
```

### 2. Setup Backend

```bash
cd backend

# Install PHP dependencies
composer install

# Salin file environment
cp .env.example .env

# Generate application key
php artisan key:generate
```

Edit `.env` sesuaikan koneksi database:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=optik_fadil
DB_USERNAME=root
DB_PASSWORD=
```

```bash
# Jalankan migrasi dan seeder
php artisan migrate --seed
```

### 3. Setup Frontend

```bash
cd ../frontend

# Install Node dependencies
npm install

# Salin file environment (jika belum ada)
cp .env.example .env
```

Pastikan `.env` frontend mengarah ke URL backend:

```env
VITE_API_URL=http://localhost:8000/api
```

---

## Menjalankan Aplikasi

Jalankan backend dan frontend di terminal terpisah:

```bash
# Terminal 1 — Backend
cd "./backend"
php artisan serve --port=8000

# Terminal 2 — Frontend
cd "./frontend"
npm run dev
```

Akses aplikasi di: **http://localhost:5173**

### Reset Database

```bash
cd backend
php artisan migrate:fresh --seed
```

### Build Frontend (Production)

```bash
cd frontend
npm run build-only   # Melewati type-check (JS stores di TS project)
```

---

## Kredensial Default

Setelah menjalankan seeder:

| Field          | Nilai       |
| -------------- | ----------- |
| Nomor Karyawan | `ADM001`    |
| Password       | `Admin@123` |
| Role           | `admin`     |

> **Catatan:** Login pertama akan memaksa pengguna mengganti password.

---

## Role & Akses

| Fitur                | admin | gudang | staff |
| -------------------- | :---: | :----: | :---: |
| Dashboard            |   ✓   |   ✓    |   ✓   |
| Lihat Produk         |   ✓   |   ✓    |   ✓   |
| Kelola Produk & Stok |   ✓   |   ✓    |   —   |
| Cetak Label          |   ✓   |   ✓    |   ✓   |
| POS Transaksi        |   ✓   |   ✓    |   ✓   |
| Pelanggan & Resep    |   ✓   |   ✓    |   ✓   |
| Kelola Karyawan      |   ✓   |   —    |   —   |
| Laporan & Export     |   ✓   |   —    |   —   |

---

## API Endpoints

Base URL: `http://localhost:8000/api`

Semua endpoint (kecuali login) memerlukan header:

```
Authorization: Bearer {token}
```

### Autentikasi

| Method | Endpoint           | Deskripsi      |
| ------ | ------------------ | -------------- |
| POST   | `/login`           | Login pengguna |
| POST   | `/change-password` | Ganti password |

### Dashboard

| Method | Endpoint     | Deskripsi                |
| ------ | ------------ | ------------------------ |
| GET    | `/dashboard` | Data ringkasan dashboard |

### Produk

| Method | Endpoint               | Role          | Deskripsi                                         |
| ------ | ---------------------- | ------------- | ------------------------------------------------- |
| GET    | `/products`            | Semua         | List produk (filter: search, category, low_stock) |
| GET    | `/products/{id}`       | Semua         | Detail produk                                     |
| POST   | `/products`            | admin, gudang | Buat produk                                       |
| PUT    | `/products/{id}`       | admin, gudang | Update produk                                     |
| DELETE | `/products/{id}`       | admin, gudang | Hapus produk                                      |
| POST   | `/products/{id}/stock` | admin, gudang | Penyesuaian stok                                  |

### Transaksi

| Method | Endpoint                    | Deskripsi           |
| ------ | --------------------------- | ------------------- |
| GET    | `/transactions`             | List transaksi      |
| POST   | `/transactions`             | Buat transaksi baru |
| GET    | `/transactions/{id}`        | Detail transaksi    |
| PATCH  | `/transactions/{id}/cancel` | Batalkan transaksi  |

### Pelanggan

| Method | Endpoint          | Deskripsi        |
| ------ | ----------------- | ---------------- |
| GET    | `/customers`      | List pelanggan   |
| POST   | `/customers`      | Tambah pelanggan |
| GET    | `/customers/{id}` | Detail pelanggan |
| PUT    | `/customers/{id}` | Update pelanggan |
| DELETE | `/customers/{id}` | Hapus pelanggan  |

### Resep Kacamata

| Method | Endpoint                        | Deskripsi            |
| ------ | ------------------------------- | -------------------- |
| GET    | `/customers/{id}/prescriptions` | List resep pelanggan |
| POST   | `/customers/{id}/prescriptions` | Buat resep           |
| GET    | `/prescriptions/{id}`           | Detail resep         |
| PUT    | `/prescriptions/{id}`           | Update resep         |
| DELETE | `/prescriptions/{id}`           | Hapus resep          |

### Karyawan (Admin only)

| Method | Endpoint                         | Deskripsi               |
| ------ | -------------------------------- | ----------------------- |
| GET    | `/employees`                     | List karyawan           |
| POST   | `/employees`                     | Buat karyawan           |
| GET    | `/employees/{id}`                | Detail karyawan         |
| PUT    | `/employees/{id}`                | Update karyawan         |
| DELETE | `/employees/{id}`                | Hapus karyawan          |
| POST   | `/employees/{id}/reset-password` | Reset password karyawan |

### Laporan (Admin only)

| Method | Endpoint             | Deskripsi         |
| ------ | -------------------- | ----------------- |
| GET    | `/reports/sales`     | Laporan penjualan |
| GET    | `/reports/products`  | Laporan produk    |
| GET    | `/reports/employees` | Laporan karyawan  |
| GET    | `/reports/stock`     | Laporan stok      |
| GET    | `/reports/export`    | Export Excel      |

---

## Fitur Label Barcode/QR Code

Di halaman **Produk**, klik tombol **Barcode** pada baris produk untuk membuka dialog label.

### Pilihan Jenis Kode

Pengguna dapat memilih salah satu jenis kode yang akan dicetak:

- **Barcode** — Format CODE128, cocok untuk scanner barcode laser
- **QR Code** — Format QR, dapat di-scan dengan kamera HP

Preview label akan diperbarui secara langsung sesuai pilihan.

### Cetak

- Pilih **jumlah label** (1, 2, 5, atau 10 lembar)
- Klik **Cetak Label** untuk membuka jendela cetak browser

### Cetak Semua Produk

Tombol **Cetak Semua Barcode** di pojok kanan atas akan mencetak label untuk seluruh produk yang tampil saat ini menggunakan jenis kode yang terakhir dipilih di dialog.

### Scan di POS

Di halaman POS, gunakan tombol kamera untuk mengaktifkan scanner kamera yang dapat membaca **barcode** maupun **QR Code** produk.
