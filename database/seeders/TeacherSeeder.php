<?php
// database/seeders/TeacherSeeder.php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class TeacherSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->count(5)->create();
    }
}
