# JobTrack - PWD 2026
JobTrack - Aplikasi web pelacak lamaran kerja berbasis Kanban (React + Laravel REST API + MySQL). Proyek PWD 2026.

Aplikasi ini membantu pengguna mencatat lamaran pekerjaan, memantau status seleksi, mengelola jadwal interview, dan melihat statistik lamaran dalam satu sistem.

## Anggota Kelompok

| Nama | NIM | Tanggung Jawab |
|---|---|---|
| Rohit Raj Mayer | 2300018008 | Ketua, Backend Developer, Pengelola Repository |
| Rahmatika Intan Nugroho | 2400018268 | Frontend Developer |
| Tabina Nur Syahda | 2400018283 | Database Designer |
| Amarillis Anisa Octaviana | 2400018285 | QA, Dokumentasi, dan Pengujian API |

## Fitur Utama

- Registrasi dan autentikasi menggunakan JWT.
- Pengelolaan perusahaan dan lamaran pekerjaan.
- Pengelolaan status lamaran berbasis Kanban.
- Pencatatan jadwal interview.
- Pengelompokan lamaran menggunakan tag.
- Pencarian, filter, dan pagination.
- Statistik lamaran berdasarkan status dan bulan.
- Pengelolaan pengguna oleh administrator.

Status lamaran terdiri dari Wishlist, Applied, Interview, Offer, dan Rejected.

## Teknologi

| Komponen | Teknologi |
|---|---|
| Backend | PHP, Laravel 12 |
| Frontend | React, Vite, Material UI |
| Database | MySQL |
| Authentication | JWT |
| Testing | PHPUnit, Postman |
| Version Control | Git, GitHub |

## Struktur Repository

```text
jobtrack-pwd2026/
├── backend/     # Laravel REST API
├── frontend/    # React frontend
├── docs/        # Dokumentasi API
├── postman/     # Postman collection dan environment
└── README.md
```

## Persyaratan

- PHP 8.2 atau versi yang kompatibel
- Composer
- MySQL Server
- Node.js yang kompatibel dengan Vite 8
- npm
- Git
- Postman (opsional)

## Instalasi

### 1. Clone Repository

```bash
git clone https://github.com/intannugroho/jobtrack-pwd2026.git
cd jobtrack-pwd2026
```

Selama pengembangan Milestone 02 belum digabungkan ke main, gunakan branch berikut:

```bash
git switch feature/m02-backend-api
```

### 2. Setup Database

Jalankan MySQL Server dan buat database:

```sql
CREATE DATABASE jobtrack
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

Gunakan akun database yang memiliki hak akses untuk
menjalankan migration dan membuat stored procedure
pada database tersebut.

### 3. Setup Backend

```bash
cd backend
composer install
```

Salin `.env.example` menjadi `.env` jika belum tersedia.

Sesuaikan konfigurasi database:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=jobtrack
DB_USERNAME=jobtrack_user
DB_PASSWORD=
```

Gunakan username dan password sesuai konfigurasi
MySQL pada komputer masing-masing.

Pada instalasi baru, generate application key
dan JWT secret:

```bash
php artisan key:generate
php artisan jwt:secret
php artisan config:clear
php artisan migrate
```

Untuk menambahkan data demonstrasi (opsional):

```bash
php artisan db:seed
```

Jalankan backend:

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Base URL API:

```text
http://127.0.0.1:8000/api
```

### 4. Setup Frontend

Buka terminal baru dari root repository:

```bash
cd frontend
npm install
npm run dev
```

Buka alamat development server yang ditampilkan
pada terminal.

## Dokumentasi API

Dokumentasi endpoint, autentikasi, request body,
response, dan HTTP status tersedia pada:

[API Documentation](docs/API_DOCUMENTATION.md)

Endpoint privat menggunakan JWT melalui header:

```http
Authorization: Bearer <access_token>
Accept: application/json
```

## Pengujian

### PHPUnit

Jalankan pengujian dari direktori backend menggunakan
SQLite in-memory agar tidak mengubah database development.

```bash
APP_ENV=testing \
DB_CONNECTION=sqlite \
DB_DATABASE=:memory: \
DB_URL= \
DB_FOREIGN_KEYS=true \
CACHE_STORE=array \
SESSION_DRIVER=array \
QUEUE_CONNECTION=sync \
php artisan test
```

Pastikan konfigurasi Laravel tidak sedang di-cache
sebelum menjalankan pengujian.

### Postman

File pengujian tersedia pada:

- [Postman Collection](postman/JobTrack.postman_collection.json)
- [Environment Template](postman/JobTrack.local.postman_environment.json)

Import kedua file ke Postman, konfigurasi base URL,
serta isi credential administrator lokal sebelum
menjalankan Collection Runner.

Panduan pembuatan administrator dan penggunaan API
tersedia pada dokumentasi API.

Jalankan collection hanya pada environment development.

### Hasil Pengujian Milestone 02

| Pengujian | Hasil |
|---|---:|
| REST API Endpoints | 27 |
| PHPUnit Tests | 110 passed |
| PHPUnit Assertions | 510 |
| Postman Requests | 80 |
| Postman Test Results | 222 passed |

Backend telah diuji menggunakan PHP 8.3.26 dan MySQL 9.4.0.
Pengujian runtime PHP 8.2 dan MariaDB masih diperlukan.

## Keamanan

Backend menerapkan password hashing, JWT authentication,
role-based access control, resource ownership validation,
parameter binding, input validation, dan rate limiting.

Kredensial database, application key, dan JWT secret
disimpan pada file `.env` yang tidak disertakan dalam
repository.

Untuk deployment production, nonaktifkan APP_DEBUG,
gunakan HTTPS, dan jangan menggunakan akun demonstrasi.

## Milestone

| Milestone | Fokus |
|---|---|
| M01 | Perencanaan dan Setup |
| M02 | Backend REST API |
| M03 | Frontend UI |
| M04 | Deployment |

---

Pemrograman Web Dinamis 2026 — Tim JobTrack.