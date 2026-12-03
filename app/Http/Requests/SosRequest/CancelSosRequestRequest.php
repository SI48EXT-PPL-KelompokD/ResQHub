<?php

namespace App\Http\Requests\SosRequest;

use App\Models\SosRequest;
use Illuminate\Foundation\Http\FormRequest;

class CancelSosRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $sos = $this->route('sos');

        return $sos instanceof SosRequest && (bool) $this->user()?->can('cancel', $sos);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cancel_reason' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cancel_reason.required' => 'Alasan pembatalan wajib diisi.',
            'cancel_reason.max' => 'Alasan pembatalan maksimal 255 karakter.',
        ];
    }
}
