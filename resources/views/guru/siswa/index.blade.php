@extends('layouts.app')

@section('title', 'Data Siswa')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h1 class="h3 mb-0">Siswa yang Diajar</h1>
        <span class="text-muted small">{{ $guru->nama }}</span>
    </div>

    <div class="card shadow-sm">
        <div class="card-body border-bottom">
            <form method="GET" action="{{ route('guru.siswa.index') }}" class="row g-2 align-items-center">
                <div class="col-md-3">
                    <select name="kelas" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Kelas</option>
                        @foreach ($kelasList as $kelas)
                            <option value="{{ $kelas }}" @selected(request('kelas') === $kelas)>{{ $kelas }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-auto">
                    <a href="{{ route('guru.siswa.index') }}" class="btn btn-sm btn-outline-secondary">Reset Filter</a>
                </div>
            </form>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="guruSiswaTable" class="table table-hover align-middle w-100">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px">#</th>
                            <th>NISN</th>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th>Jenis Kelamin</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($siswas as $siswa)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><code>{{ $siswa->nisn }}</code></td>
                                <td>{{ $siswa->nama }}</td>
                                <td><span class="badge text-bg-light text-dark">{{ $siswa->kelas }}</span></td>
                                <td>{{ $siswa->jenisKelaminLabel() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        Api.clientDataTable('#guruSiswaTable', {
            emptyText: 'Belum ada data siswa.',
            searchPlaceholder: 'Cari nama, NISN, atau kelas...',
            columnDefs: [{ targets: 0, orderable: false, searchable: false }],
        });
    </script>
@endpush
