@extends('layouts.app')

@section('title', 'Absensi')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h1 class="h3 mb-0">Absensi</h1>
        <a href="{{ route('guru.absensi.create') }}" class="btn btn-primary">
            Input Absensi
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body border-bottom">
            <div class="row g-2 align-items-center">
                <div class="col-md-5">
                    <select id="filterJadwal" name="jadwal_id" class="form-select form-select-sm">
                        <option value="">Semua Jadwal</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="date" class="form-control form-control-sm" id="filterTanggal"
                           name="tanggal">
                </div>
                <div class="col-md-2">
                    <select id="filterStatus" name="status" class="form-select form-select-sm">
                        <option value="">Semua Status</option>
                        @foreach (\App\Models\Absensi::STATUS as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-auto">
                    <button class="btn btn-sm btn-outline-secondary" type="button"
                            id="resetFilter">Reset Filter</button>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="guruAbsensiTable" class="table table-hover align-middle w-100">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px">#</th>
                            <th>Tanggal</th>
                            <th>Kelas</th>
                            <th>Mapel</th>
                            <th>Jam</th>
                            <th>Siswa</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const apiIndex = @js(route('api.guru.absensi.index'));
            const apiDestroyTemplate = @js(route('api.guru.absensi.destroy', '__ID__'));
            const editTemplate = @js(route('guru.absensi.edit', '__ID__'));

            const filterJadwal = document.getElementById('filterJadwal');
            const filterTanggal = document.getElementById('filterTanggal');
            const filterStatus = document.getElementById('filterStatus');
            const resetBtn = document.getElementById('resetFilter');
            const tableEl = document.getElementById('guruAbsensiTable');

            const initial = new URLSearchParams(window.location.search);
            let selectedJadwalId = initial.get('jadwal_id') || '';
            filterTanggal.value = initial.get('tanggal') || '';
            filterStatus.value = initial.get('status') || '';

            function renderJadwalOptions(jadwals) {
                const current = String(selectedJadwalId);
                filterJadwal.innerHTML = '<option value="">Semua Jadwal</option>'
                    + (jadwals || []).map((j) => `
                        <option value="${j.id}" ${String(j.id) === current ? 'selected' : ''}>
                            ${Api.escape(j.kelas)} &mdash; ${Api.escape(j.hari)} ${Api.escape(j.jam)} &mdash; ${Api.escape(j.mapel_nama)}
                        </option>
                    `).join('');
            }

            const dt = Api.dataTable(tableEl, {
                url: apiIndex,
                pageLength: 20,
                initialSearch: initial.get('q') || '',
                emptyText: 'Belum ada data absensi.',
                searchPlaceholder: 'Cari siswa, NISN, mapel, kelas...',
                extraParams: () => ({
                    jadwal_id: selectedJadwalId,
                    tanggal: filterTanggal.value,
                    status: filterStatus.value,
                }),
                onResponse: (res) => {
                    renderJadwalOptions(res.filters?.jadwals);
                    Api.syncUrl({
                        jadwal_id: selectedJadwalId,
                        tanggal: filterTanggal.value,
                        status: filterStatus.value,
                    });
                },
                columns: [
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        render: (_d, _t, _r, meta) => meta.settings._iDisplayStart + meta.row + 1,
                    },
                    {
                        data: 'tanggal_formatted',
                        name: 'tanggal',
                        render: (val) => Api.escape(val),
                    },
                    {
                        data: 'jadwal_kelas',
                        name: 'jadwal_kelas',
                        render: (val) => `<span class="badge text-bg-light text-dark">${Api.escape(val)}</span>`,
                    },
                    {
                        data: 'mapel_nama',
                        name: 'mapel_nama',
                        render: (val) => Api.escape(val),
                    },
                    {
                        data: 'jadwal_jam',
                        name: 'jam_mulai',
                        render: (val) => Api.escape(val),
                    },
                    {
                        data: 'siswa_nama',
                        name: 'siswa_nama',
                        render: (val) => Api.escape(val),
                    },
                    {
                        data: 'status',
                        name: 'status',
                        render: (_val, _t, absensi) => `<span class="badge text-bg-${Api.escape(absensi.badge_status)}">${Api.escape(absensi.status_label)}</span>`,
                    },
                    {
                        data: 'keterangan',
                        orderable: false,
                        render: (val) => Api.escape(val || '-'),
                    },
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        className: 'text-end text-nowrap',
                        render: (_d, _t, absensi) => `
                            <a href="${editTemplate.replace('__ID__', absensi.id)}" class="btn btn-sm btn-outline-warning">
                                Ubah
                            </a>
                            <button type="button" class="btn btn-sm btn-outline-danger js-delete"
                                    data-id="${absensi.id}"
                                    data-label="${Api.escape(`${absensi.siswa_nama} tanggal ${absensi.tanggal_formatted}`)}">
                                Hapus
                            </button>
                        `,
                    },
                ],
            });

            filterJadwal.addEventListener('change', () => {
                selectedJadwalId = filterJadwal.value;
                dt.ajax.reload();
            });
            filterTanggal.addEventListener('change', () => dt.ajax.reload());
            filterStatus.addEventListener('change', () => dt.ajax.reload());

            resetBtn.addEventListener('click', () => {
                selectedJadwalId = '';
                filterJadwal.value = '';
                filterTanggal.value = '';
                filterStatus.value = '';
                dt.search('').draw();
            });

            tableEl.addEventListener('click', async (e) => {
                const btn = e.target.closest('.js-delete');

                if (!btn) {
                    return;
                }

                if (!confirm(`Hapus catatan absensi ${btn.dataset.label}?`)) {
                    return;
                }

                btn.disabled = true;

                try {
                    const res = await Api.delete(apiDestroyTemplate.replace('__ID__', btn.dataset.id));
                    Api.alert(res.message, 'success');
                    dt.ajax.reload(null, false);
                } catch (err) {
                    btn.disabled = false;
                    Api.alert(err.message, 'danger');
                }
            });
        })();
    </script>
@endpush
