@extends('layouts.app')

@php
    $editing = $jadwalId !== null;
@endphp

@section('title', $editing ? 'Ubah Jadwal' : 'Tambah Jadwal')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3 fw-semibold">
                    {{ $editing ? 'Ubah' : 'Tambah' }} Jadwal Pelajaran
                </div>
                <div class="card-body">
                    <form id="jadwalForm" novalidate>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="mapel_id" class="form-label">Mata Pelajaran</label>
                                <select class="form-select" id="mapel_id" name="mapel_id" required>
                                    <option value="">Memuat mapel...</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="guru_id" class="form-label">Guru Pengajar</label>
                                <select class="form-select" id="guru_id" name="guru_id" required>
                                    <option value="">Memuat guru...</option>
                                </select>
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
                                <label for="hari" class="form-label">Hari</label>
                                <select class="form-select" id="hari" name="hari" required>
                                    <option value="">Pilih hari...</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="jam_mulai" class="form-label">Jam Mulai</label>
                                <input type="time" class="form-control" id="jam_mulai"
                                    name="jam_mulai" required>
                            </div>
                        </div>

                        <div class="mb-4" style="max-width: 220px;">
                            <label for="jam_selesai" class="form-label">Jam Selesai</label>
                            <input type="time" class="form-control" id="jam_selesai"
                                name="jam_selesai" required>
                        </div>

                        <div class="d-flex gap-2">
                            <button class="btn btn-primary" type="submit">
                                Simpan
                            </button>
                            <a href="{{ route('admin.jadwal.index') }}" class="btn btn-outline-secondary">Batal</a>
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
            const apiUrl = @js($editing ? route('api.admin.jadwal.update', $jadwalId) : route('api.admin.jadwal.store'));
            const showUrl = @js($editing ? route('api.admin.jadwal.show', $jadwalId) : null);
            const optionsUrl = @js(route('api.admin.jadwal.options'));
            const indexUrl = @js(route('admin.jadwal.index'));

            const form = document.getElementById('jadwalForm');
            const mapelSelect = document.getElementById('mapel_id');
            const guruSelect = document.getElementById('guru_id');
            const hariSelect = document.getElementById('hari');
            const daftarKelas = document.getElementById('daftarKelas');

            async function init() {
                form.querySelectorAll('input, select, button[type="submit"]').forEach((el) => {
                    el.disabled = true;
                });

                try {
                    const [optionsRes, detailRes] = await Promise.all([
                        Api.get(optionsUrl),
                        editing ? Api.get(showUrl) : Promise.resolve(null),
                    ]);

                    mapelSelect.innerHTML = '<option value="">Pilih mapel...</option>'
                        + (optionsRes.mapel_list || [])
                            .map((m) => `<option value="${m.id}">${Api.escape(m.nama)}</option>`)
                            .join('');

                    guruSelect.innerHTML = '<option value="">Pilih guru...</option>'
                        + (optionsRes.guru_list || [])
                            .map((g) => `<option value="${g.id}">${Api.escape(g.nama)}</option>`)
                            .join('');

                    hariSelect.innerHTML = '<option value="">Pilih hari...</option>'
                        + (optionsRes.hari_list || [])
                            .map((h) => `<option value="${Api.escape(h)}">${Api.escape(h)}</option>`)
                            .join('');

                    daftarKelas.innerHTML = (optionsRes.kelas_list || [])
                        .map((k) => `<option value="${Api.escape(k)}"></option>`)
                        .join('');

                    if (detailRes) {
                        const jadwal = detailRes.data;
                        mapelSelect.value = String(jadwal.mapel_id);
                        guruSelect.value = String(jadwal.guru_id);
                        document.getElementById('kelas').value = jadwal.kelas || '';
                        hariSelect.value = jadwal.hari || '';
                        document.getElementById('jam_mulai').value = jadwal.jam_mulai || '';
                        document.getElementById('jam_selesai').value = jadwal.jam_selesai || '';
                    }

                    form.querySelectorAll('input, select, button[type="submit"]').forEach((el) => {
                        el.disabled = false;
                    });
                } catch (err) {
                    Api.alert(err.message, 'danger');
                }
            }

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                Api.clearFormErrors(form);
                Api.setSubmitting(form, true);

                const payload = {
                    mapel_id: mapelSelect.value ? Number(mapelSelect.value) : '',
                    guru_id: guruSelect.value ? Number(guruSelect.value) : '',
                    kelas: document.getElementById('kelas').value.trim(),
                    hari: hariSelect.value,
                    jam_mulai: document.getElementById('jam_mulai').value,
                    jam_selesai: document.getElementById('jam_selesai').value,
                };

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
