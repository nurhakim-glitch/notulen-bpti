# Notulen BPTI

Sistem manajemen notulen rapat untuk **Biro Pengembangan Teknologi Informasi (BPTI) — Universitas Darunnajah**.

Aplikasi web ringan untuk mencatat, mencari, mencetak, dan mengelola notulen rapat internal BPTI.

## Fitur

- Autentikasi pengguna dengan proteksi CSRF dan session.
- Dashboard ringkasan (total notulen, draft, final, bulan berjalan).
- CRUD notulen lengkap: judul, tanggal, waktu, tempat, pemimpin, notulis, agenda, pembahasan, keputusan, tindak lanjut.
- Daftar peserta dinamis dengan status kehadiran (hadir / izin / tidak hadir).
- Pencarian dan filter berdasarkan status.
- Tampilan dokumen siap cetak (print-friendly) dengan kop & tanda tangan.
- Status notulen: **Draft** dan **Final**.
- Database SQLite — tidak perlu setup MySQL.

## Tech Stack

- PHP 8+ (PDO + SQLite)
- HTML5 / CSS3 / Vanilla JavaScript
- Tanpa dependensi eksternal — siap deploy di shared hosting.

## Struktur Direktori

```
notulen-bpti/
├── data/                 # Database SQLite (auto-generated, di-gitignore)
├── includes/             # Konfigurasi, auth, layout, akses DB
│   ├── auth.php
│   ├── config.php
│   ├── db.php
│   └── layout.php
├── public/               # Document root web server
│   ├── assets/           # CSS & JS
│   ├── index.php         # Dashboard
│   ├── login.php
│   ├── logout.php
│   ├── notulen_list.php
│   ├── notulen_form.php
│   ├── notulen_view.php
│   └── notulen_delete.php
├── .gitignore
└── README.md
```

## Instalasi

### 1. Persyaratan

- PHP 8.0+ dengan ekstensi `pdo_sqlite`
- Web server (Apache/Nginx) atau PHP built-in server untuk pengembangan

### 2. Jalankan secara lokal (development)

```bash
git clone <repo-url> notulen-bpti
cd notulen-bpti
php -S localhost:8000 -t public
```

Buka <http://localhost:8000> di browser.

### 3. Deploy di shared hosting

1. Upload seluruh folder ke server.
2. Arahkan **document root** ke folder `public/`.
3. Pastikan folder `data/` dapat ditulis oleh web server (`chmod 775 data`).
4. Database SQLite akan dibuat otomatis pada akses pertama.

## Akun Bawaan

Saat pertama kali dijalankan, akun administrator dibuat otomatis:

| Username | Password   |
| -------- | ---------- |
| `admin`  | `admin123` |

> **PENTING:** Segera ubah kata sandi default setelah login pertama (manajemen user dapat ditambahkan pada iterasi berikutnya).

## Keamanan

- Password di-hash dengan `password_hash()` (bcrypt default PHP).
- CSRF token diverifikasi pada semua form POST.
- Output di-escape (`htmlspecialchars`) untuk mencegah XSS.
- Folder `data/` diproteksi `.htaccess` (Apache).
- Header keamanan dasar (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`).

## Roadmap

- [ ] Manajemen user (multi-user dengan role).
- [ ] Ekspor PDF/DOCX.
- [ ] Lampiran berkas.
- [ ] Notifikasi email.
- [ ] Audit log.

## Lisensi

Dikembangkan untuk keperluan internal BPTI Universitas Darunnajah.
