<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreGateEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageGateEntry() ?? false;
    }

    public function rules(): array
    {
        return [
            'no_antri_timbang' => ['nullable', 'integer', 'min:1', 'max:999999'],
            'checked_in_at' => ['nullable', 'date'],
            'checked_in_by' => ['nullable', 'integer', 'exists:users,id'],
            'driver_name' => ['required', 'string', 'max:150'],
            'driver_ktp' => ['required', 'string', 'max:50'],
            'driver_id_card' => ['nullable', 'string', 'max:30'],
            'co_driver_name' => ['nullable', 'string', 'max:150'],
            'co_driver_ktp' => ['nullable', 'string', 'max:50'],
            'co_driver_id_card' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'document_no' => ['nullable', 'string', 'max:100'],
            'shipment_group' => ['nullable', 'string', 'max:100'],
            'plate_number' => ['required', 'string', 'max:30'],
            'user_category' => ['required', 'string', 'max:50'],
            'goods_type' => ['required', 'string', 'max:150'],
            'transporter_name' => ['required', 'string', 'max:150'],
            'supplier_customer' => ['required', 'string', 'max:150'],
            'purpose' => ['required', 'string', 'in:MUAT,BONGKAR,muat,bongkar'],
            'shift' => ['required', 'string', 'in:DAY,NIGHT,day,night'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'no_antri_timbang.integer' => 'No. Antri Timbang harus berupa angka.',
            'no_antri_timbang.min' => 'No. Antri Timbang minimal 1.',
            'no_antri_timbang.max' => 'No. Antri Timbang maksimal 999999.',
            'checked_in_at.date' => 'Format Tanggal & Jam Masuk (WIB) tidak valid.',
            'checked_in_by.exists' => 'Petugas Security (Masuk) yang dipilih tidak ditemukan.',
            'driver_name.required' => 'Nama Driver wajib diisi.',
            'driver_ktp.required' => 'No. KTP Driver wajib diisi.',
            'plate_number.required' => 'No. Polisi wajib diisi.',
            'user_category.required' => 'Kategori User wajib dipilih/diisi.',
            'goods_type.required' => 'Jenis Barang wajib diisi.',
            'transporter_name.required' => 'Nama Transporter wajib diisi.',
            'supplier_customer.required' => 'Supplier / Customer wajib diisi.',
            'purpose.required' => 'Tujuan (MUAT / BONGKAR) wajib dipilih.',
            'purpose.in' => 'Tujuan harus MUAT atau BONGKAR.',
            'shift.required' => 'Shift (DAY / NIGHT) wajib dipilih.',
            'shift.in' => 'Shift harus DAY atau NIGHT.',
        ];
    }
}
