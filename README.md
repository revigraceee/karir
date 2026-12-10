# Portal Karir UAM (Universitas Anwar Medika)

Platform web resmi pusat informasi lowongan kerja untuk **Mahasiswa UAM**, **Alumni UAM**, dan **Masyarakat Umum** berbasis **PHP Native 8.x + MySQL/MariaDB (PDO) + Bootstrap 5**.

## Fitur Utama
- **Role-Based Access Control (RBAC):**
  - **Super Admin** (`/admin/login.php`): Manajemen Loker, Manajemen User (kelola Admin & verifikasi pengguna), dan Manajemen Website (identitas situs, hero/banner, pengumuman, master kategori).
  - **Admin** (`/admin/login.php`): Manajemen Loker (CRUD & tenggat waktu).
  - **Pengguna** (`/login.php`): Eksplorasi & filter loker, detail & panduan melamar, bookmark loker, dan profil pribadi.
- **Registrasi & Verifikasi Berbasis Kategori:** Mahasiswa/Alumni melampirkan NIM & Program Studi untuk validasi Super Admin; Umum dapat diverifikasi via token/link verifikasi.
- **Auto-Shift Tenggat Waktu Real-Time:** Lowongan yang melewati `deadline` otomatis turun ke bagian paling bawah daftar dengan badge *"Ditutup / Berakhir"* tanpa cron job.

## Instalasi Lokal (XAMPP)
1. Letakkan proyek di `htdocs/karir` (atau root virtual host Anda).
2. Import file `database.sql` ke MySQL / MariaDB (`portal_karir_uam`).
3. Sesuaikan kredensial database di `config/database.php` jika diperlukan (default: `root` tanpa password).
4. Buka `http://localhost/karir/` di browser.

## Akun Demo Awal
| Role | Email | Password |
| :--- | :--- | :--- |
| Super Admin | `superadmin@uam.ac.id` | `SuperAdmin123!` |
| Admin Loker | `admin@uam.ac.id` | `Admin123!` |
| Mahasiswa (Terverifikasi) | `mahasiswa@uam.ac.id` | `User123!` |
| Alumni (Terverifikasi) | `alumni@uam.ac.id` | `User123!` |
| Umum (Belum Terverifikasi) | `umum@gmail.com` | `User123!` |
