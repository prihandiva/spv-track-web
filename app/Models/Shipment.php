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
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use SoftDeletes;
    public const WAKTU_OPTIONS = [
        'pagi' => 'Pagi (06.30 - 11.59)',
        'siang' => 'Siang (12.00 - 17.00)',
        'sore' => 'Sore (17.01 - 20.00)',
        'malam' => 'Malam (20.01 - 06.29)',
    ];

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

    /**
     * Tentukan shift staging default berdasarkan jam operasional.
     */
    public static function resolveShiftByTime(?Carbon $dt = null): string
    {
        $time = $dt ?? now('Asia/Jakarta');
        $minutes = ((int) $time->format('G')) * 60 + (int) $time->format('i');

        if ($minutes >= 390 && $minutes <= 719) {
            return 'pagi';
        }
        if ($minutes >= 720 && $minutes <= 1020) {
            return 'siang';
        }
        if ($minutes >= 1021 && $minutes <= 1200) {
            return 'sore';
        }

        return 'malam';
    }

    /**
     * Label shift waktu lengkap dengan rentang jam operasional.
     */
    public function getWaktuLabelAttribute(): string
    {
        $key = strtolower(trim((string) $this->waktu));

        return self::WAKTU_OPTIONS[$key] ?? ($this->waktu ? ucfirst((string) $this->waktu) : '-');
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
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class)->withTrashed();
    }

    public function karyawans(): BelongsToMany
    {
        return $this->belongsToMany(Karyawan::class, 'karyawan_shipment')->withTrashed()->withTimestamps();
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

    public function yarnPicklist(): HasOne
    {
        return $this->hasOne(YarnPicklist::class);
    }

    public function sliverPicklist(): HasOne
    {
        return $this->hasOne(SliverPicklist::class);
    }

    public function truckChecklist(): HasOne
    {
        return $this->hasOne(TruckChecklist::class);
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class)->withTrashed();
    }

    public function gatePass(): HasOne
    {
        return $this->hasOne(GatePass::class);
    }

    public function gatePasses(): BelongsToMany
    {
        return $this->belongsToMany(GatePass::class, 'gate_pass_shipments')->withTimestamps();
    }

    public function resolvedGatePass(): ?GatePass
    {
        return $this->gatePasses()->first() ?? $this->gatePass;
    }

    /**
     * Ringkasan status operasional terpadu (Staging Shipment -> Gate Pass 3 Tahap -> Siap Keluar).
     *
     * @return array{key: string, label: string, badge_class: string, dot_class: string, sublabel: string}
     */
    public function operationalStatusInfo(): array
    {
        $gp = $this->resolvedGatePass();
        if ($gp) {
            if ($gp->isSecurityChecked()) {
                return [
                    'key' => 'ready',
                    'label' => 'Siap Keluar',
                    'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'dot_class' => 'bg-emerald-500',
                    'sublabel' => $gp->gate_pass_no ?: 'Security Checked',
                ];
            }
            if ($gp->isApproved()) {
                return [
                    'key' => 'authorized',
                    'label' => 'Authorized',
                    'badge_class' => 'bg-purple-50 text-purple-700 border-purple-200',
                    'dot_class' => 'bg-purple-500 animate-pulse',
                    'sublabel' => $gp->gate_pass_no ?: 'Menunggu Security',
                ];
            }
            if ($gp->isSupervisorSigned()) {
                return [
                    'key' => 'supervisor',
                    'label' => 'TTD Supervisor',
                    'badge_class' => 'bg-blue-50 text-blue-700 border-blue-200',
                    'dot_class' => 'bg-blue-500',
                    'sublabel' => $gp->gate_pass_no ?: 'Menunggu Manager',
                ];
            }

            return [
                'key' => 'draft_gp',
                'label' => 'Draft GP',
                'badge_class' => 'bg-slate-100 text-slate-700 border-slate-300',
                'dot_class' => 'bg-slate-500',
                'sublabel' => $gp->gate_pass_no ?: 'Menunggu Supervisor',
            ];
        }

        if ($this->status === 'submitted') {
            return [
                'key' => 'submitted',
                'label' => 'Submitted',
                'badge_class' => 'bg-teal-50 text-teal-700 border-teal-200',
                'dot_class' => 'bg-teal-500',
                'sublabel' => 'Belum ada Gate Pass',
            ];
        }

        return [
            'key' => 'draft',
            'label' => 'Draft',
            'badge_class' => 'bg-amber-50 text-amber-700 border-amber-200',
            'dot_class' => 'bg-amber-500',
            'sublabel' => 'Staging berjalan',
        ];
    }

    /**
     * Commodity form resolver: menentukan formulir inspeksi fisik yang berlaku.
     * - Fiber  : container (jika pakai kontainer/export) atau truck_checklist (jika truk non-kontainer '0') + bale
     * - Sodium : sodium_container (jika pakai container/export) + sodium_picking
     * - Yarn   : container (jika pakai container/export) + yarn_picklist
     * - Sliver : container (jika pakai container/export) + sliver_picklist
     */
    public function requiredInspectionForms(): array
    {
        $commodity = strtolower(trim((string) $this->jenis_produk));
        $container = trim((string) ($this->nomor_container_atau_plat ?? ''));
        $usesContainer = $this->jenis_pengiriman === 'export'
            || ($container !== '' && $container !== '0' && strtolower($container) !== 'none');

        return match ($commodity) {
            'sodium' => $usesContainer ? ['sodium_container', 'sodium_picking'] : ['sodium_picking'],
            'yarn' => $usesContainer ? ['container', 'yarn_picklist'] : ['yarn_picklist'],
            'sliver' => $usesContainer ? ['container', 'sliver_picklist'] : ['sliver_picklist'],
            default => $usesContainer ? ['container', 'bale'] : ['truck_checklist', 'bale'],
        };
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
