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

-- 7. Tabel Jaringan Corporate (Khusus Super Admin)
CREATE TABLE IF NOT EXISTS corporate_partners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    sector VARCHAR(120) NULL,
    logo_path VARCHAR(500) NULL,
    search_query VARCHAR(150) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_corporate_active_order (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabel Pengajuan Izin Bagikan Loker (Untuk Role User: Mahasiswa, Alumni, Umum — Ketat Sekali Pakai)
CREATE TABLE IF NOT EXISTS job_share_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    institution_name VARCHAR(150) NOT NULL,
    applicant_role VARCHAR(100) NOT NULL,
    contact_phone VARCHAR(30) NOT NULL,
    official_contact VARCHAR(200) NOT NULL DEFAULT '',
    proof_url VARCHAR(500) NULL,
    reason TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'used') NOT NULL DEFAULT 'pending',
    admin_note VARCHAR(255) NULL,
    reviewed_by INT NULL,
    reviewed_at TIMESTAMP NULL,
    used_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_job_share_status (status)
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
(2, 1, 'Apoteker Penanggung Jawab (APJ)', 'RS Anwar Medika Sidoarjo', 'assets/images/corporates/rsu-anwar-medika.png', 'Sidoarjo, Jawa Timur', 'Full-Time', 'Rp 5.500.000 - Rp 7.500.000 / bulan', 'alumni',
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

(4, 1, 'Staf Administrasi Akademik & Kemahasiswaan', 'Universitas Anwar Medika', 'assets/images/corporates/uam-official.png', 'Sidoarjo, Jawa Timur', 'Full-Time', 'Rp 4.000.000 - Rp 5.200.000 / bulan', 'umum',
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
 'mailto:career@sumberherbal.example.com', DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 30 DAY)),

(1, 1, 'Perawat Pelaksana IGD & Rawat Inap', 'Rumah Sakit Delta Surya', 'assets/images/corporates/rs-delta-surya.png', 'Sidoarjo, Jawa Timur', 'Full-Time', 'Rp 4.500.000 - Rp 6.000.000 / bulan', 'alumni',
 'Memberikan asuhan keperawatan komprehensif di unit IGD dan ruang rawat inap, melakukan observasi kondisi pasien, serta berkolaborasi dengan tim dokter.',
 '- Pendidikan minimal D3 Keperawatan / S1 Profesi Ners\n- Memiliki STR aktif serta sertifikat BTCLS / PPGD\n- Siap bekerja dengan sistem shift dan sigap dalam penanganan kegawatdaruratan',
 'Asuhan Keperawatan, BTCLS / PPGD, Triase IGD, Komunikasi Terapeutik, Pencatatan Rekam Medis',
 '- Gaji pokok + tunjangan shift & insentif unit\n- BPJS Kesehatan & Ketenagakerjaan\n- Seragam dinas & pelatihan klinis berkala',
 'Rumah Sakit Delta Surya merupakan rumah sakit swasta terkemuka di pusat Kota Sidoarjo yang tergabung dalam jaringan Anwar Medika Corporate.',
 'mailto:hrd@rsdeltasurya.example.com?subject=Lamaran%20Perawat%20RS%20Delta%20Surya', DATE_ADD(CURDATE(), INTERVAL 18 DAY), DATE_SUB(NOW(), INTERVAL 4 HOUR)),

(1, 1, 'Bidan Pelaksana KIA & Persalinan', 'Rumah Sakit Arafah Sukodono', 'assets/images/corporates/rs-arafah-sukodono.png', 'Sukodono, Sidoarjo', 'Full-Time', 'Rp 4.200.000 - Rp 5.500.000 / bulan', 'alumni',
 'Melaksanakan pelayanan kesehatan ibu dan anak (KIA), pemeriksaan kehamilan (ANC), pendampingan persalinan normal, serta edukasi nifas.',
 '- Pendidikan minimal D3 Kebidanan / Profesi Bidan\n- Memiliki STRB aktif dan sertifikat APN\n- Ramah, sabar, dan mampu bekerja tim dalam sistem shift',
 'Pelayanan KIA & ANC, Asuhan Persalinan Normal (APN), Konseling Laktasi, Kegawatdaruratan Maternal',
 '- Gaji pokok + tunjangan profesi & jasa tindakan\n- BPJS Kesehatan & Ketenagakerjaan\n- Fasilitas pelatihan kebidanan terkini',
 'Rumah Sakit Arafah Sukodono adalah bagian dari Anwar Medika Grup yang berfokus pada layanan kesehatan keluarga, ibu, dan anak di wilayah Sukodono.',
 'mailto:rekrutmen@rsarafah.example.com?subject=Lamaran%20Bidan', DATE_ADD(CURDATE(), INTERVAL 15 DAY), DATE_SUB(NOW(), INTERVAL 6 HOUR)),

(3, 1, 'Staff Rekam Medis & SIMRS', 'Rumah Sakit Umum Anwar Medika', 'assets/images/corporates/rsu-anwar-medika.png', 'Balongbendo, Sidoarjo', 'Full-Time', 'Rp 4.300.000 - Rp 5.600.000 / bulan', 'semua',
 'Mengelola pengkodean diagnosis (ICD-10/ICD-9-CM), kelengkapan rekam medis elektronik, serta pemeliharaan operasional sistem informasi rumah sakit (SIMRS).',
 '- Lulusan D3 Rekam Medis & Informasi Kesehatan atau S1 Sistem Informasi\n- Memahami alur RME, integrasi BPJS / VClaim, dan SQL dasar\n- Teliti, komunikatif, dan mampu menjaga kerahasiaan data pasien',
 'Rekam Medis Elektronik (RME), ICD-10, SIMRS, Integrasi BPJS Kesehatan, Manajemen Data SQL',
 '- Gaji pokok & tunjangan kinerja RS\n- BPJS Kesehatan & Ketenagakerjaan\n- Jenjang karir di lingkungan Anwar Medika Grup',
 'Rumah Sakit Umum Anwar Medika merupakan rumah sakit induk Anwar Medika Corporate yang melayani masyarakat Sidoarjo, Mojokerto, dan sekitarnya.',
 'https://karir.rsanwarmedika.example.com/apply/simrs', DATE_ADD(CURDATE(), INTERVAL 20 DAY), DATE_SUB(NOW(), INTERVAL 8 HOUR)),

(2, 2, 'Asisten Apoteker & Pelayanan Resep', 'Apotek Krian Kota', 'assets/images/corporates/apotek-krian-kota.svg', 'Krian, Sidoarjo', 'Full-Time', 'Rp 3.600.000 - Rp 4.700.000 / bulan', 'alumni',
 'Membantu apoteker dalam penyiapan sediaan farmasi, pelayanan swamedikasi, penataan stok FEFO/FIFO, serta administrasi penjualan harian.',
 '- Lulusan D3/S1 Farmasi dengan STRTTK aktif\n- Terbuka untuk alumni UAM maupun lulusan baru\n- Berpenampilan rapi, jujur, dan komunikatif',
 'Pelayanan Resep, Manajemen Stok FEFO/FIFO, Swamedikasi Pasien, Kasir & POS Apotek',
 '- Gaji pokok + bonus omzet bulanan\n- BPJS Kesehatan & THR\n- Jadwal kerja teratur & lingkungan kekeluargaan',
 'Apotek Krian Kota adalah unit layanan farmasi ritel resmi Anwar Medika Corporate yang berlokasi strategis di kawasan Krian, Sidoarjo.',
 'mailto:karir@apotekkriankota.example.com', DATE_ADD(CURDATE(), INTERVAL 12 DAY), DATE_SUB(NOW(), INTERVAL 10 HOUR)),

(5, 2, 'Analis Kesehatan (ATLM)', 'Laboratorium Klinik Krian Kota', 'assets/images/corporates/lab-krian-kota.svg', 'Krian, Sidoarjo', 'Full-Time', 'Rp 4.000.000 - Rp 5.200.000 / bulan', 'semua',
 'Melakukan pengambilan sampel darah (flebotomi), pemeriksaan hematologi, kimia klinik, urinalisis, serta validasi hasil uji laboratorium.',
 '- Pendidikan D3/D4 Teknologi Laboratorium Medis (ATLM)\n- Memiliki STR aktif dan terampil melakukan flebotomi\n- Teliti dan menguasai standar mutu laboratorium klinik',
 'Flebotomi, Hematologi & Kimia Klinik, Quality Control Lab, Pengoperasian Analyzer, Keselamatan Kerja Lab',
 '- Gaji pokok & tunjangan keahlian ATLM\n- BPJS Kesehatan & Ketenagakerjaan\n- Alat pelindung diri (APD) lengkap & pemeriksaan berkala',
 'Laboratorium Klinik Krian Kota menyediakan layanan pemeriksaan diagnostik cepat dan akurat sebagai bagian dari jaringan Anwar Medika Corporate.',
 'mailto:hrd@labkriankota.example.com', DATE_ADD(CURDATE(), INTERVAL 25 DAY), DATE_SUB(NOW(), INTERVAL 12 HOUR)),

(4, 2, 'Front Office & Kasir Klinik', 'Klinik Sukodono Sehat', 'assets/images/corporates/klinik-sukodono-sehat.png', 'Sukodono, Sidoarjo', 'Full-Time', 'Rp 3.400.000 - Rp 4.200.000 / bulan', 'umum',
 'Menyambut pasien, melakukan registrasi kunjungan BPJS/umum, mengelola pembayaran kasir, serta memberikan informasi layanan klinik.',
 '- Minimal SMA/SMK/D3 semua jurusan\n- Menguasai Microsoft Excel dan ramah dalam pelayanan\n- Berdomisili di area Sukodono / Sidoarjo menjadi nilai tambah',
 'Pelayanan Prima, Registrasi Pasien PCare BPJS, Transaksi Kasir, Microsoft Excel, Komunikasi',
 '- Gaji pokok + tunjangan kehadiran\n- BPJS Kesehatan & Ketenagakerjaan\n- Lingkungan kerja bersih dan nyaman',
 'Klinik Sukodono Sehat adalah klinik pratama mitra BPJS di bawah naungan Anwar Medika Grup yang melayani kesehatan keluarga.',
 'mailto:admin@kliniksukodonosehat.example.com', DATE_ADD(CURDATE(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),

(1, 1, 'Dokter Umum Jaga Klinik', 'Klinik Puspa Anwar Medika', 'assets/images/corporates/klinik-puspa-anwar-medika.png', 'Sidoarjo, Jawa Timur', 'Part-Time', 'Rp 7.000.000 - Rp 9.500.000 / bulan', 'umum',
 'Memberikan pemeriksaan medis umum, konsultasi kesehatan pasien, tindakan medis minor, serta rujukan berjenjang sesuai standar klinis.',
 '- Pendidikan Profesi Dokter dengan STR aktif & bersedia mengurus SIP\n- Memiliki sertifikat ACLS / ATLS yang masih berlaku\n- Komunikatif, empatik, dan profesional',
 'Pemeriksaan Klinis Umum, Penanganan Kegawatdaruratan, ACLS, Edukasi Pasien, Rekam Medis',
 '- Jasa medis & uang duduk kompetitif\n- Jadwal jaga fleksibel\n- Dukungan tim perawat & farmasi profesional',
 'Klinik Puspa Anwar Medika merupakan fasilitas layanan kesehatan rawat jalan terpadu milik Anwar Medika Corporate di Sidoarjo.',
 'mailto:hrd@klinikpuspa.example.com', DATE_ADD(CURDATE(), INTERVAL 22 DAY), DATE_SUB(NOW(), INTERVAL 14 HOUR)),

(4, 2, 'Staff Pendaftaran & Administrasi Pasien', 'Klinik RA. Basoeni Mojokerto', 'assets/images/corporates/klinik-ra-basoeni.svg', 'Sooko, Mojokerto', 'Full-Time', 'Rp 3.500.000 - Rp 4.400.000 / bulan', 'semua',
 'Mengelola pendaftaran pasien rawat jalan, verifikasi kepesertaan asuransi/BPJS, pengarsipan dokumen medis, dan laporan kunjungan harian.',
 '- Pendidikan minimal D3 Administrasi / Kesehatan / Komputer\n- Terbiasa menggunakan komputer & sistem antrean klinik\n- Ramah, cekatan, dan teliti',
 'Administrasi Klinik, Verifikasi BPJS, Pengarsipan Medis, Microsoft Office, Pelayanan Pasien',
 '- Gaji pokok + tunjangan transportasi\n- BPJS Kesehatan & Ketenagakerjaan\n- Kesempatan pengembangan karir di jaringan klinik',
 'Klinik RA. Basoeni Mojokerto adalah unit layanan kesehatan Anwar Medika Grup yang melayani masyarakat wilayah Sooko dan Kabupaten Mojokerto.',
 'mailto:karir@klinikrabasoeni.example.com', DATE_ADD(CURDATE(), INTERVAL 16 DAY), DATE_SUB(NOW(), INTERVAL 18 HOUR)),

(3, 1, 'IT Support & Jaringan Rumah Sakit', 'Rumah Sakit Pusura Candi', 'assets/images/corporates/rs-pusura-candi.webp', 'Candi, Sidoarjo', 'Full-Time', 'Rp 4.500.000 - Rp 5.800.000 / bulan', 'alumni',
 'Melakukan pemeliharaan perangkat keras komputer, printer, jaringan LAN/Wi-Fi rumah sakit, serta dukungan teknis pengguna aplikasi klinis.',
 '- Lulusan D3/S1 Teknik Informatika / Sistem Informasi\n- Menguasai troubleshooting Windows, Mikrotik, dan jaringan LAN\n- Responsif terhadap kendala operasional unit pelayanan',
 'IT Support, Jaringan Mikrotik & LAN, Troubleshooting Hardware, Helpdesk Rumah Sakit, Database Dasar',
 '- Gaji pokok + tunjangan teknis IT\n- BPJS Kesehatan & Ketenagakerjaan\n- Lingkungan kerja dinamis di sektor kesehatan',
 'Rumah Sakit Pusura Candi adalah rumah sakit mitra jaringan Anwar Medika di wilayah Candi, Sidoarjo yang terus memperluas digitalisasi layanan.',
 'mailto:it@rspusuracandi.example.com', DATE_ADD(CURDATE(), INTERVAL 19 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),

(5, 1, 'Magang Asisten Riset & Laboratorium Farmasi', 'Universitas Anwar Medika (UAM)', 'assets/images/corporates/uam-official.png', 'Balongbendo, Sidoarjo', 'Magang', 'Rp 1.500.000 - Rp 2.200.000 / bulan', 'mahasiswa',
 'Membantu dosen peneliti dalam penyiapan bahan praktikum, preparasi sampel formulasi sediaan farmasi, serta pencatatan data hasil pengujian.',
 '- Mahasiswa aktif S1 Farmasi / S1 Biologi / S1 Teknologi Informasi UAM (min. semester 4)\n- Disiplin, teliti, dan mampu bekerja di laboratorium terpadu\n- Mendapat rekomendasi dosen wali',
 'Preparasi Sampel Lab, Formulasi Sediaan Farmasi, Penulisan Laporan Riset, K3 Laboratorium',
 '- Uang saku bulanan & konversi SKS magang\n- Bimbingan langsung oleh dosen & peneliti UAM\n- Sertifikat pengalaman riset kampus',
 'Universitas Anwar Medika (UAM) berkomitmen melahirkan lulusan unggul di bidang kesehatan, sains, dan teknologi melalui riset terapan.',
 'mailto:lppm@uam.ac.id?subject=Magang%20Asisten%20Riset%20UAM', DATE_ADD(CURDATE(), INTERVAL 11 DAY), DATE_SUB(NOW(), INTERVAL 5 HOUR)),

(4, 1, 'Staff Keuangan & Akuntansi Rumah Sakit', 'Rumah Sakit Prima Sehat Pekalongan', 'assets/images/corporates/rs-prima-sehat-pekalongan.jpg', 'Pekalongan, Jawa Tengah', 'Full-Time', 'Rp 4.500.000 - Rp 6.000.000 / bulan', 'umum',
 'Menyusun laporan keuangan bulanan, rekonsiliasi klaim BPJS & asuransi, verifikasi faktur farmasi/alkes, serta administrasi perpajakan.',
 '- Minimal S1 Akuntansi / Manajemen Keuangan\n- Menguasai siklus akuntansi, Microsoft Excel lanjutan, dan software akuntansi\n- Jujur, teliti, dan siap bekerja dengan target tenggat laporan',
 'Akuntansi Rumah Sakit, Rekonsiliasi Klaim BPJS, Microsoft Excel, Perpajakan (PPh/PPN), Laporan Keuangan',
 '- Gaji pokok + tunjangan jabatan\n- BPJS Kesehatan & Ketenagakerjaan\n- Tunjangan hari raya & bonus kinerja tahunan',
 'Rumah Sakit Prima Sehat Pekalongan merupakan mitra layanan kesehatan terpercaya yang menyediakan layanan medis modern bagi masyarakat Pekalongan.',
 'mailto:hrd@rsprimasehat.example.com', DATE_ADD(CURDATE(), INTERVAL 27 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)),

(4, 2, 'Tenaga Administrasi & Pengarsipan Klinik', 'Klinik Alita Medika', 'assets/images/corporates/klinik-alita-medika.png', 'Sidoarjo, Jawa Timur', 'Kontrak', 'Rp 3.300.000 - Rp 4.000.000 / bulan', 'umum',
 'Mengelola surat-menyurat operasional klinik, pendataan inventaris alat tulis & medis, serta membantu pelaporan administrasi bulanan.',
 '- Pendidikan minimal D3 Administrasi Perkantoran / Manajemen\n- Terampil menggunakan Word, Excel, dan Google Docs\n- Rapi, komunikatif, dan memiliki etos kerja tinggi',
 'Administrasi Perkantoran, Pengarsipan Dokumen, Microsoft Word & Excel, Inventaris Klinik',
 '- Gaji pokok + uang makan & transport\n- BPJS Kesehatan & Ketenagakerjaan\n- Peluang perpanjangan kontrak menjadi karyawan tetap',
 'Klinik Alita Medika adalah klinik kesehatan yang mengedepankan pelayanan cepat, ramah, dan terjangkau bagi masyarakat.',
 'mailto:karir@klinikalitamedika.example.com', DATE_ADD(CURDATE(), INTERVAL 14 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY)),

(6, 1, 'Project Officer Pengembangan Fasilitas Kesehatan', 'Rumah Sakit Kencana Husada', 'assets/images/corporates/rs-kencana-husada.svg', 'Balongbendo, Sidoarjo', 'Full-Time', 'Rp 5.200.000 - Rp 6.800.000 / bulan', 'alumni',
 'Mengkoordinasikan jadwal pengadaan peralatan medis, pemantauan standar K3 bangunan rumah sakit, serta pelaporan progres operasional fasilitas.',
 '- Lulusan S1 Teknik Industri / Kesehatan Masyarakat / Manajemen\n- Mampu menyusun timeline proyek, RAB sederhana, dan koordinasi vendor\n- Komunikatif dan berorientasi pada detail mutu',
 'Manajemen Proyek, Pengadaan Alkes & Vendor, K3 Rumah Sakit, Penyusunan Laporan Progres, Microsoft Project/Excel',
 '- Gaji pokok + tunjangan proyek\n- BPJS Kesehatan & Ketenagakerjaan\n- Peluang karir jangka panjang di Anwar Medika Corporate',
 'Rumah Sakit Kencana Husada adalah unit fasilitas kesehatan dalam jaringan Anwar Medika Corporate yang berlokasi di Balongbendo, Sidoarjo.',
 'mailto:career@rskencanahusada.example.com', DATE_ADD(CURDATE(), INTERVAL 30 DAY), DATE_SUB(NOW(), INTERVAL 6 HOUR)),

(6, 2, 'Magang Farmasi Industri & QC Bahan Alam', 'PT Herbal Nusantara Sejahtera', NULL, 'Pasuruan, Jawa Timur', 'Magang', 'Rp 1.800.000 - Rp 2.500.000 / bulan', 'mahasiswa',
 'Mendukung tim produksi dan pengawasan mutu ekstrak herbal, pencatatan batch record CPOTB, serta pengujian kadar air dan mikrobiologi dasar.',
 '- Mahasiswa tingkat akhir S1/D3 Farmasi atau Teknologi Pangan\n- Memahami dasar CPOTB dan keselamatan kerja laboratorium\n- Bersedia mengikuti jam kerja pabrik',
 'CPOTB, Uji Kadar Air Simplisia, Batch Record Produksi, Analisis Mutu Dasar',
 '- Uang saku magang + fasilitas makan siang\n- Sertifikat industri & bimbingan tugas akhir',
 'PT Herbal Nusantara Sejahtera memproduksi ekstrak bahan alam terstandar untuk industri farmasi dan suplemen nasional.',
 'mailto:hr@herbalnusantara.example.com', DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 18 DAY));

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

INSERT INTO corporate_partners (name, sector, logo_path, search_query, sort_order, is_active) VALUES
('Universitas Anwar Medika (UAM)', 'Pendidikan Tinggi • Sidoarjo', 'assets/images/corporates/uam-official.png', 'Universitas Anwar Medika', 1, 1),
('Rumah Sakit Umum Anwar Medika', 'Rumah Sakit • Balongbendo', 'assets/images/corporates/rsu-anwar-medika.png', 'Anwar Medika', 2, 1),
('Rumah Sakit Delta Surya', 'Rumah Sakit • Sidoarjo', 'assets/images/corporates/rs-delta-surya.png', 'Delta Surya', 3, 1),
('Rumah Sakit Arafah Sukodono', 'Rumah Sakit • Sukodono', 'assets/images/corporates/rs-arafah-sukodono.png', 'Arafah', 4, 1),
('Rumah Sakit Kencana Husada', 'Rumah Sakit • Balongbendo', 'assets/images/corporates/rs-kencana-husada.svg', 'Kencana Husada', 5, 1),
('Rumah Sakit Prima Sehat Pekalongan', 'Rumah Sakit • Pekalongan', 'assets/images/corporates/rs-prima-sehat-pekalongan.jpg', 'Prima Sehat', 6, 1),
('Rumah Sakit Pusura Candi', 'Rumah Sakit • Candi, Sidoarjo', 'assets/images/corporates/rs-pusura-candi.webp', 'Pusura', 7, 1),
('Klinik Pratama Pusura Candi', 'Klinik Kesehatan • Candi, Sidoarjo', 'assets/images/corporates/klinik-pratama-pusura-candi.webp', 'Pusura', 8, 1),
('Klinik Sukodono Sehat', 'Klinik Kesehatan • Sukodono', 'assets/images/corporates/klinik-sukodono-sehat.png', 'Sukodono', 9, 1),
('Klinik Puspa Anwar Medika', 'Klinik Kesehatan • Sidoarjo', 'assets/images/corporates/klinik-puspa-anwar-medika.png', 'Puspa', 10, 1),
('Klinik Alita Medika', 'Klinik Kesehatan', 'assets/images/corporates/klinik-alita-medika.png', 'Alita Medika', 11, 1),
('Klinik RA. Basoeni Mojokerto', 'Klinik Kesehatan • Mojokerto', 'assets/images/corporates/klinik-ra-basoeni.svg', 'Basoeni', 12, 1),
('Laboratorium Klinik Krian Kota', 'Laboratorium • Krian', 'assets/images/corporates/lab-krian-kota.svg', 'Krian', 13, 1),
('Apotek Krian Kota', 'Apotek & Farmasi • Krian', 'assets/images/corporates/apotek-krian-kota.svg', 'Apotek', 14, 1);
