<?php

namespace App\Http\Resources;

use App\Models\Absensi;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Absensi
 */
class AbsensiResource extends JsonResource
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
            'jadwal_id' => $this->jadwal_id,
            'siswa_id' => $this->siswa_id,
            'tanggal' => $this->tanggal?->format('Y-m-d'),
            'tanggal_formatted' => $this->tanggal?->format('d/m/Y'),
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'badge_status' => $this->badgeStatus(),
            'keterangan' => $this->keterangan,
            'jadwal_kelas' => $this->when(array_key_exists('jadwal_kelas', $attributes), fn () => $this->jadwal_kelas),
            'jadwal_hari' => $this->when(array_key_exists('jadwal_hari', $attributes), fn () => $this->jadwal_hari),
            'jadwal_jam' => $this->when(array_key_exists('jadwal_jam_mulai', $attributes), fn (): string => $this->jadwalJam()),
            'mapel_nama' => $this->when(array_key_exists('mapel_nama', $attributes), fn () => $this->mapel_nama),
            'guru_nama' => $this->when(array_key_exists('guru_nama', $attributes), fn () => $this->guru_nama),
            'siswa_nama' => $this->when(array_key_exists('siswa_nama', $attributes), fn () => $this->siswa_nama),
            'siswa_nisn' => $this->when(array_key_exists('siswa_nisn', $attributes), fn () => $this->siswa_nisn),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
