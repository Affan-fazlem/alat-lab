# Web Peminjaman Alat Laboratorium Kimia

Proyek sederhana full-stack berdasarkan tiga tabel:

- `ruangan`
- `barang`
- `peminjaman`

## Struktur

```text
frontend/
  index.html
  style.css
  config.js
  app.js

backend/
  api/
    health.php
    dashboard.php
    ruangan.php
    barang.php
    peminjaman.php
  config/
    cors.php
    database.php
  lib/
    http.php

database/
  database.sql
```

## Teknologi

- Frontend: HTML, CSS, JavaScript
- Backend: PHP 8+
- Database: MySQL atau MariaDB
- Komunikasi: REST API JSON

## Menjalankan secara lokal

### 1. Siapkan database

Gunakan XAMPP, Laragon, atau MySQL lokal.

Import:

```text
database/database.sql
```

Database default:

```text
db_peminjaman_lab
```

### 2. Atur koneksi database

Secara default backend menggunakan:

```text
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=db_peminjaman_lab
DB_USER=root
DB_PASS=
```

Nilai tersebut dapat diganti melalui environment variable pada server.

### 3. Jalankan server PHP

Dari folder utama proyek:

```bash
php -S localhost:8000
```

Buka:

```text
http://localhost:8000/frontend/
```

Tes API:

```text
http://localhost:8000/backend/api/health.php
```

## Hosting dengan GitHub

GitHub Pages hanya dapat menjalankan frontend statis. PHP dan MySQL tidak dapat berjalan di GitHub Pages.

Arsitektur publik:

```text
GitHub Pages
  └── frontend

Hosting PHP
  └── backend/api

Hosting MySQL
  └── database
```

### Langkah frontend

1. Buat repository GitHub.
2. Upload seluruh proyek.
3. Pastikan branch utama bernama `main`.
4. Buka Settings → Pages.
5. Pilih GitHub Actions sebagai sumber deployment.
6. Workflow `.github/workflows/pages.yml` akan menerbitkan folder `frontend`.

### Langkah backend

Deploy folder `backend` ke hosting yang mendukung PHP 8 dan PDO MySQL.

Import `database/database.sql` ke database MySQL hosting.

Atur environment variable berikut pada hosting:

```text
DB_HOST
DB_PORT
DB_NAME
DB_USER
DB_PASS
ALLOWED_ORIGIN
```

Nilai `ALLOWED_ORIGIN` sebaiknya domain GitHub Pages, misalnya:

```text
https://nama-pengguna.github.io
```

### Hubungkan frontend dengan backend

Edit:

```text
frontend/config.js
```

Ganti:

```javascript
"https://GANTI-DENGAN-URL-BACKEND-ANDA/api"
```

menjadi URL API backend yang aktif.

Contoh bentuk URL:

```text
https://backend-domain-anda.com/api
```

## Catatan keamanan

Aplikasi ini dibuat sebagai proyek sederhana dan belum memiliki login. Jika API dipublikasikan, siapa pun yang mengetahui URL dapat menambah, mengedit, atau menghapus data.

Sebelum digunakan secara nyata, tambahkan:

- login admin/laboran;
- pembatasan CORS;
- autentikasi API;
- HTTPS;
- backup database;
- validasi hak akses.
