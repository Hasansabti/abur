<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAgencyStatus
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // ضيف: لا مالك ولا موظف (انتهت الجلسة)
        if (!auth('agency')->check() && !auth('employee')->check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'انتهت الجلسة، سجّل دخولك من جديد.'], 401);
            }

            return redirect()->route('agency.login')
                ->with('error', 'انتهت الجلسة، سجّل دخولك من جديد.');
        }

        // 1️⃣ مالك الوكالة
        if (auth('agency')->check()) {
            if (auth('agency')->user()->status === 'blocked') {
                return $this->denyAccess('agency', 'حساب الوكالة الخاص بك محظور.');
            }
        }
        // 2️⃣ موظف بالوكالة
        elseif (auth('employee')->check()) {
            $employee = auth('employee')->user();

            if (isset($employee->is_active) && !$employee->is_active) {
                return $this->denyAccess('employee', 'تم تعطيل حساب الموظف الخاص بك.');
            }

            if (!$employee->agency || $employee->agency->status === 'blocked') {
                return $this->denyAccess('employee', 'حساب الوكالة التابع لها غير نشط أو محظور.');
            }
        }

        return $next($request);
    }

    /**
     * إنهاء الجلسة وإعادة التوجيه إلى صفحة تسجيل الدخول لمنع الـ Loop
     */
    protected function denyAccess(string $guard, string $message): Response
    {
        abort(403, $message);
    }
}
