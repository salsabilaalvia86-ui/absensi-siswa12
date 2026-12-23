<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\JadwalResource;
use App\Models\Absensi;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Mapel;
use App\Models\Siswa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class JadwalController extends Controller
{
    /**
     * Daftar jadwal pelajaran.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'hari' => ['nullable', 'string'],
            'kelas' => ['nullable', 'string'],
        ]);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $sortable = [
            'hari' => 'jadwal.hari',
            'jam_mulai' => 'jadwal.jam_mulai',
            'kelas' => 'jadwal.kelas',
            'mapel_nama' => 'mapel.nama',
            'guru_nama' => 'guru.nama',
        ];
        $sortKey = $request->string('sort')->toString();
        $sortDir = $request->string('dir')->lower()->toString() === 'desc' ? 'desc' : 'asc';

        $jadwals = Jadwal::query()
            ->lengkap()
            ->when($request->filled('hari'), fn ($query) => $query->where('jadwal.hari', $request->input('hari')))
            ->when($request->filled('kelas'), fn ($query) => $query->where('jadwal.kelas', $request->input('kelas')))
            ->when($request->filled('q'), function ($query) use ($request) {
                $kataKunci = '%'.$request->input('q').'%';

                $query->where(function ($query) use ($kataKunci) {
                    $query->where('jadwal.kelas', 'like', $kataKunci)
                        ->orWhere('jadwal.hari', 'like', $kataKunci)
                        ->orWhere('mapel.nama', 'like', $kataKunci)
                        ->orWhere('guru.nama', 'like', $kataKunci);
                });
            })
            ->when(
                isset($sortable[$sortKey]),
                fn ($query) => $query->orderBy($sortable[$sortKey], $sortDir)->orderBy('jadwal.jam_mulai'),
                fn ($query) => $query->urut(),
            )
            ->paginate($perPage)
            ->withQueryString();

        return JadwalResource::collection($jadwals)->additional([
            'filters' => [
                'kelas_list' => $this->kelasList()->values(),
                'hari_list' => Jadwal::HARI,
            ],
        ]);
    }

    /**
     * Opsi pilihan untuk form jadwal.
     */
    public function options(): JsonResponse
    {
        return response()->json([
            'mapel_list' => Mapel::query()->orderBy('nama')->get(['id', 'kode', 'nama']),
            'guru_list' => Guru::query()->orderBy('nama')->get(['id', 'nip', 'nama']),
            'kelas_list' => $this->kelasList()->values(),
            'hari_list' => Jadwal::HARI,
        ]);
    }

    /**
     * Detail satu jadwal pelajaran.
     */
    public function show(Jadwal $jadwal): JadwalResource
    {
        $jadwal = Jadwal::query()
            ->lengkap()
            ->where('jadwal.id', $jadwal->id)
            ->firstOrFail();

        return new JadwalResource($jadwal);
    }

    /**
     * Simpan jadwal baru.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validatedData($request);

        $jadwal = Jadwal::create($data);
        $jadwal = Jadwal::query()->lengkap()->where('jadwal.id', $jadwal->id)->firstOrFail();

        return response()->json([
            'message' => 'Jadwal berhasil ditambahkan.',
            'data' => new JadwalResource($jadwal),
        ], Response::HTTP_CREATED);
    }

    /**
     * Perbarui jadwal.
     */
    public function update(Request $request, Jadwal $jadwal): JsonResponse
    {
        $data = $this->validatedData($request, $jadwal);

        $jadwal->update($data);
        $jadwal = Jadwal::query()->lengkap()->where('jadwal.id', $jadwal->id)->firstOrFail();

        return response()->json([
            'message' => 'Jadwal berhasil diperbarui.',
            'data' => new JadwalResource($jadwal),
        ]);
    }

    /**
     * Hapus jadwal.
     */
    public function destroy(Jadwal $jadwal): JsonResponse
    {
        if (Absensi::where('jadwal_id', $jadwal->id)->exists()) {
            return response()->json([
                'message' => 'Jadwal tidak bisa dihapus karena sudah memiliki data absensi.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $jadwal->delete();

        return response()->json([
            'message' => 'Jadwal berhasil dihapus.',
        ]);
    }

    /**
     * Validasi data jadwal termasuk cek bentrok guru dan kelas.
     *
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?Jadwal $jadwal = null): array
    {
        $data = $request->validate([
            'mapel_id' => ['required', 'exists:mapel,id'],
            'guru_id' => ['required', 'exists:guru,id'],
            'kelas' => ['required', 'string', 'max:50'],
            'hari' => ['required', Rule::in(Jadwal::HARI)],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
        ]);

        $bentrokGuru = Jadwal::query()
            ->where('guru_id', $data['guru_id'])
            ->where('hari', $data['hari'])
            ->where('jam_mulai', $data['jam_mulai'])
            ->when($jadwal !== null, fn ($query) => $query->whereKeyNot($jadwal->id))
            ->exists();

        if ($bentrokGuru) {
            throw ValidationException::withMessages([
                'jam_mulai' => 'Guru sudah memiliki jadwal lain pada hari dan jam tersebut.',
            ]);
        }

        $bentrokKelas = Jadwal::query()
            ->where('kelas', $data['kelas'])
            ->where('hari', $data['hari'])
            ->where('jam_mulai', $data['jam_mulai'])
            ->when($jadwal !== null, fn ($query) => $query->whereKeyNot($jadwal->id))
            ->exists();

        if ($bentrokKelas) {
            throw ValidationException::withMessages([
                'jam_mulai' => 'Kelas sudah memiliki jadwal lain pada hari dan jam tersebut.',
            ]);
        }

        return $data;
    }

    /**
     * Daftar kelas yang tersedia (dari data siswa dan jadwal).
     *
     * @return Collection<int, string>
     */
    private function kelasList(): Collection
    {
        return Siswa::query()
            ->distinct()
            ->orderBy('kelas')
            ->pluck('kelas')
            ->merge(Jadwal::query()->distinct()->pluck('kelas'))
            ->unique()
            ->sort()
            ->values();
    }
}
