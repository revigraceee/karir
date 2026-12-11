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

    // Toggle sumber thumbnail loker (Upload File vs Link Google Drive / URL)
    const thumbRadios = document.querySelectorAll('input[name="thumbnail_source"]');
    if (thumbRadios.length > 0) {
        const uploadGroup = document.getElementById('thumbnail-upload-group');
        const urlGroup = document.getElementById('thumbnail-url-group');

        const syncThumbnailSource = function () {
            const checked = document.querySelector('input[name="thumbnail_source"]:checked');
            const mode = checked ? checked.value : 'upload';
            if (uploadGroup) {
                uploadGroup.classList.toggle('d-none', mode !== 'upload');
            }
            if (urlGroup) {
                urlGroup.classList.toggle('d-none', mode !== 'url');
            }
        };

        thumbRadios.forEach(function (radio) {
            radio.addEventListener('change', syncThumbnailSource);
        });
        syncThumbnailSource();
    }

    // Fokus otomatis ke input pencarian saat ikon atau tautan pencarian diklik
    document.querySelectorAll('[data-focus-target]').forEach(function (el) {
        el.addEventListener('click', function () {
            const target = document.getElementById(el.getAttribute('data-focus-target'));
            if (target) {
                target.focus();
            }
        });
    });

    const jobSearchForm = document.getElementById('job-search-form');
    const mainSearchInput = document.getElementById('q');
    const navbarSearchInput = document.getElementById('navbar-job-search');
    const navSearchLink = document.getElementById('nav-search-link');

    if (navSearchLink && jobSearchForm && mainSearchInput) {
        navSearchLink.addEventListener('click', function (e) {
            e.preventDefault();
            const section = document.getElementById('pencarian-loker');
            if (section) {
                section.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            mainSearchInput.focus();
        });
    }

    // Pencarian & filter lowongan secara real-time (AJAX + debounce)
    if (jobSearchForm && mainSearchInput) {
        const categorySelectSearch = document.getElementById('category');
        const audienceSelectSearch = document.getElementById('audience');
        const statusSelectSearch = document.getElementById('status');
        const jobsContainer = document.getElementById('jobs-list-container');
        const jobsCountBadge = document.getElementById('jobs-count-badge');
        const jobsFilteredCount = document.getElementById('jobs-filtered-count');
        const filterStatusBar = document.getElementById('search-filter-status');
        const resetLink = document.getElementById('reset-search-link');

        let searchTimer = null;
        let activeController = null;

        const runLiveSearch = function () {
            if (!jobsContainer) return;

            const params = new URLSearchParams();
            const qVal = mainSearchInput.value.trim();
            const catVal = categorySelectSearch ? categorySelectSearch.value : '0';
            const audVal = audienceSelectSearch ? audienceSelectSearch.value : '';
            const stVal = statusSelectSearch ? statusSelectSearch.value : '';

            if (qVal !== '') params.set('q', qVal);
            if (catVal && catVal !== '0') params.set('category', catVal);
            if (audVal !== '') params.set('audience', audVal);
            if (stVal !== '') params.set('status', stVal);

            const hasFilter = qVal !== '' || (catVal && catVal !== '0') || audVal !== '' || stVal !== '';
            const actionUrl = jobSearchForm.getAttribute('action') || 'index.php';
            const cleanUrl = params.toString() ? `${actionUrl}?${params.toString()}` : actionUrl;

            params.set('ajax', '1');
            const fetchUrl = `${actionUrl}?${params.toString()}`;

            if (activeController) {
                activeController.abort();
            }
            activeController = new AbortController();

            fetch(fetchUrl, { signal: activeController.signal })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    jobsContainer.innerHTML = data.html;
                    if (jobsCountBadge) {
                        jobsCountBadge.textContent = data.count + ' Loker';
                    }
                    if (jobsFilteredCount) {
                        jobsFilteredCount.textContent = data.count;
                    }
                    if (filterStatusBar) {
                        filterStatusBar.classList.toggle('d-none', !hasFilter);
                    }
                    window.history.replaceState(null, '', cleanUrl);
                })
                .catch(function (err) {
                    if (err.name !== 'AbortError') {
                        console.error(err);
                    }
                });
        };

        mainSearchInput.addEventListener('input', function () {
            if (navbarSearchInput) {
                navbarSearchInput.value = mainSearchInput.value;
            }
            clearTimeout(searchTimer);
            searchTimer = setTimeout(runLiveSearch, 250);
        });

        if (navbarSearchInput) {
            navbarSearchInput.addEventListener('input', function () {
                mainSearchInput.value = navbarSearchInput.value;
                clearTimeout(searchTimer);
                searchTimer = setTimeout(runLiveSearch, 250);
            });
        }

        [categorySelectSearch, audienceSelectSearch, statusSelectSearch].forEach(function (sel) {
            if (sel) {
                sel.addEventListener('change', runLiveSearch);
            }
        });

        if (resetLink) {
            resetLink.addEventListener('click', function (e) {
                e.preventDefault();
                mainSearchInput.value = '';
                if (navbarSearchInput) navbarSearchInput.value = '';
                if (categorySelectSearch) categorySelectSearch.value = '0';
                if (audienceSelectSearch) audienceSelectSearch.value = '';
                if (statusSelectSearch) statusSelectSearch.value = '';
                runLiveSearch();
                mainSearchInput.focus();
            });
        }

        // Klik kata kunci pada running text untuk langsung mencari
        document.querySelectorAll('.search-quick-term').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const term = btn.getAttribute('data-search-term') || '';
                mainSearchInput.value = term;
                if (navbarSearchInput) {
                    navbarSearchInput.value = term;
                }
                runLiveSearch();
                mainSearchInput.focus();
            });
        });

        // Animasi ketik berjalan (running placeholder) pada input pencarian saat kosong & tidak fokus
        const placeholderPrompts = [
            'Apa pekerjaan yang ingin Anda cari?',
            'Cari Apoteker, Web Developer, Analis Lab...',
            'Ketik posisi, perusahaan, atau lokasi...',
            'Cari lowongan di Sidoarjo, Surabaya, Gresik...'
        ];
        let promptIdx = 0;
        let charIdx = 0;
        let isDeleting = false;

        const tickPlaceholder = function () {
            if (document.activeElement === mainSearchInput || mainSearchInput.value.trim() !== '') {
                setTimeout(tickPlaceholder, 400);
                return;
            }

            const currentPrompt = placeholderPrompts[promptIdx];
            if (!isDeleting) {
                charIdx++;
                mainSearchInput.setAttribute('placeholder', currentPrompt.slice(0, charIdx));
                if (charIdx >= currentPrompt.length) {
                    isDeleting = true;
                    setTimeout(tickPlaceholder, 1800);
                    return;
                }
                setTimeout(tickPlaceholder, 55);
            } else {
                charIdx--;
                mainSearchInput.setAttribute('placeholder', currentPrompt.slice(0, charIdx));
                if (charIdx <= 0) {
                    isDeleting = false;
                    promptIdx = (promptIdx + 1) % placeholderPrompts.length;
                    setTimeout(tickPlaceholder, 300);
                    return;
                }
                setTimeout(tickPlaceholder, 28);
            }
        };
        tickPlaceholder();
    }

    // Arahkan pengunjung yang belum login otomatis ke kartu "Bergabung di Portal Karir UAM" saat mengklik loker
    const authGateCard = document.getElementById('auth-gate-card');
    if (authGateCard) {
        const authGateNotice = document.getElementById('auth-gate-notice');
        const authGateLoginBtn = document.getElementById('auth-gate-login-btn');

        const focusAuthGateCard = function () {
            if (authGateNotice) {
                authGateNotice.classList.remove('d-none');
            }
            authGateCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
            authGateCard.classList.remove('auth-gate-highlight');
            void authGateCard.offsetWidth; // trigger ulang transisi sorotan
            authGateCard.classList.add('auth-gate-highlight');
            if (authGateLoginBtn) {
                setTimeout(function () {
                    authGateLoginBtn.focus({ preventScroll: true });
                }, 350);
            }
        };

        document.addEventListener('click', function (e) {
            const lockedTrigger = e.target.closest('[data-require-login="1"]');
            if (lockedTrigger) {
                e.preventDefault();
                focusAuthGateCard();
            }
        });
    }
});
