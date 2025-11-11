<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Employee;
use Illuminate\Support\Facades\Hash;

class EmployeeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $employees = [
            ['surname'=>'Александрова','name'=>'Алёна','patronymic'=>'Сергеевна','login'=>'AlexsandrovaA','password'=>'zurtdv'],
            ['surname'=>'Иванов','name'=>'Дмитрий','patronymic'=>'Сергеевич','login'=>'IvanovD','password'=>'qazplm'],
            ['surname'=>'Смирнова','name'=>'Марина','patronymic'=>'Андреевна','login'=>'SmirnovaM','password'=>'mnbvcx'],
            ['surname'=>'Кузнецов','name'=>'Алексей','patronymic'=>'Павлович','login'=>'KuznetsovA','password'=>'tyuiop'],
            ['surname'=>'Морозова','name'=>'Ирина','patronymic'=>'Алексеевна','login'=>'MorozovaI','password'=>'plmokn'],
            ['surname'=>'Волков','name'=>'Никита','patronymic'=>'Григорьевич','login'=>'VolkovN','password'=>'zxcvbn'],
            ['surname'=>'Огородникова','name'=>'Наталья','patronymic'=>'Романовна','login'=>'OgorodnikovaN','password'=>'asdfgh'],
            ['surname'=>'Денисова','name'=>'Анна','patronymic'=>'Степановна','login'=>'DenisovaA','password'=>'rtyuio'],
            ['surname'=>'Ковалёва','name'=>'Полина','patronymic'=>'Олеговна','login'=>'KovalevaP','password'=>'plujnb'],
            ['surname'=>'Соловьёв','name'=>'Егор','patronymic'=>'Романович','login'=>'SolovyevE','password'=>'zplmok'],
            ['surname'=>'Гусев','name'=>'Виктор','patronymic'=>'Петрович','login'=>'GusevV','password'=>'qazwsx'],
            ['surname'=>'Воронова','name'=>'Татьяна','patronymic'=>'Анатольевна','login'=>'VoronovaT','password'=>'edcrfv'],
            ['surname'=>'Богданов','name'=>'Павел','patronymic'=>'Леонидович','login'=>'BogdanovP','password'=>'tgbyhn'],
            ['surname'=>'Романова','name'=>'Ирина','patronymic'=>'Дмитриевна','login'=>'RomanovaI','password'=>'ujmikl'],
            ['surname'=>'Киселёв','name'=>'Сергей','patronymic'=>'Викторович','login'=>'KiselevS','password'=>'yhnmju'],
            ['surname'=>'Макарова','name'=>'Юлия','patronymic'=>'Александровна','login'=>'MakarovaY','password'=>'plokij'],
            ['surname'=>'Соловьёв','name'=>'Константин','patronymic'=>'Валерьевич','login'=>'SolovyevK','password'=>'qwerty'],
            ['surname'=>'Горбачёва','name'=>'Полина','patronymic'=>'Степановна','login'=>'GorbachevaP','password'=>'tyghbn'],
            ['surname'=>'Мельников','name'=>'Григорий','patronymic'=>'Евгеньевич','login'=>'MelnikovG','password'=>'vfrtgb'],
            ['surname'=>'Павлова','name'=>'Дарья','patronymic'=>'Игоревна','login'=>'PavlovaD','password'=>'ploknm'],
            ['surname'=>'Тихонов','name'=>'Фёдор','patronymic'=>'Алексеевич','login'=>'TikhonovF','password'=>'zxcvnm'],
            ['surname'=>'Белова','name'=>'Арина','patronymic'=>'Петровна','login'=>'BelovaA','password'=>'qazxsw'],
            ['surname'=>'Никитин','name'=>'Егор','patronymic'=>'Максимович','login'=>'NikitinE','password'=>'wsxedc'],
            ['surname'=>'Селезнёва','name'=>'Надежда','patronymic'=>'Георгиевна','login'=>'SeleznevaN','password'=>'rfvtgb'],
            ['surname'=>'Котов','name'=>'Артур','patronymic'=>'Станиславович','login'=>'KotovA','password'=>'tgbnhy'],
            ['surname'=>'Ширяева','name'=>'Виктория','patronymic'=>'Владимировна','login'=>'ShiryaevaV','password'=>'yhnujm'],
            ['surname'=>'Карасев','name'=>'Леонид','patronymic'=>'Фёдорович','login'=>'KarasevL','password'=>'plmkoq'],
            ['surname'=>'Лазарева','name'=>'Марина','patronymic'=>'Борисовна','login'=>'LazarevaM','password'=>'qwzert'],
            ['surname'=>'Смирнов','name'=>'Александр','patronymic'=>'Николаевич','login'=>'SmirnovA','password'=>'tyuiop'],
            ['surname'=>'Попова','name'=>'Оксана','patronymic'=>'Юрьевна','login'=>'PopovaO','password'=>'ghjkll'],
        ];
        foreach ($employees as $index => $data) {
            if ($index === 0) {
                $role = 'admin';
            } elseif (in_array($index, [1, 2])) {
                $role = 'chairman';
            } else {
                $role = 'teacher';
            }

            Employee::create([
                'surname' => $data['surname'],
                'name' => $data['name'],
                'patronymic' => $data['patronymic'],
                'login' => $data['login'],
                'password' => Hash::make($data['password']),
                'role' => $role,
            ]);
        }
    }
}
