<?php

namespace App\Http\Requests;

use App\Models\GatePass;
use Illuminate\Foundation\Http\FormRequest;

class GatePassPayloadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi bersama untuk Draft dan Approval/TTD Gate Pass.
     *
     * @return array<string, mixed>
     */
    public static function rulesFor(bool $requireDescription = true): array
    {
        return [
            'checklist_items' => ['required', 'array', 'min:1'],
            'checklist_items.*' => ['string', 'in:'.implode(',', array_keys(GatePass::CHECKLIST_OPTIONS))],
            'to_recipient' => ['required', 'string', 'max:500'],
            'truck_no' => ['required', 'string', 'max:100'],
            'driver_name' => ['required', 'string', 'max:150'],
            'qty' => ['nullable', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:50'],
            'description_text' => $requireDescription
                ? ['required', 'string', 'max:2000']
                : ['nullable', 'string', 'max:3000'],
            'purpose' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', $requireDescription ? 'max:1000' : 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messagesFor(): array
    {
        return [
            'checklist_items.required' => 'Pilih minimal 1 kategori checklist Gate Pass.',
            'to_recipient.required' => 'Kolom To (Tujuan / Customer) wajib diisi.',
            'truck_no.required' => 'Nomor Truk / Kendaraan wajib diisi.',
            'driver_name.required' => 'Nama Sopir wajib diisi.',
            'unit.required' => 'Satuan (Unit) wajib diisi.',
            'description_text.required' => 'Deskripsi barang pada Gate Pass wajib diisi.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return static::rulesFor(requireDescription: true);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return static::messagesFor();
    }
}
