<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Auth;
use App\Models\Student;
use App\Models\Employee;

class AuthHelper
{
    /**
     * Получить текущего авторизованного пользователя
     */
    public static function user()
    {
        // Проверяем все guard'ы
        if (Auth::guard('student')->check()) {
            return Auth::guard('student')->user();
        }
        
        if (Auth::guard('employee')->check()) {
            return Auth::guard('employee')->user();
        }
        
        if (Auth::guard('web')->check()) {
            return Auth::guard('web')->user();
        }
        
        return null;
    }

    /**
     * Проверить, авторизован ли пользователь
     */
    public static function check(): bool
    {
        return Auth::guard('student')->check() || 
               Auth::guard('employee')->check() || 
               Auth::guard('web')->check();
    }

    /**
     * Получить тип текущего пользователя
     */
    public static function getUserType(): ?string
    {
        $user = self::user();
        
        if (!$user) {
            return null;
        }
        
        if ($user instanceof Student) {
            return 'student';
        }
        
        if ($user instanceof Employee) {
            return 'employee';
        }
        
        return 'unknown';
    }

    /**
     * Проверить, является ли текущий пользователь студентом
     */
    public static function isStudent(): bool
    {
        return Auth::guard('student')->check();
    }

    /**
     * Проверить, является ли текущий пользователь преподавателем
     */
    public static function isEmployee(): bool
    {
        return Auth::guard('employee')->check();
    }

    /**
     * Получить имя текущего пользователя
     */
    public static function getUserName(): ?string
    {
        $user = self::user();
        
        if (!$user) {
            return null;
        }
        
        return trim("{$user->surname} {$user->name} {$user->patronymic}");
    }

    /**
     * Получить роль текущего пользователя
     */
    public static function getUserRole(): ?string
    {
        $user = self::user();
        
        if (!$user) {
            return null;
        }
        
        return $user->getRole();
    }

    /**
     * Проверить, имеет ли текущий пользователь определенную роль
     */
    public static function hasRole(string $role): bool
    {
        $user = self::user();
        
        if (!$user) {
            return false;
        }
        
        if (method_exists($user, 'hasRole')) {
            return $user->hasRole($role);
        }
        
        return $user->getRole() === $role;
    }

    /**
     * Выйти из всех guard'ов
     */
    public static function logout(): void
    {
        Auth::guard('web')->logout();
        Auth::guard('student')->logout();
        Auth::guard('employee')->logout();
    }
}
