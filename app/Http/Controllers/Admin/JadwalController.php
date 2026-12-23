<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class JadwalController extends Controller
{
    public function index(): View
    {
        return view('admin.jadwal.index');
    }

    public function create(): View
    {
        return view('admin.jadwal.form', ['jadwalId' => null]);
    }

    public function edit(Jadwal $jadwal): View
    {
        return view('admin.jadwal.form', ['jadwalId' => $jadwal->id]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mapel_id' => 'required|exists:mapel,id',
            'guru_id' => 'required|exists:guru,id',
            'kelas' => 'required|string',
            'hari' => 'required|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
        ]);

        // Periksa bentrok jadwal guru pada hari yang sama.
        $bentrok = Jadwal::where('guru_id', $validated['guru_id'])
            ->where('hari', $validated['hari'])
            ->where('jam_mulai', '<', $validated['jam_selesai'])
            ->where('jam_selesai', '>', $validated['jam_mulai'])
            ->exists();

        if ($bentrok) {
            return back()
                ->withErrors([
                    'jam_mulai' => 'Jadwal guru bentrok dengan jadwal yang sudah ada.',
                ])
                ->withInput();
        }

        Jadwal::create($validated);

        return redirect()
            ->route('admin.jadwal.index');
    }
}
