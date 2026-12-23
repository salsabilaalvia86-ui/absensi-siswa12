<?php

namespace App\Http\Resources;

use App\Models\Jadwal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Jadwal
 */
class JadwalResource extends JsonResource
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
            'mapel_id' => $this->mapel_id,
            'guru_id' => $this->guru_id,
            'kelas' => $this->kelas,
            'hari' => $this->hari,
            'badge_hari' => $this->badgeHari(),
            'jam_mulai' => substr((string) $this->jam_mulai, 0, 5),
            'jam_selesai' => substr((string) $this->jam_selesai, 0, 5),
            'jam' => $this->jam(),
            'mapel_kode' => $this->when(array_key_exists('mapel_kode', $attributes), fn () => $this->mapel_kode),
            'mapel_nama' => $this->when(array_key_exists('mapel_nama', $attributes), fn () => $this->mapel_nama),
            'guru_nip' => $this->when(array_key_exists('guru_nip', $attributes), fn () => $this->guru_nip),
            'guru_nama' => $this->when(array_key_exists('guru_nama', $attributes), fn () => $this->guru_nama),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
