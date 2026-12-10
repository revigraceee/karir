# System & Technical Design Document
## Website Portal Karir UAM (PHP Native + MySQL)

---

### 1. Arsitektur Sistem & Tech Stack
* **Bahasa Pemrograman:** PHP Native (PHP 8.x, pendekatan prosedural terstruktur / modular).
* **Database:** MySQL / MariaDB dengan driver **PDO (PHP Data Objects)**.
* **Frontend:** HTML5, CSS3, JavaScript (Vanilla JS), Bootstrap 5.
* **Web Server (Lokal/Produksi):** Apache (XAMPP / Laragon / cPanel).

---

### 2. Struktur Direktori Proyek
Struktur folder dirancang terpisah antara area publik, area pengguna, area admin, dan konfigurasi inti agar mudah dikelola dan aman.

```text
portal-karir-uam/
├── config/
│   ├── database.php          # Koneksi PDO ke MySQL
│   ├── auth.php              # Middleware pengecekan session & role (RBAC)
│   └── helpers.php           # Fungsi bantu (CSRF, format tanggal, flash message)
├── assets/
│   ├── css/style.css         # Custom styling (termasuk gaya kartu loker berakhir)
│   ├── js/main.js            # Interaksi frontend (filter, konfirmasi hapus)
│   └── uploads/              # Folder upload logo perusahaan & banner website
├── includes/
│   ├── header.php            # Navbar & head HTML (Publik/User)
│   ├── footer.php            # Footer halaman
│   └── admin_sidebar.php     # Navigasi sidebar khusus Super Admin & Admin
├── admin/                    # Area Khusus Super Admin & Admin
│   ├── login.php             # Halaman Login Khusus Pengelola
│   ├── logout.php
│   ├── dashboard.php         # Ringkasan statistik loker & user
│   ├── jobs/                 # Fitur Manajemen Loker (Admin & Super Admin)
│   │   ├── index.php
│   │   ├── create.php
│   │   ├── edit.php
│   │   └── delete.php
│   ├── users/                # Fitur Manajemen User (Khusus Super Admin)
│   │   ├── index.php         # Kelola & verifikasi user
│   │   └── admins.php        # Kelola akun Admin
│   └── settings/             # Fitur Manajemen Website (Khusus Super Admin)
│       ├── index.php         # Pengaturan situs, banner, kontak
│       └── categories.php    # Kelola kategori pekerjaan
├── user/                     # Area Pengguna Terverifikasi
│   ├── profile.php           # Manajemen profil pribadi
│   └── bookmarks.php         # Daftar loker yang disimpan
├── index.php                 # Halaman Utama & Daftar Loker (Auto-Shift)
├── job_detail.php            # Detail Loker
├── login.php                 # Login Pengguna (Umum, Alumni, Mahasiswa)
├── register.php              # Registrasi Pengguna dengan Pilihan Kategori
├── verify.php                # Halaman Verifikasi Akun (Token/OTP)
└── logout.php
```

---

### 3. Desain Database (MySQL)

Berikut adalah skema SQL lengkap yang siap diimpor ke MySQL:

```sql
CREATE DATABASE IF NOT EXISTS portal_karir_uam;
USE portal_karir_uam;

-- 1. Tabel Users (Menampung Super Admin, Admin, Mahasiswa, Alumni, dan Umum)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('superadmin', 'admin', 'user') NOT NULL DEFAULT 'user',
    user_category ENUM('umum', 'alumni', 'mahasiswa') NULL, -- Diisi jika role = 'user'
    nim VARCHAR(30) NULL,                                   -- Khusus Mahasiswa / Alumni
    prodi VARCHAR(100) NULL,                                -- Khusus Mahasiswa / Alumni
    graduation_year YEAR NULL,                              -- Khusus Alumni
    is_verified TINYINT(1) NOT NULL DEFAULT 0,              -- 0 = Belum, 1 = Terverifikasi
    verification_token VARCHAR(100) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 2. Tabel Kategori Pekerjaan
CREATE TABLE job_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Tabel Loker (Jobs)
CREATE TABLE jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NULL,
    created_by INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    company_name VARCHAR(150) NOT NULL,
    company_logo VARCHAR(255) NULL,
    location VARCHAR(100) NOT NULL,
    target_audience ENUM('semua', 'umum', 'alumni', 'mahasiswa') NOT NULL DEFAULT 'semua',
    description TEXT NOT NULL,
    requirements TEXT NOT NULL,
    apply_url VARCHAR(255) NULL,
    deadline DATE NOT NULL,                                 -- Kunci untuk fitur Auto-Shift
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES job_categories(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_deadline (deadline)                           -- Optimasi pengurutan otomatis
);

-- 4. Tabel Bookmark Loker (Fitur Manajemen Informasi User)
CREATE TABLE bookmarks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    job_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_bookmark (user_id, job_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE
);

-- 5. Tabel Pengaturan Website (Khusus Super Admin)
CREATE TABLE site_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(50) NOT NULL UNIQUE,
    setting_value TEXT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

---

### 4. Logika Inti Sistem

#### 4.1. Logika Auto-Shift Loker Berdasarkan Tenggat Waktu
Pergeseran loker dilakukan secara *real-time* di level query SQL setiap kali halaman dimuat, tanpa memerlukan *cron job*.

```sql
SELECT 
    j.*, 
    c.name AS category_name,
    CASE 
        WHEN j.deadline >= CURDATE() THEN 'aktif'
        ELSE 'berakhir'
    END AS status_loker,
    DATEDIFF(j.deadline, CURDATE()) AS sisa_hari
FROM jobs j
LEFT JOIN job_categories c ON j.category_id = c.id
ORDER BY 
    (j.deadline < CURDATE()) ASC,  -- 0 (Aktif) selalu di atas, 1 (Berakhir) turun ke bawah
    j.created_at DESC;             -- Di dalam masing-masing grup, urutkan dari terbaru
```

* **Tampilan di UI:**
  * Jika `status_loker == 'aktif'`: Tampilkan kartu normal dengan badge hijau (`Aktif • Sisa X hari`).
  * Jika `status_loker == 'berakhir'`: Tambahkan class CSS `.job-expired` (`opacity: 0.65; filter: grayscale(40%);`) dan badge abu-abu/merah (`Ditutup / Berakhir`).

#### 4.2. Middleware Proteksi Role (`config/auth.php`)
Setiap halaman di folder `admin/` dan `user/` wajib memanggil fungsi proteksi di baris paling atas:
* `requireLogin()`: Memastikan `$_SESSION['user_id']` ada.
* `requireAdmin()`: Memastikan role adalah `admin` atau `superadmin`. Jika tidak, arahkan ke `/admin/login.php`.
* `requireSuperAdmin()`: Memastikan role adalah `superadmin`. Digunakan khusus di folder `admin/users/` dan `admin/settings/`. Jika `admin` biasa mencoba mengakses, tampilkan pesan `403 Forbidden`.

#### 4.3. Alur Verifikasi Pengguna
1. Saat registrasi di `register.php`, sistem menyimpan data user dengan `is_verified = 0` dan men-generate `verification_token` acak (menggunakan `bin2hex(random_bytes(32))`).
2. **Kategori Umum:** Dapat langsung diverifikasi melalui link/kode verifikasi email (`verify.php?token=...`).
3. **Kategori Mahasiswa & Alumni:** Selain verifikasi email, Super Admin dapat melihat data NIM/Prodi di menu **Manajemen User** untuk melakukan validasi/approval manual (`is_verified = 1`).

---

### 5. Standar Keamanan PHP Native
1. **Database:** Selalu gunakan PDO Prepared Statements (`$stmt->prepare()` dan `$stmt->execute()`) untuk mencegah SQL Injection.
2. **Password:** Gunakan `password_hash($password, PASSWORD_DEFAULT)` saat registrasi dan `password_verify()` saat login.
3. **Output Escaping:** Bungkus semua output teks dari database dengan `htmlspecialchars($text, ENT_QUOTES, 'UTF-8')` untuk mencegah XSS.
4. **CSRF Protection:** Sertakan input hidden `csrf_token` yang divalidasi di setiap form `POST`.
5. **Upload File:** Validasi ekstensi (`.jpg`, `.jpeg`, `.png`, `.webp`), tipe MIME, dan batas ukuran file (maks. 2MB) saat mengunggah logo perusahaan atau banner website.