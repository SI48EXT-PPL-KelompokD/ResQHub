<?php

namespace App\Http\Requests\SosRequest;

use App\Models\SosRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSosRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', SosRequest::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'help_type' => ['required', Rule::in(SosRequest::HELP_TYPES)],
            'people_count' => ['required', 'integer', 'min:1', 'max:1000'],
            'has_vulnerable' => ['required', 'boolean'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'phone_number' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'help_type.required' => 'Jenis bantuan wajib dipilih.',
            'help_type.in' => 'Jenis bantuan tidak valid.',
            'people_count.required' => 'Jumlah orang wajib diisi.',
            'people_count.integer' => 'Jumlah orang harus berupa angka.',
            'people_count.min' => 'Jumlah orang minimal 1.',
            'people_count.max' => 'Jumlah orang maksimal 1000.',
            'has_vulnerable.required' => 'Pilih ada atau tidaknya kelompok rentan.',
            'lat.required' => 'Lokasi wajib ditentukan.',
            'lat.between' => 'Lokasi tidak valid.',
            'lng.required' => 'Lokasi wajib ditentukan.',
            'lng.between' => 'Lokasi tidak valid.',
            'phone_number.required' => 'Nomor telepon wajib diisi.',
            'phone_number.regex' => 'Format nomor telepon tidak valid, contoh 081234567890.',
            'note.max' => 'Keterangan maksimal 1000 karakter.',
        ];
    }
}
