<?php

namespace App\Services;

use App\Models\Agency\Trip;
use Carbon\Carbon;
use Generator;
use Illuminate\Support\Facades\Storage;

class RecurringTripService
{
    /** يولّد الرحلات الفعلية من القالب حتى نهاية الأفق. يرجع عدد اللي انولد. */
    public function generate(Trip $tpl, ?Carbon $until = null): int
    {
        if (!$tpl->is_template || !$tpl->recurrence_type || !$tpl->departure_at) {
            return 0;
        }
        if (in_array($tpl->status, ['rejected', 'draft', 'cancelled'], true)) {
            return 0;
        }

        $anchor = Carbon::parse($tpl->departure_at);
        $until ??= now()->addDays($tpl->recurrence_horizon_days ?: 60)->endOfDay();

        if ($tpl->recurrence_ends_on) {
            $until = $until->min(Carbon::parse($tpl->recurrence_ends_on)->endOfDay());
        }

        $created = 0;
        foreach ($this->dates($tpl, $anchor, $until) as $dep) {
            if ($dep->isPast()) continue;

            $exists = Trip::where('recurrence_parent_id', $tpl->id)
                ->where('departure_at', $dep)->exists();
            if ($exists) continue;

            $limits = app(SubscriptionService::class);
            $agency = \App\Models\Agency\Agency::find($tpl->agency_id);
            if ($agency && $limits->limitError($agency, 'max_active_trips', $limits->activeTripsCount($agency), 'الرحلات النشطة')) {
                break;
            }
            $this->spawn($tpl, $dep, $anchor);
            $created++;
        }

        $tpl->forceFill(['recurrence_generated_until' => $until->toDateString()])->saveQuietly();

        return $created;
    }
    /** نافذة انشغال الرحلة: من الانطلاق إلى العودة، أو 12 ساعة للذهاب فقط */
    private function busyWindow(Carbon $dep, ?Carbon $return, ?int $days): array
    {
        $end = $return
            ?: ($days > 1 ? $dep->copy()->addDays($days - 1)->endOfDay() : $dep->copy()->addHours(12));

        return [$dep->copy(), $end];
    }

    /** هل المورد (سائق أو مركبة) مشغول برحلة ثانية تتقاطع مع هذه النافذة؟ */
    private function isBusy(string $column, $resourceId, Carbon $start, Carbon $end, int $agencyId, ?int $exceptTripId = null): bool
    {
        if (!$resourceId) {
            return false;
        }

        return Trip::where('agency_id', $agencyId)
            ->where($column, $resourceId)
            ->when($exceptTripId, fn($q) => $q->where('id', '!=', $exceptTripId))
            ->where('is_template', false)
            ->whereNotIn('status', ['cancelled', 'rejected', 'draft'])
            ->where('departure_at', '<', $end)
            ->whereRaw(
                'COALESCE(return_at, DATE_ADD(departure_at, INTERVAL GREATEST(COALESCE(duration_days, 1) - 1, 0) DAY), DATE_ADD(departure_at, INTERVAL 12 HOUR)) > ?',
                [$start]
            )
            ->exists();
    }

    /**
     * هل السائق أو المركبة المعيّنان على هذه الرحلة مشغولان برحلة أخرى تتقاطع مع موعدها؟
     * يستثني الرحلة نفسها حتى لا تتعارض مع تعيينها الحالي.
     */
    public function conflictsWith(Trip $trip, string $column): bool
    {
        if (!in_array($column, ['driver_id', 'driver2_id', 'driver_2_id', 'vehicle_id'], true)) {
            throw new \InvalidArgumentException('عمود غير مدعوم لفحص التعارض.');
        }

        $dep = Carbon::parse($trip->departure_at);
        $ret = $trip->return_at ? Carbon::parse($trip->return_at) : null;
        [$start, $end] = $this->busyWindow($dep, $ret, (int) $trip->duration_days);

        return $this->isBusy($column, $trip->{$column}, $start, $end, (int) $trip->agency_id, $trip->id);
    }

    private function dates(Trip $t, Carbon $anchor, Carbon $until): Generator
    {
        $n = max(1, (int) $t->recurrence_interval);

        switch ($t->recurrence_type) {
            case 'daily':
                for ($d = $anchor->copy(); $d->lte($until); $d->addDays($n)) {
                    yield $d->copy();
                }
                break;

            case 'weekly':
                $days = collect($t->recurrence_days ?: [$anchor->dayOfWeek])->map(fn($d) => (int) $d)->all();
                $weekStart = $anchor->copy()->startOfWeek(Carbon::SATURDAY)->startOfDay();

                for ($d = $anchor->copy(); $d->lte($until); $d->addDay()) {
                    if (!in_array($d->dayOfWeek, $days, true)) continue;

                    $thisWeek = $d->copy()->startOfWeek(Carbon::SATURDAY)->startOfDay();
                    $weeks = (int) round(($thisWeek->timestamp - $weekStart->timestamp) / 604800);

                    if ($weeks % $n === 0) yield $d->copy();
                }
                break;

            case 'monthly':
                // نحسب من الأصل كل مرة (مو تراكمي) عشان يوم 31 ما يتحول لـ 28 للأبد
                for ($i = 0;; $i += $n) {
                    $d = $anchor->copy()->addMonthsNoOverflow($i);
                    if ($d->gt($until)) break;
                    yield $d;
                }
                break;
        }
    }

    private function spawn(Trip $tpl, Carbon $dep, Carbon $anchor): Trip
    {
        $delta = $dep->timestamp - $anchor->timestamp;
        $shift = fn($v) => $v ? Carbon::parse($v)->addSeconds($delta) : null;

        $c = $tpl->replicate();
        $c->unsetRelations();

        $c->is_template             = false;
        $c->is_recurring            = false;
        $c->recurrence_type         = null;
        $c->recurrence_days         = null;
        $c->recurrence_parent_id    = $tpl->id;
        $c->parent_trip_id          = null;
        $c->overflow_enabled        = false;
        $c->is_overflow_standby     = false;
        // القالب غير معتمد → الرحلة pending، معتمد → active مباشرة
        $c->status = $tpl->status === 'active' ? 'active' : 'pending';

        $c->departure_at            = $dep;
        $c->arrival_at              = $shift($tpl->arrival_at);
        $c->return_at               = $shift($tpl->return_at);
        $c->threshold_deadline_at   = $shift($tpl->threshold_deadline_at);

        $c->available_seats         = $tpl->total_seats;
        $c->title                   = $tpl->title;
        $return = $c->return_at ? Carbon::parse($c->return_at) : null;
        [$start, $end] = $this->busyWindow($dep, $return, (int) $tpl->duration_days);

        $c->vehicle_id = $this->isBusy('vehicle_id', $tpl->vehicle_id, $start, $end, $tpl->agency_id)
            ? null : $tpl->vehicle_id;

        $c->driver_id = $this->isBusy('driver_id', $tpl->driver_id, $start, $end, $tpl->agency_id)
            ? null : $tpl->driver_id;

        // السائق الثاني: نفس الفحص
        if ($tpl->driver2_id) {
            $c->driver2_id = $this->isBusy('driver2_id', $tpl->driver2_id, $start, $end, $tpl->agency_id)
                ? null : $tpl->driver2_id;
        }

        // نسخ مستقل للصور (نفس فكرة copyPublicFile)
        $c->cover_image = $this->copyFile($tpl->cover_image, 'trips_covers');
        $banks = is_array($tpl->bank_accounts) ? $tpl->bank_accounts : (json_decode($tpl->bank_accounts ?? '[]', true) ?: []);
        foreach ($banks as $i => $b) {
            $banks[$i]['qr_code'] = $this->copyFile($b['qr_code'] ?? null, 'banks_qr');
        }
        $c->bank_accounts = $banks;

        $c->save();
        return $c;
    }

    private function copyFile(?string $path, string $dir): ?string
    {
        if (!$path || str_starts_with($path, 'http') || !Storage::disk('public')->exists($path)) return $path;
        $new = $dir . '/' . uniqid('rec_') . '.' . pathinfo($path, PATHINFO_EXTENSION);
        Storage::disk('public')->copy($path, $new);
        return $new;
    }
}
