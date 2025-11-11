Гаврилович Софья Валентиновна ВЕБ 22-2

ИНФОРМАЦИОННАЯ СИСТЕМА ПРОВЕРКА ПОЯСНИТЕЛЬНЫХ ЗАПИСОК

Стек: Vue+Laravel

Установка: 
composer install
composer require phpoffice/phpword
 composer require barryvdh/laravel-dompdf     
npm install
npm install axios
npm run build
cp env.example .env
php artisan key:generate
php artisan migrate:fresh --seed

Запуск:
php artisan serve
npm run dev
php artisan queue:work --queue=analysis --tries=3