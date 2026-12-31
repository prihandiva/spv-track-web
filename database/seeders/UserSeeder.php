<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaultPassword = Hash::make('password');

        // 1. Akun Superadmin & Admin
        $managementUsers = [
            [
                'name' => 'DADAN NURHIDAYAT',
                'username' => 'dadan',
                'email' => 'dadan@spvtrack.com',
                'password' => $defaultPassword,
                'role' => 'superadmin',
                'posisi' => 'Logistics & Warehouse Manager',
                'departemen' => 'Logistics & Warehouse',
                'nomor_karyawan' => 'SPV-MGR-001',
            ],
            [
                'name' => 'HENDRI PURNOMO',
                'username' => 'hendri',
                'email' => 'hendri@spvtrack.com',
                'password' => $defaultPassword,
                'role' => 'admin',
                'posisi' => 'Admin Warehouse',
                'departemen' => 'Logistics & Warehouse',
                'nomor_karyawan' => 'SPV-ADM-001',
            ],
            // Akun demo / sistem untuk kelancaran automated testing & fallback
            [
                'name' => 'Super Administrator',
                'username' => 'superadmin',
                'email' => 'superadmin@spvtrack.com',
                'password' => $defaultPassword,
                'role' => 'superadmin',
                'posisi' => 'Logistics & Warehouse Manager',
                'departemen' => 'Logistics & Warehouse',
                'nomor_karyawan' => 'SPV-MGR-000',
            ],
            [
                'name' => 'Admin Warehouse (Outbound)',
                'username' => 'admin',
                'email' => 'admin@spvtrack.com',
                'password' => $defaultPassword,
                'role' => 'admin',
                'logistics_scope' => 'outbound',
            ],
            [
                'name' => 'Admin Weighbridge (Inbound)',
                'username' => 'admin_inbound',
                'email' => 'admin_inbound@spvtrack.com',
                'password' => $defaultPassword,
                'role' => 'admin',
                'logistics_scope' => 'inbound',
            ],
            [
                'name' => 'Operator Lapangan (Outbound)',
                'username' => 'operator',
                'email' => 'operator@spvtrack.com',
                'password' => $defaultPassword,
                'role' => 'operator',
                'logistics_scope' => 'outbound',
            ],
            [
                'name' => 'Operator Unloading (Inbound)',
                'username' => 'operator_inbound',
                'email' => 'operator_inbound@spvtrack.com',
                'password' => $defaultPassword,
                'role' => 'operator',
                'logistics_scope' => 'inbound',
            ],
            [
                'name' => 'Supervisor Warehouse',
                'username' => 'supervisor',
                'email' => 'supervisor@spvtrack.com',
                'password' => $defaultPassword,
                'role' => 'supervisor',
                'posisi' => 'Warehouse Supervisor',
                'departemen' => 'Logistics & Warehouse',
                'nomor_karyawan' => 'SPV-SPV-001',
            ],
            [
                'name' => 'Manager Warehouse (Outbound)',
                'username' => 'manager',
                'email' => 'manager@spvtrack.com',
                'password' => $defaultPassword,
                'role' => 'manager',
                'logistics_scope' => 'outbound',
                'posisi' => 'Warehouse Operations Manager',
                'departemen' => 'Logistics & Warehouse',
                'nomor_karyawan' => 'SPV-MGR-002',
            ],
            [
                'name' => 'Manager Inbound',
                'username' => 'manager_inbound',
                'email' => 'manager_inbound@spvtrack.com',
                'password' => $defaultPassword,
                'role' => 'manager',
                'logistics_scope' => 'inbound',
                'posisi' => 'Inbound Operations Manager',
                'departemen' => 'Logistics & Warehouse',
                'nomor_karyawan' => 'SPV-MGR-003',
            ],
            [
                'name' => 'Petugas BondedZone',
                'username' => 'bondedzone',
                'email' => 'bondedzone@spvtrack.com',
                'password' => $defaultPassword,
                'role' => 'bondedzone',
                'posisi' => 'BondedZone Officer',
                'departemen' => 'Exim & Bea Cukai',
                'nomor_karyawan' => 'SPV-BZ-001',
            ],
            [
                'name' => 'Petugas Security',
                'username' => 'security',
                'email' => 'security@spvtrack.com',
                'password' => $defaultPassword,
                'role' => 'security',
                'posisi' => 'Security Pos Utama',
                'departemen' => 'Security & GA',
                'nomor_karyawan' => 'SPV-SEC-001',
            ],
        ];

        foreach ($managementUsers as $user) {
            $existing = User::where('username', $user['username'])->first()
                ?? User::where('email', $user['email'])->first();

            if ($existing) {
                $payload = $user;
                if ($existing->email !== $user['email'] && User::where('email', $user['email'])->where('id', '!=', $existing->id)->exists()) {
                    unset($payload['email']);
                }
                $existing->update($payload);
            } else {
                User::create($user);
            }
        }

        // 2. Operator Lapangan (29 Operator Unik)
        $operators = [
            'Agus Rohiman',
            'Ahmad Junaedi',
            'Alfero Rizki Ramadhan',
            'Andri Fany Kustiawan',
            'Aries Kuswandana',
            'Barri',
            'Dani Mulyana',
            'Dede Jaenudin',
            'Dendo Rahmadi',
            'Diana',
            'Edeng',
            'Eka Prasetya',
            'Firmansyah',
            'Karna',
            'Kiki Firmansyah',
            'Muhammad Ikhsan',
            'Muhammad Ilham Ramadan',
            'Novi Anwar',
            'Pendik Yulianto',
            'Rahman Bahrudin',
            'Saeful Fajar Sidik',
            'Setio Budi',
            'Slamet Liehardjo',
            'Surono',
            'Tri Setyargo',
            'Ujang Heri',
            'Ujang Jamaludin',
            'Ukas',
            'Wahyudin',
        ];

        foreach ($operators as $nama) {
            $username = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '.', $nama), '.'));
            $email = "{$username}@spvtrack.com";

            User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $nama,
                    'username' => $username,
                    'password' => $defaultPassword,
                    'role' => 'operator',
                ]
            );
        }
    }
}
