<?php

namespace Database\Seeders;

use App\Models\University;
use Illuminate\Database\Seeder;

class UniversitySeeder extends Seeder
{
    public function run(): void
    {
        University::firstOrCreate(
            ['university_code' => 'KU-001'],
            [
                'name' => 'Korea University',
                'unique_code' => 'REIAC-KU-101',
                'email' => 'korea.uni@reiac.com',
                'phone' => '+82 2-3290-1114',
                'password' => '12345678',
                'country' => 'South Korea',
                'address' => '145 Anam-ro, Seongbuk-gu, Seoul, South Korea',
                'status' => 'active',
            ]
        );
    }
}
