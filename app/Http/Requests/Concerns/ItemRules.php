<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Rule;

trait ItemRules
{
    /**
     * Aturan kategori, satuan, dan ambang yang sama untuk tambah dan ubah barang.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function itemFieldRules(): array
    {
        return [
            'category' => ['required', Rule::in(['pangan', 'sandang', 'kebersihan', 'obat_obatan', 'perlengkapan_bayi', 'peralatan'])],
            'unit' => ['required', 'string', 'max:20'],
            'min_threshold' => ['required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Nama barang dengan satuan tersebut sudah ada.',
        ];
    }
}
