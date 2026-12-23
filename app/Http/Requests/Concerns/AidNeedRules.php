<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Rule;

trait AidNeedRules
{
    /**
     * Aturan jumlah, prioritas, dan batas waktu yang sama untuk tambah dan ubah kebutuhan.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function aidNeedQuantityRules(): array
    {
        return [
            'qty_needed' => ['required', 'integer', 'min:1'],
            'priority' => ['required', Rule::in(['mendesak', 'tinggi', 'normal'])],
            'deadline' => [
                'nullable',
                'date',
                'after_or_equal:today',
                'required_if:priority,mendesak',
            ],
        ];
    }
}
