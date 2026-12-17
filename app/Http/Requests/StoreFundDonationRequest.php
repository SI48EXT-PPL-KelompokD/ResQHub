<?php

namespace App\Http\Requests;

use App\Models\FundDonation;
use Illuminate\Validation\Rule;

class StoreFundDonationRequest extends FundDonationRequest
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
            ...$this->baseRules(proofRequired: true),
        ];
    }
}
