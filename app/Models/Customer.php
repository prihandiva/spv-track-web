<?php

namespace App\Models;

use App\Helpers\FormatHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_no',
        'sales_organization',
        'description',
        'name',
        'name_2',
        'street',
        'street_2',
        'street_3',
        'street_4',
        'street_5',
        'incoterms_part_2',
        'shipping_conditions',
        'status',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function getFullAddressAttribute(): string
    {
        return collect([
            $this->street,
            $this->street_2,
            $this->street_3,
            $this->street_4,
            $this->street_5,
        ])->map(fn ($v) => trim((string) $v))
            ->filter()
            ->implode(', ');
    }

    /**
     * Deteksi apakah data customer SAP merupakan kode usang / duplicate flag (# atau DO NOT USE).
     */
    public static function looksObsoleteOrDuplicate(?string $name, ?string $name2 = null): bool
    {
        $cleanName = trim((string) $name);
        $haystack = strtoupper($cleanName.' '.trim((string) $name2));

        if ($cleanName !== '' && str_starts_with($cleanName, '#')) {
            return true;
        }

        foreach (['DO NOT USE', 'NICHT VERWENDEN', 'DUPLICATE USE', 'OLD NUMBER', 'USE '] as $marker) {
            if (str_contains($haystack, $marker)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Daftar opsi dropdown deduplicated (menampilkan hanya Name unik, dengan metadata pencarian).
     * Nilai yang disimpan ke shipments.tujuan_pengiriman tetap berupa string Name (UPPERCASE).
     */
    public static function getDropdownOptions(): array
    {
        $rows = static::active()
            ->orderBy('name')
            ->orderBy('customer_no')
            ->get([
                'customer_no',
                'sales_organization',
                'description',
                'name',
                'name_2',
                'street',
                'street_2',
                'incoterms_part_2',
            ]);

        $grouped = [];
        foreach ($rows as $row) {
            $upperName = FormatHelper::toUpper($row->name);
            if ($upperName === '' || $upperName === null) {
                continue;
            }

            if (! isset($grouped[$upperName])) {
                $grouped[$upperName] = [
                    'value' => $upperName,
                    'label' => $upperName,
                    'searchParts' => [$upperName],
                ];
            }

            foreach ([
                $row->customer_no,
                $row->sales_organization,
                $row->description,
                $row->name_2,
                $row->street,
                $row->street_2,
                $row->incoterms_part_2,
            ] as $meta) {
                $m = trim((string) $meta);
                if ($m !== '' && ! in_array($m, $grouped[$upperName]['searchParts'], true)) {
                    $grouped[$upperName]['searchParts'][] = $m;
                }
            }
        }

        ksort($grouped, SORT_NATURAL | SORT_FLAG_CASE);

        return array_values(array_map(fn ($item) => [
            'value' => $item['value'],
            'label' => $item['label'],
            'search' => implode(' ', $item['searchParts']),
        ], $grouped));
    }
}
