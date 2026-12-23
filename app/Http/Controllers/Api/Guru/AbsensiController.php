<?php

namespace App\Http\Controllers\Api\Guru;

use App\Http\Controllers\Controller;
use App\Http\Resources\AbsensiResource;
use App\Http\Resources\JadwalResource;
use App\Models\Absensi;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Siswa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class AbsensiController extends Controller
{
    /**
     * Daftar absensi yang pernah diinput guru, dengan filter.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'jadwal_id' => ['nullable', 'integer'],
            'tanggal' => ['nullable', 'date'],
            'status' => ['nullable', 'string'],
        ]);

        $guru = $this->guruAktif($request);
        $perPage = min(max($request->integer('per_page', 20), 1), 100);
        $sortable = [
            'tanggal' => 'absensi.tanggal',
            'jadwal_kelas' => 'jadwal.kelas',
            'mapel_nama' => 'mapel.nama',
            'jam_mulai' => 'jadwal.jam_mulai',
            'siswa_nama' => 'siswa.nama',
            'status' => 'absensi.status',
        ];
        $sortKey = $request->string('sort')->toString();
        $sortDir = $request->string('dir')->lower()->toString() === 'asc' ? 'asc' : 'desc';

        $absensis = Absensi::query()
            ->lengkap()
            ->where('jadwal.guru_id', $guru->id)
            ->when($request->filled('jadwal_id'), fn ($query) => $query->where('absensi.jadwal_id', $request->integer('jadwal_id')))
            ->when($request->filled('tanggal'), fn ($query) => $query->whereDate('absensi.tanggal', $request->date('tanggal')))
            ->when($request->filled('status'), fn ($query) => $query->where('absensi.status', $request->input('status')))
            ->when($request->filled('q'), function ($query) use ($request) {
                $kataKunci = '%'.$request->input('q').'%';

                $query->where(function ($query) use ($kataKunci) {
                    $query->where('siswa.nama', 'like', $kataKunci)
                        ->orWhere('siswa.nisn', 'like', $kataKunci)
                        ->orWhere('mapel.nama', 'like', $kataKunci)
                        ->orWhere('jadwal.kelas', 'like', $kataKunci)
                        ->orWhere('absensi.keterangan', 'like', $kataKunci);
                });
            })
            ->when(
                isset($sortable[$sortKey]),
                fn ($query) => $query->orderBy($sortable[$sortKey], $sortDir)->orderByDesc('absensi.id'),
                fn ($query) => $query->orderByDesc('absensi.tanggal')->orderByDesc('absensi.id'),
            )
            ->paginate($perPage)
            ->withQueryString();

        return AbsensiResource::collection($absensis)->additional([
            'filters' => [
                'jadwals' => JadwalResource::collection($this->jadwalList($guru))->resolve(),
                'status_list' => Absensi::STATUS,
            ],
        ]);
    }

    /**
     * Data form input absensi per jadwal milik guru dan tanggal.
     */
    public function form(Request $request): JsonResponse
    {
        $request->validate([
            'jadwal_id' => ['nullable', 'integer'],
            'tanggal' => ['nullable', 'date'],
        ]);

        $guru = $this->guruAktif($request);

        $tanggal = $request->filled('tanggal') ? $request->date('tanggal') : today();
        $tanggalString = $tanggal->toDateString();

        $selectedJadwal = null;
        $siswas = collect();
        $absensiAda = collect();

        if ($request->filled('jadwal_id')) {
            $selectedJadwal = Jadwal::query()
                ->lengkap()
                ->where('jadwal.id', $request->integer('jadwal_id'))
                ->where('jadwal.guru_id', $guru->id)
                ->first();

            if ($selectedJadwal !== null) {
                $siswas = Siswa::where('kelas', $selectedJadwal->kelas)->orderBy('nama')->get();

                $absensiAda = Absensi::where('jadwal_id', $selectedJadwal->id)
                    ->whereDate('tanggal', $tanggalString)
                    ->get()
                    ->keyBy('siswa_id');
            }
        }

        return response()->json([
            'jadwals' => JadwalResource::collection($this->jadwalList($guru))->resolve(),
            'selected_jadwal' => $selectedJadwal !== null ? (new JadwalResource($selectedJadwal))->resolve() : null,
            'tanggal' => $tanggalString,
            'tanggal_formatted' => $tanggal->format('d/m/Y'),
            'status_list' => Absensi::STATUS,
            'siswas' => $siswas->map(function (Siswa $siswa) use ($absensiAda): array {
                $absen = $absensiAda->get($siswa->id);

                return [
                    'id' => $siswa->id,
                    'nisn' => $siswa->nisn,
                    'nama' => $siswa->nama,
                    'status' => $absen?->status ?? 'hadir',
                    'keterangan' => $absen?->keterangan ?? '',
                ];
            })->values(),
        ]);
    }

    /**
     * Detail satu catatan absensi milik guru.
     */
    public function show(Request $request, Absensi $absensi): AbsensiResource
    {
        $this->pastikanMilikGuru($request, $absensi);

        $absensi = Absensi::query()
            ->lengkap()
            ->where('absensi.id', $absensi->id)
            ->firstOrFail();

        return new AbsensiResource($absensi);
    }

    /**
     * Simpan absensi satu jadwal milik guru untuk satu tanggal.
     */
    public function store(Request $request): JsonResponse
    {
        $guru = $this->guruAktif($request);

        $data = $request->validate([
            'jadwal_id' => ['required', 'exists:jadwal,id'],
            'tanggal' => ['required', 'date'],
            'status' => ['required', 'array', 'min:1'],
            'status.*' => ['required', Rule::in(array_keys(Absensi::STATUS))],
            'keterangan' => ['nullable', 'array'],
            'keterangan.*' => ['nullable', 'string', 'max:255'],
        ]);

        $jadwal = Jadwal::where('id', $data['jadwal_id'])
            ->where('guru_id', $guru->id)
            ->firstOrFail();

        $tanggal = Carbon::parse($data['tanggal'])->toDateString();

        $siswaIds = Siswa::where('kelas', $jadwal->kelas)
            ->whereIn('id', array_keys($data['status']))
            ->pluck('id');

        DB::transaction(function () use ($siswaIds, $jadwal, $tanggal, $data): void {
            foreach ($siswaIds as $siswaId) {
                Absensi::updateOrCreate(
                    [
                        'jadwal_id' => $jadwal->id,
                        'siswa_id' => $siswaId,
                        'tanggal' => $tanggal,
                    ],
                    [
                        'status' => $data['status'][$siswaId],
                        'keterangan' => $data['keterangan'][$siswaId] ?? null,
                    ],
                );
            }
        });

        return response()->json([
            'message' => 'Absensi berhasil disimpan.',
            'count' => $siswaIds->count(),
            'jadwal_id' => $jadwal->id,
            'tanggal' => $tanggal,
        ], Response::HTTP_CREATED);
    }

    /**
     * Perbarui satu catatan absensi milik guru.
     */
    public function update(Request $request, Absensi $absensi): JsonResponse
    {
        $this->pastikanMilikGuru($request, $absensi);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Absensi::STATUS))],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $absensi->update($data);

        $absensi = Absensi::query()
            ->lengkap()
            ->where('absensi.id', $absensi->id)
            ->firstOrFail();

        return response()->json([
            'message' => 'Absensi berhasil diperbarui.',
            'data' => new AbsensiResource($absensi),
        ]);
    }

    /**
     * Hapus satu catatan absensi milik guru.
     */
    public function destroy(Request $request, Absensi $absensi): JsonResponse
    {
        $this->pastikanMilikGuru($request, $absensi);

        $absensi->delete();

        return response()->json([
            'message' => 'Absensi berhasil dihapus.',
        ]);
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

    /**
     * Pastikan catatan absensi berasal dari jadwal milik guru yang login.
     */
    private function pastikanMilikGuru(Request $request, Absensi $absensi): void
    {
        $guru = $this->guruAktif($request);

        $pemilik = Jadwal::where('id', $absensi->jadwal_id)->value('guru_id');

        abort_if($pemilik !== $guru->id, Response::HTTP_FORBIDDEN, 'Anda tidak berhak mengubah absensi ini.');
    }

    /**
     * Daftar jadwal milik guru untuk dropdown.
     *
     * @return Collection<int, Jadwal>
     */
    private function jadwalList(Guru $guru): Collection
    {
        return Jadwal::query()
            ->lengkap()
            ->where('jadwal.guru_id', $guru->id)
            ->orderBy('jadwal.kelas')
            ->urut()
            ->get();
    }
}