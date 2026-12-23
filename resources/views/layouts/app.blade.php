<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name'))</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/datatables.net-bs5@2.2.2/css/dataTables.bootstrap5.min.css" rel="stylesheet">

    @stack('styles')
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="{{ url('/') }}">
            {{ config('app.name') }}
        </a>

        <div class="navbar-nav me-auto">
            @auth
                @if (auth()->user()->isAdmin())
                    <a class="nav-link" href="{{ route('admin.dashboard') }}">Dashboard</a>
                    <a class="nav-link" href="{{ route('admin.jadwal.index') }}">Jadwal</a>
                    <a class="nav-link" href="{{ route('admin.mapel.index') }}">Mapel</a>
                    <a class="nav-link" href="{{ route('admin.guru.index') }}">Guru</a>
                    <a class="nav-link" href="{{ route('admin.siswa.index') }}">Siswa</a>
                    <a class="nav-link" href="{{ route('admin.absensi.index') }}">Absensi</a>

                @elseif (auth()->user()->isGuru())
                    <a class="nav-link" href="{{ route('guru.dashboard') }}">Dashboard</a>
                    <a class="nav-link" href="{{ route('guru.jadwal.index') }}">Jadwal</a>
                    <a class="nav-link" href="{{ route('guru.mapel.index') }}">Mapel</a>
                    <a class="nav-link" href="{{ route('guru.siswa.index') }}">Siswa</a>
                    <a class="nav-link" href="{{ route('guru.absensi.index') }}">Absensi</a>

                @else
                    <a class="nav-link" href="{{ route('siswa.jadwal.index') }}">Jadwal</a>
                    <a class="nav-link" href="{{ route('siswa.mapel.index') }}">Mapel</a>
                    <a class="nav-link" href="{{ route('siswa.absensi.index') }}">Absensi</a>
                @endif
            @else
                <a class="nav-link" href="{{ route('ortu.cek-absensi') }}">Cek Absensi Anak</a>
            @endauth
        </div>

        <div class="d-flex align-items-center gap-3 text-white">
            @auth
                <span>
                    {{ auth()->user()->name }}
                    ({{ ucfirst(auth()->user()->role) }})
                </span>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm">
                        Keluar
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn btn-outline-light btn-sm">
                    Masuk
                </a>
            @endauth
        </div>
    </div>
</nav>

<main class="container py-4">

    <div id="api-alert"></div>

    @include('partials.flash')
    @include('partials.errors')

    @yield('content')

</main>

<footer class="text-center text-muted py-3">
    {{ config('app.name') }} · Sistem Absensi Siswa
</footer>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/datatables.net@2.2.2/js/dataTables.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/datatables.net-bs5@2.2.2/js/dataTables.bootstrap5.min.js"></script>

<script src="{{ asset('js/api.js') }}"></script>

@stack('scripts')

</body>
</html>
