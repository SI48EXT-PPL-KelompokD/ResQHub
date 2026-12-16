<?php

namespace App\Http\Requests\AssemblyPoint;

use App\Models\AssemblyPoint;
use Illuminate\Validation\Rule;

/**
 * Aturan validasi ubah titik kumpul: sama dengan tambah, ditambah status.
 */
class UpdateAssemblyPointRequest extends StoreAssemblyPointRequest
{
    public function authorize(): bool
    {
        $point = $this->route('assemblyPoint');

        return $point instanceof AssemblyPoint && ($this->user()?->can('update', $point) ?? false);
    }

    public function rules(): array
    {
        return parent::rules() + [
            'status' => ['required', Rule::in(array_keys(AssemblyPoint::STATUSES))],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'status.required' => 'Pilih status titik kumpul.',
            'status.in' => 'Status titik kumpul tidak valid.',
        ];
    }
}
