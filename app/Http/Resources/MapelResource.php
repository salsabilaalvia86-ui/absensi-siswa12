<?php

namespace App\Http\Resources;

use App\Models\Mapel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Mapel
 */
class MapelResource extends JsonResource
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
            'kode' => $this->kode,
            'nama' => $this->nama,
            'jadwal_count' => $this->when(
                array_key_exists('jadwal_count', $attributes),
                fn (): int => (int) $this->jadwal_count,
            ),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
