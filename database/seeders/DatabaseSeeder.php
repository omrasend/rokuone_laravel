<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Seed users — semua role admin
        User::updateOrCreate(['nip' => '123456789012345678'], [
            'name' => 'Rizki',
            'password' => Hash::make('x'),
            'role' => 'admin',
        ]);
        User::updateOrCreate(['nip' => '223456789012345678'], [
            'name' => 'Rasendriya',
            'password' => Hash::make('x'),
            'role' => 'admin',
        ]);
        User::updateOrCreate(['nip' => '323456789012345678'], [
            'name' => 'Indraprakoso',
            'password' => Hash::make('x'),
            'role' => 'admin',
        ]);

        $this->call([
            RokuoneDataSeeder::class,
        ]);
    }
}