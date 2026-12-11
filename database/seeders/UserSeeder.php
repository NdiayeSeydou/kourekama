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
        User::firstOrCreate(
            ['email' => 'kourekama@gmail.com'],
            [
                'name' => 'kourekama',
                'password' => Hash::make('kourekama123'), // change le mot de passe après
            ]
        );

        User::firstOrCreate(
            ['email' => 'ndiaye@gmail.com'],
            [
                'name' => 'ndiaye',
                'password' => Hash::make('ndiaye123'), // change le mot de passe après
            ]
        );
    }
}
