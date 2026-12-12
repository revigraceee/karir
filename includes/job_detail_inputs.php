<?php
/**
 * Input tambahan detail lowongan (Skill, Benefit, & Informasi Perusahaan)
 * Digunakan pada admin/jobs/create.php dan admin/jobs/edit.php
 */
?>
<div class="col-md-6">
    <label for="skills" class="form-label small fw-semibold">Skill yang Dibutuhkan</label>
    <textarea id="skills" name="skills" rows="3" class="form-control" placeholder="Pisahkan dengan koma atau baris baru, mis. PHP 8, MySQL, Komunikasi"><?= e($form['skills'] ?? '') ?></textarea>
    <div class="form-text">Pisahkan setiap keahlian dengan tanda koma (,) atau baris baru agar tampil sebagai tag skill.</div>
</div>
<div class="col-md-6">
    <label for="benefits" class="form-label small fw-semibold">Benefit &amp; Fasilitas</label>
    <textarea id="benefits" name="benefits" rows="3" class="form-control" placeholder="Contoh:&#10;- BPJS Kesehatan &amp; Ketenagakerjaan&#10;- Tunjangan transportasi"><?= e($form['benefits'] ?? '') ?></textarea>
</div>
<div class="col-12">
    <label for="company_info" class="form-label small fw-semibold">Informasi Perusahaan</label>
    <textarea id="company_info" name="company_info" rows="3" class="form-control" placeholder="Profil singkat perusahaan, bidang usaha, atau budaya kerja..."><?= e($form['company_info'] ?? '') ?></textarea>
</div>
