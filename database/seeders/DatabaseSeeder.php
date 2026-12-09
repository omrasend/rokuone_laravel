<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Seed users — semua role admin
        User::updateOrCreate(['nip' => '123456789012345678'], [
            'name' => 'Rizki',
        ]);
        User::updateOrCreate(['nip' => '223456789012345678'], [
            'name' => 'Rasendriya',
        ]);
        User::updateOrCreate(['nip' => '323456789012345678'], [
            'name' => 'Indraprakoso',
        ]);

        $this->call([
            RokuoneDataSeeder::class,
        ]);
    }
}