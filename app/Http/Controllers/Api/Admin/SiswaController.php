<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\SiswaResource;
use App\Models\Absensi;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class SiswaController extends Controller
{
    /**
     * Daftar siswa.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 10), 1), 100);
        $sortable = [
            'nisn' => 'siswa.nisn',
            'nama' => 'siswa.nama',
            'kelas' => 'siswa.kelas',
            'jenis_kelamin' => 'siswa.jenis_kelamin',
            'email' => 'user.email',
            'absensi_count' => 'absensi_count',
        ];
        $sortKey = $request->string('sort')->toString();
        $sortDir = $request->string('dir')->lower()->toString() === 'desc' ? 'desc' : 'asc';

        $siswas = Siswa::query()
            ->leftJoin('user', 'user.id', '=', 'siswa.user_id')
            ->leftJoin('absensi', 'absensi.siswa_id', '=', 'siswa.id')
            ->select(
                'siswa.id',
                'siswa.user_id',
                'siswa.nisn',
                'siswa.nama',
                'siswa.kelas',
                'siswa.jenis_kelamin',
                'siswa.tanggal_lahir',
                'siswa.alamat',
                'siswa.created_at',
                'siswa.updated_at',
                'user.email as user_email',
            )
            ->selectRaw('count(absensi.id) as absensi_count')
            ->when($request->filled('q'), function ($query) use ($request) {
                $kataKunci = '%'.$request->input('q').'%';

                $query->where(function ($query) use ($kataKunci) {
                    $query->where('siswa.nama', 'like', $kataKunci)
                        ->orWhere('siswa.nisn', 'like', $kataKunci)
                        ->orWhere('siswa.kelas', 'like', $kataKunci)
                        ->orWhere('user.email', 'like', $kataKunci);
                });
            })
            ->when($request->filled('kelas'), fn ($query) => $query->where('siswa.kelas', $request->input('kelas')))
            ->groupBy(
                'siswa.id',
                'siswa.user_id',
                'siswa.nisn',
                'siswa.nama',
                'siswa.kelas',
                'siswa.jenis_kelamin',
                'siswa.tanggal_lahir',
                'siswa.alamat',
                'siswa.created_at',
                'siswa.updated_at',
                'user.email',
            )
            ->when(
                isset($sortable[$sortKey]),
                fn ($query) => $query->orderBy($sortable[$sortKey], $sortDir),
                fn ($query) => $query->orderBy('siswa.kelas')->orderBy('siswa.nama'),
            )
            ->paginate($perPage)
            ->withQueryString();

        return SiswaResource::collection($siswas)->additional([
            'filters' => [
                'kelas_list' => $this->kelasList()->values(),
            ],
        ]);
    }

    /**
     * Opsi pilihan untuk form siswa.
     */
    public function options(): JsonResponse
    {
        return response()->json([
            'kelas_list' => $this->kelasList()->values(),
        ]);
    }

    /**
     * Detail satu siswa.
     */
    public function show(Siswa $siswa): SiswaResource
    {
        return new SiswaResource($siswa);
    }

    /**
     * Simpan siswa baru beserta akun loginnya.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nisn' => ['required', 'string', 'digits:10', 'unique:siswa,nisn'],
            'nama' => ['required', 'string', 'max:255'],
            'kelas' => ['required', 'string', 'max:50'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tanggal_lahir' => ['nullable', 'date'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'email' => ['required', 'email', 'max:255', 'unique:user,email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $siswa = DB::transaction(function () use ($data): Siswa {
            $user = User::create([
                'name' => $data['nama'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => User::ROLE_SISWA,
            ]);

            $siswa = Siswa::create([
                'user_id' => $user->id,
                'nisn' => $data['nisn'],
                'nama' => $data['nama'],
                'kelas' => $data['kelas'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                'alamat' => $data['alamat'] ?? null,
            ]);

            $siswa->setAttribute('user_email', $user->email);

            return $siswa;
        });

        return response()->json([
            'message' => 'Data siswa berhasil ditambahkan.',
            'data' => new SiswaResource($siswa),
        ], Response::HTTP_CREATED);
    }

    /**
     * Perbarui data siswa dan akun loginnya.
     */
    public function update(Request $request, Siswa $siswa): JsonResponse
    {
        $data = $request->validate([
            'nisn' => ['required', 'string', 'digits:10', Rule::unique('siswa', 'nisn')->ignore($siswa->id)],
            'nama' => ['required', 'string', 'max:255'],
            'kelas' => ['required', 'string', 'max:50'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tanggal_lahir' => ['nullable', 'date'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'email' => ['required', 'email', 'max:255', Rule::unique('user', 'email')->ignore($siswa->user_id)],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        DB::transaction(function () use ($data, $siswa): void {
            $siswa->update([
                'nisn' => $data['nisn'],
                'nama' => $data['nama'],
                'kelas' => $data['kelas'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                'alamat' => $data['alamat'] ?? null,
            ]);

            $user = User::find($siswa->user_id);

            if ($user !== null) {
                $userData = [
                    'name' => $data['nama'],
                    'email' => $data['email'],
                ];

                if (! empty($data['password'])) {
                    $userData['password'] = $data['password'];
                }

                $user->update($userData);
            }
        });

        $siswa->refresh();
        $siswa->setAttribute('user_email', $data['email']);

        return response()->json([
            'message' => 'Data siswa berhasil diperbarui.',
            'data' => new SiswaResource($siswa),
        ]);
    }

    /**
     * Hapus siswa beserta akun loginnya.
     */
    public function destroy(Siswa $siswa): JsonResponse
    {
        if (Absensi::where('siswa_id', $siswa->id)->exists()) {
            return response()->json([
                'message' => 'Siswa tidak bisa dihapus karena sudah memiliki data absensi.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        DB::transaction(function () use ($siswa): void {
            $user = User::find($siswa->user_id);

            $siswa->delete();

            $user?->delete();
        });

        return response()->json([
            'message' => 'Data siswa berhasil dihapus.',
        ]);
    }

    /**
     * Daftar kelas unik yang sudah dipakai siswa.
     *
     * @return Collection<int, string>
     */
    private function kelasList(): Collection
    {
        return Siswa::query()
            ->distinct()
            ->orderBy('kelas')
            ->pluck('kelas');
    }
}
