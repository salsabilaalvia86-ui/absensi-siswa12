@extends('layouts.app')

@section('title', 'Ubah Absensi')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3 fw-semibold">Ubah Catatan Absensi</div>
                <div class="card-body">
                    <dl class="row mb-4">
                        <dt class="col-sm-4">Siswa</dt>
                        <dd class="col-sm-8" id="detailSiswa">Memuat...</dd>

                        <dt class="col-sm-4">Jadwal</dt>
                        <dd class="col-sm-8" id="detailJadwal">Memuat...</dd>

                        <dt class="col-sm-4">Guru</dt>
                        <dd class="col-sm-8" id="detailGuru">Memuat...</dd>

                        <dt class="col-sm-4">Tanggal</dt>
                        <dd class="col-sm-8" id="detailTanggal">Memuat...</dd>
                    </dl>

                    <form id="absensiEditForm" novalidate>
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status" required>
                                @foreach (\App\Models\Absensi::STATUS as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-4">
                            <label for="keterangan" class="form-label">Keterangan</label>
                            <input type="text" class="form-control" id="keterangan"
                                name="keterangan" placeholder="Opsional">
                        </div>

                        <div class="d-flex gap-2">
                            <button class="btn btn-primary" type="submit">
                                Simpan
                            </button>
                            <a href="{{ route('admin.absensi.index') }}" class="btn btn-outline-secondary">Batal</a>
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
            const showUrl = @js(route('api.admin.absensi.show', $absensiId));
            const updateUrl = @js(route('api.admin.absensi.update', $absensiId));
            const indexUrl = @js(route('admin.absensi.index'));

            const form = document.getElementById('absensiEditForm');
            const statusSelect = document.getElementById('status');
            const keteranganInput = document.getElementById('keterangan');

            async function init() {
                form.querySelectorAll('input, select, button[type="submit"]').forEach((el) => {
                    el.disabled = true;
                });

                try {
                    const res = await Api.get(showUrl);
                    const absensi = res.data;

                    document.getElementById('detailSiswa').innerHTML =
                        `${Api.escape(absensi.siswa_nama)} (<code>${Api.escape(absensi.siswa_nisn)}</code>)`;
                    document.getElementById('detailJadwal').innerHTML =
                        `${Api.escape(absensi.jadwal_kelas)} &mdash; ${Api.escape(absensi.mapel_nama)} (${Api.escape(absensi.jadwal_hari)}, ${Api.escape(absensi.jadwal_jam)})`;
                    document.getElementById('detailGuru').textContent = absensi.guru_nama || '-';
                    document.getElementById('detailTanggal').textContent =
                        absensi.tanggal_formatted || '-';

                    statusSelect.value = absensi.status || 'hadir';
                    keteranganInput.value = absensi.keterangan || '';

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

                try {
                    const res = await Api.put(updateUrl, {
                        status: statusSelect.value,
                        keterangan: keteranganInput.value.trim() || null,
                    });

                    Api.flash(res.message, 'success');
                    const data = res.data;
                    const qs = new URLSearchParams({
                        jadwal_id: String(data.jadwal_id),
                        tanggal: data.tanggal,
                    }).toString();
                    window.location.href = `${indexUrl}?${qs}`;
                } catch (err) {
                    Api.setSubmitting(form, false);
                    Api.showFormErrors(form, err);
                }
            });

            init();
        })();
    </script>
@endpush
