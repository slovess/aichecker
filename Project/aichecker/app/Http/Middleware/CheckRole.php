<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @param  string  $role
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next, string $role)
    {
        // Проверяем авторизацию
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Необходимо войти в систему');
        }

        $user = Auth::user();

        // Проверяем роль в зависимости от типа пользователя
        if ($role === 'student') {
            if (!$user->isStudent()) {
                return redirect()->route('login')->with('error', 'Доступ только для студентов');
            }
        } elseif ($role === 'employee') {
            if (!$user->isEmployee()) {
                return redirect()->route('login')->with('error', 'Доступ только для преподавателей');
            }
        } elseif ($role === 'teacher') {
            if (!$user->isEmployee() || !$user->isTeacher()) {
                return redirect()->route('login')->with('error', 'Доступ только для преподавателей');
            }
        } elseif ($role === 'admin') {
            if (!$user->isEmployee() || !$user->isAdmin()) {
                return redirect()->route('login')->with('error', 'Доступ только для администраторов');
            }
        }

        return $next($request);
    }
}
