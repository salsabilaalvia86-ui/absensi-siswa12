@extends('layouts.app')

@section('title', 'Input Absensi')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h1 class="h3 mb-0">Input Absensi</h1>
        <a href="{{ route('admin.absensi.index') }}" class="btn btn-outline-secondary">
            Kembali
        </a>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form id="filterForm" class="row g-2 align-items-end">
                <div class="col-md-6">
                    <label for="jadwal_id" class="form-label">Jadwal</label>
                    <select name="jadwal_id" id="jadwal_id" class="form-select" required>
                        <option value="">Memuat jadwal...</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="tanggal" class="form-label">Tanggal</label>
                    <input type="date" class="form-control" id="tanggal" name="tanggal" required>
                </div>
                <div class="col-md-auto">
                    <button class="btn btn-primary" type="submit" id="btnLoadSiswa">
                        Tampilkan Siswa
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="infoBox" class="alert alert-info">
        Pilih jadwal dan tanggal terlebih dahulu, lalu klik <strong>Tampilkan Siswa</strong>.
    </div>

    <div id="absensiCard" class="card shadow-sm d-none">
        <div class="card-header bg-white py-3">
            <div class="fw-semibold" id="jadwalHeader"></div>
        </div>

        <form id="absensiForm" novalidate>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px">#</th>
                            <th>NISN</th>
                            <th>Nama Siswa</th>
                            <th style="width: 180px">Status</th>
                            <th style="width: 260px">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody id="siswaBody"></tbody>
                </table>
            </div>

            <div id="absensiFooter" class="card-footer bg-white d-flex flex-wrap gap-2 d-none">
                <button class="btn btn-primary" type="submit">
                    Simpan Absensi
                </button>
                <button class="btn btn-outline-success" type="button" id="tandaiHadir">
                    Tandai Semua Hadir
                </button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const formApiUrl = @js(route('api.admin.absensi.form'));
            const storeApiUrl = @js(route('api.admin.absensi.store'));
            const indexUrl = @js(route('admin.absensi.index'));

            const filterForm = document.getElementById('filterForm');
            const jadwalSelect = document.getElementById('jadwal_id');
            const tanggalInput = document.getElementById('tanggal');
            const infoBox = document.getElementById('infoBox');
            const absensiCard = document.getElementById('absensiCard');
            const jadwalHeader = document.getElementById('jadwalHeader');
            const siswaBody = document.getElementById('siswaBody');
            const absensiFooter = document.getElementById('absensiFooter');
            const absensiForm = document.getElementById('absensiForm');
            const tandaiHadirBtn = document.getElementById('tandaiHadir');

            let activeJadwalId = null;
            let activeTanggal = '';

            function renderJadwals(jadwals, selectedId) {
                const current = String(selectedId || '');
                jadwalSelect.innerHTML = '<option value="">Pilih jadwal...</option>'
                    + (jadwals || []).map((j) => `
                        <option value="${j.id}" ${String(j.id) === current ? 'selected' : ''}>
                            ${Api.escape(j.kelas)} &mdash; ${Api.escape(j.hari)}
                            ${Api.escape(j.jam)} &mdash; ${Api.escape(j.mapel_nama)} (${Api.escape(j.guru_nama)})
                        </option>
                    `).join('');
            }

            async function loadForm(jadwalId = '', tanggal = '') {
                Api.alert('');

                try {
                    const res = await Api.get(formApiUrl, { jadwal_id: jadwalId, tanggal });
                    renderJadwals(res.jadwals, jadwalId);
                    tanggalInput.value = res.tanggal || '';

                    const selected = res.selected_jadwal;

                    if (!selected) {
                        activeJadwalId = null;
                        activeTanggal = '';
                        absensiCard.classList.add('d-none');
                        infoBox.classList.remove('d-none');
                        return;
                    }

                    activeJadwalId = selected.id;
                    activeTanggal = res.tanggal;
                    Api.syncUrl({ jadwal_id: activeJadwalId, tanggal: activeTanggal });

                    infoBox.classList.add('d-none');
                    absensiCard.classList.remove('d-none');
                    jadwalHeader.innerHTML = `
                        ${Api.escape(selected.kelas)} &mdash; ${Api.escape(selected.mapel_nama)}
                        <span class="text-muted fw-normal">
                            (${Api.escape(selected.hari)}, ${Api.escape(selected.jam)} &middot;
                            ${Api.escape(selected.guru_nama)} &middot; ${Api.escape(res.tanggal_formatted)})
                        </span>
                    `;

                    const siswas = res.siswas || [];
                    const statusEntries = Object.entries(res.status_list || {});

                    if (siswas.length === 0) {
                        siswaBody.innerHTML = `
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Tidak ada siswa pada kelas ${Api.escape(selected.kelas)}.
                                </td>
                            </tr>
                        `;
                        absensiFooter.classList.add('d-none');
                    } else {
                        siswaBody.innerHTML = siswas.map((siswa, idx) => `
                            <tr data-siswa-id="${siswa.id}">
                                <td>${idx + 1}</td>
                                <td><code>${Api.escape(siswa.nisn)}</code></td>
                                <td>${Api.escape(siswa.nama)}</td>
                                <td>
                                    <select class="form-select form-select-sm js-status" required>
                                        ${statusEntries.map(([val, label]) => `
                                            <option value="${Api.escape(val)}" ${siswa.status === val ? 'selected' : ''}>
                                                ${Api.escape(label)}
                                            </option>
                                        `).join('')}
                                    </select>
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm js-keterangan"
                                           value="${Api.escape(siswa.keterangan || '')}" placeholder="Opsional">
                                </td>
                            </tr>
                        `).join('');
                        absensiFooter.classList.remove('d-none');
                    }
                } catch (err) {
                    Api.alert(err.message, 'danger');
                }
            }

            filterForm.addEventListener('submit', (e) => {
                e.preventDefault();

                if (!jadwalSelect.value || !tanggalInput.value) {
                    Api.alert('Pilih jadwal dan tanggal terlebih dahulu.', 'warning');
                    return;
                }

                loadForm(jadwalSelect.value, tanggalInput.value);
            });

            tandaiHadirBtn.addEventListener('click', () => {
                siswaBody.querySelectorAll('.js-status').forEach((select) => {
                    select.value = 'hadir';
                });
            });

            absensiForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                Api.clearFormErrors(absensiForm);
                Api.setSubmitting(absensiForm, true);

                const status = {};
                const keterangan = {};

                siswaBody.querySelectorAll('tr[data-siswa-id]').forEach((row) => {
                    const id = row.dataset.siswaId;
                    status[id] = row.querySelector('.js-status').value;
                    const ket = row.querySelector('.js-keterangan').value.trim();
                    keterangan[id] = ket === '' ? null : ket;
                });

                try {
                    const res = await Api.post(storeApiUrl, {
                        jadwal_id: activeJadwalId,
                        tanggal: activeTanggal,
                        status,
                        keterangan,
                    });

                    Api.flash(res.message, 'success');
                    const qs = new URLSearchParams({
                        jadwal_id: String(res.jadwal_id),
                        tanggal: res.tanggal,
                    }).toString();

                    window.location.href = `${indexUrl}?${qs}`;
                } catch (err) {
                    Api.setSubmitting(absensiForm, false);
                    Api.showFormErrors(absensiForm, err);
                }
            });

            const initial = new URLSearchParams(window.location.search);
            loadForm(initial.get('jadwal_id') || '', initial.get('tanggal') || '');
        })();
    </script>
@endpush
