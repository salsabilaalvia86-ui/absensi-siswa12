<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AbsensiController extends Controller
{
    /**
     * Halaman daftar absensi (data dimuat lewat API).
     */
    public function index(): View
    {
        return view('admin.absensi.index');
    }

    /**
     * Halaman form input absensi per jadwal dan tanggal.
     */
    public function create(): View
    {
        return view('admin.absensi.create');
    }

    /**
     * Halaman form ubah satu catatan absensi.
     */
    public function edit(Absensi $absensi): View
    {
        return view('admin.absensi.edit', ['absensiId' => $absensi->id]);
    }

    /**
     * Menyimpan absensi siswa oleh admin.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'jadwal_id' => 'required|exists:jadwal,id',
            'tanggal' => 'required|date',
            'status' => 'required|array',
            'status.*' => 'required|in:hadir,sakit,izin,alfa',
        ]);

        foreach ($validated['status'] as $siswaId => $status) {
            Absensi::updateOrCreate(
                [
                    'jadwal_id' => $validated['jadwal_id'],
                    'siswa_id' => $siswaId,
                    'tanggal' => $validated['tanggal'],
                ],
                [
                    'status' => $status,
                ]
            );
        }

        return back()->with('success', 'Absensi berhasil disimpan.');
    }
}
