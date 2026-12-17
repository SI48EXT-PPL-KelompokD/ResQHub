<?php

namespace App\Http\Requests;

class UpdateFundDonationRequest extends FundDonationRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('fundDonation'));
    }

    public function rules(): array
    {
        return $this->baseRules(proofRequired: false);
    }
}
