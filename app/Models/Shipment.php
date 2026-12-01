<?php

namespace App\Models;

use App\Helpers\FormatHelper;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Shipment extends Model
{
    protected $fillable = [
        'user_id',
        'karyawan_id',
        'shipment_group',
        'shipment_no',
        'plat_nomor',
        'nama_sopir',
        'nomor_seal',
        'packing_list_no',
        'tujuan_pengiriman',
        'agen_forwarding',
        'waktu_kedatangan_container',
        'waktu_keberangkatan_container',
        'jenis_produk',
        'product_variant_id',
        'product_variant_code',
        'product_variant_name',
        'product_variant_spec',
        'jenis_pengiriman',
        'nomor_container_atau_plat',
        'cuaca',
        'waktu',
        'tanggal_staging',
        'warehouse_type',
        'warehouse_lokasi',
        'status',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_staging' => 'date',
            'submitted_at' => 'datetime',
            'waktu_kedatangan_container' => 'datetime',
            'waktu_keberangkatan_container' => 'datetime',
        ];
    }

    public static function formatPlatNomor(?string $plate): string
    {
        return FormatHelper::formatPlatNomor($plate);
    }

    protected function platNomor(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? FormatHelper::formatPlatNomor($value) : $value,
            set: fn (?string $value) => $value ? FormatHelper::formatPlatNomor($value) : $value,
        );
    }

    protected function namaSopir(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? FormatHelper::toUpper($value) : $value,
            set: fn (?string $value) => $value ? FormatHelper::toUpper($value) : $value,
        );
    }

    protected function nomorContainerAtauPlat(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? FormatHelper::toUpper($value) : $value,
            set: fn (?string $value) => $value ? FormatHelper::toUpper($value) : $value,
        );
    }

    protected function nomorSeal(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? FormatHelper::toUpper($value) : $value,
            set: fn (?string $value) => $value ? FormatHelper::toUpper($value) : $value,
        );
    }

    protected function agenForwarding(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? FormatHelper::toUpper($value) : $value,
            set: fn (?string $value) => $value ? FormatHelper::toUpper($value) : $value,
        );
    }

    protected function tujuanPengiriman(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? FormatHelper::toUpper($value) : $value,
            set: fn (?string $value) => $value ? FormatHelper::toUpper($value) : $value,
        );
    }

    /**
     * Dapatkan identitas penamaan berkas atau label utama.
     * Jika nomor kontainer bernilai '0', kosong, atau 'none', otomatis mengambil nomor plat.
     */
    public function getIdentitasPengirimanAttribute(): string
    {
        $container = trim((string) ($this->nomor_container_atau_plat ?? ''));
        if ($container === '0' || $container === '' || strtolower($container) === 'none') {
            return trim((string) ($this->plat_nomor ?? '')) ?: 'SPV';
        }

        return $container;
    }

    public function getWarehouseLabelAttribute(): string
    {
        if (($this->warehouse_type ?? 'internal') === 'external') {
            return $this->warehouse_lokasi ? ($this->warehouse_lokasi.' (Eksternal)') : 'Warehouse Eksternal';
        }

        return 'Gudang '.ucfirst(strtolower($this->warehouse_lokasi ?: 'atas'));
    }

    public function getIsWarehouseInternalAttribute(): bool
    {
        return ($this->warehouse_type ?? 'internal') === 'internal';
    }

    /**
     * Waktu awal staging (prioritas: waktu_kedatangan_container, fallback: created_at).
     */
    public function getWaktuAwalStagingAttribute(): ?Carbon
    {
        return $this->waktu_kedatangan_container ?: ($this->created_at ? Carbon::parse($this->created_at) : null);
    }

    /**
     * Waktu akhir staging (prioritas: waktu_keberangkatan_container, fallback: submitted_at jika status submitted).
     */
    public function getWaktuAkhirStagingAttribute(): ?Carbon
    {
        if ($this->waktu_keberangkatan_container) {
            return $this->waktu_keberangkatan_container;
        }
        if ($this->status === 'submitted' && $this->submitted_at) {
            return $this->submitted_at;
        }

        return null;
    }

    /**
     * Total selisih lead time staging dalam menit (waktu akhir staging - waktu awal staging).
     */
    public function getLeadTimeMinutesAttribute(): ?int
    {
        $start = $this->waktu_awal_staging;
        $end = $this->waktu_akhir_staging;

        if (! $start || ! $end) {
            return null;
        }

        $minutes = (int) $start->diffInMinutes($end, false);

        return abs($minutes);
    }

    /**
     * Format lead time staging ke "X jam Y menit" atau "X menit".
     */
    public function getLeadTimeFormattedAttribute(): string
    {
        $minutes = $this->lead_time_minutes;

        if ($minutes === null) {
            return $this->status === 'draft' ? 'Sedang berjalan' : '—';
        }

        return static::formatDurationMinutes($minutes);
    }

    /**
     * Helper statis memformat jumlah menit ke format jam dan menit bahasa Indonesia.
     */
    public static function formatDurationMinutes(?int $minutes): string
    {
        if ($minutes === null) {
            return '—';
        }

        if ($minutes === 0) {
            return '< 1 menit';
        }

        $hours = intdiv($minutes, 60);
        $remMinutes = $minutes % 60;

        if ($hours > 0 && $remMinutes > 0) {
            return "{$hours} jam {$remMinutes} menit";
        }

        if ($hours > 0) {
            return "{$hours} jam";
        }

        return "{$remMinutes} menit";
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class);
    }

    public function karyawans(): BelongsToMany
    {
        return $this->belongsToMany(Karyawan::class, 'karyawan_shipment')->withTimestamps();
    }

    /**
     * Get all assigned karyawans, fallback to single karyawan_id relation
     */
    public function allKaryawans()
    {
        if ($this->relationLoaded('karyawans') && $this->karyawans->isNotEmpty()) {
            return $this->karyawans;
        }

        $list = $this->karyawans()->get();
        if ($list->isNotEmpty()) {
            return $list;
        }

        return $this->karyawan ? collect([$this->karyawan]) : collect();
    }

    public function containerInspection(): HasOne
    {
        return $this->hasOne(ContainerInspection::class);
    }

    public function baleInspection(): HasOne
    {
        return $this->hasOne(BaleInspection::class);
    }

    public function sodiumContainerInspection(): HasOne
    {
        return $this->hasOne(SodiumContainerInspection::class);
    }

    public function sodiumPickingInspection(): HasOne
    {
        return $this->hasOne(SodiumPickingInspection::class);
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function gatePass(): HasOne
    {
        return $this->hasOne(GatePass::class);
    }

    /**
     * Commodity form resolver: menentukan formulir inspeksi fisik yang berlaku.
     * - Fiber  : container + bale
     * - Sodium : sodium_container (jika pakai container/export) + sodium_picking
     */
    public function requiredInspectionForms(): array
    {
        $commodity = strtolower(trim((string) $this->jenis_produk));

        if ($commodity === 'sodium') {
            $container = trim((string) ($this->nomor_container_atau_plat ?? ''));
            $usesContainer = $this->jenis_pengiriman === 'export'
                || ($container !== '' && $container !== '0' && strtolower($container) !== 'none');

            return $usesContainer
                ? ['sodium_container', 'sodium_picking']
                : ['sodium_picking'];
        }

        return ['container', 'bale'];
    }

    /**
     * Label varian ringkas untuk tampilan detail & Gate Pass.
     */
    public function getVariantDisplayLabelAttribute(): ?string
    {
        if (! $this->product_variant_code && ! $this->product_variant_name && ! $this->product_variant_spec) {
            return null;
        }

        if ($this->product_variant_code && $this->product_variant_name) {
            return "{$this->product_variant_code} — {$this->product_variant_name}";
        }

        return $this->product_variant_name ?: ($this->product_variant_spec ?: $this->product_variant_code);
    }

    public function evidenceItems(): HasMany
    {
        return $this->hasMany(EvidenceItem::class);
    }

    public function timelineEvidences(): HasMany
    {
        return $this->hasMany(EvidenceItem::class)->where('is_tambahan', false);
    }

    public function extraEvidences(): HasMany
    {
        return $this->hasMany(EvidenceItem::class)->where('is_tambahan', true)->latest();
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ShipmentActivity::class)->latest();
    }

    /**
     * Record an audit trail activity log on this shipment.
     */
    public function logActivity(string $action, string $title, ?string $description = null, ?array $changes = null, ?User $user = null): ShipmentActivity
    {
        $actor = $user ?? auth()->user();
        $name = $actor ? $actor->nama_warehouse : 'Sistem SPV-Track';
        $role = $actor ? $actor->role : 'system';

        return $this->activities()->create([
            'user_id' => $actor?->id,
            'user_name' => $name,
            'user_role' => $role,
            'action' => $action,
            'title' => $title,
            'description' => $description,
            'changes' => $changes,
        ]);
    }
}
