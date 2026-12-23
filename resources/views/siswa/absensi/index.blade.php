@extends('layouts.app')

@section('title', 'Absensi Saya')

@section('content')
    <div class="mb-4">
        <h1 class="h3 mb-1">Absensi Saya</h1>
        <p class="text-muted mb-0">
            {{ $siswa->nama }} · Kelas {{ $siswa->kelas }}
        </p>
    </div>

    @php
        $kartu = [
            'hadir' => ['Hadir', 'success'],
            'sakit' => ['Sakit', 'warning'],
            'izin' => ['Izin', 'info'],
            'alfa' => ['Alfa', 'danger'],
        ];
    @endphp

    <div class="card shadow-sm mb-4">
        <div class="card-body text-center">
            <h2 class="display-5 fw-bold text-primary mb-1">
                {{ $rekap['persentase'] }}%
            </h2>
            <p class="text-muted mb-0">
                Kehadiran dari {{ $rekap['total'] }} pertemuan
            </p>
        </div>
    </div>

    <div class="row g-3 mb-4">
        @foreach ($kartu as $status => [$label, $warna])
            <div class="col-6 col-md-3">
                <div class="card shadow-sm h-100">
                    <div class="card-body text-center">
                        <h3 class="h2 fw-bold text-{{ $warna }} mb-1">
                            {{ $rekap[$status] }}
                        </h3>
                        <p class="text-muted mb-0">{{ $label }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h2 class="h5 mb-0">Riwayat Absensi</h2>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table id="siswaAbsensiTable" class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Tanggal</th>
                            <th>Mapel</th>
                            <th>Guru</th>
                            <th>Jam</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($absensis as $absensi)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td data-order="{{ $absensi->tanggal->format('Y-m-d') }}">
                                    {{ $absensi->tanggal->format('d/m/Y') }}
                                </td>
                                <td>{{ $absensi->mapel_nama }}</td>
                                <td>{{ $absensi->guru_nama }}</td>
                                <td>{{ $absensi->jadwalJam() }}</td>
                                <td>
                                    <span class="badge text-bg-{{ $absensi->badgeStatus() }}">
                                        {{ $absensi->statusLabel() }}
                                    </span>
                                </td>
                                <td>{{ $absensi->keterangan ?? '-' }}</td>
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
        Api.clientDataTable('#siswaAbsensiTable', {
            pageLength: 15,
            emptyText: 'Belum ada data absensi.',
            searchPlaceholder: 'Cari mapel, guru, atau status...',
            columnDefs: [{ targets: 0, orderable: false, searchable: false }],
        });
    </script>
@endpush
