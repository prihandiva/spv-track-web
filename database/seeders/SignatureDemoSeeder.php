<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserSignature;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class SignatureDemoSeeder extends Seeder
{
    public function run(): void
    {
        $demoUsers = [
            [
                'username' => 'dadan.demo',
                'nama_warehouse' => 'DADAN NURHIDAYAT',
                'email' => 'dadan.demo@spvtrack.local',
                'role' => 'manager',
                'posisi' => 'Logistics & Warehouse Manager',
                'departemen' => 'Logistics & Warehouse',
                'nomor_karyawan' => 'SPV-MGR-001',
                'needs_signature' => true,
            ],
            [
                'username' => 'spv.demo',
                'nama_warehouse' => 'BUDI SANTOSO',
                'email' => 'spv.demo@spvtrack.local',
                'role' => 'supervisor',
                'posisi' => 'Warehouse Supervisor',
                'departemen' => 'Logistics & Warehouse',
                'nomor_karyawan' => 'SPV-SPV-001',
                'needs_signature' => true,
            ],
            [
                'username' => 'security.demo',
                'nama_warehouse' => 'AGUS PRASETYO',
                'email' => 'security.demo@spvtrack.local',
                'role' => 'security',
                'posisi' => 'Security Officer',
                'departemen' => 'Security & GA',
                'nomor_karyawan' => 'SPV-SEC-001',
                'needs_signature' => true,
            ],
            [
                'username' => 'superadmin.demo',
                'nama_warehouse' => 'SYSTEM SUPERADMIN',
                'email' => 'superadmin.demo@spvtrack.local',
                'role' => 'superadmin',
                'posisi' => 'System Administrator',
                'departemen' => 'IT & Systems',
                'nomor_karyawan' => 'SPV-SYS-001',
                'needs_signature' => false,
            ],
        ];

        $disk = (string) config('signature.storage_disk', 'local');

        foreach ($demoUsers as $item) {
            $user = User::updateOrCreate(
                ['username' => $item['username']],
                [
                    'nama_warehouse' => $item['nama_warehouse'],
                    'email' => $item['email'],
                    'password' => Hash::make('password'),
                    'role' => $item['role'],
                    'posisi' => $item['posisi'],
                    'departemen' => $item['departemen'],
                    'nomor_karyawan' => $item['nomor_karyawan'],
                ]
            );

            if (! $item['needs_signature']) {
                continue;
            }

            $pngBinary = $this->makeSampleSignaturePng();
            $relativePath = "user-signatures/{$user->id}/demo-approved.png";
            Storage::disk($disk)->put($relativePath, $pngBinary);

            UserSignature::where('user_id', $user->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            UserSignature::create([
                'user_id' => $user->id,
                'file_path' => $relativePath,
                'file_hash' => hash('sha256', $pngBinary),
                'source_type' => UserSignature::SOURCE_DRAWN,
                'status' => UserSignature::STATUS_APPROVED,
                'is_active' => true,
                'uploaded_by' => $user->id,
                'uploaded_at' => now(),
                'approved_by' => $user->id,
                'approved_at' => now(),
            ]);
        }
    }

    protected function makeSampleSignaturePng(): string
    {
        $w = 400;
        $h = 160;
        $img = imagecreatetruecolor($w, $h);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        $trans = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagefilledrectangle($img, 0, 0, $w, $h, $trans);

        $ink = imagecolorallocatealpha($img, 15, 23, 42, 0);
        imagesetthickness($img, 4);
        imageline($img, 40, 110, 95, 45, $ink);
        imageline($img, 95, 45, 130, 115, $ink);
        imageline($img, 130, 115, 210, 65, $ink);
        imageline($img, 210, 65, 260, 105, $ink);
        imageline($img, 260, 105, 355, 85, $ink);
        imagesetthickness($img, 2);
        imageline($img, 55, 125, 340, 120, $ink);

        ob_start();
        imagepng($img, null, 6);
        $png = ob_get_clean();
        imagedestroy($img);

        return $png;
    }
}
