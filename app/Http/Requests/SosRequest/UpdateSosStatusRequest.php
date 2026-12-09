<?php

namespace App\Http\Requests\SosRequest;

use App\Models\SosRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSosStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $sos = $this->route('sos');

        return $sos instanceof SosRequest && (bool) $this->user()?->can('updateStatus', $sos);
    }

    /**
     * Urutan perpindahan status diperiksa lewat SosRequest::nextStatusesForCoordinator() di service.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([SosRequest::STATUS_HANDLED, SosRequest::STATUS_COMPLETED])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Status tindak lanjut wajib dipilih.',
            'status.in' => 'Status hanya dapat diubah menjadi Ditangani atau Selesai.',
        ];
    }
}
