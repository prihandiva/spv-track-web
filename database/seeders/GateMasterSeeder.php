<?php

namespace Database\Seeders;

use App\Models\BannedEntry;
use App\Models\GateGoodsType;
use App\Models\GateParty;
use App\Models\GateTransporter;
use App\Models\GateUserCategory;
use App\Models\Role;
use Illuminate\Database\Seeder;

class GateMasterSeeder extends Seeder
{
    public function run(): void
    {
        // Ensure security & bondedzone roles exist
        Role::firstOrCreate(
            ['name' => 'security'],
            [
                'display_name' => 'Security',
                'description' => 'Petugas Pos Security untuk pencatatan Gate Entry (In/Out) & tanda tangan Gate Pass.',
                'permissions' => ['gate_entry.manage', 'gate_pass.sign_security'],
                'is_system' => true,
            ]
        );
        Role::firstOrCreate(
            ['name' => 'bondedzone'],
            [
                'display_name' => 'Bonded Zone',
                'description' => 'Petugas Bea Cukai / Bonded Zone untuk approval Inbound & TTD Acknowledge by Gate Pass.',
                'permissions' => ['inbound.bonded_review', 'gate_pass.sign_bondedzone'],
                'is_system' => true,
            ]
        );

        // User Categories from Excel (without ENUM)
        $categories = [
            ['name' => 'DISPATH', 'flow_direction' => 'outbound', 'sort_order' => 1],
            ['name' => 'RAW MATERIAL', 'flow_direction' => 'inbound', 'sort_order' => 2],
            ['name' => 'B3', 'flow_direction' => 'other', 'sort_order' => 3],
            ['name' => 'STORE', 'flow_direction' => 'other', 'sort_order' => 4],
            ['name' => 'KONTRAKTOR', 'flow_direction' => 'other', 'sort_order' => 5],
            ['name' => 'KOPERASI', 'flow_direction' => 'other', 'sort_order' => 6],
        ];

        foreach ($categories as $cat) {
            GateUserCategory::updateOrCreate(
                ['name' => $cat['name']],
                [
                    'flow_direction' => $cat['flow_direction'],
                    'is_active' => true,
                    'sort_order' => $cat['sort_order'],
                ]
            );
        }

        // All Goods Types from Excel (677 items)
        $jsonPath = database_path('seeders/data/excel_goods_types.json');
        $goodsTypes = file_exists($jsonPath)
            ? (json_decode((string) file_get_contents($jsonPath), true) ?: [])
            : [];

        foreach ($goodsTypes as $gt) {
            GateGoodsType::firstOrCreate(
                ['name' => $gt['name']],
                [
                    'default_user_category' => $gt['default_user_category'] ?? null,
                    'requires_bonded_approval' => (bool) ($gt['requires_bonded_approval'] ?? false),
                    'requires_wb_weighing' => (bool) ($gt['requires_wb_weighing'] ?? true),
                ]
            );
        }

        // Common Transporters from Excel
        $transporters = [
            'BIMARUNA JAYA',
            'SEJAHTERA TRANSINDO ABADI',
            'WAHANA INDAH GEMACA',
            'GLOBAL SUKSES TRANSPORTAMA',
            'ANGKUTAN TRANSPORTASI INDONESIA',
            'JASA PRIMA MANDIRI GEMILANG',
            'HAJUMAR FAMILI GROUP',
            'RAPI TRANS LOGISTIC INDONESIA',
            'MEGAH LANCAR BERSAMA',
            'INTI KENCANA SEMPURNA',
            'MULTISUKSES MITRA SEJATI',
            'CITRA TRANSPORT LOGISTIC',
            'YANAKARTI KWASA',
            'RUDY SALEH JAYA',
            'UNITAMA PUSAKA SEMPURNA',
            'BUMI MERAK TERMINALINDO',
            'JAYANTARA SETIA SEJAHTERA',
            'MULTI PRIMA USAHATAMA',
            'DUTA SELARAS SEMESTA',
            'PUSAKA PUTRA PERKASA',
            'DINAMIKA',
            'INTERCHEM',
            'SIBA SURYA',
        ];

        foreach ($transporters as $t) {
            GateTransporter::firstOrCreate(['name' => $t]);
        }

        // Common Suppliers / Customers from Excel
        $parties = [
            'PANTOS',
            'WAHANA INDAH GEMACA',
            'GLOBAL SUKSES TRANSPORTAMA',
            'ANEKA KIMIA RAYA',
            'SREE INTERNATIONAL INDONESIA',
            'INDO BARAT RAYON',
            'EMBEE',
            'SHINWA',
            'RINDANG JATI',
            'KALDERA ENERGI NUSANTARA',
            'NOVIS COAL INDONESIA',
            'ASAHIMAS CHEMICAL',
            'SULFINDO ADIUSAHA',
            'MITSUI INDONESIA',
            'PRASADHA PAMUNAH LIMBAH INDUSTRI',
            'INDOCEMENT TUNGGAL PERKASA',
            'SOLUSI BANGUN INDONESIA',
            'KOPERASI KARYAWAN SPV',
            'WPS PURWAKARTA',
        ];

        foreach ($parties as $p) {
            GateParty::firstOrCreate(['name' => $p]);
        }

        // Initial Banned Entries from Excel Sheet 2
        $bannedList = [
            [
                'driver_name' => 'DEDE NURPALAH',
                'driver_ktp' => 'K3214010711910004',
                'plate_number' => 'B 9291 UFU',
                'transporter_name' => 'RUDY SALEH JAYA',
                'reason' => 'SUDAH TES URINE (HASILNYA POSITIF SABU/DRUG)',
            ],
            [
                'driver_name' => 'DJULARI',
                'driver_ktp' => 'K3324120512750001',
                'plate_number' => 'L 8400 UD',
                'transporter_name' => 'RAPI TRANS LOGISTIC INDONESIA',
                'reason' => 'SUDAH TES URINE (HASILNYA POSITIF SABU/DRUG)',
            ],
            [
                'driver_name' => 'AHMAD AMIRUDIN',
                'driver_ktp' => 'ID RPN',
                'plate_number' => 'B 9137 UVZ',
                'transporter_name' => 'RODA PEMBINA NUSANTARA',
                'reason' => 'SUDAH TES URINE (HASILNYA POSITIF SABU/DRUG)',
            ],
        ];

        foreach ($bannedList as $banned) {
            BannedEntry::firstOrCreate(
                [
                    'driver_name' => $banned['driver_name'],
                    'plate_number' => $banned['plate_number'],
                ],
                [
                    'driver_ktp' => $banned['driver_ktp'],
                    'transporter_name' => $banned['transporter_name'],
                    'reason' => $banned['reason'],
                    'is_active' => true,
                    'banned_at' => now('Asia/Jakarta'),
                ]
            );
        }
    }
}
