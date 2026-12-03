<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GatePass extends Model
{
    public const CHECKLIST_OPTIONS = [
        'spv_material' => 'SPV Material',
        'contractor_material' => 'Contractor Material',
        'spv_equipment' => 'SPV Equipment',
        'contractor_equipment' => 'Contractor Equipment',
        'returnable_material' => 'Returnable Material',
        'non_returnable_material' => 'Non-returnable Material',
        'personal_belonging' => 'Personal Belonging',
    ];

    public const DEFAULT_CHECKLIST = [
        'spv_material',
        'non_returnable_material',
    ];

    protected $fillable = [
        'shipment_id',
        'commodity',
        'serial_prefix',
        'serial_number',
        'gate_pass_no',
        'checklist_items',
        'to_recipient',
        'truck_no',
        'driver_name',
        'qty',
        'unit',
        'description_lines',
        'purpose',
        'remarks',
        'status',
        'approved_by',
        'approved_at',
        'signer_name',
        'signer_position',
        'signer_department',
        'signer_employee_no',
        'qr_payload',
        'stamp_image_path',
        'stamp_sha256',
        'verification_token',
    ];

    protected function casts(): array
    {
        return [
            'checklist_items' => 'array',
            'description_lines' => 'array',
            'approved_at' => 'datetime',
            'qty' => 'integer',
            'serial_number' => 'integer',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class)->withTrashed();
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by')->withTrashed();
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved' && $this->approved_at !== null;
    }

    public function hasChecklist(string $key): bool
    {
        return in_array($key, $this->checklist_items ?? [], true);
    }
}
