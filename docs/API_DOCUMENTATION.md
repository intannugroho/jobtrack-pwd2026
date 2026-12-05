
# JobTrack API Documentation

Dokumentasi REST API JobTrack untuk Milestone 02 mata kuliah Pemrograman Web Dinamis 2026.

## 1. General Information

| Komponen | Keterangan |
|---|---|
| Backend | Laravel 12 |
| Authentication | JSON Web Token (JWT) |
| Data Format | JSON |
| Database | MySQL |
| Base URL | http://127.0.0.1:8000/api |

Seluruh contoh request menggunakan base URL tersebut. ID dan data pada contoh response hanya merupakan ilustrasi.

### Request Headers

Untuk request yang mengirim JSON:

```http
Accept: application/json
Content-Type: application/json
```

Untuk endpoint yang membutuhkan autentikasi:

```http
Authorization: Bearer <access_token>
```

Token diperoleh melalui endpoint login. Jangan mengirim token melalui query string, request body, atau cookie.

## 2. Authentication and Authorization

JobTrack menggunakan dua role:

| Role | Hak Akses |
|---|---|
| user | Mengelola data milik sendiri |
| admin | Mengelola data milik sendiri dan akun pengguna |

Administrator tidak otomatis memperoleh akses terhadap perusahaan, lamaran, dan interview milik pengguna lain melalui endpoint reguler.

Registrasi publik hanya menghasilkan akun dengan role `user`.

Masa berlaku JWT secara default adalah 60 menit dan dapat dikonfigurasi melalui environment variable `JWT_TTL`.

Token yang sudah kedaluwarsa, tidak valid, atau dicabut melalui logout akan ditolak.

Belum tersedia endpoint refresh token pada Milestone 02. Pengguna perlu melakukan login kembali ketika token tidak berlaku.

## 3. HTTP Status Codes

| Code | Status | Keterangan |
|---|---|---|
| 200 | OK | Request berhasil |
| 201 | Created | Resource berhasil dibuat |
| 204 | No Content | Resource berhasil dihapus |
| 401 | Unauthorized | Autentikasi gagal atau token tidak valid |
| 403 | Forbidden | Hak akses tidak mencukupi |
| 404 | Not Found | Resource atau endpoint tidak ditemukan |
| 405 | Method Not Allowed | HTTP method tidak didukung |
| 409 | Conflict | Request bertentangan dengan business rule |
| 422 | Unprocessable Content | Validasi input gagal |
| 429 | Too Many Requests | Rate limit terlampaui |
| 500 | Internal Server Error | Kesalahan internal server |

### Error Response

Contoh response HTTP 401:

```json
{
  "message": "Unauthenticated."
}
```

Contoh response HTTP 422:

```json
{
  "message": "The nama field is required.",
  "errors": {
    "nama": [
      "The nama field is required."
    ]
  }
}
```

Frontend sebaiknya menggunakan HTTP status sebagai dasar penanganan error. Pesan error dapat berbeda sesuai kondisi request.

Pada HTTP 500 dengan `APP_DEBUG=false`, detail internal server tidak ditampilkan kepada client.

```json
{
  "message": "Server Error"
}
```

## 4. Response Conventions

Response API memiliki beberapa bentuk sesuai jenis endpoint.

### Resource Detail

```json
{
  "data": {
    "id": 1
  }
}
```

### Create and Update

```json
{
  "message": "Resource created successfully.",
  "data": {
    "id": 1
  }
}
```

Pesan pada contoh tersebut merupakan ilustrasi. Pesan aktual setiap endpoint dijelaskan pada bagian terkait.

### Delete

HTTP 204 tidak memiliki response body.

Jangan melakukan parsing JSON pada response HTTP 204.

### Pagination

Endpoint berikut menggunakan pagination:

- GET /companies
- GET /applications
- GET /admin/users

Query parameters:

| Parameter | Tipe | Default | Ketentuan |
|---|---|---|---|
| page | integer | 1 | Minimum 1 |
| per_page | integer | 10 | Minimum 1, maksimum 100 |
| search | string | null | Maksimum 150 karakter |

Contoh:

```http
GET /companies?search=Teknologi&page=1&per_page=10
```

Response menggunakan Laravel paginator. Contoh sebagian field:

```json
{
  "current_page": 1,
  "data": [],
  "first_page_url": "http://127.0.0.1:8000/api/companies?page=1",
  "from": null,
  "last_page": 1,
  "next_page_url": null,
  "path": "http://127.0.0.1:8000/api/companies",
  "per_page": 10,
  "prev_page_url": null,
  "to": null,
  "total": 0
}
```

Response aktual juga dapat menyertakan metadata pagination lainnya, seperti `links` dan `last_page_url`.

Frontend menggunakan `data` sebagai array resource dan `total`, `current_page`, serta `last_page` untuk kontrol pagination.

Ketiga endpoint tersebut mengurutkan resource berdasarkan ID secara descending.

## 5. Endpoint Overview

| Method | Endpoint | Access |
|---|---|---|
| POST | /auth/register | Public |
| POST | /auth/login | Public |
| GET | /auth/me | JWT |
| POST | /auth/logout | JWT |
| GET | /companies | JWT |
| POST | /companies | JWT |
| GET | /companies/{company} | JWT |
| PUT | /companies/{company} | JWT |
| DELETE | /companies/{company} | JWT |
| GET | /applications | JWT |
| POST | /applications | JWT |
| GET | /applications/{application} | JWT |
| PUT | /applications/{application} | JWT |
| DELETE | /applications/{application} | JWT |
| PATCH | /applications/{application}/status | JWT |
| GET | /applications/{application}/interviews | JWT |
| POST | /applications/{application}/interviews | JWT |
| PUT | /applications/{application}/interviews/{interview} | JWT |
| DELETE | /applications/{application}/interviews/{interview} | JWT |
| GET | /tags | JWT |
| POST | /tags | JWT |
| PUT | /applications/{application}/tags | JWT |
| GET | /statistics | JWT |
| GET | /admin/users | Admin |
| GET | /admin/users/{user} | Admin |
| PUT | /admin/users/{user} | Admin |
| DELETE | /admin/users/{user} | Admin |

Total: 27 endpoint.

Path parameter berupa ID numerik dari resource terkait.

Seluruh endpoint privat dapat menghasilkan HTTP 401 apabila autentikasi tidak valid. Endpoint admin juga dapat menghasilkan HTTP 403 apabila role pengguna tidak sesuai.

## 6. Authentication API

### 6.1 Register

`POST /auth/register`

Access: Public.

Request body:

```json
{
  "nama": "Demo User",
  "email": "demo@example.test",
  "password": "DemoPassword123!",
  "password_confirmation": "DemoPassword123!"
}
```

Validation:

| Field | Required | Rules |
|---|---|---|
| nama | Yes | String, maksimum 100 karakter |
| email | Yes | Email valid, unik, maksimum 150 karakter |
| password | Yes | Minimum 8 karakter, maksimum 72 bytes |
| password_confirmation | Yes | Harus sama dengan password |

Field `role` tidak boleh dikirim untuk menetapkan role pengguna.

Email dinormalisasi menjadi lowercase dan whitespace pada awal atau akhir dihapus.

Success response: HTTP 201.

```json
{
  "message": "Registration successful.",
  "user": {
    "id": 1,
    "nama": "Demo User",
    "email": "demo@example.test",
    "role": "user"
  }
}
```

Registrasi tidak langsung menghasilkan access token.

Error: 422, 429.

### 6.2 Login

`POST /auth/login`

Access: Public.

Request body:

```json
{
  "email": "demo@example.test",
  "password": "DemoPassword123!"
}
```

Email wajib valid dan maksimum 150 karakter. Password wajib berupa string dan maksimum 72 bytes.

Success response: HTTP 200.

```json
{
  "message": "Login successful.",
  "access_token": "<jwt_token>",
  "token_type": "Bearer",
  "expires_in": 3600,
  "user": {
    "id": 1,
    "nama": "Demo User",
    "email": "demo@example.test",
    "role": "user"
  }
}
```

`expires_in` menggunakan satuan detik dan mengikuti konfigurasi JWT.

Invalid credentials: HTTP 401.

```json
{
  "message": "Invalid email or password."
}
```

Error: 401, 422, 429.

Endpoint register dan login menggunakan rate limit 10 request per menit melalui middleware `throttle:10,1`.

### 6.3 Current User

`GET /auth/me`

Access: JWT.

Success response: HTTP 200.

```json
{
  "user": {
    "id": 1,
    "nama": "Demo User",
    "email": "demo@example.test",
    "role": "user"
  }
}
```

Error: 401.

### 6.4 Logout

`POST /auth/logout`

Access: JWT.

Tidak memerlukan request body.

Success response: HTTP 200.

```json
{
  "message": "Logout successful."
}
```

Token aktif dicabut melalui mekanisme JWT blacklist ketika blacklist diaktifkan.

Error: 401.

## 7. Companies API

Seluruh endpoint Companies memerlukan JWT dan hanya mengakses perusahaan milik pengguna yang sedang login.

### Company Resource

```json
{
  "id": 1,
  "user_id": 1,
  "nama": "PT Teknologi Nusantara",
  "website": "https://example.com",
  "lokasi": "Yogyakarta"
}
```

### 7.1 List Companies

`GET /companies`

Query parameters:

- `search`: pencarian berdasarkan nama dan lokasi perusahaan.
- `page`: nomor halaman.
- `per_page`: jumlah data per halaman.

Contoh:

```http
GET /companies?search=Yogyakarta&per_page=10
```

Success: HTTP 200 dengan pagination berisi Company Resource.

Error: 401, 422.

### 7.2 Create Company

`POST /companies`

Request body:

```json
{
  "nama": "PT Teknologi Nusantara",
  "website": "https://example.com",
  "lokasi": "Yogyakarta"
}
```

Validation:

| Field | Required | Rules |
|---|---|---|
| nama | Yes | String, maksimum 150 karakter |
| website | No | Nullable, HTTP/HTTPS URL, maksimum 255 karakter |
| lokasi | No | Nullable, string, maksimum 100 karakter |

`user_id` ditentukan oleh backend berdasarkan pengguna yang terautentikasi.

Success response: HTTP 201.

```json
{
  "message": "Company created successfully.",
  "data": {
    "id": 1,
    "user_id": 1,
    "nama": "PT Teknologi Nusantara",
    "website": "https://example.com",
    "lokasi": "Yogyakarta"
  }
}
```

Error: 401, 422.

### 7.3 Company Detail

`GET /companies/{company}`

Contoh:

```http
GET /companies/1
```

Success: HTTP 200 dengan Company Resource di dalam `data`.

Error: 401, 404.

### 7.4 Update Company

`PUT /companies/{company}`

Menggunakan request body dan validation rules yang sama dengan Create Company.

Field `website` dan `lokasi` yang tidak dikirim akan diubah menjadi `null`.

Success: HTTP 200 dengan:

- message: `Company updated successfully.`
- data: Company Resource terbaru.

Error: 401, 404, 422.

### 7.5 Delete Company

`DELETE /companies/{company}`

Success: HTTP 204.

Perusahaan yang masih memiliki lamaran tidak dapat dihapus.

Conflict response: HTTP 409.

```json
{
  "message": "Company cannot be deleted because it has applications."
}
```

Error: 401, 404, 409.

## 8. Applications API

Seluruh endpoint Applications memerlukan JWT dan hanya mengakses lamaran milik pengguna yang sedang login.

### Application Status

| Value | Label |
|---|---|
| wishlist | Wishlist |
| applied | Applied |
| interview | Interview |
| offer | Offer |
| rejected | Rejected |

Gunakan nilai lowercase pada request API.

### Application Resource

```json
{
  "id": 1,
  "user_id": 1,
  "company_id": 1,
  "posisi": "Backend Developer",
  "status": "applied",
  "sumber": "LinkedIn",
  "tanggal_apply": "2026-12-05T00:00:00.000000Z",
  "catatan": "Menunggu hasil seleksi.",
  "created_at": "2026-12-05T10:00:00.000000Z",
  "updated_at": "2026-12-05T10:00:00.000000Z",
  "company": {
    "id": 1,
    "user_id": 1,
    "nama": "PT Teknologi Nusantara",
    "website": "https://example.com",
    "lokasi": "Yogyakarta"
  },
  "tags": []
}
```

Response lamaran menyertakan relasi `company` dan `tags`.

Jika terdapat tag, objek tag dalam relasi dapat menyertakan informasi `pivot` dari tabel `application_tags`.

Data interview diperoleh melalui endpoint Interviews.

### 8.1 List Applications

`GET /applications`

Query parameters:

| Parameter | Rules |
|---|---|
| search | String, maksimum 150 karakter |
| status | Salah satu Application Status |
| company_id | Integer, minimum 1 |
| page | Integer, minimum 1 |
| per_page | Integer, 1–100 |

`search` mencakup posisi, sumber lamaran, dan nama perusahaan.

Contoh:

```http
GET /applications?status=interview&per_page=10
```

Success: HTTP 200 dengan pagination berisi Application Resource.

Error: 401, 422.

### 8.2 Create Application

`POST /applications`

Request body:

```json
{
  "company_id": 1,
  "posisi": "Backend Developer",
  "status": "applied",
  "sumber": "LinkedIn",
  "tanggal_apply": "2026-12-05",
  "catatan": "Menunggu hasil seleksi."
}
```

Validation:

| Field | Required | Rules |
|---|---|---|
| company_id | Yes | Integer, minimum 1, perusahaan milik pengguna |
| posisi | Yes | String, maksimum 150 karakter |
| status | No | Salah satu Application Status |
| sumber | Yes | String, maksimum 100 karakter |
| tanggal_apply | No | Nullable, format YYYY-MM-DD |
| catatan | Yes | String, maksimum 5000 karakter |

Status default adalah `wishlist`.

Field `user_id` tidak boleh digunakan untuk menentukan pemilik lamaran.

Success: HTTP 201 dengan:

- message: `Application created successfully.`
- data: Application Resource.

Error: 401, 422.

### 8.3 Application Detail

`GET /applications/{application}`

Success: HTTP 200 dengan Application Resource di dalam `data`.

Error: 401, 404.

### 8.4 Update Application

`PUT /applications/{application}`

Menggunakan request body Create Application.

Pada update, field `status` wajib diisi. Field `tanggal_apply` yang tidak dikirim akan diubah menjadi `null`.

Perusahaan baru yang dipilih harus dimiliki pengguna terkait.

Success: HTTP 200 dengan:

- message: `Application updated successfully.`
- data: Application Resource terbaru.

Error: 401, 404, 422.

### 8.5 Delete Application

`DELETE /applications/{application}`

Success: HTTP 204.

Penghapusan lamaran juga menghapus interview dan relasi tag yang terkait melalui foreign key cascade.

Tag global tidak ikut dihapus.

Error: 401, 404.

### 8.6 Update Application Status

`PATCH /applications/{application}/status`

Endpoint khusus untuk memperbarui status Kanban tanpa mengubah seluruh data lamaran.

Request body:

```json
{
  "status": "interview"
}
```

Field `status` wajib berisi salah satu Application Status.

Field `user_id` dan `company_id` tidak boleh digunakan untuk mengubah kepemilikan atau perusahaan melalui endpoint ini.

Success: HTTP 200 dengan:

- message: `Application status updated successfully.`
- data: Application Resource terbaru.

Error: 401, 404, 422.

Backend tidak membatasi urutan perpindahan antarstatus selama status yang dikirim valid.

## 9. Interviews API

Interview merupakan resource yang berada di bawah lamaran pekerjaan.

Pengguna hanya dapat mengelola interview dari lamaran miliknya sendiri.

### Interview Resource

```json
{
  "id": 1,
  "application_id": 1,
  "jenis": "Technical Interview",
  "jadwal": "2026-12-10T10:00:00.000000Z",
  "catatan": "Siapkan portfolio."
}
```

### 9.1 List Interviews

`GET /applications/{application}/interviews`

Data diurutkan berdasarkan jadwal, kemudian ID secara ascending.

Success: HTTP 200.

```json
{
  "data": [
    {
      "id": 1,
      "application_id": 1,
      "jenis": "Technical Interview",
      "jadwal": "2026-12-10T10:00:00.000000Z",
      "catatan": "Siapkan portfolio."
    }
  ]
}
```

Apabila belum memiliki interview, `data` berupa array kosong.

Endpoint ini tidak menggunakan pagination.

Error: 401, 404.

### 9.2 Create Interview

`POST /applications/{application}/interviews`

Request body:

```json
{
  "jenis": "Technical Interview",
  "jadwal": "2026-12-10 10:00:00",
  "catatan": "Siapkan portfolio."
}
```

Validation:

| Field | Required | Rules |
|---|---|---|
| jenis | Yes | String, maksimum 50 karakter |
| jadwal | Yes | Format YYYY-MM-DD HH:mm:ss |
| catatan | Yes | String, maksimum 5000 karakter |

`application_id` ditentukan berdasarkan URL.

Success: HTTP 201 dengan:

- message: `Interview created successfully.`
- data: Interview Resource.

Error: 401, 404, 422.

### 9.3 Update Interview

`PUT /applications/{application}/interviews/{interview}`

Menggunakan request body dan validation rules yang sama dengan Create Interview.

Interview harus menjadi bagian dari lamaran yang ditentukan pada URL.

Success: HTTP 200 dengan:

- message: `Interview updated successfully.`
- data: Interview Resource terbaru.

Error: 401, 404, 422.

### 9.4 Delete Interview

`DELETE /applications/{application}/interviews/{interview}`

Success: HTTP 204.

Error: 401, 404.

Pembuatan, perubahan, dan penghapusan interview tidak otomatis mengubah status lamaran.

## 10. Tags API

Tag merupakan data global yang dapat digunakan bersama oleh seluruh pengguna terautentikasi.

Relasi tag dengan lamaran tetap dibatasi berdasarkan kepemilikan lamaran.

### Tag Resource

```json
{
  "id": 1,
  "nama": "Remote"
}
```

### 10.1 List Tags

`GET /tags`

Success: HTTP 200.

```json
{
  "data": [
    {
      "id": 1,
      "nama": "Remote"
    }
  ]
}
```

Data diurutkan berdasarkan nama, kemudian ID secara ascending.

Endpoint ini tidak menggunakan pagination.

Error: 401.

### 10.2 Create Tag

`POST /tags`

Request body:

```json
{
  "nama": "Remote"
}
```

Field `nama` wajib berupa string, unik, dan maksimum 50 karakter.

Success: HTTP 201.

```json
{
  "message": "Tag created successfully.",
  "data": {
    "id": 1,
    "nama": "Remote"
  }
}
```

Nama tag yang sudah tersedia akan menghasilkan HTTP 422.

Error: 401, 422.

### 10.3 Synchronize Application Tags

`PUT /applications/{application}/tags`

Request body:

```json
{
  "tag_ids": [1, 2]
}
```

Validation:

- `tag_ids` wajib tersedia dalam bentuk array list.
- Maksimum 50 ID.
- Setiap ID berupa integer positif.
- Setiap ID harus merujuk pada tag yang tersedia.
- ID tidak boleh duplikat.

Endpoint mengganti seluruh relasi tag pada lamaran dengan daftar ID yang dikirim.

Untuk menghapus seluruh relasi tag:

```json
{
  "tag_ids": []
}
```

Success: HTTP 200 dengan:

- message: `Application tags updated successfully.`
- data: Application Resource dengan relasi tag terbaru.

Error: 401, 404, 422.

Milestone 02 belum menyediakan endpoint update dan delete tag global.

## 11. Statistics API

### 11.1 Application Statistics

`GET /statistics`

Access: JWT.

Tidak memerlukan request body.

Success response: HTTP 200.

```json
{
  "data": {
    "total_applications": 4,
    "by_status": {
      "wishlist": 1,
      "applied": 1,
      "interview": 1,
      "offer": 1,
      "rejected": 0
    },
    "by_month": [
      {
        "month": "2026-11",
        "total": 1
      },
      {
        "month": "2026-12",
        "total": 2
      }
    ]
  }
}
```

Keterangan:

- Statistik hanya menghitung lamaran milik pengguna yang sedang login.
- `total_applications` berisi jumlah seluruh lamaran.
- `by_status` selalu menyertakan kelima status, termasuk status dengan nilai nol.
- `by_month` dikelompokkan berdasarkan `tanggal_apply`.
- Lamaran tanpa `tanggal_apply` tidak dihitung dalam statistik bulanan.
- Data bulanan diurutkan secara ascending.
- Bulan tanpa data tidak otomatis disertakan.

Pada MySQL, statistik diperoleh melalui stored procedure `sp_statistik_lamaran`.

Error: 401.

## 12. Admin Users API

Seluruh endpoint pada bagian ini memerlukan JWT dan role `admin`.

### Admin User Resource

```json
{
  "id": 2,
  "nama": "Demo User",
  "email": "demo@example.test",
  "role": "user",
  "created_at": "2026-12-05T10:00:00.000000Z",
  "updated_at": "2026-12-05T10:00:00.000000Z"
}
```

Password hash dan remember token tidak disertakan dalam response.

### 12.1 List Users

`GET /admin/users`

Query parameters:

| Parameter | Rules |
|---|---|
| search | String, maksimum 150 karakter |
| role | user atau admin |
| page | Integer, minimum 1 |
| per_page | Integer, 1–100 |

Pencarian berdasarkan nama dan email.

Contoh:

```http
GET /admin/users?role=user&per_page=10
```

Success: HTTP 200 dengan pagination berisi Admin User Resource.

Error: 401, 403, 422.

### 12.2 User Detail

`GET /admin/users/{user}`

Success: HTTP 200 dengan Admin User Resource di dalam `data`.

Error: 401, 403, 404.

### 12.3 Update User

`PUT /admin/users/{user}`

Request body:

```json
{
  "nama": "Updated User",
  "email": "updated@example.test",
  "role": "user"
}
```

Validation:

| Field | Required | Rules |
|---|---|---|
| nama | Yes | String, maksimum 100 karakter |
| email | Yes | Email valid, unik, maksimum 150 karakter |
| role | Yes | user atau admin |

Field `id`, `password`, dan `password_hash` tidak boleh digunakan untuk update.

Business rules:

- Administrator dapat mengubah nama dan email akun sendiri.
- Administrator tidak dapat mengubah role akun sendiri.
- Administrator tidak dapat mengubah administrator lain.
- Administrator dapat mempromosikan pengguna biasa menjadi admin.
- Email verification timestamp direset jika email berubah.

Success: HTTP 200 dengan:

- message: `User updated successfully.`
- data: Admin User Resource terbaru.

Error: 401, 403, 404, 409, 422.

### 12.4 Delete User

`DELETE /admin/users/{user}`

Business rules:

- Administrator tidak dapat menghapus akun sendiri.
- Administrator tidak dapat menghapus administrator lain.
- Pengguna yang masih memiliki lamaran tidak dapat dihapus.

Success: HTTP 204.

Error: 401, 403, 404, 409.

## 13. Local Administrator Setup

Administrator pertama dibuat melalui Laravel Tinker karena registrasi publik tidak mengizinkan penetapan role admin.

Jalankan dari direktori backend:

```bash
php artisan tinker
```

Gunakan pada database development:

```php
if (! app()->environment('local')) {
    throw new \RuntimeException('Local environment required.');
}

$admin = new \App\Models\User();

$admin->nama = 'Administrator';
$admin->email = 'admin@jobtrack.test';

$password = \Illuminate\Support\Str::random(24);

$admin->password_hash = $password;
$admin->role = 'admin';
$admin->save();

dump([
    'email' => $admin->email,
    'password' => $password,
]);
```

Gunakan email yang belum terdaftar.

Password akan di-hash melalui cast pada model User.

Simpan credential secara lokal dan jangan memasukkannya ke repository.

Keluar dari Tinker:

```php
exit
```

## 14. Frontend Integration

### Base URL

Frontend menggunakan base URL backend:

```text
http://127.0.0.1:8000/api
```

Untuk integrasi berikutnya, base URL dapat ditempatkan pada environment variable Vite:

```dotenv
VITE_API_BASE_URL=http://127.0.0.1:8000/api
```

Konfigurasi tersebut merupakan rekomendasi integrasi frontend, bukan konfigurasi yang sudah diimplementasikan pada Milestone 02.

### Fetch API Example

Contoh mengambil daftar lamaran:

```javascript
const baseUrl = import.meta.env.VITE_API_BASE_URL;

async function getApplications(token, page = 1) {
  const params = new URLSearchParams({
    page: String(page),
    per_page: "10"
  });

  const response = await fetch(
    `${baseUrl}/applications?${params}`,
    {
      headers: {
        Accept: "application/json",
        Authorization: `Bearer ${token}`
      }
    }
  );

  const result = await response.json();

  if (!response.ok) {
    throw new Error(
      result.message || "Failed to load applications."
    );
  }

  return result;
}
```

Contoh tersebut merupakan panduan penggunaan API, bukan source code frontend yang sudah diuji.

### Error Handling

| HTTP Status | Penanganan Frontend |
|---|---|
| 401 | Hapus token yang tidak valid dan arahkan ke login jika sesi berakhir |
| 403 | Tampilkan pesan akses ditolak |
| 404 | Tampilkan pesan resource tidak ditemukan |
| 409 | Tampilkan pesan business rule dari server |
| 422 | Tampilkan validation errors pada form |
| 429 | Informasikan bahwa request terlalu banyak |
| 500 | Tampilkan pesan kesalahan server secara umum |

### Integration Notes

- Gunakan `access_token` dari response login.
- Gunakan `user.role` untuk menentukan tampilan menu.
- Backend tetap bertanggung jawab atas authorization.
- Gunakan `data` untuk mengambil resource.
- Gunakan `user` pada response authentication.
- Jangan melakukan parsing JSON pada HTTP 204.
- Kirim tanggal lamaran dalam format YYYY-MM-DD.
- Kirim jadwal interview dalam format YYYY-MM-DD HH:mm:ss.
- Response tanggal dan timestamp dapat menggunakan format ISO 8601.
- Penyesuaian timezone frontend dan backend perlu disepakati saat integrasi.
- Gunakan PATCH status untuk perpindahan kartu Kanban.
- Setelah perubahan lamaran, ambil ulang statistik jika diperlukan.
- Render nama, catatan, dan input pengguna sebagai teks.
- Hindari penggunaan `dangerouslySetInnerHTML` untuk data yang berasal dari pengguna.

Frontend perlu menangani loading state, empty state, network error, dan validation errors.

## 15. Postman Testing

File pengujian:

- [JobTrack Postman Collection](../postman/JobTrack.postman_collection.json)
- [JobTrack Local Environment](../postman/JobTrack.local.postman_environment.json)

### Cara Menjalankan

1. Jalankan backend Laravel dan database MySQL.
2. Import collection dan environment template ke Postman.
3. Pilih environment JobTrack Local.
4. Pastikan base URL mengarah ke http://127.0.0.1:8000/api.
5. Isi `admin_email` dan `admin_password` dengan credential administrator lokal.
6. Jalankan Collection Runner secara berurutan.

Collection mencakup authentication, CRUD, interviews, tags, statistics, resource ownership, administrator, security, dan cleanup.

Jalankan collection hanya pada database development. Pengujian membuat data demonstrasi dan dapat meninggalkan beberapa akun atau tag pengujian.

Token dan credential aktual tidak boleh dimasukkan ke file repository.

### Testing Results

| Pengujian | Hasil |
|---|---:|
| REST API Endpoints | 27 |
| PHPUnit Tests | 110 passed |
| PHPUnit Assertions | 510 |
| Postman Requests | 80 |
| Postman Test Results | 222 passed |

HTTP 500 diuji melalui route simulasi yang hanya didaftarkan selama PHPUnit testing.

Tidak tersedia endpoint production untuk sengaja menghasilkan HTTP 500.

## 16. Known Limitations

- Integrasi frontend merupakan bagian dari Milestone 03.
- Runtime PHP 8.2 dan MariaDB/XAMPP masih perlu diverifikasi.
- XSS-safe rendering pada frontend masih perlu diuji.
- Statistik dashboard belum menggunakan caching khusus.
- Belum tersedia endpoint refresh token.
- Belum tersedia update dan delete tag global.
- Production deployment belum dilakukan.

---

JobTrack — Pemrograman Web Dinamis 2026.
