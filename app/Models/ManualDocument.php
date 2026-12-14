<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class ManualDocument extends Model
{
    public const SOURCE_MANUAL = 'manual';

    public const COMPLETENESS_LENGKAP = 'lengkap';
    public const COMPLETENESS_TIDAK_LENGKAP = 'tidak_lengkap';

    public const DOCUMENT_TYPES = [
        'gate_pass' => 'Gate Pass',
        'truck_checklist' => 'Checklist Truk',
        'container_inspection' => 'Inspeksi Kontainer',
        'bale_inspection' => 'Inspeksi Bale / Muatan',
        'sodium_inspection' => 'Inspeksi Sodium',
        'yarn_picklist' => 'Picklist Yarn',
        'sliver_picklist' => 'Picklist Sliver',
        'security_log' => 'Buku Pos Security',
        'berita_acara' => 'Berita Acara Kehilangan / Rusak',
        'other' => 'Dokumen Manual Lainnya',
    ];

    protected $fillable = [
        'emergency_period_id',
        'shipment_id',
        'source',
        'document_type',
        'document_number',
        'container_no',
        'seal_no',
        'plate_no',
        'packing_list_no',
        'customer_name',
        'signer_name',
        'signer_substitute',
        'physical_archive_location',
        'occurred_at',
        'recorded_at',
        'file_path',
        'file_name',
        'file_mime',
        'file_size',
        'file_hash',
        'completeness_status',
        'notes',
        'uploaded_by',
        'acknowledged_by',
        'acknowledged_at',
        'acknowledge_note',
        'voided_by',
        'voided_at',
        'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'recorded_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'voided_at' => 'datetime',
            'file_size' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // File scan & waktu pencatatan bersifat append-only; koreksi dilakukan lewat void + unggah ulang.
        static::updating(function (self $doc) {
            $immutable = ['file_path', 'file_hash', 'recorded_at', 'occurred_at', 'emergency_period_id', 'source'];
            foreach ($immutable as $col) {
                if ($doc->isDirty($col)) {
                    throw new LogicException("Kolom {$col} pada ManualDocument bersifat append-only dan tidak dapat diubah.");
                }
            }
        });

        static::deleting(function () {
            throw new LogicException('ManualDocument bersifat append-only dan tidak dapat dihapus. Gunakan mekanisme Void.');
        });
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(EmergencyPeriod::class, 'emergency_period_id');
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function acknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function typeLabel(): string
    {
        return self::DOCUMENT_TYPES[$this->document_type] ?? ucfirst(str_replace('_', ' ', (string) $this->document_type));
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    public function isAcknowledged(): bool
    {
        return $this->acknowledged_at !== null;
    }

    public function fileSizeFormatted(): string
    {
        if ($this->file_size >= 1048576) {
            return number_format($this->file_size / 1048576, 2) . ' MB';
        }

        return number_format($this->file_size / 1024, 1) . ' KB';
    }
}
