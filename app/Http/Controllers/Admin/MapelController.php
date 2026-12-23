<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Mapel;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MapelController extends Controller
{
    /**
     * Halaman daftar mata pelajaran (data dimuat lewat API).
     */
    public function index(): View
    {
        return view('admin.mapel.index');
    }

    /**
     * Halaman form tambah mata pelajaran.
     */
    public function create(): View
    {
        return view('admin.mapel.form', ['mapelId' => null]);
    }

    /**
     * Halaman form ubah mata pelajaran.
     */
    public function edit(Mapel $mapel): View
    {
        return view('admin.mapel.form', ['mapelId' => $mapel->id]);
    }

    /**
     * Menambahkan mata pelajaran.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:255', 'unique:mapel,kode'],
            'nama' => ['required', 'string', 'max:255'],
        ]);

        Mapel::create($validated);

        return redirect()->route('admin.mapel.index');
    }
    /**
 * Mengubah mata pelajaran.
 */
    public function update(Request $request, Mapel $mapel): RedirectResponse
     {
    $validated = $request->validate([
        'kode' => [
            'required',
            'string',
            'max:255',
            'unique:mapel,kode,' . $mapel->id,
        ],
        'nama' => ['required', 'string', 'max:255'],
    ]);

    $mapel->update($validated);

    return redirect()->route('admin.mapel.index');
     }
    /**
     * Menghapus mata pelajaran.
     */
    public function destroy(Mapel $mapel): RedirectResponse
    {
        if ($mapel->jadwal()->exists()) {
            return redirect()
                ->route('admin.mapel.index')
                ->with('error', 'Mata pelajaran tidak dapat dihapus karena masih digunakan dalam jadwal.');
        }

        $mapel->delete();

        return redirect()->route('admin.mapel.index');
    }
}
