<?php

namespace App\Http\Requests;

use App\Models\FundDonation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFundDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', FundDonation::class);
    }

    public function rules(): array
    {
        return [
            'disaster_event_id' => ['required', 'integer', Rule::exists('disaster_events', 'id')],
            'donation_account_id' => [
                'required',
                'integer',
                Rule::exists('donation_accounts', 'id')
                    ->where('disaster_event_id', $this->integer('disaster_event_id'))
                    ->where('is_active', true),
            ],
            'amount' => ['required', 'numeric', 'min:10000'],
            'is_anonymous' => ['sometimes', 'boolean'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'disaster_event_id' => 'kejadian bencana',
            'donation_account_id' => 'rekening tujuan',
            'amount' => 'nominal donasi',
            'is_anonymous' => 'opsi anonim',
            'proof' => 'bukti transfer',
            'note' => 'catatan',
        ];
    }

    public function messages(): array
    {
        return [
            'donation_account_id.exists' => 'Rekening tujuan tidak aktif atau tidak sesuai dengan kejadian yang dipilih.',
            'amount.min' => 'Nominal donasi minimal Rp10.000.',
            'proof.mimes' => 'Bukti transfer harus berformat JPG, PNG, atau PDF.',
            'proof.max' => 'Ukuran bukti transfer maksimal 2 MB.',
        ];
    }
}
