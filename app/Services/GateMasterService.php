<?php

namespace App\Services;

use App\Helpers\FormatHelper;
use App\Models\BannedEntry;
use App\Models\GateDriver;
use App\Models\GateGoodsType;
use App\Models\GateParty;
use App\Models\GateTransporter;
use App\Models\GateUserCategory;
use App\Models\GateVehicle;
use App\Models\User;
use Illuminate\Support\Collection;

class GateMasterService
{
    public static function normalizeText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $collapsed = trim(preg_replace('/\s+/', ' ', $value));
        if ($collapsed === '') {
            return null;
        }

        return FormatHelper::toUpper($collapsed);
    }

    public static function normalizeKtp(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $cleaned = trim(preg_replace('/\s+/', '', $value));
        if ($cleaned === '') {
            return null;
        }

        return FormatHelper::toUpper($cleaned);
    }

    /**
     * Auto-learn master data from Gate Entry input without creating duplicates.
     */
    public function learnFromEntryData(array $data): void
    {
        $driverName = self::normalizeText($data['driver_name'] ?? null);
        $driverKtp = self::normalizeKtp($data['driver_ktp'] ?? null);
        $driverIdCard = self::normalizeText($data['driver_id_card'] ?? null);
        $phone = self::normalizeText($data['phone'] ?? null);

        if ($driverName !== null) {
            $normalizedKey = GateDriver::makeNormalizedKey($driverName, $driverKtp);
            $driver = GateDriver::firstOrNew(['normalized_key' => $normalizedKey]);
            $driver->driver_name = $driverName;
            $driver->driver_ktp = $driverKtp;
            if ($driverIdCard !== null) {
                $driver->driver_id_card = $driverIdCard;
            }
            if ($phone !== null && ! in_array($phone, ['TIDAK PUNYA', 'LUPA NO HP', '-'], true)) {
                $driver->phone = $phone;
            }
            $driver->save();
        }

        $plate = isset($data['plate_number']) ? FormatHelper::formatPlatNomor($data['plate_number']) : '';
        $transporter = self::normalizeText($data['transporter_name'] ?? null);
        $goodsType = self::normalizeText($data['goods_type'] ?? null);
        $userCategory = self::normalizeText($data['user_category'] ?? null);
        $party = self::normalizeText($data['supplier_customer'] ?? null);

        if ($plate !== '') {
            $vehicle = GateVehicle::firstOrNew(['plate_number' => $plate]);
            if ($transporter !== null) {
                $vehicle->default_transporter = $transporter;
            }
            if ($goodsType !== null) {
                $vehicle->default_goods_type = $goodsType;
            }
            $vehicle->save();
        }

        if ($transporter !== null) {
            GateTransporter::firstOrCreate(['name' => $transporter]);
        }

        if ($party !== null) {
            GateParty::firstOrCreate(['name' => $party]);
        }

        if ($goodsType !== null) {
            $goods = GateGoodsType::firstOrNew(['name' => $goodsType]);
            if ($userCategory !== null && ! $goods->default_user_category) {
                $goods->default_user_category = $userCategory;
            }
            $goods->save();
        }

        if ($userCategory !== null) {
            GateUserCategory::firstOrCreate(
                ['name' => $userCategory],
                [
                    'flow_direction' => match ($userCategory) {
                        'DISPATH', 'DISPATCH' => 'outbound',
                        'RAW MATERIAL' => 'inbound',
                        default => 'other',
                    },
                    'is_active' => true,
                    'sort_order' => 99,
                ]
            );
        }
    }

    /**
     * Check whether driver KTP or vehicle plate matches any active Banned Entry.
     */
    public function checkBanned(?string $driverKtp, ?string $plateNumber, ?string $driverName = null): ?BannedEntry
    {
        $ktp = self::normalizeKtp($driverKtp);
        $plate = $plateNumber ? FormatHelper::formatPlatNomor($plateNumber) : null;
        $name = self::normalizeText($driverName);

        // Ignore generic placeholder KTP values when matching by KTP
        $genericKtps = ['KTPBURAM', 'STNK', 'SIMA', 'SIMBIIUMUM', 'ID', '-'];
        $validKtp = ($ktp && ! in_array($ktp, $genericKtps, true) && strlen($ktp) >= 6) ? $ktp : null;

        if (! $validKtp && ! $plate && ! $name) {
            return null;
        }

        return BannedEntry::query()
            ->where('is_active', true)
            ->where(function ($q) use ($validKtp, $plate, $name) {
                if ($validKtp) {
                    $q->orWhere('driver_ktp', $validKtp);
                }
                if ($plate) {
                    $q->orWhere('plate_number', $plate);
                }
                if ($name && ! $validKtp) {
                    $q->orWhere('driver_name', $name);
                }
            })
            ->latest('id')
            ->first();
    }

    /**
     * Provide master dropdown options for Gate Entry UI.
     *
     * @return array<string, Collection|array>
     */
    public function getDropdownOptions(): array
    {
        return [
            'userCategories' => GateUserCategory::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name', 'flow_direction']),
            'drivers' => GateDriver::query()
                ->orderBy('driver_name')
                ->get(['id', 'driver_name', 'driver_ktp', 'driver_id_card', 'phone']),
            'vehicles' => GateVehicle::query()
                ->orderBy('plate_number')
                ->get(['id', 'plate_number', 'default_transporter', 'default_goods_type']),
            'transporters' => GateTransporter::query()
                ->orderBy('name')
                ->pluck('name'),
            'parties' => GateParty::query()
                ->orderBy('name')
                ->pluck('name'),
            'goodsTypes' => GateGoodsType::query()
                ->orderBy('name')
                ->get(['id', 'name', 'default_user_category']),
            'securityUsers' => User::query()
                ->where('role', 'security')
                ->orderBy('name')
                ->get(['id', 'name', 'username']),
        ];
    }
}
