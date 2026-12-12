<?php
/**
 * Halaman Tips & Trik Supaya Dilirik HRD
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

$pageTitle = 'Tips & Trik Dilirik HRD';
$siteSettings = get_site_settings($pdo);

$hrdTips = [
    [
        'icon'  => 'bi-file-earmark-check',
        'badge' => 'CV & Resume',
        'title' => 'Buat CV ATS-Friendly & Rapi',
        'desc'  => 'Gunakan tata letak bersih satu kolom, font standar yang mudah dibaca, serta kata kunci sesuai deskripsi posisi. Simpan dalam format PDF dengan penamaan profesional (mis. CV_Nama_Posisi.pdf).',
    ],
    [
        'icon'  => 'bi-graph-up-arrow',
        'badge' => 'Dampak Nyata',
        'title' => 'Tulis Pencapaian, Bukan Sekadar Tugas',
        'desc'  => 'Jelaskan hasil konkret dari magang, praktik klinik/industri, atau organisasi dengan angka atau dampak terukur agar HRD langsung melihat kontribusi Anda.',
    ],
    [
        'icon'  => 'bi-bullseye',
        'badge' => 'Relevansi',
        'title' => 'Sesuaikan Lamaran dengan Posisi',
        'desc'  => 'Hindari mengirim satu CV yang sama ke semua lowongan. Pelajari profil perusahaan dan tonjolkan keahlian serta pengalaman yang paling cocok dengan kualifikasi.',
    ],
    [
        'icon'  => 'bi-envelope-paper',
        'badge' => 'Komunikasi',
        'title' => 'Perhatikan Etika Email Lamaran',
        'desc'  => 'Gunakan alamat email formal, tuliskan subjek sesuai instruksi lowongan, dan sertakan paragraf pengantar singkat yang sopan di badan email—jangan mengirim email kosong.',
    ],
    [
        'icon'  => 'bi-award',
        'badge' => 'Portofolio',
        'title' => 'Lampirkan Sertifikat & Portofolio',
        'desc'  => 'Siapkan bukti kompetensi pendukung seperti STRA/STRTTK, sertifikat pelatihan laboratorium, atau tautan portofolio/GitHub serta perbarui profil LinkedIn Anda.',
    ],
    [
        'icon'  => 'bi-chat-quote',
        'badge' => 'Interview',
        'title' => 'Gunakan Metode STAR Saat Wawancara',
        'desc'  => 'Ceritakan pengalaman menyelesaikan masalah secara runtut dengan pola Situation, Task, Action, dan Result agar jawaban Anda terstruktur dan meyakinkan HRD.',
    ],
];

include __DIR__ . '/includes/header.php';
?>

<section class="uam-hero py-5">
    <div class="uam-hero-soft-glow" aria-hidden="true"></div>
    <div class="container uam-hero-content py-lg-2">
        <div class="hero-eyebrow mb-3">
            <span class="hero-live-dot"></span>
            <span><i class="bi bi-lightbulb-fill me-1"></i>Panduan Karir <?= e($siteSettings['site_name']) ?></span>
        </div>
        <h1 class="hero-display-title mb-2">Tips &amp; Trik Supaya Dilirik HRD</h1>
        <div class="hero-accent-bar mb-3"></div>
        <p class="text-secondary mb-0" style="max-width: 46rem; font-size: 1.03rem;">
            Panduan praktis bagi Mahasiswa UAM, Alumni, dan Pencari Kerja untuk meningkatkan peluang lolos seleksi administrasi hingga tahap wawancara.
        </p>
    </div>
</section>

<div class="container py-5">
    <div class="row g-4 mb-5">
        <?php foreach ($hrdTips as $tip): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 tip-card">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                            <span class="tip-icon-box">
                                <i class="bi <?= e($tip['icon']) ?>"></i>
                            </span>
                            <span class="badge bg-light text-secondary border small"><?= e($tip['badge']) ?></span>
                        </div>
                        <h2 class="h6 fw-bold mb-2"><?= e($tip['title']) ?></h2>
                        <p class="small text-muted mb-0"><?= e($tip['desc']) ?></p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4 mb-5">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">
                        <i class="bi bi-envelope-check text-primary me-2"></i>Contoh Pengantar Email Lamaran
                    </h2>
                    <div class="bg-light rounded-3 p-3 small text-secondary border">
                        <div class="mb-2"><strong>Subjek:</strong> Lamaran Kerja — [Posisi] — [Nama Lengkap]</div>
                        <hr class="my-2">
                        <p class="mb-2">Yth. Bapak/Ibu HRD [Nama Perusahaan],</p>
                        <p class="mb-2">
                            Perkenalkan, saya [Nama Lengkap], lulusan/mahasiswa [Program Studi] Universitas Anwar Medika. Melalui Portal Karir UAM, saya tertarik melamar posisi <strong>[Nama Posisi]</strong>.
                        </p>
                        <p class="mb-2">
                            Saya memiliki pengalaman [magang/organisasi/kompetensi utama] yang relevan dengan kebutuhan posisi tersebut. Sebagai bahan pertimbangan, saya lampirkan CV dan portofolio/sertifikat pendukung.
                        </p>
                        <p class="mb-0">Terima kasih atas perhatian Bapak/Ibu.<br>Hormat saya, [Nama Lengkap] | [Nomor WhatsApp]</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">
                        <i class="bi bi-check2-square text-success me-2"></i>Checklist Sebelum Mengirim Lamaran
                    </h2>
                    <ul class="list-group list-group-flush small">
                        <li class="list-group-item px-0 d-flex align-items-start gap-2">
                            <i class="bi bi-check-circle-fill text-success mt-1"></i>
                            <span><strong>Format &amp; Ukuran File:</strong> CV dalam format PDF (maks. 2 MB), tidak buram, dan mudah dibaca di laptop maupun ponsel.</span>
                        </li>
                        <li class="list-group-item px-0 d-flex align-items-start gap-2">
                            <i class="bi bi-check-circle-fill text-success mt-1"></i>
                            <span><strong>Kontak Aktif:</strong> Pastikan nomor WhatsApp dan email aktif tercantum jelas di bagian atas CV.</span>
                        </li>
                        <li class="list-group-item px-0 d-flex align-items-start gap-2">
                            <i class="bi bi-check-circle-fill text-success mt-1"></i>
                            <span><strong>Kesesuaian Kualifikasi:</strong> Cocokkan minimal 70% syarat lowongan dengan pengalaman atau keahlian yang Anda tonjolkan.</span>
                        </li>
                        <li class="list-group-item px-0 d-flex align-items-start gap-2">
                            <i class="bi bi-check-circle-fill text-success mt-1"></i>
                            <span><strong>Kirim Lebih Awal:</strong> Lamar sebelum mendekati tenggat waktu (<em>deadline</em>) agar berkas Anda lebih cepat ditinjau HRD.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 bg-white">
        <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <h2 class="h5 fw-bold mb-1">Sudah Siap Melamar?</h2>
                <p class="small text-muted mb-0">Temukan lowongan kerja aktif yang sesuai dengan bidang dan target Anda di Portal Karir UAM.</p>
            </div>
            <a href="<?= e(base_url('index.php#pencarian-loker')) ?>" class="btn btn-uam flex-shrink-0">
                <i class="bi bi-search me-1"></i> Jelajahi Lowongan Kerja
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
