# FlipPlay — Full-Stack Media Catalog & Creator Studio

Aplikasi web full-stack untuk mengelola katalog konten (Anime, Manga, Film, Series, dll.) dengan arsitektur terpisah antara **Backend REST API (Laravel 12)** dan **Frontend (HTML, CSS, Vanilla JavaScript)**.

## Live Demo (Production)
- **Frontend (Vercel):** https://flipplay-frontend-wheat.vercel.app
- **Backend API (Railway):** https://flipplay-api-production.up.railway.app/api

## Fitur Utama
- **Autentikasi JWT (`tymon/jwt-auth`):** Register, login, logout (blacklist token), dan pengecekan profil user (`/api/me`).
- **Role-Based Access Control (RBAC):** Membedakan hak akses antara `user` (melihat katalog, profil, dan mengelola koleksi pribadi) dan `creator` (akses penuh ke Creator Studio).
- **Creator Studio (CRUD & File Upload):** Menambah, mengedit, dan menghapus konten media lengkap dengan upload gambar *thumbnail* (`FormData`) yang disajikan melalui URL publik.
- **Katalog Publik & Pencarian:** Menampilkan daftar media dengan pagination dan filter judul (`?title=`).
- **My Collection (Many-to-Many):** User dapat menyimpan dan menghapus media favorit ke dalam koleksi pribadi.
- **CORS Terkonfigurasi:** Mengizinkan komunikasi lintas domain antara frontend di Vercel dan backend API di Railway.

## Teknologi yang Digunakan
- **Backend (`flipplay-api`):** Laravel 12, PHP, MySQL, `tymon/jwt-auth` (JWT Authentication), Role-Based Access Control (`RoleMiddleware`), CORS, File Upload (`public` disk).
- **Frontend (`flipplay-frontend`):** HTML5, CSS3, Vanilla JavaScript (`fetch` API, `FormData`, `localStorage`).
- **Deployment:** Railway (Backend Laravel + MySQL), Vercel (Frontend statis).
- **Tools:** Laragon, VS Code (Live Server), Postman.

## Struktur Proyek
```text
flipplay-project/
├── flipplay-api/         # Backend Laravel REST API (Deployed on Railway)
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/  # AuthController, MediaController, UserController, CreatorController
│   │   │   ├── Middleware/   # RoleMiddleware (RBAC)
│   │   │   ├── Requests/     # Form Request Validation (422)
│   │   │   └── Resources/    # MediaResource, UserResource
│   │   └── Models/           # User (JWTSubject), Media
│   ├── config/               # auth.php, cors.php, jwt.php
│   ├── routes/api.php        # Definisi Public & Private Routes
│   ├── .env.example          # Contoh konfigurasi environment
│   └── README.md             # Dokumentasi proyek
└── flipplay-frontend/    # Frontend statis HTML/CSS/JS (Deployed on Vercel)
    ├── config.js         # Konfigurasi API_BASE_URL terpusat & helper JWT
    ├── style.css         # Styling antarmuka
    ├── index.html        # Halaman katalog publik, navbar adaptif role & tambah koleksi
    ├── login.html        # Halaman login (JWT)
    ├── register.html     # Halaman registrasi
