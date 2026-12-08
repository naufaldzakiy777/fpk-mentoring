<?php

namespace Database\Seeders;

use App\Models\FpkMember;
use App\Models\User;
use Illuminate\Database\Seeder;

class FpkMemberSeeder extends Seeder
{
    public function run(): void
    {
        // Extracted directly from https://www.forumprogrammerkaputama.my.id/tentang-kami (generationsList).
        // Generasi 3 (2026/2027) is active; Generasi 1-2 are archived demisioner rosters.
        $members = [
            ['slug' => 'fpk-g3-m-jeffry-fadhil', 'name' => 'M Jeffry Fadhil', 'generation' => 3, 'position' => 'Ketua', 'division' => 'BPH Inti', 'is_active' => true],
            ['slug' => 'fpk-g3-syarifah-ade-matsura', 'name' => 'Syarifah Ade Matsura', 'generation' => 3, 'position' => 'Wakil Ketua', 'division' => 'BPH Inti', 'is_active' => true],
            ['slug' => 'fpk-g3-audi-putri-sadiwa', 'name' => 'Audi Putri Sadiwa', 'generation' => 3, 'position' => 'Sekretaris', 'division' => 'BPH Inti', 'is_active' => true],
            ['slug' => 'fpk-g3-tegar-firmansyah', 'name' => 'Tegar Firmansyah', 'generation' => 3, 'position' => 'Wakil Sekretaris', 'division' => 'BPH Inti', 'is_active' => true],
            ['slug' => 'fpk-g3-mutia-zahra-nasution', 'name' => 'Mutia Zahra Nasution', 'generation' => 3, 'position' => 'Bendahara', 'division' => 'BPH Inti', 'is_active' => true],
            ['slug' => 'fpk-g3-erly-putry-zefani', 'name' => 'Erly Putry Zefani', 'generation' => 3, 'position' => 'Wakil Bendahara', 'division' => 'BPH Inti', 'is_active' => true],
            ['slug' => 'fpk-g3-suclyn-agus-tirta', 'name' => 'Suclyn Agus Tirta', 'generation' => 3, 'position' => 'Development', 'division' => 'Development', 'is_active' => true],
            ['slug' => 'fpk-g3-rangga-aditya', 'name' => 'Rangga Aditya', 'generation' => 3, 'position' => 'Development', 'division' => 'Development', 'is_active' => true],
            ['slug' => 'fpk-g3-muhammad-naufal-dzakiy', 'name' => 'Muhammad Naufal Dzakiy', 'generation' => 3, 'position' => 'Development', 'division' => 'Development', 'is_active' => true],
            ['slug' => 'fpk-g3-muhammad-fauzi', 'name' => 'Muhammad Fauzi', 'generation' => 3, 'position' => 'Ketua Humas', 'division' => 'Humas', 'is_active' => true],
            ['slug' => 'fpk-g3-firly-aditya-sukmono', 'name' => 'Firly Aditya Sukmono', 'generation' => 3, 'position' => 'Humas', 'division' => 'Humas', 'is_active' => true],
            ['slug' => 'fpk-g3-muhammad-aireel-hasbi', 'name' => 'Muhammad Aireel Hasbi', 'generation' => 3, 'position' => 'Humas', 'division' => 'Humas', 'is_active' => true],
            ['slug' => 'fpk-g3-rahmat-sang-jaya-gulo', 'name' => 'Rahmat Sang Jaya Gulo', 'generation' => 3, 'position' => 'Humas', 'division' => 'Humas', 'is_active' => true],
            ['slug' => 'fpk-g3-bagus-prasetya-nasution', 'name' => 'Bagus Prasetya Nasution', 'generation' => 3, 'position' => 'Humas', 'division' => 'Humas', 'is_active' => true],
            ['slug' => 'fpk-g3-muhammad-gifary', 'name' => 'Muhammad Gifary', 'generation' => 3, 'position' => 'Ketua Media Creative', 'division' => 'Media Creative', 'is_active' => true],
            ['slug' => 'fpk-g3-irfan-fauzan', 'name' => 'Irfan Fauzan', 'generation' => 3, 'position' => 'Media Creative', 'division' => 'Media Creative', 'is_active' => true],
            ['slug' => 'fpk-g3-dariah-jaudah', 'name' => 'Dariah Jaudah', 'generation' => 3, 'position' => 'Media Creative', 'division' => 'Media Creative', 'is_active' => true],
            ['slug' => 'fpk-g3-mhd-hafidz-syabani', 'name' => 'Mhd. Hafidz Sya’bani', 'generation' => 3, 'position' => 'Media Creative', 'division' => 'Media Creative', 'is_active' => true],
            ['slug' => 'fpk-g3-putri-cahya-pratiwi', 'name' => 'Putri Cahya Pratiwi', 'generation' => 3, 'position' => 'Media Creative', 'division' => 'Media Creative', 'is_active' => true],

            ['slug' => 'fpk-g2-risky-firmansyah-manik', 'name' => 'Risky Firmansyah Manik', 'generation' => 2, 'position' => 'Ketua', 'division' => 'BPH Inti', 'is_active' => false],
            ['slug' => 'fpk-g2-abdi-guna-setiawan', 'name' => 'Abdi Guna Setiawan', 'generation' => 2, 'position' => 'Wakil Ketua', 'division' => 'BPH Inti', 'is_active' => false],
            ['slug' => 'fpk-g2-ade-aulia-dharma', 'name' => 'Ade Aulia Dharma', 'generation' => 2, 'position' => 'Sekretaris', 'division' => 'BPH Inti', 'is_active' => false],
            ['slug' => 'fpk-g2-nazwa-intan-sari', 'name' => 'Nazwa Intan Sari', 'generation' => 2, 'position' => 'Wakil Sekretaris', 'division' => 'BPH Inti', 'is_active' => false],
            ['slug' => 'fpk-g2-reyva-ryo-al-hafiz', 'name' => 'Reyva Ryo Al Hafiz', 'generation' => 2, 'position' => 'Bendahara', 'division' => 'BPH Inti', 'is_active' => false],
            ['slug' => 'fpk-g2-citra-pratiwi', 'name' => 'Citra Pratiwi', 'generation' => 2, 'position' => 'Wakil Bendahara', 'division' => 'BPH Inti', 'is_active' => false],
            ['slug' => 'fpk-g2-m-jeffry-fadhil', 'name' => 'M Jeffry Fadhil', 'generation' => 2, 'position' => 'Ketua Kader', 'division' => 'Kader', 'is_active' => false],
            ['slug' => 'fpk-g2-audi-putri-sadiwa', 'name' => 'Audi Putri Sadiwa', 'generation' => 2, 'position' => 'Kader', 'division' => 'Kader', 'is_active' => false],
            ['slug' => 'fpk-g2-farhan-ahmad', 'name' => 'Farhan Ahmad', 'generation' => 2, 'position' => 'Kader', 'division' => 'Kader', 'is_active' => false],
            ['slug' => 'fpk-g2-novenda-sitepu', 'name' => 'Novenda Sitepu', 'generation' => 2, 'position' => 'Ketua Humas', 'division' => 'Humas', 'is_active' => false],
            ['slug' => 'fpk-g2-khairul-amri', 'name' => 'Khairul Amri', 'generation' => 2, 'position' => 'Humas', 'division' => 'Humas', 'is_active' => false],
            ['slug' => 'fpk-g2-regiba-fihi', 'name' => 'Regiba Fihi', 'generation' => 2, 'position' => 'Humas', 'division' => 'Humas', 'is_active' => false],
            ['slug' => 'fpk-g2-muhammad-gifary', 'name' => 'Muhammad Gifary', 'generation' => 2, 'position' => 'Ketua Media Creative', 'division' => 'Media Creative', 'is_active' => false],
            ['slug' => 'fpk-g2-syarifah-ade-matsura', 'name' => 'Syarifah Ade Matsura', 'generation' => 2, 'position' => 'Media Creative', 'division' => 'Media Creative', 'is_active' => false],
            ['slug' => 'fpk-g2-mutia-zahra-nasution', 'name' => 'Mutia Zahra Nasution', 'generation' => 2, 'position' => 'Media Creative', 'division' => 'Media Creative', 'is_active' => false],

            ['slug' => 'fpk-g1-risky-firmansyah-manik', 'name' => 'Risky Firmansyah Manik', 'generation' => 1, 'position' => 'Ketua', 'division' => 'BPH Inti', 'is_active' => false],
            ['slug' => 'fpk-g1-muhammad-hiszat', 'name' => 'Muhammad Hiszat', 'generation' => 1, 'position' => 'Wakil Ketua', 'division' => 'BPH Inti', 'is_active' => false],
            ['slug' => 'fpk-g1-ade-aulia-dharma', 'name' => 'Ade Aulia Dharma', 'generation' => 1, 'position' => 'Sekretaris', 'division' => 'BPH Inti', 'is_active' => false],
            ['slug' => 'fpk-g1-rizka-aprillia-azzahra', 'name' => 'Rizka Aprillia Azzahra', 'generation' => 1, 'position' => 'Wakil Sekretaris', 'division' => 'BPH Inti', 'is_active' => false],
            ['slug' => 'fpk-g1-reyva-ryo-al-hafiz', 'name' => 'Reyva Ryo Al Hafiz', 'generation' => 1, 'position' => 'Bendahara', 'division' => 'BPH Inti', 'is_active' => false],
            ['slug' => 'fpk-g1-andini-pratiwi', 'name' => 'Andini Pratiwi', 'generation' => 1, 'position' => 'Wakil Bendahara', 'division' => 'BPH Inti', 'is_active' => false],
            ['slug' => 'fpk-g1-abdi-guna-setiawan', 'name' => 'Abdi Guna Setiawan', 'generation' => 1, 'position' => 'Ketua Kader', 'division' => 'Kader', 'is_active' => false],
            ['slug' => 'fpk-g1-nurul-hasanah', 'name' => 'Nurul Hasanah', 'generation' => 1, 'position' => 'Kader', 'division' => 'Kader', 'is_active' => false],
            ['slug' => 'fpk-g1-habib-nasution', 'name' => 'Habib Nasution', 'generation' => 1, 'position' => 'Ketua Humas', 'division' => 'Humas', 'is_active' => false],
            ['slug' => 'fpk-g1-novenda-sitepu', 'name' => 'Novenda Sitepu', 'generation' => 1, 'position' => 'Humas', 'division' => 'Humas', 'is_active' => false],
            ['slug' => 'fpk-g1-nazwa-intan-sari', 'name' => 'Nazwa Intan Sari', 'generation' => 1, 'position' => 'Ketua Media Creative', 'division' => 'Media Creative', 'is_active' => false],
            ['slug' => 'fpk-g1-citra-pratiwi', 'name' => 'Citra Pratiwi', 'generation' => 1, 'position' => 'Media Creative', 'division' => 'Media Creative', 'is_active' => false],
        ];

        $linkedUserIds = [];

        foreach ($members as $item) {
            $matchedUserId = User::where('name', $item['name'])->value('id');

            // Link a matching User only to their highest-generation record to preserve unique user_id.
            $userIdToAssign = null;
            if ($matchedUserId !== null && ! in_array($matchedUserId, $linkedUserIds, true)) {
                $alreadyLinkedElsewhere = FpkMember::where('user_id', $matchedUserId)
                    ->where('slug', '!=', $item['slug'])
                    ->exists();

                if (! $alreadyLinkedElsewhere) {
                    $userIdToAssign = $matchedUserId;
                    $linkedUserIds[] = $matchedUserId;
                }
            }

            FpkMember::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'name' => $item['name'],
                    'generation' => $item['generation'],
                    'position' => $item['position'],
                    'division' => $item['division'],
                    'is_active' => $item['is_active'],
                    'user_id' => $userIdToAssign,
                ]
            );
        }
    }
}
