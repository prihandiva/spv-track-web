<?php

namespace Database\Seeders;

use App\Models\ProductVariant;
use Illuminate\Database\Seeder;

class ProductVariantSeeder extends Seeder
{
    /**
     * Seed master varian produk (fokus utama: 38 varian resmi Fiber dari tabel produksi).
     */
    public function run(): void
    {
        $fiberVariants = [
            ['VE0130032BT', 'CV PUR 1.3/32 EV Bright', '1.3 / 32', '71005271', null, '71005203'],
            ['VE0130038BT', 'CV PUR 1.3/38 EV Bright', '1.3 / 38', '71005257', null, '71005201'],
            ['VE0130040DNT', 'CV PUR 1,3/40 dull NW EV TCF', '1.3 / 40', '71005261', '71005253', '71005252'],
            ['VE0130040DNW', 'CV PUR 1,3/40 dull NW EV', '1.3 / 40', '71005259', null, '71005252'],
            ['VE0150032BT9', 'CV PUR 1.5/32 EV Black Bright', '1.5 / 32', '71005275', null, '71005274'],
            ['VE0150038BT9', 'CV PUR 1.5/38 EV Black Bright', '1.5 / 38', '71005255', null, '71005262'],
            ['VE0170038BT', 'CV PUR 1,7/38 EV Bright', '1.7 / 38', '71005268', null, '71005269'],
            ['VE0170039BT9', 'CV PUR 1.7/39 EV Black Bright', '1.7 / 39', '71005256', null, '71007432'],
            ['VE0170040DNT', 'CV PUR 1,7/40 dull NW EV TCF', '1.7 / 40', '71005260', null, '71005221'],
            ['VE0170040DNW', 'CV PUR 1,7/40 dull NW EV', '1.7 / 40', '71005258', null, '71005221'],
            ['VH0130032BT', 'CV PUR 1.3/32 bright', '1.3 / 32', '71005202', '71005234', '71005203'],
            ['VH0130032BTO', 'CV PUR 1.3/32 bright OE', '1.3 / 32', '71005202', '71005234', '71005203'],
            ['VH0130038BN', 'CV PUR 1.3/38 bright NW', '1.3 / 38', '71005204', '71005235', '71005205'],
            ['VH0130038BT', 'CV PUR 1.3/38 bright', '1.3 / 38', '71005201', null, '71005201'],
            ['VH0130038BTB', 'CV PUR 1.3/38 bright for blends', '1.3 / 38', '71005224', '71005247', '71005232'],
            ['VH0130038BTO', 'CV PUR 1.3/38 bright OE', '1.3 / 38', '71005222', '71005246', '71005231'],
            ['VH0130038BTR', 'CV PUR 1.3/38 bright Ring', '1.3 / 38', '71005200', '71005233', '71005230'],
            ['VH0130044BT', 'CV PUR 1.3/44 bright', '1.3 / 44', '71005226', '71005248', '71005227'],
            ['VH0140044BT', 'CV PUR 1.4/44 bright', '1.4 / 44', '71005206', '71005236', '71005207'],
            ['VH0140051BT', 'CV PUR 1.4/51 bright', '1.4 / 51', '71005208', '71005237', '71005209'],
            ['VH0143844LLG', 'CV PUR Sorted Dry fiber', 'Sorted Dry', '71006368', null, '71006368'],
            ['VH0153851LLG', 'CV PUR Dried mixed fiber', 'Dried Mixed', '71006367', null, '71006367'],
            ['VH0170032BT', 'CV PUR 1.7/32 bright', '1.7 / 32', '71005228', '71005249', '71005229'],
            ['VH0170038BT', 'CV PUR 1.7/38 bright', '1.7 / 38', '71005212', '71005239', '71005213'],
            ['VH0170038SN', 'CV PUR 1.7/38 semi-dull NW', '1.7 / 38', '71005210', '71005238', '71005211'],
            ['VH0170042ELG', 'CV PUR Fully processed tow fiber', 'Tow Fiber', '71006366', null, '71006366'],
            ['VH0170042LLG', 'CV PUR Fully processed tow fiber', 'Tow Fiber', '71006366', null, '71006366'],
            ['VH0170044BT', 'CV PUR 1.7/44 bright', '1.7 / 44', '71005214', '71005242', '71005215'],
            ['VH0170051BT', 'CV PUR 1.7/51 bright', '1.7 / 51', '71005216', null, '71005217'],
            ['VH0170051ST', 'CV PUR 1.7/51 semi-dull', '1.7 / 51', '71005218', null, '71005219'],
            ['VH0220051BT', 'CV PUR 2,2/51 bright', '2.2 / 51', '71005279', '71005281', '71005280'],
            ['VN0130040DN', 'CV PUR 1.3/40 dull NW', '1.3 / 40', '71005251', null, '71005252'],
            ['VN0150032BT9', 'CV PUR 1.5/32 Black Bright', '1.5 / 32', '71005273', null, '71005274'],
            ['VN0150038BT9', 'CV PUR 1.5/38 Black Bright', '1.5 / 38', '71005254', null, '71005262'],
            ['VN0170039BT9', 'CV PUR 1.7/39 Black Bright', '1.7 / 39', '71005277', null, '71007432'],
            ['VN0170040DN', 'CV PUR 1.7/40 dull NW', '1.7 / 40', '71005220', '71005245', '71005221'],
            ['VN0170040DNP', 'CV PUR 1.7/40 dull NW P-Quality', '1.7 / 40', '71005272', null, '71005221'],
            ['VN0170040ST', 'CV PUR 1.7/40 semi-dull', '1.7 / 40', '71005240', null, '71005241'],
        ];

        foreach ($fiberVariants as $index => [$code, $name, $shortSpec, $sdA, $sdSl, $sdLg]) {
            ProductVariant::updateOrCreate(
                ['commodity' => 'fiber', 'code' => $code],
                [
                    'name' => $name,
                    'short_spec' => $shortSpec,
                    'default_unit' => 'Bale',
                    'attributes' => [
                        'sd_mat_a_grade' => $sdA,
                        'sd_mat_sl' => $sdSl,
                        'sd_mat_lg' => $sdLg,
                    ],
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]
            );
        }

        // Seed varian resmi Sodium Sulphate (Grade A & Grade B x 25/50/1000/2000 kg)
        $sodiumVariants = [
            ['SOD-A-25', 'Sodium Sulphate Grade A (Bag 25 Kg)', '25 KG (Grade A)', ['grade' => 'A', 'packaging_kg' => 25]],
            ['SOD-A-50', 'Sodium Sulphate Grade A (Bag 50 Kg)', '50 KG (Grade A)', ['grade' => 'A', 'packaging_kg' => 50]],
            ['SOD-A-1000', 'Sodium Sulphate Grade A (Jumbo Bag 1000 Kg)', '1000 KG (Grade A)', ['grade' => 'A', 'packaging_kg' => 1000]],
            ['SOD-A-2000', 'Sodium Sulphate Grade A (Jumbo Bag 2000 Kg)', '2000 KG (Grade A)', ['grade' => 'A', 'packaging_kg' => 2000]],
            ['SOD-B-25', 'Sodium Sulphate Grade B (Bag 25 Kg)', '25 KG (Grade B)', ['grade' => 'B', 'packaging_kg' => 25]],
            ['SOD-B-50', 'Sodium Sulphate Grade B (Bag 50 Kg)', '50 KG (Grade B)', ['grade' => 'B', 'packaging_kg' => 50]],
            ['SOD-B-1000', 'Sodium Sulphate Grade B (Jumbo Bag 1000 Kg)', '1000 KG (Grade B)', ['grade' => 'B', 'packaging_kg' => 1000]],
            ['SOD-B-2000', 'Sodium Sulphate Grade B (Jumbo Bag 2000 Kg)', '2000 KG (Grade B)', ['grade' => 'B', 'packaging_kg' => 2000]],
        ];

        foreach ($sodiumVariants as $index => [$code, $name, $shortSpec, $attrs]) {
            ProductVariant::updateOrCreate(
                ['commodity' => 'sodium', 'code' => $code],
                [
                    'name' => $name,
                    'short_spec' => $shortSpec,
                    'default_unit' => 'BAGS',
                    'attributes' => $attrs,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]
            );
        }

        // Seed dasar untuk Yarn (siap dipakai untuk ekspansi tahap berikutnya)
        $yarnVariants = [
            ['YARN-RING', 'Ring', 'Ring', 'Karung', ['karung_per_pallet' => 10, 'warna_karung' => 'Putih']],
            ['YARN-OE', 'OE', 'OE', 'Karung', ['karung_per_pallet' => 5, 'warna_karung' => 'Kuning']],
            ['YARN-MVS', 'MVS', 'MVS', 'Karung', ['karung_per_pallet' => 5, 'warna_karung' => 'Biru']],
            ['YARN-OFFGRADE', 'Off Grade', 'Off Grade', 'Karung', ['karung_per_pallet' => 10, 'warna_karung' => 'Hitam']],
            ['YARN-BLACKMISTY', 'Black Yarn Misty', 'Black Yarn Misty', 'Karung', ['karung_per_pallet' => null, 'warna_karung' => null]],
        ];

        foreach ($yarnVariants as $index => [$code, $name, $shortSpec, $unit, $attrs]) {
            ProductVariant::updateOrCreate(
                ['commodity' => 'yarn', 'code' => $code],
                [
                    'name' => $name,
                    'short_spec' => $shortSpec,
                    'default_unit' => $unit,
                    'attributes' => $attrs,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]
            );
        }

        // Seed dasar untuk Sliver
        $sliverVariants = [
            ['SLV-REG', 'Sliver Regular (Allocation)', 'Regular', 'Bags', null],
            ['SLV-EV', 'Sliver Ecovero (Allocation)', 'Ecovero', 'Bags', null],
        ];

        foreach ($sliverVariants as $index => [$code, $name, $shortSpec, $unit, $attrs]) {
            ProductVariant::updateOrCreate(
                ['commodity' => 'sliver', 'code' => $code],
                [
                    'name' => $name,
                    'short_spec' => $shortSpec,
                    'default_unit' => $unit,
                    'attributes' => $attrs,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]
            );
        }
    }
}
