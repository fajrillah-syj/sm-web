<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Agency;
use App\Models\Group;
use App\Models\Artist;
use App\Models\Album;

class KpopSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat Data Agensi (Tabel 1)
        $sm = Agency::create([
            'name' => 'SM Entertainment',
            'headquarters' => 'Seoul, South Korea',
            'founded_year' => 1995,
        ]);

        // 2. Buat Data Grup (Tabel 2)
        $nct127 = Group::create([
            'agency_id' => $sm->id,
            'name' => 'NCT 127',
            'debut_date' => '2016-07-07',
        ]);

        $nctDream = Group::create([
            'agency_id' => $sm->id,
            'name' => 'NCT DREAM',
            'debut_date' => '2016-08-25',
        ]);

        // 3. Buat Data Anggota (Tabel 3)
        Artist::create([
            'group_id' => $nct127->id,
            'stage_name' => 'Jaehyun',
            'birth_name' => 'Jeong Yoon-oh',
            'position' => 'Main Vocalist, Lead Dancer',
        ]);

        Artist::create([
            'group_id' => $nctDream->id,
            'stage_name' => 'Jaemin',
            'birth_name' => 'Na Jae-min',
            'position' => 'Lead Dancer, Visual',
        ]);

        // 4. Buat Data Album (Tabel 4)
        Album::create([
            'group_id' => $nct127->id,
            'title' => 'Fact Check',
            'release_date' => '2023-10-06',
            'type' => 'Studio Album',
        ]);

        Album::create([
            'group_id' => $nctDream->id,
            'title' => 'Beat It Up',
            'release_date' => '2024-11-11',
            'type' => 'Studio Album',
        ]);
    }
}