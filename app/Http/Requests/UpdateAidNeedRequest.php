<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AidNeedRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAidNeedRequest extends FormRequest
{
    use AidNeedRules;

    public function authorize(): bool
    {
        return $this->user()?->isKoordinator() ?? false;
    }

    public function rules(): array
    {
        return $this->aidNeedQuantityRules();
    }

    protected function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $aidNeed = $this->route('aid_need');
            $minimum = ($aidNeed?->qty_pledged ?? 0) + ($aidNeed?->qty_fulfilled ?? 0);

            if ($this->integer('qty_needed') < $minimum) {
                $validator->errors()->add(
                    'qty_needed',
                    "Jumlah tidak boleh kurang dari {$minimum} yang sudah dijanjikan atau terpenuhi."
                );
            }
        });
    }
}
