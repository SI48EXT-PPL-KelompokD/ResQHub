<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class FundDonationRequest extends FormRequest
{
    /**
     * Aturan validasi bersama untuk pembuatan dan pembaruan donasi dana.
     *
     * @return array<string, mixed>
     */
    protected function baseRules(bool $proofRequired): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:10000'],
            'is_anonymous' => ['sometimes', 'boolean'],
            'proof' => [$proofRequired ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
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
