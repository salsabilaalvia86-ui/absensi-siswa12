@extends('layouts.app')

@section('title', 'Data Jadwal')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h1 class="h3 mb-0">Jadwal Pelajaran</h1>
        <a href="{{ route('admin.jadwal.create') }}" class="btn btn-primary">
            Tambah Jadwal
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body border-bottom">
            <div class="row g-2 align-items-center">
                <div class="col-md-3">
                    <select id="filterHari" name="hari" class="form-select form-select-sm">
                        <option value="">Semua Hari</option>
                        @foreach (\App\Models\Jadwal::HARI as $hari)
                            <option value="{{ $hari }}">{{ $hari }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select id="filterKelas" name="kelas" class="form-select form-select-sm">
                        <option value="">Semua Kelas</option>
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
                <table id="jadwalTable" class="table table-hover align-middle w-100">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px">#</th>
                            <th>Hari</th>
                            <th>Jam</th>
                            <th>Kelas</th>
                            <th>Mapel</th>
                            <th>Guru</th>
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
            const apiIndex = @js(route('api.admin.jadwal.index'));
            const apiDestroyTemplate = @js(route('api.admin.jadwal.destroy', '__ID__'));
            const editTemplate = @js(route('admin.jadwal.edit', '__ID__'));

            const filterHari = document.getElementById('filterHari');
            const filterKelas = document.getElementById('filterKelas');
            const resetBtn = document.getElementById('resetFilter');
            const tableEl = document.getElementById('jadwalTable');

            const initial = new URLSearchParams(window.location.search);
            filterHari.value = initial.get('hari') || '';
            let selectedKelas = initial.get('kelas') || '';

            function renderKelasOptions(kelasList) {
                const current = selectedKelas;
                filterKelas.innerHTML = '<option value="">Semua Kelas</option>'
                    + (kelasList || []).map((kelas) => `
                        <option value="${Api.escape(kelas)}" ${kelas === current ? 'selected' : ''}>
                            ${Api.escape(kelas)}
                        </option>
                    `).join('');
            }

            const dt = Api.dataTable(tableEl, {
                url: apiIndex,
                pageLength: 15,
                initialSearch: initial.get('q') || '',
                emptyText: 'Belum ada data jadwal.',
                searchPlaceholder: 'Cari mapel, guru, kelas, atau hari...',
                extraParams: () => ({
                    hari: filterHari.value,
                    kelas: selectedKelas,
                }),
                onResponse: (res) => {
                    renderKelasOptions(res.filters?.kelas_list);
                    Api.syncUrl({ hari: filterHari.value, kelas: selectedKelas });
                },
                columns: [
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        render: (_d, _t, _r, meta) => meta.settings._iDisplayStart + meta.row + 1,
                    },
                    {
                        data: 'hari',
                        name: 'hari',
                        render: (_val, _t, jadwal) => `<span class="badge text-bg-${Api.escape(jadwal.badge_hari)}">${Api.escape(jadwal.hari)}</span>`,
                    },
                    {
                        data: 'jam',
                        name: 'jam_mulai',
                        render: (val) => Api.escape(val),
                    },
                    {
                        data: 'kelas',
                        name: 'kelas',
                        render: (val) => Api.escape(val),
                    },
                    {
                        data: 'mapel_nama',
                        name: 'mapel_nama',
                        render: (val) => Api.escape(val),
                    },
                    {
                        data: 'guru_nama',
                        name: 'guru_nama',
                        render: (val) => Api.escape(val),
                    },
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        className: 'text-end text-nowrap',
                        render: (_d, _t, jadwal) => `
                            <a href="${editTemplate.replace('__ID__', jadwal.id)}" class="btn btn-sm btn-outline-warning">
                                Ubah
                            </a>
                            <button type="button" class="btn btn-sm btn-outline-danger js-delete"
                                    data-id="${jadwal.id}"
                                    data-label="${Api.escape(`${jadwal.mapel_nama} kelas ${jadwal.kelas} hari ${jadwal.hari}`)}">
                                Hapus
                            </button>
                        `,
                    },
                ],
            });

            filterHari.addEventListener('change', () => dt.ajax.reload());
            filterKelas.addEventListener('change', () => {
                selectedKelas = filterKelas.value;
                dt.ajax.reload();
            });

            resetBtn.addEventListener('click', () => {
                filterHari.value = '';
                selectedKelas = '';
                filterKelas.value = '';
                dt.search('').draw();
            });

            tableEl.addEventListener('click', async (e) => {
                const btn = e.target.closest('.js-delete');

                if (!btn) {
                    return;
                }

                if (!confirm(`Hapus jadwal ${btn.dataset.label}?`)) {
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
