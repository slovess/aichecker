<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Inertia\Inertia;

class AuthController extends Controller
{
    /**
     * Показать форму входа
     */
    public function showLoginForm()
    {
        return Inertia::render('Auth/Login');
    }

    /**
     * Обработка входа
     */
    public function login(Request $request)
    {
        if (!$request->has('login') || !$request->has('password')) {
            return back()->withErrors([
                'login' => 'Поле логин обязательно для заполнения',
            ]);
        }

        $credentials = $request->only('login', 'password');

        \Log::info('Login attempt', ['login' => $credentials['login']]);

        Auth::guard('web')->logout();
        Auth::guard('student')->logout();
        Auth::guard('employee')->logout();
        
        $request->session()->flush();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $student = \App\Models\Student::where('login', $credentials['login'])->first();
        if ($student && Auth::guard('student')->attempt($credentials)) {
            \Log::info('Student login successful', ['login' => $credentials['login']]);
            $request->session()->regenerate();

            return redirect()->intended('/student')->with(
                'success',
                'Добро пожаловать, ' . trim("{$student->surname} {$student->name} {$student->patronymic}") . '!'
            );
        }

        $employee = \App\Models\Employee::where('login', $credentials['login'])->first();
        if ($employee && Auth::guard('employee')->attempt($credentials)) {
            \Log::info('Employee login successful', ['login' => $credentials['login']]);
            $request->session()->regenerate();

            \Log::info('Auth check after login', [
                'employee_guard' => Auth::guard('employee')->check(),
                'employee_user_id' => Auth::guard('employee')->id(),
                'session_id' => session()->getId()
            ]);

            return redirect()->intended('/employee')->with(
                'success',
                'Добро пожаловать, ' . trim("{$employee->surname} {$employee->name} {$employee->patronymic}") . '!'
            );
        }

        \Log::info('Login failed', ['login' => $credentials['login']]);

        return back()->withErrors([
            'login' => 'Неверный логин или пароль',
        ]);
    }

    /**
     * Выход из системы
     */
    public function logout(Request $request)
    {
        // Получаем информацию о текущем пользователе перед выходом
        $user = Auth::user();
        $userType = 'пользователь';

        if ($user) {
            if (method_exists($user, 'isStudent') && $user->isStudent()) {
                $userType = 'студент';
            } elseif (method_exists($user, 'isEmployee') && $user->isEmployee()) {
                $userType = 'преподаватель';
            }
        }
        
        Auth::guard('web')->logout();
        Auth::guard('student')->logout();
        Auth::guard('employee')->logout();

        $request->session()->flush();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        \Log::info('User logout', ['user_type' => $userType]);

        return redirect()->route('login')->with('success', 'Вы успешно вышли из системы');
    }
}
