<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DebugController extends Controller
{
    public function authStatus()
    {
        $status = [
            'web_guard' => Auth::guard('web')->check(),
            'student_guard' => Auth::guard('student')->check(),
            'employee_guard' => Auth::guard('employee')->check(),
            'any_auth' => Auth::check(),
            'session_id' => session()->getId(),
        ];

        $user = null;
        $userType = null;
        
        if (Auth::guard('student')->check()) {
            $user = Auth::guard('student')->user();
            $userType = 'student';
        } elseif (Auth::guard('employee')->check()) {
            $user = Auth::guard('employee')->user();
            $userType = 'employee';
        } elseif (Auth::guard('web')->check()) {
            $user = Auth::guard('web')->user();
            $userType = 'web';
        }

        $status['user_type'] = $userType;

        if ($user) {
            $status['user'] = [
                'id' => $user->id,
                'name' => trim("{$user->surname} {$user->name} {$user->patronymic}"),
                'login' => $user->login,
                'role' => $user->getRole(),
                'model_class' => get_class($user),
            ];
        }

        // Проверяем, есть ли конфликты авторизации
        $activeGuards = [];
        if (Auth::guard('student')->check()) $activeGuards[] = 'student';
        if (Auth::guard('employee')->check()) $activeGuards[] = 'employee';
        if (Auth::guard('web')->check()) $activeGuards[] = 'web';
        
        $status['active_guards'] = $activeGuards;
        $status['has_conflicts'] = count($activeGuards) > 1;

        return response()->json($status);
    }

    public function testStudentAccess()
    {
        // Проверяем доступ к странице студента
        if (!Auth::guard('student')->check()) {
            return response()->json([
                'error' => 'Не авторизован как студент',
                'redirect_to' => '/login'
            ], 401);
        }

        $student = Auth::guard('student')->user();
        
        return response()->json([
            'success' => true,
            'student' => [
                'id' => $student->id,
                'name' => trim("{$student->surname} {$student->name} {$student->patronymic}"),
                'login' => $student->login,
                'group' => $student->group,
                'plan' => $student->plan,
            ]
        ]);
    }

    public function clearAllSessions()
    {
        // Выходим из всех guard'ов
        Auth::guard('web')->logout();
        Auth::guard('student')->logout();
        Auth::guard('employee')->logout();
        
        // Очищаем сессию
        session()->invalidate();
        session()->regenerateToken();
        
        return response()->json([
            'success' => true,
            'message' => 'Все сессии очищены'
        ]);
    }
}
