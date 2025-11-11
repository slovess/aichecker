<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Database\Seeders\StudentsSeeder;
use Database\Seeders\EmployeeSeeder;
use Database\Seeders\FileSeeder;
use Database\Seeders\ProgramCriteriasSeeder;
use Database\Seeders\ReportsTableSeeder;


class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
    
    $this->call(EmployeeSeeder::class);

    $this->call(StudentsSeeder::class);

    $this->call(FileSeeder::class);

    // Сиды, специфичные для пояснительной записки / программной части
    $this->call(ProgramCriteriasSeeder::class);



    }
}
