<?php

namespace Database\Seeders;

use App\Models\File;
use Illuminate\Database\Seeder;
use App\Models\Student; 
use Illuminate\Support\Facades\DB;

class FileSeeder extends Seeder
{
  public function run()
    {

        // 1. Получаем всех студентов из базы данных
        $students = Student::all();

        if ($students->isEmpty()) {
            $this->command->info('В таблице студентов нет записей. Файлы не были созданы.');
            return;
        }

        $filesData = [];

        // 2. Проходим по каждому студенту
        foreach ($students as $student) {
            
            // 3. Решаем, создавать ли для этого студента ссылку (например, для 80% студентов)
            // Это имитирует ситуацию, когда не все студенты сдали работу
            if (rand(1, 10) <= 8) {
                $filesData[] = [
                    'students_id' => $student->id,
                    // 4. Генерируем ссылку, используя НАСТОЯЩИЙ логин студента
                    'reference'   => "https://gitlab.irkat.ru/{$student->login}/kp_v.02.git",
                    'status'      => 'loaded',
                    'date'        => now()->subDays(rand(1, 30)),
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ];
            }
        }
        
        // 5. Вставляем все подготовленные данные одним запросом
        if (!empty($filesData)) {
            File::insert($filesData);
        }
    }
}
