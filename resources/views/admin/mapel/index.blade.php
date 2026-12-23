@extends('layouts.app')

@section('title', 'Data Mapel')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h1 class="h3 mb-0">Mata Pelajaran</h1>

        <a href="{{ route('admin.mapel.create') }}" class="btn btn-primary">
            Tambah Mapel
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table id="mapelTable" class="table table-hover align-middle w-100">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px">#</th>
                            <th>Kode</th>
                            <th>Nama Mapel</th>
                            <th>Dibuat</th>
                            <th class="text-center">Jadwal</th>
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
            const apiIndex = {{ Illuminate\Support\Js::from(route('api.admin.mapel.index')) }};
            const apiDestroyTemplate = {{ Illuminate\Support\Js::from(route('api.admin.mapel.destroy', '__ID__')) }};
            const editTemplate = {{ Illuminate\Support\Js::from(route('admin.mapel.edit', '__ID__')) }};

            const initial = new URLSearchParams(window.location.search);
            const tableEl = document.getElementById('mapelTable');

            const dt = Api.dataTable(tableEl, {
                url: apiIndex,
                pageLength: 10,
                initialSearch: initial.get('q') || '',
                emptyText: 'Belum ada data mapel.',
                searchPlaceholder: 'Cari kode atau nama mapel...',
                columns: [
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        render: (_d, _t, _r, meta) =>
                            meta.settings._iDisplayStart + meta.row + 1,
                    },
                    {
                        data: 'kode',
                        name: 'kode',
                        render: (val) => `<code>${Api.escape(val)}</code>`,
                    },
                    {
                        data: 'nama',
                        name: 'nama',
                        render: (val) => Api.escape(val),
                    },
                    {
                        data: 'created_at',
                        name: 'created_at',
                        render: (val) => val
                            ? new Date(val).toLocaleDateString('id-ID')
                            : '-',
                    },
                    {
                        data: 'jadwal_count',
                        name: 'jadwal_count',
                        className: 'text-center',
                        render: (val) => Api.escape(val ?? 0),
                    },
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        className: 'text-end text-nowrap',
                        render: (_d, _t, mapel) => `
                            <a href="${editTemplate.replace('__ID__', mapel.id)}"
                               class="btn btn-sm btn-outline-warning">
                                Ubah
                            </a>

                            <button type="button"
                                    class="btn btn-sm btn-outline-danger js-delete"
                                    data-id="${mapel.id}"
                                    data-label="${Api.escape(mapel.nama)}">
                                Hapus
                            </button>
                        `,
                    },
                ],
            });

            tableEl.addEventListener('click', async (e) => {
                const btn = e.target.closest('.js-delete');

                if (!btn) {
                    return;
                }

                if (!confirm(`Hapus mapel ${btn.dataset.label}?`)) {
                    return;
                }

                btn.disabled = true;

                try {
                    const res = await Api.delete(
                        apiDestroyTemplate.replace('__ID__', btn.dataset.id)
                    );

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
