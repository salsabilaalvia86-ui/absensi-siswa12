@extends('layouts.app')

@section('title', 'Data Guru')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h1 class="h3 mb-0">Data Guru</h1>
        <a href="{{ route('admin.guru.create') }}" class="btn btn-primary">
            Tambah Guru
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table id="guruTable" class="table table-hover align-middle w-100">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px">#</th>
                            <th>NIP</th>
                            <th>Nama</th>
                            <th>No. Telepon</th>
                            <th>Email</th>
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
            const apiIndex = @js(route('api.admin.guru.index'));
            const apiDestroyTemplate = @js(route('api.admin.guru.destroy', '__ID__'));
            const editTemplate = @js(route('admin.guru.edit', '__ID__'));

            const initial = new URLSearchParams(window.location.search);
            const tableEl = document.getElementById('guruTable');

            const dt = Api.dataTable(tableEl, {
                url: apiIndex,
                pageLength: 10,
                initialSearch: initial.get('q') || '',
                emptyText: 'Belum ada data guru.',
                searchPlaceholder: 'Cari nama, NIP, atau email...',
                columns: [
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        render: (_d, _t, _r, meta) =>
                            meta.settings._iDisplayStart + meta.row + 1,
                    },
                    {
                        data: 'nip',
                        name: 'nip',
                        render: (val) => `<code>${Api.escape(val)}</code>`,
                    },
                    {
                        data: 'nama',
                        name: 'nama',
                        render: (val) => Api.escape(val),
                    },
                    {
                        data: 'no_telepon',
                        name: 'no_telepon',
                        render: (val) => Api.escape(val || '-'),
                    },
                    {
                        data: 'email',
                        name: 'email',
                        render: (val) => Api.escape(val || '-'),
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
                        render: (_d, _t, guru) => `
                            <a href="${editTemplate.replace('__ID__', guru.id)}"
                               class="btn btn-sm btn-outline-warning">
                                Ubah
                            </a>
                            <button type="button"
                                    class="btn btn-sm btn-outline-danger js-delete"
                                    data-id="${guru.id}"
                                    data-label="${Api.escape(guru.nama)}">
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

                if (!confirm(`Hapus guru ${btn.dataset.label} beserta akun loginnya?`)) {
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
