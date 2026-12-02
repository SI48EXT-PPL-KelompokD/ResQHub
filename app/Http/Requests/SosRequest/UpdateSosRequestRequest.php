<?php

namespace App\Http\Requests\SosRequest;

use App\Models\SosRequest;
use Illuminate\Support\Arr;

class UpdateSosRequestRequest extends StoreSosRequestRequest
{
    public function authorize(): bool
    {
        $sos = $this->route('sos');

        return $sos instanceof SosRequest && (bool) $this->user()?->can('update', $sos);
    }

    /**
     * Warga hanya dapat mengubah jumlah orang, keterangan, dan lokasi.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return Arr::only(parent::rules(), ['people_count', 'note', 'lat', 'lng']);
    }
}
