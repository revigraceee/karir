/**
 * Portal Karir UAM - Frontend Interactions
 */

document.addEventListener('DOMContentLoaded', function () {
    // Konfirmasi sebelum aksi hapus atau nonaktifkan
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            const message = el.getAttribute('data-confirm') || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
            if (!window.confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // Toggle field NIM, Prodi, Tahun Lulus pada form registrasi berdasarkan kategori
    const categorySelect = document.getElementById('user_category');
    if (categorySelect) {
        const academicGroup = document.getElementById('academic-fields');
        const gradYearGroup = document.getElementById('graduation-year-field');
        const nimInput = document.getElementById('nim');
        const prodiInput = document.getElementById('prodi');
        const gradYearInput = document.getElementById('graduation_year');

        const updateRegistrationFields = function () {
            const val = categorySelect.value;
            const isAcademic = val === 'mahasiswa' || val === 'alumni';

            if (academicGroup) {
                academicGroup.classList.toggle('d-none', !isAcademic);
            }
            if (nimInput) {
                nimInput.required = isAcademic;
            }
            if (prodiInput) {
                prodiInput.required = isAcademic;
            }
            if (gradYearGroup) {
                gradYearGroup.classList.toggle('d-none', val !== 'alumni');
            }
            if (gradYearInput) {
                gradYearInput.required = val === 'alumni';
            }
        };

        categorySelect.addEventListener('change', updateRegistrationFields);
        updateRegistrationFields();
    }

    // Auto-submit filter dropdown jika diperlukan
    document.querySelectorAll('[data-auto-submit]').forEach(function (el) {
        el.addEventListener('change', function () {
            if (el.form) {
                el.form.submit();
            }
        });
    });
});
