@extends('layouts.app')

@php
    $editing = $mapelId !== null;
@endphp

@section('title', $editing ? 'Ubah Mapel' : 'Tambah Mapel')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3 fw-semibold">
                    {{ $editing ? 'Ubah' : 'Tambah' }} Mata Pelajaran
                </div>
                <div class="card-body">
                    <form id="mapelForm" novalidate>
                        <div class="mb-3">
                            <label for="kode" class="form-label">Kode</label>
                            <input type="text" class="form-control" id="kode" name="kode"
                                   placeholder="Contoh: MAT-01" required>
                        </div>

                        <div class="mb-4">
                            <label for="nama" class="form-label">Nama Mata Pelajaran</label>
                            <input type="text" class="form-control" id="nama" name="nama"
                                   placeholder="Contoh: Matematika" required>
                        </div>

                        <div class="d-flex gap-2">
                            <button class="btn btn-primary" type="submit">
                                Simpan
                            </button>
                            <a href="{{ route('admin.mapel.index') }}" class="btn btn-outline-secondary">Batal</a>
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
            const apiUrl = @js($editing ? route('api.admin.mapel.update', $mapelId) : route('api.admin.mapel.store'));
            const showUrl = @js($editing ? route('api.admin.mapel.show', $mapelId) : null);
            const indexUrl = @js(route('admin.mapel.index'));

            const form = document.getElementById('mapelForm');
            const kodeInput = document.getElementById('kode');
            const namaInput = document.getElementById('nama');

            async function init() {
                if (!editing) {
                    return;
                }

                form.querySelectorAll('input, button[type="submit"]').forEach((el) => {
                    el.disabled = true;
                });

                try {
                    const res = await Api.get(showUrl);
                    const mapel = res.data;
                    kodeInput.value = mapel.kode || '';
                    namaInput.value = mapel.nama || '';
                    form.querySelectorAll('input, button[type="submit"]').forEach((el) => {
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

                try {
                    const payload = {
                        kode: kodeInput.value.trim(),
                        nama: namaInput.value.trim(),
                    };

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
