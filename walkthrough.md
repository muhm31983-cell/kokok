# Walkthrough - SIAKAD SMKN 1 LEMAHABANG (Migrasi Versi 2.0)

Dokumen ini berisi panduan instalasi, struktur project, dan cara penggunaan aplikasi SIAKAD hasil migrasi ke PHP Native + Tailwind CSS.

## 1. Instalasi & Setup

### A. Database
1. Buka **XAMPP Control Panel** dan start **Apache** & **MySQL**.
2. Buka browser ke `http://localhost/phpmyadmin`.
3. Buat database baru dengan nama `siakad_smkn1`.
4. Klik tab **Import**, pilih file `database.sql` yang ada di root project.
5. Klik **Go** untuk mengeksekusi.

### B. Konfigurasi
File `config/database.php` sudah dikonfigurasi sebagai berikut:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'siakad_smkn1');
define('DB_USER', 'root');
define('DB_PASS', '');
```
Jika ada perubahan password database, silakan edit file tersebut.

## 2. Akun Demo
Berikut adalah akun yang dapat digunakan untuk testing:

| Role | Username | Password |
|------|----------|----------|
| **Administrator** | `admin` | `123456` |
| **Guru** | `guru1` | `123456` |
| **Siswa** | `siswa1` | `123456` |
| **Petugas** | `petugas` | `123456` |

> Password `123456` valid untuk semua akun demo.

## 3. Fitur Utama

### 🎨 UI/UX Modern
- **Glassmorphism Design**: Menggunakan backdrop-blur, transparansi, dan gradient background modern.
- **Responsive**: Sidebar otomatis menjadi hamburger menu di layar mobile.
- **Interactive**: Animasi fade-in, hover effects, dan loading states.

### 🔐 Keamanan
- **Password Hashing**: Menggunakan `password_hash()` (Bcrypt).
- **Prepared Statements**: Semua query SQL menggunakan PDO Prepared Statements (Anti SQL Injection).
- **CSRF Protection**: Form diproteksi dengan CSRF Token.
- **XSS Protection**: Input/Output disanitasi.

### 👥 Fitur per Role
#### 1. Siswa
- **Dashboard**: Ringkasan kehadiran dan nilai.
- **Kartu Pelajar**: Generate QR Code otomatis, bisa di-download/print.
- **Jadwal**: Melihat jadwal pelajaran (highlight hari ini).
- **Nilai**: Transkrip nilai dengan grading (A-E).
- **Edit Profil**: Update foto profil dan kontak.

#### 2. Guru
- **Dashboard**: Statistik siswa dan mapel yang diajar.
- **Jadwal Mengajar**: Melihat jadwal sendiri.
- **Input Nilai**: Form input nilai pengetahuan & keterampilan (auto-update jika data sudah ada).

#### 3. Petugas (Satpam/Piket)
- **Scan QR**: Menggunakan kamera device untuk scan kartu pelajar siswa.
- **Riwayat Absensi**: Melihat log kehadiran harian (Hadir/Terlambat).
- **Auto Status**: Otomatis menandai "Terlambat" jika scan > 07:15.

#### 4. Administrator
- **Dashboard**: Statistik keseluruhan sistem.
- **Manajemen User**: CRUD (Create, Read, Update, Delete) data user.

## 4. Struktur Folder
```
SIAKAD SMKN 1 LEMAHABANG/
├── assets/             # CSS, JS, Images, Uploads
├── config/             # Koneksi DB & Helper Functions
├── layout/             # Komponen UI (Header, Sidebar, Footer)
├── pages/              # Halaman per Role
│   ├── admin/          # Dashboard & User Management
│   ├── auth/           # Login & Logout
│   ├── guru/           # Input Nilai & Jadwal
│   ├── petugas/        # Scan QR & Riwayat
│   └── siswa/          # Fitur Siswa
├── database.sql        # Schema Database
└── index.php           # Router Utama
```

## 5. Troubleshooting Common Issues

### Camera Scanner Error
**Masalah**: Kamera tidak muncul di halaman Petugas > Scan.
**Solusi**:
1. Pastikan browser mengizinkan akses kamera (Accept permission).
2. Gunakan `localhost` atau `https`. Kamera mungkin diblokir jika akses via IP (http).

### Upload Foto Gagal
**Masalah**: Foto profil tidak tersimpan.
**Solusi**:
Pastikan folder `assets/uploads/` memiliki permission write.
Windows biasanya sudah allow, tapi di Linux/Mac perlu: `chmod 777 assets/uploads`.

### Redirect Loop / Login Gagal
**Masalah**: Tidak bisa login atau kembali ke login terus.
**Solusi**:
Clear browser cookies/cache atau coba Incognito Mode. Pastikan tabel `users` sudah terisi data demo.
