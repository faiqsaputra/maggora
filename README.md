# MAGGORA

**Maggot Colony & Circular Economy Platform**

> From Organic Waste to Shared Value.

MAGGORA merupakan platform digital berbasis ekonomi sirkular yang menghubungkan penghasil limbah organik, pengelola pengumpulan limbah, pembudidaya maggot, dan pemanfaat hasil budidaya melalui model layanan penyewaan atau adopsi koloni maggot (*Maggot Colony-as-a-Service*).

Platform ini bertujuan membantu proses pengelolaan limbah organik menjadi lebih terstruktur, terukur, dan dapat ditelusuri, mulai dari pelaporan limbah hingga pemanfaatan hasil budidaya.

---

## 1. Fitur Utama

MAGGORA dikembangkan dengan empat jenis pengguna:

| Role | Deskripsi |
|---|---|
| Restaurant | Penghasil limbah organik yang melaporkan limbah dan mengelola layanan koloni. |
| Collector | Petugas yang menangani pengumpulan dan penimbangan limbah. |
| Host | Pengelola fasilitas budidaya dan koloni maggot. |
| Offtaker | Pihak yang memanfaatkan hasil budidaya, seperti maggot dan kasgot. |

### Alur Utama Platform

1. Restaurant mendaftarkan dan mengelola layanan koloni.
2. Restaurant melaporkan limbah organik.
3. Sistem memberikan rekomendasi penilaian limbah berbasis AI.
4. Collector menerima dan melakukan pengumpulan limbah.
5. Limbah ditimbang dan diserahkan kepada Host.
6. Host memeriksa serta menerima atau menolak limbah.
7. Limbah dialokasikan ke siklus budidaya.
8. Host mencatat proses pengolahan dan hasil panen.
9. Hasil budidaya dapat dimanfaatkan sendiri atau dipasarkan.
10. Aktivitas pengelolaan ditampilkan dalam dashboard dampak.

---

## 2. Teknologi

| Bagian | Teknologi |
|---|---|
| Frontend | Nuxt 4 |
| Framework UI | Vue 3 |
| Bahasa Frontend | TypeScript |
| Styling | Tailwind CSS v4 |
| Backend | Laravel 13 |
| Bahasa Backend | PHP 8.5 |
| Database | PostgreSQL |
| ORM | Eloquent |
| Authentication | Laravel Sanctum |
| AI Integration | Gemini API |
| Package Manager | pnpm |
| Backend Dependency Manager | Composer |

### Arsitektur Aplikasi

MAGGORA menggunakan arsitektur monolitik terpisah antara frontend dan backend dalam satu repository.

```text
                MAGGORA PLATFORM
                       |
          +------------+------------+
          |                         |
       FRONTEND                  BACKEND
       Nuxt 4                   Laravel 13
          |                         |
       Vue 3                   REST API
          |                         |
    Tailwind CSS                    |
          |                         |
          +------ HTTP / JSON ------+
                                    |
                         +----------+----------+
                         |                     |
                     PostgreSQL           Gemini API
```

Frontend bertanggung jawab terhadap antarmuka dan interaksi pengguna. Backend menangani autentikasi, validasi, otorisasi, logika bisnis, akses database, dan integrasi AI.

Frontend tidak terhubung langsung ke database.

---

## 3. Struktur Direktori

```text
MAGGORA/
│
├── apps/
│   ├── api/                  # Backend Laravel
│   │   ├── app/
│   │   │   ├── Http/
│   │   │   │   ├── Controllers/
│   │   │   │   ├── Middleware/
│   │   │   │   └── Requests/
│   │   │   └── Models/
│   │   ├── bootstrap/
│   │   ├── config/
│   │   ├── database/
│   │   ├── routes/
│   │   ├── tests/
│   │   └── .env
│   │
│   └── web/                  # Frontend Nuxt
│       ├── app/
│       │   ├── assets/
│       │   ├── components/
│       │   ├── composables/
│       │   ├── middleware/
│       │   └── pages/
│       ├── public/
│       └── nuxt.config.ts
│
├── docs/                     # Dokumentasi proyek
├── docker/                   # Konfigurasi container
├── package.json              # Konfigurasi workspace
├── pnpm-workspace.yaml
├── .gitignore
└── README.md
```

---

## 4. Persyaratan Sistem

Pastikan perangkat telah memiliki:

- Node.js v24 atau kompatibel.
- pnpm v12 atau kompatibel.
- PHP 8.5 atau kompatibel dengan Laravel 13.
- Composer 2.x.
- PostgreSQL.
- Ekstensi PHP `pdo_pgsql` dan `pgsql`.

Periksa versi perangkat lunak:

```bash
node --version
npm --version
pnpm --version
php --version
composer --version
psql --version
```

---

## 5. Instalasi

### A. Clone Repository

```bash
git clone https://github.com/faiqsaputra/maggora.git
cd maggora
```

### B. Instalasi Frontend

Instal dependency:

```bash
pnpm install
```

Masuk ke direktori frontend:

```bash
cd apps/web
```

Jalankan development server:

```bash
pnpm dev
```

Frontend secara default dapat diakses melalui:

```text
http://localhost:3000
```

### C. Instalasi Backend

Buka terminal baru dari root repository:

```bash
cd apps/api
```

Instal dependency Laravel:

```bash
composer install
```

Salin konfigurasi lingkungan:

```bash
cp .env.example .env
```

Buat application key:

```bash
php artisan key:generate
```

Atur konfigurasi database pada file `.env`.

Contoh:

```env
APP_NAME=MAGGORA
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=maggora_db
DB_USERNAME=maggora_user
DB_PASSWORD=isi_password_database

SESSION_DRIVER=database
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=false
SESSION_SAME_SITE=lax

SANCTUM_STATEFUL_DOMAINS=localhost,localhost:3000
```

Sesuaikan nama database, username, dan password dengan konfigurasi PostgreSQL lokal.

Bersihkan cache konfigurasi:

```bash
php artisan optimize:clear
```

Jalankan migrasi:

```bash
php artisan migrate
```

Jalankan backend:

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Backend dapat diakses melalui:

```text
http://localhost:8000
```

---

## 6. Konfigurasi Frontend dan Backend

MAGGORA menggunakan Laravel Sanctum untuk autentikasi berbasis session dan cookie.

Konfigurasi URL backend pada `apps/web/nuxt.config.ts`:

```typescript
export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',

  devtools: {
    enabled: true
  },

  css: ['~/assets/css/main.css'],

  runtimeConfig: {
    public: {
      apiBase: 'http://localhost:8000'
    }
  }
})
```

Pastikan konfigurasi CORS Laravel mengizinkan origin frontend:

```php
'allowed_origins' => ['http://localhost:3000'],
'supports_credentials' => true,
```

Pastikan middleware Sanctum stateful API sudah diaktifkan pada `bootstrap/app.php`:

```php
$middleware->statefulApi();
```

**Catatan:** Konfigurasi di atas ditujukan untuk pengembangan lokal. Untuk deployment, gunakan HTTPS dan sesuaikan domain frontend, backend, cookie, CORS, serta konfigurasi Sanctum.

---

## 7. API Endpoint

### Health Check

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `/api/health` | Memeriksa status backend. |

### Authentication

| Method | Endpoint | Fungsi |
|---|---|---|
| POST | `/api/register` | Registrasi pengguna. |
| POST | `/api/login` | Login pengguna. |
| GET | `/api/user` | Mengambil profil pengguna. |
| POST | `/api/logout` | Mengakhiri sesi pengguna. |

### Dashboard

| Method | Endpoint | Role |
|---|---|---|
| GET | `/api/restaurant/dashboard` | Restaurant |
| GET | `/api/collector/dashboard` | Collector |
| GET | `/api/host/dashboard` | Host |
| GET | `/api/offtaker/dashboard` | Offtaker |

Endpoint dashboard dilindungi oleh autentikasi Sanctum dan middleware otorisasi role.

---

## 8. Sistem Autentikasi dan Hak Akses

MAGGORA menerapkan konsep **Single-role**.

Setiap akun hanya memiliki satu role:

- `restaurant`
- `collector`
- `host`
- `offtaker`

Role disimpan pada kolom `role` di tabel `users`.

Database menjadi sumber kebenaran untuk menentukan hak akses pengguna.

### Lapisan Keamanan

1. Laravel Sanctum memverifikasi autentikasi pengguna.
2. Middleware `EnsureUserHasRole` memeriksa role dari pengguna yang terautentikasi.
3. Backend mengembalikan HTTP `403 Forbidden` apabila pengguna mencoba mengakses endpoint dengan role yang tidak sesuai.
4. Nuxt middleware membatasi navigasi berdasarkan role untuk menjaga pengalaman pengguna.

Pemeriksaan frontend bukan pengganti otorisasi backend.

---

## 9. Perintah Pengembangan

### Frontend

```bash
cd apps/web

# Menjalankan development server
pnpm dev

# Build production
pnpm build

# Preview hasil build
pnpm preview
```

### Backend

```bash
cd apps/api

# Menjalankan development server
php artisan serve

# Melihat daftar route
php artisan route:list

# Melihat route API beserta middleware
php artisan route:list --path=api -v

# Menjalankan migrasi
php artisan migrate

# Membuat migration
php artisan make:migration nama_migration

# Membersihkan cache
php artisan optimize:clear

# Menjalankan pengujian
php artisan test
```

---

## 10. Keamanan dan Pengelolaan Environment

Beberapa hal yang perlu diperhatikan:

- Jangan mengunggah file `.env` ke repository.
- Jangan menyimpan API key atau password secara langsung di source code.
- Gunakan validasi pada setiap input pengguna.
- Terapkan otorisasi pada backend untuk seluruh endpoint yang membutuhkan pembatasan role.
- Gunakan HTTPS pada lingkungan produksi.
- Batasi akses registrasi role tertentu melalui mekanisme persetujuan atau undangan sebelum platform digunakan secara publik.
- Jangan mengembalikan password, token, atau informasi sensitif dalam respons API.

---

## 11. Status Pengembangan

Status berikut menggambarkan fondasi yang sudah dikonfigurasi, bukan seluruh fitur operasional yang sudah selesai.

| Komponen | Status |
|---|---|
| Inisialisasi monorepo | Selesai |
| Setup Nuxt 4 | Selesai |
| Setup Laravel 13 | Selesai |
| Integrasi PostgreSQL | Selesai |
| Autentikasi Sanctum | Implementasi awal |
| Registrasi dan login | Implementasi awal |
| Middleware role Laravel | Implementasi awal |
| Endpoint dashboard berdasarkan role | Terdaftar |
| Middleware role Nuxt | Belum selesai |
| Pengujian akses silang antarrole | Belum selesai |
| Dashboard Restaurant | Dalam pengembangan |
| Dashboard Collector | Dalam pengembangan |
| Dashboard Host | Dalam pengembangan |
| Dashboard Offtaker | Dalam pengembangan |
| Integrasi Gemini AI | Tahap berikutnya |
| Marketplace hasil budidaya | Tahap berikutnya |
| Pelacakan proses budidaya | Tahap berikutnya |
| Dashboard dampak | Tahap berikutnya |

---

## 12. Kontribusi dan Pengembangan

Pengembangan MAGGORA dilakukan secara bertahap dengan memperhatikan:

1. Keterbacaan dan konsistensi kode.
2. Keamanan autentikasi dan otorisasi.
3. Pemisahan tanggung jawab frontend dan backend.
4. Validasi data dan integritas database.
5. Ketertelusuran proses pengelolaan limbah dan hasil budidaya.

Setiap perubahan sebaiknya menggunakan commit Git dengan pesan yang menjelaskan tujuan perubahan.

Contoh:

```bash
git commit -m "feat(auth): implement role-based access control"
git commit -m "fix(auth): handle invalid session"
git commit -m "docs: update project documentation"
```

---

**MAGGORA**  
*Maggot Colony & Circular Economy Platform*  
*From Organic Waste to Shared Value.*