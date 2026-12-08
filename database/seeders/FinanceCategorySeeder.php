<?php

namespace Database\Seeders;

use App\Models\FinanceCategory;
use Illuminate\Database\Seeder;

class FinanceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'code' => FinanceCategory::KAS_MINGGUAN_CODE,
                'slug' => FinanceCategory::KAS_MINGGUAN_SLUG,
                'name' => 'Kas Mingguan Wajib',
                'type' => 'income',
                'description' => 'Iuran kas wajib mingguan anggota FPK Rp 3.000.',
                'is_system' => true,
                'is_active' => true,
            ],
            [
                'code' => 'INC-DONASI',
                'slug' => 'donasi-pembina',
                'name' => 'Donasi & Pembina',
                'type' => 'income',
                'description' => 'Donasi sukarela pengurus, alumni, atau pembina FPK.',
                'is_system' => false,
                'is_active' => true,
            ],
            [
                'code' => 'INC-SPONSOR',
                'slug' => 'sponsorship-kemitraan',
                'name' => 'Sponsorship & Kemitraan',
                'type' => 'income',
                'description' => 'Dana sponsorship kegiatan atau kerja sama eksternal.',
                'is_system' => false,
                'is_active' => true,
            ],
            [
                'code' => 'INC-KEGIATAN',
                'slug' => 'registrasi-kegiatan',
                'name' => 'Registrasi Kegiatan & Workshop',
                'type' => 'income',
                'description' => 'Pemasukan kontribusi peserta workshop atau event FPK.',
                'is_system' => false,
                'is_active' => true,
            ],
            [
                'code' => 'INC-LAINNYA',
                'slug' => 'pemasukan-lainnya',
                'name' => 'Pemasukan Lainnya',
                'type' => 'income',
                'description' => 'Pemasukan kas organisasi di luar kategori utama.',
                'is_system' => false,
                'is_active' => true,
            ],
            [
                'code' => 'EXP-KONSUMSI',
                'slug' => 'konsumsi-kegiatan',
                'name' => 'Konsumsi Kegiatan',
                'type' => 'expense',
                'description' => 'Biaya konsumsi rapat, pelatihan, atau kegiatan FPK.',
                'is_system' => false,
                'is_active' => true,
            ],
            [
                'code' => 'EXP-PERLENGKAPAN',
                'slug' => 'perlengkapan-inventaris',
                'name' => 'Perlengkapan & Inventaris',
                'type' => 'expense',
                'description' => 'Pembelian alat, spanduk, kabel, atau inventaris.',
                'is_system' => false,
                'is_active' => true,
            ],
            [
                'code' => 'EXP-SEKRETARIAT',
                'slug' => 'kesekretariatan-atk',
                'name' => 'Kesekretariatan & ATK',
                'type' => 'expense',
                'description' => 'Cetak dokumen, LPJ, surat, sertifikat, dan ATK.',
                'is_system' => false,
                'is_active' => true,
            ],
            [
                'code' => 'EXP-ACARA',
                'slug' => 'operasional-acara',
                'name' => 'Operasional Acara & Lomba',
                'type' => 'expense',
                'description' => 'Kebutuhan teknis event, seminar, dan delegasi lomba.',
                'is_system' => false,
                'is_active' => true,
            ],
            [
                'code' => 'EXP-MEDIA',
                'slug' => 'publikasi-hosting-media',
                'name' => 'Publikasi, Hosting & Media',
                'type' => 'expense',
                'description' => 'Biaya domain, server, lisensi kreatif, dan publikasi.',
                'is_system' => false,
                'is_active' => true,
            ],
            [
                'code' => 'EXP-LAINNYA',
                'slug' => 'pengeluaran-lainnya',
                'name' => 'Pengeluaran Lainnya',
                'type' => 'expense',
                'description' => 'Pengeluaran kas organisasi di luar kategori utama.',
                'is_system' => false,
                'is_active' => true,
            ],
        ];

        foreach ($categories as $item) {
            FinanceCategory::updateOrCreate(
                ['code' => $item['code']],
                $item
            );
        }
    }
}
