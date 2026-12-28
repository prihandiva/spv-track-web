<?php

namespace App\Services;

use App\Models\GatePass;
use App\Models\Shipment;
use InvalidArgumentException;

class OperationalStatusService
{
    public const KEY_DRAFT = 'draft';
    public const KEY_SUBMITTED = 'submitted';
    public const KEY_DRAFT_GP = 'draft_gp';
    public const KEY_SUPERVISOR = 'supervisor';
    public const KEY_AUTHORIZED = 'authorized';
    public const KEY_BONDED_ZONE = 'bonded_zone';
    public const KEY_READY = 'ready';

    /**
     * Kamus tunggal (Single Source of Truth) untuk seluruh status operasional
     * Shipment & Gate Pass (Opsi A — berbasis tahap TTD).
     *
     * Nilai mentah di database tetap snake_case; label di bawah inilah yang
     * wajib ditampilkan di Dashboard, Shipments, dan Gate Pass agar seragam.
     *
     * @var array<string, array{
     *     key: string,
     *     db_table: string,
     *     db_status: string,
     *     label: string,
     *     short_title: string,
     *     description: string,
     *     badge_class: string,
     *     dot_class: string,
     *     default_sublabel: string
     * }>
     */
    private const STATUS_DEFINITIONS = [
        self::KEY_DRAFT => [
            'key' => self::KEY_DRAFT,
            'db_table' => 'shipments',
            'db_status' => 'draft',
            'label' => 'Draft',
            'short_title' => 'Staging Berjalan',
            'description' => 'Data & foto titik SOP masih dalam proses pengisian (auto-save aktif) dan belum dikunci.',
            'badge_class' => 'bg-amber-50 text-amber-700 border-amber-200',
            'dot_class' => 'bg-amber-500',
            'default_sublabel' => 'Staging berjalan',
        ],
        self::KEY_SUBMITTED => [
            'key' => self::KEY_SUBMITTED,
            'db_table' => 'shipments',
            'db_status' => 'submitted',
            'label' => 'Submitted',
            'short_title' => 'Staging Selesai',
            'description' => 'Seluruh bukti SOP & inspeksi lengkap terkunci; siap dibuatkan Draft GP oleh Admin.',
            'badge_class' => 'bg-teal-50 text-teal-700 border-teal-200',
            'dot_class' => 'bg-teal-500',
            'default_sublabel' => 'Belum ada Gate Pass',
        ],
        self::KEY_DRAFT_GP => [
            'key' => self::KEY_DRAFT_GP,
            'db_table' => 'gate_passes',
            'db_status' => GatePass::STATUS_DRAFT,
            'label' => 'Draft GP',
            'short_title' => 'Draft Gate Pass',
            'description' => 'Gate Pass sudah dikelompokkan oleh Admin, menunggu tanda tangan Supervisor.',
            'badge_class' => 'bg-slate-100 text-slate-700 border-slate-300',
            'dot_class' => 'bg-slate-500',
            'default_sublabel' => 'Menunggu Supervisor',
        ],
        self::KEY_SUPERVISOR => [
            'key' => self::KEY_SUPERVISOR,
            'db_table' => 'gate_passes',
            'db_status' => GatePass::STATUS_SUPERVISOR_SIGNED,
            'label' => 'TTD Supervisor',
            'short_title' => 'Issued by Supervisor',
            'description' => 'Draft GP sudah ditandatangani Supervisor, menunggu otorisasi Manager.',
            'badge_class' => 'bg-blue-50 text-blue-700 border-blue-200',
            'dot_class' => 'bg-blue-500',
            'default_sublabel' => 'Menunggu Manager',
        ],
        self::KEY_AUTHORIZED => [
            'key' => self::KEY_AUTHORIZED,
            'db_table' => 'gate_passes',
            'db_status' => GatePass::STATUS_AUTHORIZED,
            'label' => 'TTD Manager',
            'short_title' => 'Authorized by Manager',
            'description' => 'Sudah ditandatangani Manager, menunggu persetujuan Acknowledge by BondedZone.',
            'badge_class' => 'bg-purple-50 text-purple-700 border-purple-200',
            'dot_class' => 'bg-purple-500 animate-pulse',
            'default_sublabel' => 'Menunggu BondedZone',
        ],
        self::KEY_BONDED_ZONE => [
            'key' => self::KEY_BONDED_ZONE,
            'db_table' => 'gate_passes',
            'db_status' => GatePass::STATUS_BONDED_ZONE_SIGNED,
            'label' => 'TTD BondedZone',
            'short_title' => 'Acknowledge by BondedZone',
            'description' => 'Sudah ditandatangani BondedZone, siap diperiksa & Check-Out Security.',
            'badge_class' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            'dot_class' => 'bg-indigo-500 animate-pulse',
            'default_sublabel' => 'Menunggu Security',
        ],
        self::KEY_READY => [
            'key' => self::KEY_READY,
            'db_table' => 'gate_passes',
            'db_status' => GatePass::STATUS_SECURITY_CHECKED,
            'label' => 'TTD Security',
            'short_title' => 'Siap Keluar',
            'description' => 'Seluruh 4 QR TTD lengkap, PDF resmi terbit untuk dicetak/unduh, dan armada diizinkan keluar.',
            'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'dot_class' => 'bg-emerald-500',
            'default_sublabel' => 'Siap Keluar',
        ],
    ];

    /**
     * Transisi status Gate Pass yang sah (urutan berjenjang).
     *
     * @var array<string, list<string>>
     */
    private const GATE_PASS_TRANSITIONS = [
        GatePass::STATUS_DRAFT => [GatePass::STATUS_SUPERVISOR_SIGNED],
        GatePass::STATUS_SUPERVISOR_SIGNED => [GatePass::STATUS_AUTHORIZED],
        GatePass::STATUS_AUTHORIZED => [GatePass::STATUS_BONDED_ZONE_SIGNED, GatePass::STATUS_SECURITY_CHECKED],
        GatePass::STATUS_BONDED_ZONE_SIGNED => [GatePass::STATUS_SECURITY_CHECKED],
        GatePass::STATUS_SECURITY_CHECKED => [],
    ];

    // =========================================================================
    // FUNGSI : allDefinitions
    // TUJUAN : Menyediakan seluruh daftar Kamus Status untuk ditampilkan di
    //          Dashboard maupun referensi UI lain tanpa hardcode ulang di Blade.
    // ALUR   : Mengembalikan array STATUS_DEFINITIONS secara berurutan dari
    //          Draft (awal staging) sampai TTD Security (Siap Keluar).
    // =========================================================================
    /**
     * @return list<array<string, string>>
     */
    public static function allDefinitions(): array
    {
        return array_values(self::STATUS_DEFINITIONS);
    }

    // =========================================================================
    // FUNGSI : definition
    // TUJUAN : Mengambil definisi tunggal (label, warna badge, deskripsi)
    //          berdasarkan key status internal.
    // ALUR   : Mencari $key di STATUS_DEFINITIONS; bila tidak ditemukan,
    //          fallback aman ke KEY_DRAFT agar view tidak pernah error.
    // =========================================================================
    /**
     * @return array<string, string>
     */
    public static function definition(string $key): array
    {
        return self::STATUS_DEFINITIONS[$key] ?? self::STATUS_DEFINITIONS[self::KEY_DRAFT];
    }

    // =========================================================================
    // FUNGSI : resolveForShipment
    // TUJUAN : Menentukan status operasional terkini sebuah Shipment untuk
    //          ditampilkan seragam di Shipments, Dashboard, & tabel Gate Pass.
    // ALUR   : 1. Cek apakah Shipment sudah terhubung ke Gate Pass.
    //          2. Jika ada Gate Pass -> delegasikan ke resolveForGatePass().
    //          3. Jika belum -> petakan shipments.status ('submitted' / 'draft').
    // =========================================================================
    /**
     * @return array{key: string, label: string, badge_class: string, dot_class: string, sublabel: string}
     */
    public static function resolveForShipment(Shipment $shipment): array
    {
        $gatePass = $shipment->resolvedGatePass();
        if ($gatePass) {
            return self::resolveForGatePass($gatePass);
        }

        $key = $shipment->status === 'submitted' ? self::KEY_SUBMITTED : self::KEY_DRAFT;
        $def = self::definition($key);

        return [
            'key' => $def['key'],
            'label' => $def['label'],
            'badge_class' => $def['badge_class'],
            'dot_class' => $def['dot_class'],
            'sublabel' => $def['default_sublabel'],
        ];
    }

    // =========================================================================
    // FUNGSI : resolveForGatePass
    // TUJUAN : Memetakan kolom gate_passes.status ke definisi UI standar.
    // ALUR   : Mencocokkan status DB Gate Pass (security_checked, authorized,
    //          supervisor_signed, atau draft) lalu memakai nomor GP sebagai
    //          sublabel jika tersedia (fallback ke default_sublabel).
    // =========================================================================
    /**
     * @return array{key: string, label: string, badge_class: string, dot_class: string, sublabel: string}
     */
    public static function resolveForGatePass(GatePass $gatePass): array
    {
        $key = match ($gatePass->status) {
            GatePass::STATUS_SECURITY_CHECKED => self::KEY_READY,
            GatePass::STATUS_BONDED_ZONE_SIGNED => self::KEY_BONDED_ZONE,
            GatePass::STATUS_AUTHORIZED => self::KEY_AUTHORIZED,
            GatePass::STATUS_SUPERVISOR_SIGNED => self::KEY_SUPERVISOR,
            default => self::KEY_DRAFT_GP,
        };

        $def = self::definition($key);

        return [
            'key' => $def['key'],
            'label' => $def['label'],
            'badge_class' => $def['badge_class'],
            'dot_class' => $def['dot_class'],
            'sublabel' => $gatePass->gate_pass_no ?: $def['default_sublabel'],
        ];
    }

    // =========================================================================
    // FUNGSI : allowedNextGatePassStatuses
    // TUJUAN : Memberi tahu daftar status berikutnya yang sah untuk Gate Pass.
    // ALUR   : Membaca peta GATE_PASS_TRANSITIONS berdasarkan status saat ini.
    // =========================================================================
    /**
     * @return list<string>
     */
    public static function allowedNextGatePassStatuses(string $currentStatus): array
    {
        return self::GATE_PASS_TRANSITIONS[$currentStatus] ?? [];
    }

    // =========================================================================
    // FUNGSI : transitionGatePass
    // TUJUAN : Pusat tunggal perubahan kolom gate_passes.status agar setiap
    //          perubahan tervalidasi dan tidak tersebar di banyak tempat.
    // ALUR   : 1. Validasi bahwa $targetStatus ada di daftar transisi sah
    //             dari status $gatePass saat ini.
    //          2. Gabungkan atribut tambahan (misal supervisor_signed_at, dll).
    //          3. Simpan perubahan ke database dan kembalikan instance GatePass.
    // =========================================================================
    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function transitionGatePass(GatePass $gatePass, string $targetStatus, array $attributes = []): GatePass
    {
        $allowed = self::allowedNextGatePassStatuses((string) $gatePass->status);

        if (! in_array($targetStatus, $allowed, true)) {
            throw new InvalidArgumentException(
                "Transisi status Gate Pass tidak valid: dari '{$gatePass->status}' ke '{$targetStatus}'."
            );
        }

        $gatePass->fill(array_merge($attributes, ['status' => $targetStatus]));
        $gatePass->save();

        return $gatePass;
    }
}
