<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $baseAccounts = [
            [
                'email' => 'superadmin@fpk.id',
                'npm' => 'superadmin',
                'name' => 'Muhammad Naufal Dzakiy',
                'role' => 'superadmin',
                'prodi' => 'Teknik Informatika (S1)',
            ],
            [
                'email' => 'admin@fpk.id',
                'npm' => 'admin',
                'name' => 'M Jeffry Fadhil',
                'role' => 'admin',
                'prodi' => 'Sistem Informasi (S1)',
            ],
            [
                'email' => 'bendahara@fpk.id',
                'npm' => '24441068',
                'name' => 'Mutia Zahra Nasution',
                'role' => 'bendahara',
                'prodi' => 'Sistem Informasi (S1)',
            ],
            [
                'email' => 'viewer@fpk.id',
                'npm' => '25451054',
                'name' => 'Tegar Firmansyah',
                'role' => 'viewer',
                'prodi' => 'Teknik Informatika (S1)',
            ],
        ];

        foreach ($baseAccounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'npm' => $account['npm'],
                    'name' => $account['name'],
                    'password' => Hash::make('password'),
                    'role' => $account['role'],
                    'prodi' => $account['prodi'],
                    'phone' => null,
                ]
            );
        }

        $this->call(FpkMemberSeeder::class);
        $this->call(FinanceCategorySeeder::class);
    }
}
