<?php

namespace App\Http\Middleware;

use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;

/**
 * شبكة أمان: أي طلب يعدّل بيانات (POST/PUT/PATCH/DELETE) ونجح، ولم يسجّل حركته بنفسه
 * عبر AuditLogger::record، يُكتب له سجل عام باسم المسار.
 * لا يُسجَّل محتوى الطلب إطلاقاً (لا كلمات مرور ولا بيانات حساسة).
 *
 * التسجيل في bootstrap/app.php داخل alias:
 *   'audit.agency' => \App\Http\Middleware\LogAgencyActivity::class,
 * ثم في routes/web.php على مجموعة agency المحمية:
 *   Route::middleware(['auth:agency,employee', 'prevent-back', 'audit.agency'])
 */
class LogAgencyActivity
{
    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }

    public function terminate(Request $request, $response): void
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }

        // الكنترولر سجّل حركته بنفسه
        if ($request->attributes->get('audit.recorded')) {
            return;
        }

        // طلب فاشل أو فيه أخطاء تحقق/رسالة خطأ
        if ($response->getStatusCode() >= 400) {
            return;
        }
        if ($request->hasSession()) {
            $session = $request->session();
            if ($session->has('error') || ($session->get('errors') && $session->get('errors')->any())) {
                return;
            }
        }

        $routeName = $request->route()?->getName();
        [$category, $action, $label] = config("audit.routes.{$routeName}")
            ?? ['system', 'update', 'عملية ' . $request->method()];

        $tripId = $request->input('trip_id') ?? $request->route('trip') ?? $request->route('trip_id');
        $tripId = is_object($tripId) ? $tripId->id : $tripId;

        $booking = $request->route('booking');
        $bookingId = is_object($booking) ? $booking->id : ($booking ?? $request->route('id'));

        AuditLogger::record(
            $category,
            $action,
            $label . ($routeName ? " ({$routeName})" : ''),
            [
                'trip_id'    => is_numeric($tripId) ? (int) $tripId : null,
                'booking_id' => is_numeric($bookingId) && str_contains((string) $routeName, 'booking') ? (int) $bookingId : null,
            ]
        );
    }
}