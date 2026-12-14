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

        const runLiveSearch = function (showAllMode) {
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
            if (!hasFilter && showAllMode === true) {
                params.set('all', '1');
            }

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
                        jobsCountBadge.textContent = data.badge_text || (data.count + ' Loker');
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
                document.querySelectorAll('[data-popular-category]').forEach(function (el) {
                    el.classList.remove('is-active');
                });
                runLiveSearch(false);
                mainSearchInput.focus();
            });
        }

        // Tombol "Lihat Lowongan Lainnya" / "Tampilkan Lebih Ringkas"
        document.addEventListener('click', function (e) {
            const toggleBtn = e.target.closest('[data-toggle-jobs-all]');
            if (toggleBtn) {
                e.preventDefault();
                const showAllFlag = toggleBtn.getAttribute('data-toggle-jobs-all') === '1';
                runLiveSearch(showAllFlag);
            }
        });

        // Klik kartu "Bidang pekerjaan terpopuler" untuk langsung filter & scroll ke hasil
        document.querySelectorAll('[data-popular-category]').forEach(function (card) {
            card.addEventListener('click', function (e) {
                if (!categorySelectSearch) return;
                e.preventDefault();
                const catId = card.getAttribute('data-popular-category') || '0';
                categorySelectSearch.value = catId;
                document.querySelectorAll('[data-popular-category]').forEach(function (el) {
                    el.classList.toggle('is-active', el === card);
                });
                runLiveSearch();
                const searchSection = document.getElementById('pencarian-loker');
                if (searchSection) {
                    searchSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

        // Klik pill jalur karir di Hero untuk langsung filter berdasarkan target pelamar
        document.querySelectorAll('[data-hero-audience]').forEach(function (pill) {
            pill.addEventListener('click', function (e) {
                if (!audienceSelectSearch) return;
                e.preventDefault();
                const aud = pill.getAttribute('data-hero-audience') || '';
                audienceSelectSearch.value = aud;
                runLiveSearch();
                const searchSection = document.getElementById('pencarian-loker');
                if (searchSection) {
                    searchSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

        // Klik logo Anwar Medika Corporate untuk langsung mencari loker terkait
        document.querySelectorAll('[data-corporate-search]').forEach(function (card) {
            card.addEventListener('click', function (e) {
                e.preventDefault();
                const term = card.getAttribute('data-corporate-search') || '';
                mainSearchInput.value = term;
                if (navbarSearchInput) {
                    navbarSearchInput.value = term;
                }
                runLiveSearch();
                const searchSection = document.getElementById('pencarian-loker');
                if (searchSection) {
                    searchSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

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

    // Tambah & edit kategori langsung di form tambah/edit loker
    const catField = document.getElementById('job-category-field');
    if (catField) {
        const catSelect = document.getElementById('category_id');
        const newBox = document.getElementById('new-category-box');
        const editBox = document.getElementById('edit-category-box');
        const newInput = document.getElementById('new_category');
        const editInput = document.getElementById('edit_category_name');
        const btnAdd = document.getElementById('btn-add-category');
        const btnEdit = document.getElementById('btn-edit-category');
        const btnSaveNew = document.getElementById('btn-save-new-category');
        const btnCancelNew = document.getElementById('btn-cancel-new-category');
        const btnSaveEdit = document.getElementById('btn-save-edit-category');
        const btnCancelEdit = document.getElementById('btn-cancel-edit-category');
        const feedbackEl = document.getElementById('category-feedback');
        const endpoint = catField.getAttribute('data-endpoint');
        const csrfInput = catField.closest('form') ? catField.closest('form').querySelector('input[name="csrf_token"]') : null;

        const showFeedback = function (msg, isError) {
            if (!feedbackEl) return;
            feedbackEl.textContent = msg;
            feedbackEl.className = 'small mt-1 ' + (isError ? 'text-danger' : 'text-success');
        };

        const clearFeedback = function () {
            if (!feedbackEl) return;
            feedbackEl.textContent = '';
            feedbackEl.className = 'small mt-1 d-none';
        };

        const syncEditButton = function () {
            if (!btnEdit || !catSelect) return;
            const val = catSelect.value;
            const hasValidCat = val !== '' && val !== '__new__';
            btnEdit.classList.toggle('d-none', !hasValidCat);
        };

        const openNewBox = function () {
            clearFeedback();
            if (editBox) editBox.classList.add('d-none');
            if (editInput) editInput.value = '';
            if (newBox) newBox.classList.remove('d-none');
            if (catSelect) catSelect.value = '__new__';
            syncEditButton();
            if (newInput) newInput.focus();
        };

        const closeNewBox = function () {
            if (newBox) newBox.classList.add('d-none');
            if (newInput) newInput.value = '';
            if (catSelect && catSelect.value === '__new__') {
                catSelect.value = '';
            }
            syncEditButton();
        };

        const openEditBox = function () {
            if (!catSelect || catSelect.value === '' || catSelect.value === '__new__') return;
            clearFeedback();
            if (newBox) newBox.classList.add('d-none');
            if (newInput) newInput.value = '';
            const selectedOption = catSelect.options[catSelect.selectedIndex];
            if (editInput && selectedOption) {
                editInput.value = selectedOption.textContent.trim();
            }
            if (editBox) editBox.classList.remove('d-none');
            if (editInput) editInput.focus();
        };

        const closeEditBox = function () {
            if (editBox) editBox.classList.add('d-none');
            if (editInput) editInput.value = '';
        };

        if (catSelect) {
            catSelect.addEventListener('change', function () {
                clearFeedback();
                if (catSelect.value === '__new__') {
                    openNewBox();
                } else {
                    if (newBox) newBox.classList.add('d-none');
                    if (newInput) newInput.value = '';
                    closeEditBox();
                    syncEditButton();
                }
            });
        }

        if (btnAdd) btnAdd.addEventListener('click', openNewBox);
        if (btnCancelNew) btnCancelNew.addEventListener('click', function () { clearFeedback(); closeNewBox(); });
        if (btnEdit) btnEdit.addEventListener('click', openEditBox);
        if (btnCancelEdit) btnCancelEdit.addEventListener('click', function () { clearFeedback(); closeEditBox(); });

        if (btnSaveNew) {
            btnSaveNew.addEventListener('click', function () {
                const name = newInput ? newInput.value.trim() : '';
                if (!name) {
                    showFeedback('Nama kategori baru wajib diisi.', true);
                    if (newInput) newInput.focus();
                    return;
                }
                const body = new URLSearchParams({
                    action: 'create',
                    name: name,
                    csrf_token: csrfInput ? csrfInput.value : ''
                });
                fetch(endpoint, { method: 'POST', body: body })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        if (!data.success) {
                            showFeedback(data.error || 'Gagal menambah kategori.', true);
                            return;
                        }
                        let opt = Array.from(catSelect.options).find(function (o) {
                            return o.value === String(data.id);
                        });
                        if (!opt) {
                            opt = document.createElement('option');
                            opt.value = String(data.id);
                            opt.textContent = data.name;
                            const newOpt = catSelect.querySelector('option[value="__new__"]');
                            catSelect.insertBefore(opt, newOpt);
                        } else {
                            opt.textContent = data.name;
                        }
                        catSelect.value = String(data.id);
                        if (newBox) newBox.classList.add('d-none');
                        if (newInput) newInput.value = '';
                        syncEditButton();
                        showFeedback('Kategori "' + data.name + '" ditambahkan dan dipilih.', false);
                    })
                    .catch(function () {
                        showFeedback('Terjadi kesalahan jaringan saat menyimpan kategori.', true);
                    });
            });
        }

        if (btnSaveEdit) {
            btnSaveEdit.addEventListener('click', function () {
                const catId = catSelect ? catSelect.value : '';
                const name = editInput ? editInput.value.trim() : '';
                if (!catId || catId === '__new__') {
                    showFeedback('Pilih kategori yang valid terlebih dahulu.', true);
                    return;
                }
                if (!name) {
                    showFeedback('Nama kategori tidak boleh kosong.', true);
                    if (editInput) editInput.focus();
                    return;
                }
                const body = new URLSearchParams({
                    action: 'update',
                    id: catId,
                    name: name,
                    csrf_token: csrfInput ? csrfInput.value : ''
                });
                fetch(endpoint, { method: 'POST', body: body })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        if (!data.success) {
                            showFeedback(data.error || 'Gagal memperbarui kategori.', true);
                            return;
                        }
                        const selectedOpt = catSelect.options[catSelect.selectedIndex];
                        if (selectedOpt) {
                            selectedOpt.textContent = data.name;
                        }
                        closeEditBox();
                        showFeedback('Nama kategori berhasil diubah menjadi "' + data.name + '".', false);
                    })
                    .catch(function () {
                        showFeedback('Terjadi kesalahan jaringan saat mengubah kategori.', true);
                    });
            });
        }

        syncEditButton();
    }

    // Tampilkan flyer peringatan lowongan kerja palsu selama 5 detik saat membuka beranda
    const fraudFlyerEl = document.getElementById('fraudWarningFlyerModal');
    if (fraudFlyerEl && window.bootstrap && window.bootstrap.Modal) {
        const flyerModal = new window.bootstrap.Modal(fraudFlyerEl);
        const countdownEl = document.getElementById('flyer-countdown');
        const progressBar = document.getElementById('flyer-progress-bar');

        let remaining = 5;
        let countdownTimer = null;
        let autoCloseTimer = null;

        fraudFlyerEl.addEventListener('shown.bs.modal', function () {
            if (progressBar) {
                progressBar.classList.add('is-running');
            }
            countdownTimer = setInterval(function () {
                remaining--;
                if (countdownEl && remaining >= 0) {
                    countdownEl.textContent = String(remaining);
                }
                if (remaining <= 0) {
                    clearInterval(countdownTimer);
                }
            }, 1000);

            autoCloseTimer = setTimeout(function () {
                flyerModal.hide();
            }, 5000);
        });

        fraudFlyerEl.addEventListener('hidden.bs.modal', function () {
            if (countdownTimer) clearInterval(countdownTimer);
            if (autoCloseTimer) clearTimeout(autoCloseTimer);
        });

        flyerModal.show();
    }
});
