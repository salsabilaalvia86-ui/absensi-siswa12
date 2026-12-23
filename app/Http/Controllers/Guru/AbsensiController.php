<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AbsensiController extends Controller
{
    /**
     * Halaman daftar absensi milik guru (data dimuat lewat API).
     */
    public function index(Request $request): View
    {
        $this->guruAktif($request);

        return view('guru.absensi.index');
    }

    /**
     * Halaman form input absensi milik guru.
     */
    public function create(Request $request): View
    {
        $this->guruAktif($request);

        return view('guru.absensi.create');
    }

    /**
     * Halaman form ubah satu catatan absensi milik guru.
     */
    public function edit(Request $request, Absensi $absensi): View
    {
        $guru = $this->guruAktif($request);

        $pemilik = Jadwal::where('id', $absensi->jadwal_id)->value('guru_id');

        abort_if($pemilik !== $guru->id, Response::HTTP_FORBIDDEN, 'Anda tidak berhak mengubah absensi ini.');

        return view('guru.absensi.edit', ['absensiId' => $absensi->id]);
    }

    /**
     * Menyimpan absensi siswa sesuai jadwal milik guru.
     */
    public function store(Request $request)
    {
        $guru = $this->guruAktif($request);

        $validated = $request->validate([
            'jadwal_id' => 'required|exists:jadwal,id',
            'tanggal' => 'required|date',
            'status' => 'required|array',
            'status.*' => 'required|in:hadir,sakit,izin,alfa',
            'keterangan' => 'nullable|array',
            'keterangan.*' => 'nullable|string',
        ]);

        $jadwal = Jadwal::where('id', $validated['jadwal_id'])
            ->where('guru_id', $guru->id)
            ->firstOrFail();

        $siswa = Siswa::where('kelas', $jadwal->kelas)
            ->pluck('id')
            ->all();

        foreach ($validated['status'] as $siswaId => $status) {
            if (!in_array($siswaId, $siswa)) {
                continue;
            }

            Absensi::updateOrCreate(
                [
                    'jadwal_id' => $jadwal->id,
                    'siswa_id' => $siswaId,
                    'tanggal' => $validated['tanggal'],
                ],
                [
                    'status' => $status,
                    'keterangan' => $validated['keterangan'][$siswaId] ?? null,
                ]
            );
        }

        return back()->with('success', 'Absensi berhasil disimpan.');
    }

    /**
     * Memperbarui catatan absensi milik guru.
     */
    public function update(Request $request, Absensi $absensi)
    {
        $guru = $this->guruAktif($request);

        $pemilik = Jadwal::where('id', $absensi->jadwal_id)->value('guru_id');

        abort_if($pemilik !== $guru->id, Response::HTTP_FORBIDDEN, 'Anda tidak berhak mengubah absensi ini.');

        $validated = $request->validate([
            'status' => 'required|in:hadir,sakit,izin,alfa',
            'keterangan' => 'nullable|string',
        ]);

        $absensi->update($validated);

        return back()->with('success', 'Absensi berhasil diperbarui.');
    }

    /**
     * Menghapus catatan absensi milik guru.
     */
    public function destroy(Request $request, Absensi $absensi)
    {
        $guru = $this->guruAktif($request);

        $pemilik = Jadwal::where('id', $absensi->jadwal_id)->value('guru_id');

        abort_if($pemilik !== $guru->id, Response::HTTP_FORBIDDEN, 'Anda tidak berhak menghapus absensi ini.');

        $absensi->delete();

        return back()->with('success', 'Absensi berhasil dihapus.');
    }

    /**
     * Ambil profil guru dari user yang sedang login.
     */
    private function guruAktif(Request $request): Guru
    {
        $guru = $request->user()->profilGuru();

        abort_if($guru === null, Response::HTTP_FORBIDDEN, 'Akun ini belum terhubung dengan data guru.');

        return $guru;
    }
}
