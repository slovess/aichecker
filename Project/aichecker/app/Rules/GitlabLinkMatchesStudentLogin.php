<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class GitlabLinkMatchesStudentLogin implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
   public function passes($attribute, $value)
{
    $student = Auth::guard('student')->user();

    if (!$student || !isset($student->login)) {
        return false;
    }

    $path = parse_url($value, PHP_URL_PATH);
    if (!$path) {
        return false;
    }

    // Удаляем .git из конца пути
    $path = rtrim($path, '.git');
    
    // Разбиваем путь на сегменты
    $segments = explode('/', trim($path, '/'));

    // Проверяем, что в пути есть как минимум 2 сегмента и второй сегмент равен логину студента
    // Пример: /22058/kp_v.02 -> segments[0] = '22058', segments[1] = 'kp_v.02'
    return isset($segments[0]) && $segments[0] == $student->login;
}

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'Ссылка на репозиторий GitLab должна содержать ваш логин.';
    }
}