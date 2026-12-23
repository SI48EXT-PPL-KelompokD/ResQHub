<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Rule;

trait AidPackageRules
{
    /**
     * Aturan isi paket yang sama untuk tambah dan ubah paket. Aturan nama
     * berbeda antara keduanya (unik global vs. unik kecuali paket ini), jadi
     * tetap ditulis di masing-masing request.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function aidPackageContentRules(): array
    {
        return [
            'target' => ['required', Rule::in(['keluarga', 'jiwa', 'balita', 'lansia'])],
            'description' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('items', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }
}
