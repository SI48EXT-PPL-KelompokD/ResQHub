<?php

namespace App\Http\Requests\AssemblyPoint;

use App\Models\AssemblyPoint;
use App\Models\DisasterEvent;
use App\Models\Shelter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Aturan validasi tambah titik kumpul (PBI-06 / SCRUM-63).
 * Dipakai juga oleh komponen Livewire lewat rules() dan messages().
 */
class StoreAssemblyPointRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', AssemblyPoint::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'disaster_event_id' => [
                'required',
                'exists:disaster_events,id',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $event = DisasterEvent::find($value);
                    if ($event && $event->status !== 'aktif') {
                        $fail('Kejadian bencana yang dipilih harus berstatus aktif.');
                    }
                },
            ],
            'name' => 'required|string|max:150',
            'place_type' => ['required', Rule::in(array_keys(AssemblyPoint::PLACE_TYPES))],
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'capacity' => 'required|integer|min:1|max:1000000',
            'shelter_id' => [
                'nullable',
                'exists:shelters,id',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $shelter = $value ? Shelter::find($value) : null;
                    if ($shelter && (int) $shelter->disaster_event_id !== (int) $this->input('disaster_event_id')) {
                        $fail('Posko tujuan harus berada pada kejadian bencana yang sama.');
                    }
                },
            ],
            'access_note' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'disaster_event_id.required' => 'Pilih kejadian bencana terkait.',
            'disaster_event_id.exists' => 'Kejadian bencana tidak ditemukan.',
            'name.required' => 'Nama titik kumpul wajib diisi.',
            'name.max' => 'Nama titik kumpul maksimal 150 karakter.',
            'place_type.required' => 'Pilih jenis tempat titik kumpul.',
            'place_type.in' => 'Jenis tempat tidak valid.',
            'lat.required' => 'Titik koordinat latitude wajib ditentukan.',
            'lng.required' => 'Titik koordinat longitude wajib ditentukan.',
            'capacity.required' => 'Kapasitas titik kumpul wajib diisi.',
            'capacity.min' => 'Kapasitas harus lebih dari 0 jiwa.',
            'capacity.max' => 'Kapasitas maksimal 1.000.000 jiwa.',
            'shelter_id.exists' => 'Posko tujuan tidak ditemukan.',
            'access_note.max' => 'Catatan akses maksimal 255 karakter.',
        ];
    }
}
