<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ItemRules;
use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreItemRequest extends FormRequest
{
    use ItemRules;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Item::class) ?? false;
    }

    public function rules(): array
    {
        return array_merge([
            'name' => ['required', 'string', 'max:150', Rule::unique('items', 'name')->where(fn ($query) => $query->where('unit', $this->input('unit')))],
        ], $this->itemFieldRules());
    }
}
