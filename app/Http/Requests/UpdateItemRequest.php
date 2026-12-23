<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ItemRules;
use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateItemRequest extends FormRequest
{
    use ItemRules;

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('item')) ?? false;
    }

    public function rules(): array
    {
        /** @var Item $item */
        $item = $this->route('item');

        return array_merge([
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('items', 'name')
                    ->where(fn ($query) => $query->where('unit', $this->input('unit')))
                    ->ignore($item->id),
            ],
        ], $this->itemFieldRules());
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            /** @var Item $item */
            $item = $this->route('item');

            if ($item && $item->unit !== $this->input('unit') && $item->stocks()->exists()) {
                $validator->errors()->add('unit', 'Satuan tidak dapat diubah karena barang ini sudah memiliki stok.');
            }
        });
    }
}
