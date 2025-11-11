<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckGuard
{
    public function handle(Request $request, Closure $next, $guard)
    {
        \Log::info('CheckGuard middleware called', ['guard' => $guard, 'url' => $request->url()]);
        
        if (!Auth::guard($guard)->check()) {
            \Log::warning('User not authenticated', ['guard' => $guard, 'url' => $request->url()]);
            
            $otherGuards = [];
            if ($guard !== 'student' && Auth::guard('student')->check()) {
                $otherGuards[] = 'student';
            }
            if ($guard !== 'employee' && Auth::guard('employee')->check()) {
                $otherGuards[] = 'employee';
            }
            if ($guard !== 'web' && Auth::guard('web')->check()) {
                $otherGuards[] = 'web';
            }
            
            if (!empty($otherGuards)) {
                \Log::info('User authenticated in other guards', ['current_guard' => $guard, 'other_guards' => $otherGuards]);
                
                Auth::guard('web')->logout();
                Auth::guard('student')->logout();
                Auth::guard('employee')->logout();
                
                $request->session()->flush();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                
                return redirect()->route('login')->with('error', 'Пожалуйста, войдите заново');
            }
        
            if ($guard === 'student') {
                return redirect()->route('login')->with('error', 'Необходимо войти как студент');
            } elseif ($guard === 'employee') {
                return redirect()->route('login')->with('error', 'Необходимо войти как преподаватель');
            } else {
                return redirect()->route('login')->with('error', 'Необходимо войти в систему');
            }
        }

        $user = Auth::guard($guard)->user();
        \Log::info('User authenticated', ['guard' => $guard, 'user_id' => $user->id, 'user_login' => $user->login]);

        return $next($request);
    }
}
