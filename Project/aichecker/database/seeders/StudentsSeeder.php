<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Student;
use Illuminate\Support\Facades\Hash;

class StudentsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
  
      public function run()
{
    $students = [
        // ВЕБ 22-1 - Разработчик веб и мультимедийных приложений
        ['name'=>'Софья','patronymic'=>'Валентиновна','surname'=>'Гаврилович','group'=>'ВЕБ 22-2','login'=>'22058','password'=>'wyxmms','plan'=>'Разработчик веб и мультимедийных приложений'],
        ['name'=>'Степан','patronymic'=>'Михайлович','surname'=>'Томилов','group'=>'ВЕБ 22-2','login'=>'22073','password'=>'gojvrc','plan'=>'Разработчик веб и мультимедийных приложений'],
        ['name'=>'Артём','patronymic'=>'Евгеньевич','surname'=>'Михальченко','group'=>'ВЕБ 22-2','login'=>'22305','password'=>'mnbvcx','plan'=>'Разработчик веб и мультимедийных приложений'],
        ['name'=>'Кирилл','patronymic'=>'Артурович','surname'=>'Баранович','group'=>'ВЕБ 22-2','login'=>'22052','password'=>'tyuiop','plan'=>'Разработчик веб и мультимедийных приложений'],
        ['name'=>'Иван','patronymic'=>'Павлович','surname'=>'Соколов','group'=>'ВЕБ 22-1','login'=>'22005','password'=>'plmokn','plan'=>'Разработчик веб и мультимедийных приложений'],
        ['name'=>'Ольга','patronymic'=>'Николаевна','surname'=>'Морозова','group'=>'ВЕБ 22-1','login'=>'22006','password'=>'zxcvbn','plan'=>'Разработчик веб и мультимедийных приложений'],
        ['name'=>'Никита','patronymic'=>'Романович','surname'=>'Волков','group'=>'ВЕБ 22-1','login'=>'22007','password'=>'asdfgh','plan'=>'Разработчик веб и мультимедийных приложений'],
        ['name'=>'Светлана','patronymic'=>'Анатольевна','surname'=>'Федорова','group'=>'ВЕБ 22-1','login'=>'22008','password'=>'ghjkll','plan'=>'Разработчик веб и мультимедийных приложений'],
        ['name'=>'Максим','patronymic'=>'Михайлович','surname'=>'Белов','group'=>'ВЕБ 22-1','login'=>'22009','password'=>'qweasd','plan'=>'Разработчик веб и мультимедийных приложений'],
        ['name'=>'Анастасия','patronymic'=>'Петровна','surname'=>'Новикова','group'=>'ВЕБ 22-1','login'=>'22010','password'=>'rtyuio','plan'=>'Разработчик веб и мультимедийных приложений'],

        // ВЕБ 22-2 - Специалист по информационным системам
        ['name'=>'Роман','patronymic'=>'Денисович','surname'=>'Лебедев','group'=>'ВЕБ 22-2','login'=>'22011','password'=>'plujnb','plan'=>'Специалист по информационным системам'],
        ['name'=>'Ксения','patronymic'=>'Ильинична','surname'=>'Ковалёва','group'=>'ВЕБ 22-2','login'=>'22012','password'=>'zplmok','plan'=>'Специалист по информационным системам'],
        ['name'=>'Владимир','patronymic'=>'Юрьевич','surname'=>'Гусев','group'=>'ВЕБ 22-2','login'=>'22013','password'=>'qazwsx','plan'=>'Специалист по информационным системам'],
        ['name'=>'Татьяна','patronymic'=>'Борисовна','surname'=>'Воронова','group'=>'ВЕБ 22-2','login'=>'22014','password'=>'edcrfv','plan'=>'Специалист по информационным системам'],
        ['name'=>'Павел','patronymic'=>'Олегович','surname'=>'Богданов','group'=>'ВЕБ 22-2','login'=>'22015','password'=>'tgbyhn','plan'=>'Специалист по информационным системам'],
        ['name'=>'Ирина','patronymic'=>'Михайловна','surname'=>'Романова','group'=>'ВЕБ 22-2','login'=>'22016','password'=>'ujmikl','plan'=>'Специалист по информационным системам'],
        ['name'=>'Сергей','patronymic'=>'Викторович','surname'=>'Киселёв','group'=>'ВЕБ 22-2','login'=>'22017','password'=>'ikuolt','plan'=>'Специалист по информационным системам'],
        ['name'=>'Юлия','patronymic'=>'Андреевна','surname'=>'Макарова','group'=>'ВЕБ 22-2','login'=>'22018','password'=>'yhnmju','plan'=>'Специалист по информационным системам'],
        ['name'=>'Константин','patronymic'=>'Леонидович','surname'=>'Соловьёв','group'=>'ВЕБ 22-2','login'=>'22019','password'=>'bnmzlk','plan'=>'Специалист по информационным системам'],
        ['name'=>'Полина','patronymic'=>'Степановна','surname'=>'Горбачёва','group'=>'ВЕБ 22-2','login'=>'22020','password'=>'olpijn','plan'=>'Специалист по информационным системам'],

        // Смешанные группы - Администратор баз данных
        ['name'=>'Григорий','patronymic'=>'Никитич','surname'=>'Мельников','group'=>'ВЕБ 22-1','login'=>'22021','password'=>'qwerty','plan'=>'Администратор баз данных'],
        ['name'=>'Дарья','patronymic'=>'Егоровна','surname'=>'Павлова','group'=>'ВЕБ 22-1','login'=>'22022','password'=>'tyghbn','plan'=>'Администратор баз данных'],
        ['name'=>'Фёдор','patronymic'=>'Яковлевич','surname'=>'Тихонов','group'=>'ВЕБ 22-1','login'=>'22023','password'=>'vfrtgb','plan'=>'Администратор баз данных'],
        ['name'=>'Арина','patronymic'=>'Васильевна','surname'=>'Белова','group'=>'ВЕБ 22-1','login'=>'22024','password'=>'plokij','plan'=>'Администратор баз данных'],
        ['name'=>'Егор','patronymic'=>'Платонович','surname'=>'Никитин','group'=>'ВЕБ 22-2','login'=>'22025','password'=>'zxcvnm','plan'=>'Администратор баз данных'],
        ['name'=>'Надежда','patronymic'=>'Григорьевна','surname'=>'Селезнёва','group'=>'ВЕБ 22-2','login'=>'22026','password'=>'qazxsw','plan'=>'Администратор баз данных'],
        ['name'=>'Артур','patronymic'=>'Ринатович','surname'=>'Котов','group'=>'ВЕБ 22-2','login'=>'22027','password'=>'wsxedc','plan'=>'Администратор баз данных'],
        ['name'=>'Виктория','patronymic'=>'Олеговна','surname'=>'Ширяева','group'=>'ВЕБ 22-2','login'=>'22028','password'=>'rfvtgb','plan'=>'Администратор баз данных'],
        ['name'=>'Леонид','patronymic'=>'Фёдорович','surname'=>'Карасев','group'=>'ВЕБ 22-1','login'=>'22029','password'=>'tgbnhy','plan'=>'Администратор баз данных'],
        ['name'=>'Марина','patronymic'=>'Романовна','surname'=>'Лазарева','group'=>'ВЕБ 22-1','login'=>'22030','password'=>'yhnujm','plan'=>'Администратор баз данных'],
    ];

    foreach ($students as $student) {
        Student::create([
            'name' => $student['name'],
            'patronymic' => $student['patronymic'],
            'surname' => $student['surname'],
            'group' => $student['group'],
            'login' => $student['login'],
            'password' => Hash::make($student['password']),
            'plan' => $student['plan'],
        ]);
    }
}
}
