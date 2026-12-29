Berikut adalah draf `README.md` lengkap yang sudah disesuaikan dengan struktur folder, `routes/api.php`, `.env.example`, dan status fitur yang kamu kirimkan.

Kamu bisa langsung menyalin (*copy*) seluruh isi blok Markdown di bawah ini dan menyimpannya sebagai `README.md` di root folder repositori `flipplay-project`.

```markdown
# FlipPlay

FlipPlay adalah platform web kurasi dan katalog media digital berbasis REST API (Laravel) dengan frontend terpisah. Aplikasi ini mendukung autentikasi berbasis JWT, pemisahan hak akses (*role*) antara `user` dan `creator`, manajemen koleksi media pengguna, serta fitur unggah thumbnail melalui Creator Studio.

## Fitur Utama

### Sudah Diimplementasikan
- **Autentikasi & Otorisasi (JWT)**: Registrasi, login, logout, dan profil pengguna aktif (`/api/me`) menggunakan `tymon/jwt-auth`.
- **Role-Based Access Control (RBAC)**: Pemisahan hak akses untuk role `user` dan `creator` menggunakan middleware `role:creator`.
- **Creator Studio & Upload File**: Manajemen CRUD media (tambah, ubah, hapus) khusus role `creator` beserta unggah thumbnail yang disimpan di `storage/app/public/thumbnails` dan diakses melalui symbolic link `public/storage`.
- **Koleksi Media (Internal API)**: Fitur daftar pengguna serta tambah/hapus media dari koleksi pengguna (relasi *many-to-many*) untuk media yang bersumber dari database internal.

### Dalam Pengembangan / Belum Selesai
- **Integrasi Koleksi Media dari External API**: Endpoint proxy Jikan (MyAnimeList) sudah tersedia di backend, namun fitur menyimpan media dari sumber eksternal (Jikan API) ke dalam koleksi pengguna belum selesai diimplementasikan.

## Tech Stack

- **Backend (`flipplay-api`)**: PHP, Laravel, `tymon/jwt-auth`, SQLite (default) / MySQL
- **Frontend (`flipplay-frontend`)**: HTML, CSS, JavaScript
- **External API**: Jikan API (MyAnimeList)

## Struktur Proyek

```text
flipplay-project/
├── flipplay-api/
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/      # AuthController, JikanController, MediaController, UserController
│   │   │   ├── Middleware/
│   │   │   ├── Requests/
│   │   │   └── Resources/
│   │   ├── Models/
│   │   └── Providers/
│   ├── config/
│   ├── database/
│   │   ├── factories/
│   │   ├── migrations/
│   │   └── seeders/
│   ├── public/storage/thumbnails/
│   ├── routes/
│   │   └── api.php
│   ├── storage/app/public/thumbnails/
│   └── .env.example
└── flipplay-frontend/

```

## Dokumentasi Endpoint API

Base URL lokal (default Laravel): `http://localhost:8000/api`

| Method | Endpoint | Auth | Role | Deskripsi |
| --- | --- | --- | --- | --- |
| `POST` | `/auth/register` | Tidak | Public | Registrasi akun baru |
| `POST` | `/auth/login` | Tidak | Public | Login dan mendapatkan JWT token |
| `GET` | `/media` | Tidak | Public | Menampilkan daftar media internal |
| `GET` | `/media/{media}` | Tidak | Public | Menampilkan detail media internal |
| `GET` | `/jikan/anime` | Tidak | Public | Mengambil data anime dari Jikan API |
| `GET` | `/jikan/manga` | Tidak | Public | Mengambil data manga dari Jikan API |
| `GET` | `/jikan/movies` | Tidak | Public | Mengambil data film anime dari Jikan API |
| `GET` | `/jikan/search` | Tidak | Public | Pencarian media melalui Jikan API |
| `POST` | `/auth/logout` | Ya (Bearer JWT) | Semua | Logout dan invalidasi token |
| `GET` | `/me` | Ya (Bearer JWT) | Semua | Mendapatkan profil user yang sedang login |
| `GET` | `/auth/me` | Ya (Bearer JWT) | Semua | Alias endpoint `/me` |
| `GET` | `/users` | Ya (Bearer JWT) | Semua | Menampilkan daftar user |
| `GET` | `/users/{user}` | Ya (Bearer JWT) | Semua | Menampilkan detail user |
| `GET` | `/users/{user}/collection` | Ya (Bearer JWT) | Semua | Menampilkan koleksi media milik user |
| `POST` | `/users/{user}/collection` | Ya (Bearer JWT) | Semua | Menambahkan media internal ke koleksi user |
| `DELETE` | `/users/{user}/collection/{media}` | Ya (Bearer JWT) | Semua | Menghapus media dari koleksi user |
| `GET` | `/creator/studio` | Ya (Bearer JWT) | `creator` | Mengambil data media pada Creator Studio |
| `POST` | `/creator/media` | Ya (Bearer JWT) | `creator` | Menambahkan media baru (mendukung upload thumbnail) |
| `PUT` / `PATCH` | `/creator/media/{media}` | Ya (Bearer JWT) | `creator` | Memperbarui data media / thumbnail |
| `DELETE` | `/creator/media/{media}` | Ya (Bearer JWT) | `creator` | Menghapus media |

## Instalasi & Menjalankan Lokal

### 1. Clone Repositori
```bash
git clone [https://github.com/MuftiKintaro/FlipPlay.git](https://github.com/MuftiKintaro/FlipPlay.git)
cd FlipPlay

```

### 2. Setup Backend (`flipplay-api`)

```bash
cd flipplay-api
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret

```

### 3. Konfigurasi Database & Environment

Sesuaikan file `.env` jika diperlukan (default menggunakan SQLite):

```env
APP_NAME=Laravel
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=sqlite
# Jika menggunakan MySQL, aktifkan dan sesuaikan baris berikut:
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=laravel
# DB_USERNAME=root
# DB_PASSWORD=

```

### 4. Migrasi Database & Storage Link

```bash
php artisan migrate
php artisan storage:link

```

### 5. Jalankan Server Backend

```bash
php artisan serve

```

API akan berjalan di `http://localhost:8000`.

### 6. Menjalankan Frontend (`flipplay-frontend`)

Buka folder `flipplay-frontend`, pastikan base URL API mengarah ke `http://localhost:8000/api`, lalu jalankan menggunakan *Live Server* (VS Code) atau server lokal pilihanmu.

## Identitas

* **Nama**: *Muhammad Mufti Kintaro*
* **NIM**: *202410370110062*

```

### Catatan Kecil Sebelum Push ke GitHub
* Pastikan kamu mengganti placeholder `<URL_REPOSITORY_GITHUB_KAMU>`, **Nama**, dan **NIM** di bagian bawah.
* Pastikan file `.env` tidak ikut ter-commit ke repositori (sudah masuk `.gitignore`).
* Jika nanti kamu sudah selesai mengintegrasikan fitur simpan media dari Jikan API ke koleksi, tinggal pindahkan poin tersebut dari bagian **Dalam Pengembangan** ke **Sudah Diimplementasikan**.[cite: 201, 202, 203]

```
