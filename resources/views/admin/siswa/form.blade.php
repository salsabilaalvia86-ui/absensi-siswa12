@extends('layouts.app')

@php
    $editing = $siswaId !== null;
@endphp

@section('title', $editing ? 'Ubah Siswa' : 'Tambah Siswa')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3 fw-semibold">
                    {{ $editing ? 'Ubah' : 'Tambah' }} Data Siswa
                </div>
                <div class="card-body">
                    <form id="siswaForm" novalidate>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="nisn" class="form-label">NISN (10 digit)</label>
                                <input type="text" class="form-control" id="nisn" name="nisn"
                                       inputmode="numeric" maxlength="10" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="nama" class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control" id="nama" name="nama" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="kelas" class="form-label">Kelas</label>
                                <input type="text" class="form-control" id="kelas" name="kelas"
                                       list="daftarKelas" placeholder="Contoh: X IPA 1" required>
                                <datalist id="daftarKelas"></datalist>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="jenis_kelamin" class="form-label">Jenis Kelamin</label>
                                <select class="form-select" id="jenis_kelamin" name="jenis_kelamin" required>
                                    <option value="">Pilih...</option>
                                    <option value="L">Laki-laki</option>
                                    <option value="P">Perempuan</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="tanggal_lahir" class="form-label">Tanggal Lahir</label>
                                <input type="date" class="form-control" id="tanggal_lahir"
                                       name="tanggal_lahir">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="alamat" class="form-label">Alamat</label>
                            <textarea class="form-control" id="alamat" name="alamat" rows="2"></textarea>
                        </div>

                        <hr class="my-4">

                        <h2 class="h6 text-muted mb-3">Akun Login</h2>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label for="password" class="form-label">
                                    Password {{ $editing ? '(kosongkan jika tidak diubah)' : '' }}
                                </label>
                                <input type="password" class="form-control" id="password" name="password"
                                       {{ $editing ? '' : 'required' }} minlength="6"
                                       autocomplete="new-password">
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button class="btn btn-primary" type="submit">
                                Simpan
                            </button>
                            <a href="{{ route('admin.siswa.index') }}"
                               class="btn btn-outline-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const editing = @js($editing);

            const apiUrl = @js($editing ? route('api.admin.siswa.update', $siswaId) : route('api.admin.siswa.store'));
            const showUrl = @js($editing ? route('api.admin.siswa.show', $siswaId) : null);
            const optionsUrl = @js(route('api.admin.siswa.options'));
            const indexUrl = @js(route('admin.siswa.index'));

            const form = document.getElementById('siswaForm');
            const daftarKelas = document.getElementById('daftarKelas');

            async function init() {
                if (editing) {
                    form.querySelectorAll('input, select, textarea, button[type="submit"]').forEach((el) => {
                        el.disabled = true;
                    });
                }

                try {
                    const [optionsRes, detailRes] = await Promise.all([
                        Api.get(optionsUrl),
                        editing ? Api.get(showUrl) : Promise.resolve(null),
                    ]);

                    daftarKelas.innerHTML = (optionsRes.kelas_list || [])
                        .map((kelas) => `<option value="${Api.escape(kelas)}"></option>`)
                        .join('');

                    if (detailRes) {
                        const siswa = detailRes.data;
                        document.getElementById('nisn').value = siswa.nisn || '';
                        document.getElementById('nama').value = siswa.nama || '';
                        document.getElementById('kelas').value = siswa.kelas || '';
                        document.getElementById('jenis_kelamin').value = siswa.jenis_kelamin || '';
                        document.getElementById('tanggal_lahir').value = siswa.tanggal_lahir || '';
                        document.getElementById('alamat').value = siswa.alamat || '';
                        document.getElementById('email').value = siswa.email || '';

                        form.querySelectorAll('input, select, textarea, button[type="submit"]').forEach((el) => {
                            el.disabled = false;
                        });
                    }
                } catch (err) {
                    Api.alert(err.message, 'danger');
                }
            }

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                Api.clearFormErrors(form);
                Api.setSubmitting(form, true);

                const password = document.getElementById('password').value;
                const payload = {
                    nisn: document.getElementById('nisn').value.trim(),
                    nama: document.getElementById('nama').value.trim(),
                    kelas: document.getElementById('kelas').value.trim(),
                    jenis_kelamin: document.getElementById('jenis_kelamin').value,
                    tanggal_lahir: document.getElementById('tanggal_lahir').value || null,
                    alamat: document.getElementById('alamat').value.trim() || null,
                    email: document.getElementById('email').value.trim(),
                };

                if (!editing || password !== '') {
                    payload.password = password;
                }

                try {
                    const res = editing
                        ? await Api.put(apiUrl, payload)
                        : await Api.post(apiUrl, payload);

                    Api.flash(res.message, 'success');
                    window.location.href = indexUrl;
                } catch (err) {
                    Api.setSubmitting(form, false);
                    Api.showFormErrors(form, err);
                }
            });

            init();
        })();
    </script>
@endpush
