-- Database Schema & Seed Data
-- Website Portal Karir UAM (Universitas Anwar Medika)

CREATE DATABASE IF NOT EXISTS portal_karir_uam
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE portal_karir_uam;

-- 1. Tabel Users (Menampung Super Admin, Admin, Mahasiswa, Alumni, dan Umum)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('superadmin', 'admin', 'user') NOT NULL DEFAULT 'user',
    user_category ENUM('umum', 'alumni', 'mahasiswa') NULL,
    nim VARCHAR(30) NULL,
    prodi VARCHAR(100) NULL,
    graduation_year YEAR NULL,
    is_verified TINYINT(1) NOT NULL DEFAULT 0,
    verification_token VARCHAR(100) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role (role),
    INDEX idx_users_verified (is_verified)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Kategori Pekerjaan
CREATE TABLE IF NOT EXISTS job_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Loker (Jobs)
CREATE TABLE IF NOT EXISTS jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NULL,
    created_by INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    company_name VARCHAR(150) NOT NULL,
    company_logo VARCHAR(255) NULL,
    thumbnail VARCHAR(500) NULL,
    location VARCHAR(100) NOT NULL,
    job_type VARCHAR(50) NOT NULL DEFAULT 'Full-Time',
    salary_range VARCHAR(120) NULL,
    target_audience ENUM('semua', 'umum', 'alumni', 'mahasiswa') NOT NULL DEFAULT 'semua',
    description TEXT NOT NULL,
    requirements TEXT NOT NULL,
    skills TEXT NULL,
    benefits TEXT NULL,
    company_info TEXT NULL,
    apply_url VARCHAR(255) NULL,
    deadline DATE NOT NULL,
    approval_status ENUM('approved', 'pending', 'rejected') NOT NULL DEFAULT 'approved',
    rejection_note VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES job_categories(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_deadline (deadline),
    INDEX idx_approval_status (approval_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Bookmark Loker (Fitur Manajemen Informasi User)
CREATE TABLE IF NOT EXISTS bookmarks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    job_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_bookmark (user_id, job_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Pengaturan Website (Khusus Super Admin)
CREATE TABLE IF NOT EXISTS site_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(50) NOT NULL UNIQUE,
    setting_value TEXT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel Review / Komentar Pengguna
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    rating TINYINT(1) NOT NULL DEFAULT 5,
    job_position VARCHAR(150) NULL,
    company_name VARCHAR(150) NULL,
    comment TEXT NOT NULL,
    is_archived TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_reviews_archived (is_archived)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA AWAL
-- Password default:
--   Super Admin (superadmin@uam.ac.id) : SuperAdmin123!
--   Admin       (admin@uam.ac.id)      : Admin123!
--   Pengguna    (mahasiswa/alumni/umum): User123!
-- ============================================================

INSERT INTO users (name, email, password, role, user_category, nim, prodi, graduation_year, is_verified, verification_token, is_active) VALUES
('Super Admin UAM', 'superadmin@uam.ac.id', '$2y$10$25fl3ifSpefUlhyYMA8SLeHkBUszXquM4Vy0imXFUo8BNEHAVOLzq', 'superadmin', NULL, NULL, NULL, NULL, 1, NULL, 1),
('Admin Karir UAM', 'admin@uam.ac.id', '$2y$10$IO5EX1j6zwIa.I/bbzXjfe76zJ/1r.v0F8GCfso20IdyjUHmfkJ.O', 'admin', NULL, NULL, NULL, NULL, 1, NULL, 1),
('Rizky Pratama', 'mahasiswa@uam.ac.id', '$2y$10$xKIoi4U4gAyMotfeCrET8OOvPhnFEEO8OcytW/TmteSX6nxcihQQK', 'user', 'mahasiswa', '2023010145', 'S1 Farmasi', NULL, 1, NULL, 1),
('Nadia Kusuma', 'alumni@uam.ac.id', '$2y$10$xKIoi4U4gAyMotfeCrET8OOvPhnFEEO8OcytW/TmteSX6nxcihQQK', 'user', 'alumni', '2019020088', 'S1 Teknologi Informasi', 2023, 1, NULL, 1),
('Budi Santoso', 'umum@gmail.com', '$2y$10$xKIoi4U4gAyMotfeCrET8OOvPhnFEEO8OcytW/TmteSX6nxcihQQK', 'user', 'umum', NULL, NULL, NULL, 0, 'demo-token-umum-123456', 1);

INSERT INTO job_categories (name) VALUES
('Kesehatan & Medis'),
('Farmasi'),
('IT & Sistem Informasi'),
('Administrasi & Manajemen'),
('Riset & Laboratorium'),
('Industri & Manufaktur');

INSERT INTO jobs (category_id, created_by, title, company_name, company_logo, location, job_type, salary_range, target_audience, description, requirements, skills, benefits, company_info, apply_url, deadline, created_at) VALUES
(2, 1, 'Apoteker Penanggung Jawab (APJ)', 'RS Anwar Medika Sidoarjo', NULL, 'Sidoarjo, Jawa Timur', 'Full-Time', 'Rp 5.500.000 - Rp 7.500.000 / bulan', 'alumni',
 'Bertanggung jawab atas pengelolaan instalasi farmasi rumah sakit, pelayanan resep, konseling pasien, serta memastikan standar mutu sediaan farmasi terpenuhi.',
 '- Pendidikan minimal Profesi Apoteker (diutamakan alumni UAM)\n- Memiliki STRA & SIPA aktif atau siap mengurus\n- Komunikatif, teliti, dan mampu bekerja dalam tim medis\n- Bersedia bekerja sistem shift',
 'Pelayanan Farmasi Klinis, Manajemen Stok Obat, Konseling Pasien, Kepatuhan Regulasi BPOM, Komunikasi Medis',
 '- Gaji pokok & tunjangan profesi apoteker\n- BPJS Kesehatan & Ketenagakerjaan\n- Tunjangan shift & insentif pelayanan\n- Fasilitas pelatihan & seminar kefarmasian',
 'RS Anwar Medika Sidoarjo adalah rumah sakit umum terakreditasi yang menyediakan layanan kesehatan terpadu di Jawa Timur dan bermitra erat dengan Universitas Anwar Medika.',
 'https://karir.rsanwarmedika.example.com/apply/apj', DATE_ADD(CURDATE(), INTERVAL 14 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),

(3, 2, 'Junior Full-Stack Web Developer (Magang / Part-Time)', 'PT Medika Digital Nusantara', NULL, 'Surabaya / Hybrid', 'Magang / Part-Time', 'Rp 2.000.000 - Rp 3.000.000 / bulan', 'mahasiswa',
 'Membantu pengembangan sistem informasi klinik dan aplikasi portal layanan kesehatan berbasis PHP Native, Laravel, dan MySQL.',
 '- Mahasiswa aktif S1 Teknologi Informasi / Sistem Informasi (minimal semester 5)\n- Menguasai dasar PHP 8, MySQL, HTML5, CSS3, dan Bootstrap\n- Melampirkan portofolio atau repositori GitHub',
 'PHP 8, MySQL / MariaDB, HTML5 & CSS3, Bootstrap 5, JavaScript, Git',
 '- Uang saku bulanan kompetitif\n- Jam kerja fleksibel (Hybrid) menyesuaikan jadwal kuliah\n- Mentoring langsung dari Senior Developer\n- Sertifikat magang resmi & peluang konversi karyawan tetap',
 'PT Medika Digital Nusantara bergerak di bidang pengembangan teknologi informasi kesehatan, rekam medis elektronik, dan sistem manajemen klinik modern.',
 'mailto:hrd@medikadigital.example.com?subject=Lamaran%20Magang%20Web%20Developer', DATE_ADD(CURDATE(), INTERVAL 7 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)),

(1, 2, 'Tenaga Teknis Kefarmasian (TTK)', 'Apotek Sehat Sentosa', NULL, 'Mojokerto, Jawa Timur', 'Full-Time', 'Rp 3.500.000 - Rp 4.800.000 / bulan', 'semua',
 'Melayani peracikan obat, penyiapan resep dokter, pengelolaan stok obat, serta edukasi penggunaan obat kepada pelanggan.',
 '- Lulusan D3/S1 Farmasi dengan STRTTK aktif\n- Terbuka untuk fresh graduate maupun berpengalaman\n- Jujur, ramah, dan berorientasi pada pelayanan pasien',
 'Peracikan Obat, Dispensing Resep, Pengelolaan Inventori Apotek, Pelayanan Pelanggan, Microsoft Excel',
 '- Gaji pokok + bonus penjualan bulanan\n- BPJS Kesehatan & Ketenagakerjaan\n- Tunjangan hari raya (THR)\n- Lingkungan kerja nyaman & pelatihan berkala',
 'Apotek Sehat Sentosa merupakan jaringan apotek ritel modern di Mojokerto dan Sidoarjo yang mengutamakan layanan kefarmasian ramah dan akurat.',
 'https://apoteksehat.example.com/karir/ttk', CURDATE(), DATE_SUB(NOW(), INTERVAL 3 HOUR)),

(4, 1, 'Staf Administrasi Akademik & Kemahasiswaan', 'Universitas Anwar Medika', NULL, 'Sidoarjo, Jawa Timur', 'Full-Time', 'Rp 4.000.000 - Rp 5.200.000 / bulan', 'umum',
 'Mengelola arsip administrasi perkuliahan, pendataan berkas kemahasiswaan, serta koordinasi layanan terpadu fakultas.',
 '- Minimal D3/S1 semua jurusan (Administrasi / Manajemen diutamakan)\n- Mahir menggunakan Microsoft Office & Google Workspace\n- Komunikatif dan rapi dalam dokumentasi',
 'Administrasi Perkantoran, Microsoft Office, Google Workspace, Pengarsipan Digital, Komunikasi Publik',
 '- Gaji pokok & tunjangan kinerja kampus\n- BPJS Kesehatan & Ketenagakerjaan\n- Cuti tahunan & libur akademik\n- Lingkungan kerja akademis yang suportif',
 'Universitas Anwar Medika (UAM) adalah perguruan tinggi unggulan di Sidoarjo yang berfokus pada bidang kesehatan, sains, teknologi, dan kewirausahaan.',
 'mailto:rekrutmen@uam.ac.id?subject=Staf%20Administrasi%20UAM', DATE_ADD(CURDATE(), INTERVAL 21 DAY), NOW()),

(5, 1, 'Analis Laboratorium Mikrobiologi', 'PT Biofarma Jawa Timur', NULL, 'Pasuruan, Jawa Timur', 'Full-Time', 'Rp 5.000.000 - Rp 6.800.000 / bulan', 'alumni',
 'Melakukan pengujian sampel mikrobiologi bahan baku dan produk jadi sesuai standar CPOB dan ISO 17025.',
 '- Lulusan S1 Farmasi / Biologi / Analis Kesehatan\n- Memahami teknik aseptis dan instrumen laboratorium\n- Pengalaman magang di industri farmasi menjadi nilai tambah',
 'Teknik Aseptis, Pengujian Mikrobiologi, Standar CPOB & ISO 17025, Kalibrasi Alat Lab, Pelaporan Mutu',
 '- Gaji kompetitif & tunjangan laboratorium\n- Asuransi kesehatan & BPJS lengkap\n- Fasilitas makan siang & seragam lab\n- Jenjang karir jelas di industri farmasi',
 'PT Biofarma Jawa Timur adalah perusahaan manufaktur farmasi dan bioteknologi yang memproduksi sediaan steril serta produk kesehatan berstandar CPOB.',
 'https://biofarmajatim.example.com/jobs/lab-mikro', DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 20 DAY)),

(6, 2, 'Quality Control (QC) Staff', 'PT Sumber Herbal Mandiri', NULL, 'Gresik, Jawa Timur', 'Full-Time', 'Rp 4.200.000 - Rp 5.500.000 / bulan', 'semua',
 'Melakukan inspeksi kualitas bahan baku herbal, pengawasan proses produksi, dan pencatatan laporan mutu harian.',
 '- Pendidikan minimal D3/S1 Farmasi, Kimia, atau Teknologi Pangan\n- Teliti dan bersedia ditempatkan di area pabrik Gresik\n- Mampu mengoperasikan alat ukur laboratorium dasar',
 'Quality Control (QC), Uji Mutu Bahan Baku, Dokumentasi GMP/CPOTB, Analisis Kimia Dasar, Ketelitian Tinggi',
 '- Gaji pokok + tunjangan transportasi & makan\n- BPJS Kesehatan & Ketenagakerjaan\n- Bonus akhir tahun & pelatihan sertifikasi mutu',
 'PT Sumber Herbal Mandiri memproduksi obat tradisional terstandar dan suplemen herbal berkualitas tinggi dengan fasilitas pabrik modern di Gresik.',
 'mailto:career@sumberherbal.example.com', DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 30 DAY));

INSERT INTO site_settings (setting_key, setting_value) VALUES
('site_name', 'Portal Karir UAM'),
('site_tagline', 'Universitas Anwar Medika Career Center'),
('site_description', 'Platform resmi pusat informasi lowongan kerja, magang, dan pengembangan karir bagi Mahasiswa, Alumni Universitas Anwar Medika, serta Masyarakat Umum.'),
('site_logo', ''),
('hero_title', 'Temukan Peluang Karir Terbaik Bersama UAM'),
('hero_subtitle', 'Akses lowongan kerja terkurasi untuk Mahasiswa, Alumni Universitas Anwar Medika, dan Masyarakat Umum dari mitra industri & fasilitas kesehatan terpercaya.'),
('hero_banner', 'assets/images/karir-kampus.webp'),
('announcement_text', 'Mahasiswa dan Alumni UAM diharapkan melengkapi NIM serta Program Studi saat mendaftar agar proses verifikasi akun oleh admin berjalan lebih cepat.'),
('contact_email', 'karir@uam.ac.id'),
('contact_phone', '(031) 8972052'),
('contact_address', 'Jl. Raya By Pass Krian KM. 33, Semawut, Balongbendo, Sidoarjo, Jawa Timur');

INSERT INTO reviews (user_id, rating, job_position, company_name, comment, is_archived) VALUES
(4, 5, 'Junior Web Developer', 'PT Medika Digital Nusantara', 'Sangat terbantu dengan Portal Karir UAM! Informasinya jelas, tenggat waktu selalu terbarui otomatis, dan saya berhasil lolos magang hingga kontrak kerja.', 0),
(3, 5, 'Asisten Farmasi Magang', 'RS Anwar Medika Sidoarjo', 'Lowongan yang ditampilkan sangat relevan dengan jurusan di UAM. Fitur simpan loker dan pengumuman resminya membantu saya mempersiapkan berkas tepat waktu.', 0);
