<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\MapelResource;
use App\Models\Jadwal;
use App\Models\Mapel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class MapelController extends Controller
{
    /**
     * Daftar mata pelajaran.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 10), 1), 100);
        $sortable = [
            'kode' => 'mapel.kode',
            'nama' => 'mapel.nama',
            'jadwal_count' => 'jadwal_count',
        ];
        $sortColumn = $sortable[$request->string('sort')->toString()] ?? 'mapel.kode';
        $sortDir = $request->string('dir')->lower()->toString() === 'desc' ? 'desc' : 'asc';

        $mapels = Mapel::query()
            ->leftJoin('jadwal', 'jadwal.mapel_id', '=', 'mapel.id')
            ->select('mapel.id', 'mapel.kode', 'mapel.nama', 'mapel.created_at', 'mapel.updated_at')
            ->selectRaw('count(jadwal.id) as jadwal_count')
            ->when($request->filled('q'), function ($query) use ($request) {
                $kataKunci = '%'.$request->input('q').'%';

                $query->where(function ($query) use ($kataKunci) {
                    $query->where('mapel.kode', 'like', $kataKunci)
                        ->orWhere('mapel.nama', 'like', $kataKunci);
                });
            })
            ->groupBy('mapel.id', 'mapel.kode', 'mapel.nama', 'mapel.created_at', 'mapel.updated_at')
            ->orderBy($sortColumn, $sortDir)
            ->paginate($perPage)
            ->withQueryString();

        return MapelResource::collection($mapels);
    }

    /**
     * Detail satu mata pelajaran.
     */
    public function show(Mapel $mapel): MapelResource
    {
        return new MapelResource($mapel);
    }

    /**
     * Simpan mata pelajaran baru.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:mapel,kode'],
            'nama' => ['required', 'string', 'max:255'],
        ]);

        $mapel = Mapel::create($data);

        return response()->json([
            'message' => 'Mata pelajaran berhasil ditambahkan.',
            'data' => new MapelResource($mapel),
        ], Response::HTTP_CREATED);
    }

    /**
     * Perbarui mata pelajaran.
     */
    public function update(Request $request, Mapel $mapel): JsonResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('mapel', 'kode')->ignore($mapel->id)],
            'nama' => ['required', 'string', 'max:255'],
        ]);

        $mapel->update($data);

        return response()->json([
            'message' => 'Mata pelajaran berhasil diperbarui.',
            'data' => new MapelResource($mapel->fresh()),
        ]);
    }

    /**
     * Hapus mata pelajaran.
     */
    public function destroy(Mapel $mapel): JsonResponse
    {
        if (Jadwal::where('mapel_id', $mapel->id)->exists()) {
            return response()->json([
                'message' => 'Mata pelajaran tidak bisa dihapus karena masih dipakai pada jadwal.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $mapel->delete();

        return response()->json([
            'message' => 'Mata pelajaran berhasil dihapus.',
        ]);
    }
}
