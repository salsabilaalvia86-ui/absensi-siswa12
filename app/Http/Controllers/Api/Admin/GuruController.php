<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\GuruResource;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class GuruController extends Controller
{
    /**
     * Daftar guru.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 10), 1), 100);
        $sortable = [
            'nip' => 'guru.nip',
            'nama' => 'guru.nama',
            'no_telepon' => 'guru.no_telepon',
            'email' => 'user.email',
            'jadwal_count' => 'jadwal_count',
        ];
        $sortColumn = $sortable[$request->string('sort')->toString()] ?? 'guru.nama';
        $sortDir = $request->string('dir')->lower()->toString() === 'desc' ? 'desc' : 'asc';

        $gurus = Guru::query()
            ->leftJoin('user', 'user.id', '=', 'guru.user_id')
            ->leftJoin('jadwal', 'jadwal.guru_id', '=', 'guru.id')
            ->select(
                'guru.id',
                'guru.user_id',
                'guru.nip',
                'guru.nama',
                'guru.no_telepon',
                'guru.created_at',
                'guru.updated_at',
                'user.email as user_email',
            )
            ->selectRaw('count(jadwal.id) as jadwal_count')
            ->when($request->filled('q'), function ($query) use ($request) {
                $kataKunci = '%'.$request->input('q').'%';

                $query->where(function ($query) use ($kataKunci) {
                    $query->where('guru.nama', 'like', $kataKunci)
                        ->orWhere('guru.nip', 'like', $kataKunci)
                        ->orWhere('user.email', 'like', $kataKunci);
                });
            })
            ->groupBy(
                'guru.id',
                'guru.user_id',
                'guru.nip',
                'guru.nama',
                'guru.no_telepon',
                'guru.created_at',
                'guru.updated_at',
                'user.email'
            )
            ->orderBy($sortColumn, $sortDir)
            ->paginate($perPage)
            ->withQueryString();

        return GuruResource::collection($gurus);
    }

    /**
     * Detail satu guru.
     */
    public function show(Guru $guru): GuruResource
    {
        return new GuruResource($guru);
    }

    /**
     * Simpan guru baru beserta akun loginnya.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'nip' => ['required', 'string', 'max:30', 'unique:guru,nip'],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:255', 'unique:user,email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $guru = DB::transaction(function () use ($data): Guru {
            $user = User::create([
                'name' => $data['nama'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => User::ROLE_GURU,
            ]);

            $guru = Guru::create([
                'user_id' => $user->id,
                'nip' => $data['nip'],
                'nama' => $data['nama'],
                'no_telepon' => $data['no_telepon'] ?? null,
            ]);

            $guru->setAttribute('user_email', $user->email);

            return $guru;
        });

        return response()->json([
            'message' => 'Data guru berhasil ditambahkan.',
            'data' => new GuruResource($guru),
        ], Response::HTTP_CREATED);
    }

    /**
     * Perbarui data guru dan akun loginnya.
     */
    public function update(Request $request, Guru $guru): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'nip' => ['required', 'string', 'max:30', Rule::unique('guru', 'nip')->ignore($guru->id)],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:255', Rule::unique('user', 'email')->ignore($guru->user_id)],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        DB::transaction(function () use ($data, $guru): void {
            $guru->update([
                'nip' => $data['nip'],
                'nama' => $data['nama'],
                'no_telepon' => $data['no_telepon'] ?? null,
            ]);

            $user = User::find($guru->user_id);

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

        $guru->refresh();
        $guru->setAttribute('user_email', $data['email']);

        return response()->json([
            'message' => 'Data guru berhasil diperbarui.',
            'data' => new GuruResource($guru),
        ]);
    }

    /**
     * Hapus guru beserta akun loginnya.
     */
    public function destroy(Guru $guru): JsonResponse
    {
        if (Jadwal::where('guru_id', $guru->id)->exists()) {
            return response()->json([
                'message' => 'Guru tidak bisa dihapus karena masih memiliki jadwal mengajar.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        DB::transaction(function () use ($guru): void {
            $user = User::find($guru->user_id);

            $guru->delete();

            $user?->delete();
        });

        return response()->json([
            'message' => 'Data guru berhasil dihapus.',
        ]);
    }
}
