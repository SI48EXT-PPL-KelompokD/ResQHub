<?php

namespace App\Http\Requests;

use App\Enums\FundDonationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyFundDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('verify', $this->route('fundDonation'));
    }

    public function rules(): array
    {
        return [
            'decision' => [
                'required',
                Rule::in([
                    FundDonationStatus::Terverifikasi->value,
                    FundDonationStatus::Ditolak->value,
                ]),
            ],
            'note' => [
                'nullable',
                'string',
                'max:255',
                Rule::requiredIf($this->input('decision') === FundDonationStatus::Ditolak->value),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'decision' => 'keputusan verifikasi',
            'note' => 'catatan atau alasan penolakan',
        ];
    }

    public function messages(): array
    {
        return [
            'note.required' => 'Alasan penolakan wajib diisi saat menolak donasi.',
        ];
    }
}
