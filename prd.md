# Product Requirements Document (PRD)
## Website Portal Karir UAM (Universitas Anwar Medika)

---

### 1. Ringkasan Produk
**Portal Karir UAM** adalah platform web resmi yang dirancang untuk mempublikasikan dan mengelola informasi lowongan kerja bagi **Mahasiswa UAM**, **Alumni UAM**, dan **Masyarakat Umum**. Sistem ini menerapkan pembagian hak akses berbasis peran (*Role-Based Access Control*) dengan jalur login terpisah untuk pengelola dan pengguna, sistem verifikasi akun berbasis kategori, serta mekanisme pengurutan lowongan otomatis berdasarkan tenggat waktu (*deadline*).

---

### 2. Tujuan & Sasaran
1. **Sentralisasi Informasi Karir:** Menyediakan satu pintu informasi lowongan kerja yang terkurasi untuk sivitas akademika UAM dan masyarakat umum.
2. **Keamanan & Validasi Pengguna:** Memastikan setiap pengguna teridentifikasi sesuai kategorinya (Mahasiswa, Alumni, Umum) melalui proses verifikasi.
3. **Otomatisasi Pengelolaan Loker:** Menghilangkan kebutuhan pembaruan manual untuk loker kedaluwarsa melalui sistem pergeseran otomatis (*auto-shift*) ke bagian bawah daftar.

---

### 3. Peran Pengguna & Matriks Hak Akses (RBAC)

| Role | Jalur Login | Ruang Lingkup Fitur |
| :--- | :--- | :--- |
| **Super Admin** | Login Khusus (`/admin/login.php`) | 1. Manajemen Loker<br>2. Manajemen User (Kelola Admin & Verifikasi Pengguna)<br>3. Manajemen Website |
| **Admin** | Login Khusus (`/admin/login.php`) | 1. Manajemen Loker (Tambah, Edit, Hapus, Atur Tenggat) |
| **Pengguna (Mahasiswa / Alumni / Umum)** | Login Pengguna (`/login.php`) | 1. Manajemen Informasi (Lihat/Filter Loker, Detail & Panduan Melamar, Bookmark Loker, Kelola Profil) |

---

### 4. Kebutuhan Fungsional

#### 4.1. Sistem Autentikasi & Verifikasi
* **Login Khusus Pengelola:**
  * Halaman terpisah untuk Super Admin dan Admin.
  * Sistem secara otomatis mengarahkan pengguna ke dashboard sesuai role setelah autentikasi berhasil.
* **Registrasi & Login Pengguna:**
  * Pengguna wajib memilih salah satu kategori saat mendaftar:
    1. **Mahasiswa UAM:** Input Nama, Email, Password, NIM, dan Program Studi.
    2. **Alumni UAM:** Input Nama, Email, Password, NIM/Tahun Lulus, dan Program Studi.
    3. **Umum:** Input Nama, Email, dan Password.
  * **Mekanisme Verifikasi:**
    * Akun baru berstatus *belum terverifikasi* (`is_verified = 0`) hingga menyelesaikan verifikasi (melalui kode/link verifikasi email atau persetujuan Super Admin untuk validasi status Mahasiswa/Alumni).
    * Akun yang belum terverifikasi tidak dapat mengakses fitur penuh (seperti menyimpan loker atau melihat tautan lamaran khusus alumni/mahasiswa).

#### 4.2. Manajemen Loker (Super Admin & Admin)
* **CRUD Lowongan Kerja:** Menambah, mengubah, melihat, dan menghapus data loker.
* **Atribut Loker:** Judul posisi, nama perusahaan, logo perusahaan, lokasi, kategori pekerjaan, target pelamar (Semua / Umum / Alumni / Mahasiswa), deskripsi, kualifikasi, tautan/kontak melamar, dan **Tanggal Tenggat Waktu (`deadline`)**.
* **Logika Auto-Shift Tenggat Waktu (Fitur Kunci):**
  * Loker dengan `deadline >= tanggal hari ini` berstatus **Aktif** dan selalu tampil di urutan atas.
  * Loker dengan `deadline < tanggal hari ini` berstatus **Berakhir** dan secara **otomatis bergeser ke bagian paling bawah**, digantikan oleh loker aktif terbaru tanpa intervensi manual.
  * Indikator visual berbeda: Badge hijau *"Aktif"* (beserta sisa hari) untuk loker berjalan, dan badge abu-abu/merah *"Berakhir"* dengan tampilan redup untuk loker lewat tenggat.

#### 4.3. Manajemen User (Khusus Super Admin)
* **Kelola Admin:** Menambah akun Admin baru, mengedit data, atau menonaktifkan akun Admin.
* **Kelola Pengguna:** Melihat daftar Mahasiswa, Alumni, dan Umum; memfilter berdasarkan status verifikasi; menyetujui (*approve*) atau menolak verifikasi akun; serta menonaktifkan akun bermasalah.

#### 4.4. Manajemen Website (Khusus Super Admin)
* **Pengaturan Identitas Situs:** Mengubah nama portal, logo, deskripsi singkat, dan informasi kontak resmi UAM.
* **Konten Halaman Utama:** Mengatur banner/hero section dan teks pengumuman penting.
* **Master Data:** Mengelola daftar kategori pekerjaan (mis. Kesehatan, IT, Administrasi, Farmasi, dll.).

#### 4.5. Manajemen Informasi (Pengguna)
* **Eksplorasi Loker:** Melihat daftar loker dengan fitur pencarian (kata kunci posisi/perusahaan) dan filter (kategori, target pelamar, status aktif).
* **Detail Loker:** Membaca informasi lengkap dan mengakses tombol/panduan melamar.
* **Bookmark / Simpan Loker:** Menyimpan loker favorit ke daftar pribadi agar mudah diakses kembali.
* **Profil Pribadi:** Memperbarui data diri dan kata sandi.

---

### 5. Kebutuhan Non-Fungsional
* **Teknologi:** PHP Native (versi 8.0+) dan Database MySQL / MariaDB.
* **Keamanan:** Perlindungan terhadap SQL Injection (PDO Prepared Statements), XSS (`htmlspecialchars`), CSRF Token pada setiap form, dan enkripsi password (`password_hash`).
* **Antarmuka:** Responsif (mendukung tampilan Desktop, Tablet, dan Mobile) menggunakan Bootstrap 5.
* **Performa:** Query daftar loker terindeks dengan baik agar pemuatan halaman tetap cepat meski data loker bertambah banyak.

---

### 6. Kriteria Keberhasilan (Acceptance Criteria)
1. Super Admin dan Admin hanya bisa login melalui halaman login khusus, dan Admin tidak dapat mengakses URL Manajemen User maupun Manajemen Website.
2. Pengguna dapat mendaftar sesuai kategori (Umum, Alumni, Mahasiswa) dan tertahan oleh sistem verifikasi sebelum aktif sepenuhnya.
3. Ketika tanggal sistem melewati `deadline` suatu loker, loker tersebut langsung berpindah ke bagian bawah daftar secara otomatis saat halaman dimuat ulang.