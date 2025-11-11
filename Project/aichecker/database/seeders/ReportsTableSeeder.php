<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Report;
use App\Models\Student;
use App\Models\Employee;
use App\Models\File;
use Illuminate\Support\Facades\DB;

class ReportSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Очищаем таблицу перед заполнением
        DB::table('reports')->delete();

        $reports = [
            [
                'title' => 'Система проверки курсовых работ',
                'students_id' => 1,
                'employees_id' => 1,
                'status' => 'new',
                'comment' => null,
            ],
            [
                'title' => 'Подбор персонализированных подарков',
                'students_id' => 2,
                'employees_id' => 8,
                'status' => 'new',
                'comment' => null,
            ]
        ];

        foreach ($reports as $reportData) {
            // Создаем файл для отчета
            $file = File::create([
                'students_id' => $reportData['students_id'],
                'reference' => "https://gitlab.irkat.ru/student{$reportData['students_id']}/kp_v.02.git",
                'status' => 'loaded',
                'date' => now(),
            ]);

            // Создаем отчет с ссылкой на файл
            Report::create([
                'title' => $reportData['title'],
                'students_id' => $reportData['students_id'],
                'employees_id' => $reportData['employees_id'],
                'files_id' => $file->id,
                'status' => $reportData['status'],
                'comment' => $reportData['comment'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->command->info('Сидер ReportSeeder успешно выполнен! Создано 2 отчета.');
    }
}