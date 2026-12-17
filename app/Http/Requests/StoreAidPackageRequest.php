<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AidPackageRules;
use App\Models\AidPackage;
use Illuminate\Foundation\Http\FormRequest;

class StoreAidPackageRequest extends FormRequest
{
    use AidPackageRules;

    public function authorize(): bool
    {
        return $this->user()?->can('create', AidPackage::class) ?? false;
    }

    public function rules(): array
    {
        return array_merge([
            'name' => ['required', 'string', 'max:150', 'unique:aid_packages,name'],
        ], $this->aidPackageContentRules());
    }
}
