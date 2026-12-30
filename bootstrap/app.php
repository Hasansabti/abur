<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * رابط صفحة تسجيل الدخول المناسب حسب القسم الذي يتبع له الطلب.
 * تُستخدم في انتهاء الجلسة (redirectGuestsTo) وفي أخطاء 419.
 */
$loginUrlFor = function (Request $request): string {
    if ($request->is('admin') || $request->is('admin/*')) {
        return route('admin.auth.login');
    }

    if ($request->is('agency') || $request->is('agency/*')) {
        return route('agency.login');
    }

    // مسارات السائقين معطلة حالياً في routes/web.php، فنتأكد من وجود الاسم قبل استخدامه
    if (($request->is('driver') || $request->is('driver/*')) && Route::has('driver.auth.login')) {
        return route('driver.auth.login');
    }

    // الافتراضي لباقي الموقع (العملاء والزوار)
    return route('client.auth.login');
};

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    // استدعاء واحد فقط لـ withMiddleware: كل استدعاء إضافي يعيد ضبط redirectGuestsTo
    // إلى route('login') (أي /passenger/login) ويلغي التوجيه المخصص.
    ->withMiddleware(function (Middleware $middleware) use ($loginUrlFor): void {

        // 1. الأسماء المستعارة للـ Middleware
        $middleware->alias([
            'prevent-back'        => \App\Http\Middleware\PreventBackHistory::class,
            'admin.role'          => \App\Http\Middleware\AdminRoleMiddleware::class,
            'check.agency.status' => \App\Http\Middleware\CheckAgencyStatus::class,
            'permission'          => \App\Http\Middleware\CheckPermission::class,
            'agency.status'       => \App\Http\Middleware\CheckAgencyStatus::class,
            'audit.agency'         => \App\Http\Middleware\LogAgencyActivity::class,
        ]);

        // 2. استثناء ويبهوك ميسر من CSRF
        $middleware->validateCsrfTokens(except: ['webhooks/moyasar/subscriptions']);

        // 3. توجيه الضيوف (غير المسجلين أو انتهت جلستهم) لصفحة الدخول الصحيحة حسب القسم
        $middleware->redirectGuestsTo(fn(Request $request) => $loginUrlFor($request));

        // 4. توجيه المسجلين بالفعل (إذا حاولوا فتح صفحات تسجيل الدخول)
        $middleware->redirectUsersTo(function (Request $request) {
            if (auth('admin')->check()) {
                return route('admin.dashboard');
            }

            if (auth('agency')->check() || auth('employee')->check()) {
                return route('agency.dashboard');
            }

            return route('client.index');
        });
    })
        ->withExceptions(function (Exceptions $exceptions) use ($loginUrlFor): void {

        $exceptions->render(function (Throwable $e, Request $request) use ($loginUrlFor) {

            // نتأكد أن الخطأ يمتلك getStatusCode (أخطاء HTTP) حتى لا ينهار بخطأ 500
            $status = method_exists($e, 'getStatusCode') ? $e->getStatusCode() : null;

            if ($status === 419) {

                $targetRoute = $loginUrlFor($request);

                // تصفح عادي (GET): توجيه مباشر بدون رسالة
                if ($request->isMethod('GET')) {
                    return redirect()->to($targetRoute);
                }

                // إرسال بيانات (POST...) وانتهت الجلسة فعلياً
                return redirect()->to($targetRoute)
                    ->with('error', 'انتهت صلاحية الجلسة، يرجى تسجيل الدخول مرة أخرى.');
            }

            // موظف دخل على قسم ما له صلاحية فيه
            if ($status === 403 && auth('employee')->check()) {

                $message = $e->getMessage() ?: 'ما عندك صلاحية لهذا القسم. تواصل مع مدير الوكالة.';

                if ($request->expectsJson()) {
                    return response()->json(['message' => $message], 403);
                }

                if (!$request->isMethod('GET')) {
                    return back()->with('error', $message);
                }

                // لو لوحة التحكم نفسها ممنوعة، لا ندخل في حلقة تحويل
                if (!$request->routeIs('agency.dashboard')) {
                    return redirect()->route('agency.dashboard')->with('error', $message);
                }
            }

            // باقي الأخطاء (مثل 401) يتعامل معها لارافيل حسب redirectGuestsTo
            return null;
        });
    })->create();