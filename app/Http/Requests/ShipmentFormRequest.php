<?php

namespace App\Http\Requests;

use App\Helpers\FormatHelper;
use App\Models\ProductVariant;
use App\Services\SystemOptionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class ShipmentFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('karyawan_ids') && $this->filled('karyawan_id')) {
            $this->merge(['karyawan_ids' => [(int) $this->input('karyawan_id')]]);
        }

        if ($this->input('jenis_produk') === 'others' || empty($this->input('jenis_produk'))) {
            if ($this->filled('jenis_produk_custom')) {
                $this->merge(['jenis_produk' => trim((string) $this->input('jenis_produk_custom'))]);
            }
        }

        $whType = $this->input('warehouse_type');
        if (! $whType) {
            $loc = (string) $this->input('warehouse_lokasi', '');
            $whType = in_array(strtolower($loc), ['atas', 'tengah', 'bawah']) ? 'internal' : ($loc ? 'external' : 'internal');
        }

        if ($whType === 'external') {
            $whLoc = trim((string) ($this->input('warehouse_lokasi_external') ?: $this->input('warehouse_lokasi', '')));
            $this->merge([
                'warehouse_type' => 'external',
                'warehouse_lokasi' => $whLoc,
            ]);
        } else {
            $whLoc = (string) ($this->input('warehouse_lokasi_internal') ?: $this->input('warehouse_lokasi', 'atas'));
            $this->merge([
                'warehouse_type' => 'internal',
                'warehouse_lokasi' => in_array(strtolower($whLoc), ['atas', 'tengah', 'bawah']) ? strtolower($whLoc) : 'atas',
            ]);
        }
    }

    protected function tanggalStagingRule(): string
    {
        return 'required|date';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $commodity = strtolower(trim((string) $this->input('jenis_produk', '')));
        $hasActiveVariants = $commodity !== '' && ProductVariant::active()->forCommodity($commodity)->exists();

        return [
            'jenis_produk' => 'required|string|max:100',
            'product_variant_id' => [$hasActiveVariants ? 'required' : 'nullable', 'integer', 'exists:product_variants,id'],
            'gate_entry_id' => 'nullable|integer|exists:gate_entries,id',
            'jenis_pengiriman' => 'required|in:export,lokal',
            'packing_list_no' => 'required|numeric|digits:9',
            'shipment_group' => $this->input('jenis_pengiriman') === 'lokal' ? 'nullable|numeric|digits:9' : 'required|numeric|digits:9',
            'shipment_no' => 'required|numeric|digits:9',
            'additional_shipment_nos' => 'nullable|string|max:1000',
            'agen_forwarding' => 'nullable|string',
            'tujuan_pengiriman' => 'required|string|max:1000',
            'plat_nomor' => 'required|string|max:255',
            'nama_sopir' => 'required|string|max:255',
            'nomor_seal' => 'nullable|string|max:255',
            'nomor_container_atau_plat' => 'required|string|max:255',
            'cuaca' => ['required', Rule::in(SystemOptionService::cuacaValues())],
            'waktu' => ['required', Rule::in(SystemOptionService::waktuValues())],
            'tanggal_staging' => $this->tanggalStagingRule(),
            'warehouse_type' => 'required|in:internal,external',
            'warehouse_lokasi' => 'required|string|max:255',
            'karyawan_ids' => 'required|array|min:1',
            'karyawan_ids.*' => 'exists:karyawans,id',
            'karyawan_id' => 'nullable|exists:karyawans,id',
            'waktu_kedatangan_container' => 'nullable|date',
            'shipment_order_photo' => 'nullable|image|max:20480',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_variant_id.required' => 'Varian / Production Type wajib dipilih untuk komoditas ini.',
            'tujuan_pengiriman.required' => 'Tujuan Pengiriman (Nama Customer) wajib diisi.',
            'nama_sopir.required' => 'Nama Sopir wajib diisi.',
            'packing_list_no.required' => 'Nomor Surat Jalan/Delivery/Packing List wajib diisi.',
            'packing_list_no.numeric' => 'Nomor Surat Jalan/Delivery/Packing List harus berupa angka.',
            'packing_list_no.digits' => 'Nomor Surat Jalan/Delivery/Packing List harus tepat 9 digit angka.',
            'shipment_group.required' => 'Nomor Shipment Group wajib diisi.',
            'shipment_group.numeric' => 'Nomor Shipment Group harus berupa angka.',
            'shipment_group.digits' => 'Nomor Shipment Group harus tepat 9 digit angka.',
            'shipment_no.required' => 'Nomor Shipment wajib diisi.',
            'shipment_no.numeric' => 'Nomor Shipment harus berupa angka.',
            'shipment_no.digits' => 'Nomor Shipment harus tepat 9 digit angka.',
            'plat_nomor.required' => 'Plat Nomor kendaraan wajib diisi.',
            'nomor_container_atau_plat.required' => 'Nomor Container wajib diisi.',
            'warehouse_lokasi.required' => 'Lokasi Warehouse atau Nama PT Warehouse Eksternal wajib diisi.',
            'tanggal_staging.after_or_equal' => 'Tanggal staging tidak boleh mundur dari hari ini (tidak boleh backdate).',
            'karyawan_ids.required' => 'Pilih minimal 1 orang petugas / karyawan.',
            'karyawan_ids.min' => 'Pilih minimal 1 orang petugas / karyawan.',
        ];
    }

    /**
     * Mengembalikan payload yang sudah dinormalisasi (karyawan_id utama & uppercase).
     *
     * @return array{validated: array<string, mixed>, karyawan_ids: array<int, mixed>}
     */
    public function normalizedShipmentData(): array
    {
        $validated = $this->validated();

        $karyawanIds = array_values(array_unique(array_filter((array) $validated['karyawan_ids'])));
        $validated['karyawan_id'] = $karyawanIds[0] ?? null;

        if (empty($validated['nama_sopir'])) {
            $validated['nama_sopir'] = '-';
        }

        $validated['plat_nomor'] = FormatHelper::formatPlatNomor($validated['plat_nomor']);
        $validated['nama_sopir'] = FormatHelper::toUpper($validated['nama_sopir']);
        $validated['nomor_container_atau_plat'] = FormatHelper::toUpper($validated['nomor_container_atau_plat']);
        $validated['nomor_seal'] = FormatHelper::toUpper($validated['nomor_seal'] ?? null);
        $validated['agen_forwarding'] = FormatHelper::toUpper($validated['agen_forwarding'] ?? null);
        $validated['tujuan_pengiriman'] = FormatHelper::toUpper($validated['tujuan_pengiriman'] ?? null);

        return [
            'validated' => $validated,
            'karyawan_ids' => $karyawanIds,
        ];
    }
}
