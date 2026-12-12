<?php

namespace App\Services;

use App\Models\Agency\AuditLog;
use Illuminate\Support\Facades\Schema;

/**
 * نقطة تسجيل واحدة لكل حركات الوكالة.
 *
 * الاستخدام:
 *   use App\Services\AuditLogger as Audit;
 *   Audit::record('team', 'create', 'إضافة موظف (أحمد)', ['booking_id' => 12, 'amount' => 0]);
 *
 * خيارات $o: agency_id, trip_id, booking_id, amount, seats, meta (array), operator
 *
 * - لا يكسر العملية الأصلية أبداً: أي خطأ في التسجيل يُرسل لـ report() فقط.
 * - يعبّي المسؤول والوكالة تلقائياً من الجارد (مالك / موظف) أو من الجلسة.
 * - الأعمدة الجديدة (booking_id, meta, user_type, user_id, ip_address) تُكتب فقط إن وُجدت في الجدول.
 */
class AuditLogger
{
    private static ?array $columns = null;

    public static function record(string $category, string $action, string $description, array $o = []): ?AuditLog
    {
        try {
            $payload = [
                'agency_id'      => $o['agency_id'] ?? self::agencyId(),
                'trip_id'        => $o['trip_id'] ?? null,
                'action_type'    => $action,
                'category'       => $category,
                'amount_changed' => $o['amount'] ?? 0,
                'seats_changed'  => $o['seats'] ?? 0,
                'description'    => $description,
                'operator_name'  => $o['operator'] ?? self::operatorName(),
            ];

            $actor = self::actor();
            $extra = [
                'booking_id' => $o['booking_id'] ?? null,
                'meta'       => isset($o['meta']) ? json_encode($o['meta'], JSON_UNESCAPED_UNICODE) : null,
                'user_type'  => $o['user_type'] ?? $actor['type'],
                'user_id'    => $o['user_id'] ?? $actor['id'],
                'ip_address' => app()->runningInConsole() ? null : request()->ip(),
            ];

            foreach ($extra as $col => $val) {
                if (self::hasColumn($col)) {
                    $payload[$col] = $val;
                }
            }

            $log = AuditLog::create($payload);

            // علامة يقرأها الـ middleware: هذا الطلب سجّل حركته بنفسه
            if (!app()->runningInConsole()) {
                request()->attributes->set('audit.recorded', true);
            }

            return $log;
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }

    /**
     * يبني نص "قبل ← بعد" للحقول التي تغيّرت فقط.
     * كلمات المرور تُتجاهل دائماً.
     *
     *   $before = $emp->only(['name', 'role']);
     *   $emp->update(...);
     *   $changes = Audit::diff($before, $emp->fresh()->only(['name', 'role']), ['name' => 'الاسم', 'role' => 'الدور']);
     */
    public static function diff(array $before, array $after, array $labels = []): string
    {
        $parts = [];

        foreach ($after as $key => $new) {
            if (str_contains(strtolower((string) $key), 'password')) {
                continue;
            }

            $old = $before[$key] ?? null;
            if (self::flat($old) === self::flat($new)) {
                continue;
            }

            $parts[] = ($labels[$key] ?? $key) . ': [' . (self::flat($old) ?: '—') . ' -> ' . (self::flat($new) ?: '—') . ']';
        }

        return implode(' | ', $parts);
    }

    /* ---------------- مساعدات داخلية ---------------- */

    private static function flat($v): string
    {
        if (is_array($v)) {
            sort($v);
            return json_encode($v, JSON_UNESCAPED_UNICODE);
        }
        if (is_bool($v)) {
            return $v ? 'نعم' : 'لا';
        }
        return trim((string) $v);
    }

    private static function hasColumn(string $col): bool
    {
        self::$columns ??= Schema::getColumnListing((new AuditLog)->getTable());
        return in_array($col, self::$columns, true);
    }

    public static function agencyId()
    {
        if (auth('agency')->check()) {
            return auth('agency')->id();
        }
        if (auth('employee')->check()) {
            return auth('employee')->user()->agency_id;
        }
        return session('agency_id');
    }

    public static function operatorName(): string
    {
        if (auth('employee')->check()) {
            return auth('employee')->user()->name . ' (موظف)';
        }
        if (auth('agency')->check()) {
            return auth('agency')->user()->name . ' (مالك الوكالة)';
        }
        if (session()->has('employee_name')) {
            return session('employee_name') . ' (موظف)';
        }
        if (session()->has('agency_name')) {
            return session('agency_name');
        }
        return 'نظام الوكالة الآلي';
    }

    private static function actor(): array
    {
        if (auth('employee')->check()) {
            return ['type' => 'employee', 'id' => auth('employee')->id()];
        }
        if (auth('agency')->check()) {
            return ['type' => 'owner', 'id' => auth('agency')->id()];
        }
        return ['type' => 'system', 'id' => null];
    }
}