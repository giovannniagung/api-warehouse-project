# 📦 API Warehouse

RESTful API backend untuk sistem manajemen gudang dan distribusi produk ke merchant, dibangun dengan **Laravel 12**.

---

## 🚀 Tech Stack

| Komponen | Teknologi |
|---|---|
| Framework | Laravel 12 |
| Language | PHP 8.2+ |
| Auth | Laravel Sanctum + Session Guard |
| RBAC | Spatie Laravel Permission |
| Database | SQLite (dev) / MySQL 8.4 (prod) |
| Cache & Queue | Database / Redis |
| Container | Docker (Laravel Sail) |

---

## 📋 Fitur Utama

- **Manajemen Pengguna** — CRUD user dengan sistem peran (manager, keeper, customer)
- **Manajemen Gudang** — CRUD gudang beserta stok produk
- **Manajemen Merchant** — CRUD merchant dengan keeper (penanggung jawab) yang ditunjuk
- **Distribusi Produk** — Assign produk dari gudang ke merchant dengan validasi & kontrol stok otomatis
- **Transaksi** — Pemrosesan transaksi penjualan dengan kalkulasi pajak 10% otomatis
- **Upload File** — Foto untuk User, Product, Warehouse, dan Merchant
- **Dual Auth** — Login berbasis session (web) dan token (Sanctum)

---

## 🏗️ Arsitektur

Project ini menggunakan **Layered Architecture** (Controller → Service → Repository → Model):

```
HTTP Request
    ↓
Middleware (auth:sanctum, role:manager|keeper)
    ↓
Controller (validasi via FormRequest, transformasi via API Resource)
    ↓
Service (business logic, DB transactions, file management)
    ↓
Repository (data access layer, Eloquent queries)
    ↓
Model (Eloquent ORM, relasi, soft delete, accessor)
    ↓
Database (SQLite / MySQL)
```

---

## ⚙️ Instalasi & Setup

### Prasyarat

- PHP 8.2+
- Composer
- Node.js & NPM

### Setup Cepat

```bash
# 1. Clone dan masuk ke direktori
git clone <repo-url> api-warehouse
cd api-warehouse

# 2. Jalankan setup otomatis
composer run setup
```

Script `composer run setup` akan menjalankan:
- `composer install`
- Copy `.env.example` → `.env`
- Generate app key
- Jalankan migrasi database
- `npm install` + `npm run build`

### Setup Manual

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed          # Opsional: seed roles & default users
php artisan storage:link     # Untuk file upload
npm install && npm run build
```

### Menjalankan Server Development

```bash
composer run dev
```

Perintah ini akan menjalankan secara bersamaan:
- `php artisan serve` — Laravel dev server
- `php artisan queue:listen` — Queue worker
- `php artisan pail` — Log viewer
- `npm run dev` — Vite dev server

---

## 🐳 Docker (Laravel Sail)

```bash
# Jalankan semua service (MySQL, Redis, MeilSearch, Mailpit, PHPMyAdmin)
./vendor/bin/sail up -d

# Jalankan migrasi di dalam container
./vendor/bin/sail artisan migrate --seed

# Akses PHPMyAdmin di http://localhost:9090
```

---

## 🔑 Autentikasi

Sistem mendukung dua mode autentikasi:

### 1. Token (Sanctum) — Rekomendasi untuk API Client

```http
POST /api/token-login
Content-Type: application/json

{
  "email": "manager@example.com",
  "password": "password123"
}
```

Response:
```json
{
  "message": "Login successful",
  "token": "1|xxxxxxxxxxxxx",
  "user": { ... }
}
```

Gunakan token di header selanjutnya:
```
Authorization: Bearer 1|xxxxxxxxxxxxx
```

### 2. Session — Untuk Web Client

```http
POST /api/login
Content-Type: application/json

{
  "email": "manager@example.com",
  "password": "password123"
}
```

---

## 👥 Sistem Peran (RBAC)

| Role | Akses |
|---|---|
| `manager` | Full CRUD semua resource, assign role ke user |
| `keeper` | Read produk/kategori/gudang, buat transaksi, lihat merchant sendiri |
| `customer` | *Belum diimplementasikan* |

### Default Users (setelah seeding)

| Email | Password | Role |
|---|---|---|
| `manager@example.com` | `password123` | manager |
| `keeper@example.com` | `password123` | keeper |
| `customer@example.com` | `password123` | customer |

---

## 🗺️ API Endpoints

### Authentication

| Method | Endpoint | Akses |
|---|---|---|
| POST | `/api/register` | Public |
| POST | `/api/login` | Public |
| POST | `/api/token-login` | Public |
| POST | `/api/logout` | Auth |
| GET | `/api/user` | Auth |

### Users & Roles

| Method | Endpoint | Akses |
|---|---|---|
| GET/POST | `/api/users` | Manager |
| GET/PUT/DELETE | `/api/users/{id}` | Manager |
| POST | `/api/users/roles` | Manager |
| GET/POST | `/api/roles` | Manager |
| GET/PUT/DELETE | `/api/roles/{id}` | Manager |

### Produk & Kategori

| Method | Endpoint | Akses |
|---|---|---|
| GET | `/api/categories` | Manager + Keeper |
| POST/PUT/DELETE | `/api/categories/*` | Manager |
| GET | `/api/products` | Manager + Keeper |
| POST/PUT/DELETE | `/api/products/*` | Manager |

### Gudang

| Method | Endpoint | Akses |
|---|---|---|
| GET | `/api/warehouses` | Manager + Keeper |
| POST/PUT/DELETE | `/api/warehouses/*` | Manager |
| POST | `/api/warehouses/{id}/products` | Manager |
| PUT | `/api/warehouses/{id}/products/{pid}` | Manager |
| DELETE | `/api/warehouses/{id}/products/{pid}` | Manager |

### Merchant

| Method | Endpoint | Akses |
|---|---|---|
| GET/POST/PUT/DELETE | `/api/merchants/*` | Manager |
| POST | `/api/merchants/{id}/products` | Manager |
| PUT/DELETE | `/api/merchants/{id}/products/{pid}` | Manager |
| GET | `/api/my-merchant` | Manager + Keeper |

### Transaksi

| Method | Endpoint | Akses |
|---|---|---|
| GET | `/api/transactions` | Manager |
| POST | `/api/transactions` | Manager + Keeper |
| GET | `/api/transactions/{id}` | Manager + Keeper |
| PUT/DELETE | `/api/transactions/{id}` | Manager |
| GET | `/api/my-merchant/transactions` | Manager + Keeper |

---

## 🔄 Alur Bisnis Utama

### Distribusi Produk ke Merchant

```
1. Manager → POST /warehouses/{id}/products
   (tambah produk + stok ke gudang)

2. Manager → POST /merchants/{id}/products
   (assign produk dari gudang ke merchant — stok gudang berkurang)

3. Manager → PUT /merchants/{id}/products/{pid}
   (update stok merchant ↔ stok gudang otomatis disesuaikan)
```

### Transaksi Penjualan

```
1. Keeper → POST /transactions
   (buat transaksi dengan daftar produk + quantity)
   
   Sistem otomatis:
   ✓ Validasi merchant milik keeper yang login
   ✓ Cek stok setiap produk di merchant
   ✓ Hitung sub_total, tax (10%), grand_total
   ✓ Kurangi stok merchant_products
   ✓ Simpan transaksi + detail produk dalam 1 DB transaction
```

---

## 🗄️ Struktur Database

Tabel utama:
- `users`, `roles`, `permissions`, `model_has_roles`
- `categories`, `products`
- `warehouses`, `warehouse_products` (pivot)
- `merchants`, `merchant_products` (pivot: produk + stok + asal gudang)
- `transactions`, `transaction_products`
- `personal_access_tokens` (Sanctum)

---

## 🧪 Testing

```bash
# Jalankan semua test
composer run test

# Atau langsung dengan artisan
php artisan test
```

---

## 📮 Postman Collection

File koleksi Postman tersedia di root project: `postman.json`

Import ke Postman untuk mendapatkan semua endpoint yang sudah terkonfigurasi.

---

## 📁 Struktur Utama Project

```
app/
├── Http/
│   ├── Controllers/    # HTTP handler & response
│   ├── Requests/       # Form request validation
│   └── Resources/      # API response transformer
├── Models/             # Eloquent ORM models
├── Repositories/       # Data access layer
└── Services/           # Business logic layer

database/
├── migrations/         # Schema definitions
└── seeders/            # Data seeder (roles & users)

routes/
└── api.php             # Semua API route definitions
```

---

## 📄 Lisensi

Project ini dilisensikan di bawah [MIT License](https://opensource.org/licenses/MIT).
