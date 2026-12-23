<?php

namespace App\Http\Resources;

use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Siswa
 */
class SiswaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $attributes = $this->resource->getAttributes();

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'nisn' => $this->nisn,
            'nama' => $this->nama,
            'kelas' => $this->kelas,
            'jenis_kelamin' => $this->jenis_kelamin,
            'jenis_kelamin_label' => $this->jenisKelaminLabel(),
            'tanggal_lahir' => $this->tanggal_lahir?->format('Y-m-d'),
            'alamat' => $this->alamat,
            'email' => array_key_exists('user_email', $attributes)
                ? $this->user_email
                : $this->emailAkun(),
            'absensi_count' => $this->when(
                array_key_exists('absensi_count', $attributes),
                fn (): int => (int) $this->absensi_count,
            ),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
