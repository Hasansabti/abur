<?php

namespace App\Http\Controllers\Agency;


use App\Models\Booking\BookingSeat;
use App\Models\Agency\Trip;
use App\Models\Booking\Booking;


use App\Services\AuditLogger as Audit;

use App\Models\Client\User;


// Facades & Utilities
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

use SimpleSoftwareIO\QrCode\Facades\QrCode;

use Carbon\Carbon;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class BookingController extends Controller
{

    /**
     * جلب معرف الوكالة الحالي (من الجلسة أو الجارد المفعّل)
     */
    private function getAgencyId()
    {
        if (auth('agency')->check()) {
            return auth('agency')->id();
        }

        if (auth('employee')->check()) {
            return auth('employee')->user()->agency_id;
        }

        if (session()->has('agency_id')) {
            return session('agency_id');
        }

        return null;
    }
    private function getOperatorName(): string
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

    /**
     * ✅ جديد: تفكيك قيمة seat_number (رقم / JSON / نص مفصول بفواصل / مصفوفة) إلى مصفوفة أرقام صحيحة
     */
    private function extractSeatNumbers($raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : explode(',', $raw);
        }
        if (!is_array($raw)) {
            $raw = [$raw];
        }

        $out = [];
        foreach ($raw as $s) {
            $s = trim((string) $s, " \t\n\r\0\x0B\"'");
            if ($s !== '' && is_numeric($s)) {
                $out[] = (int) $s;
            }
        }
        return $out;
    }

    public function index(Request $request)
    {
        $agencyId = $this->getAgencyId();
        $search = $request->query('search');
        $tab    = $request->query('tab', 'regular');   // regular | scheduled
        $baseQuery = Trip::where('agency_id', $agencyId)
            ->where('is_template', false)
            ->where('is_overflow_standby', false);
        $regularCount   = (clone $baseQuery)->whereNull('recurrence_parent_id')->count();
        $scheduledCount = (clone $baseQuery)->whereNotNull('recurrence_parent_id')->count();


        // بناء استعلام الرحلات
        $query = (clone $baseQuery)
            ->with('recurrenceParent:id,title')
            ->withCount(['bookingSeats' => function ($query) {
                $query->where('room_type', '!=', 'blocked')
                    ->where('passenger_name', 'not like', '%مغلق%')
                    ->where('passenger_name', 'not like', '%حظر%')
                    ->where('passenger_name', 'not like', '%إغلاق%')
                    ->where('seat_number', 'not like', '%H%');
            }]);
        if ($tab === 'scheduled') {
            $query->whereNotNull('recurrence_parent_id')->orderBy('departure_at', 'asc');
        } else {
            $tab = 'regular';
            $query->whereNull('recurrence_parent_id')->latest();
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%")
                    ->orWhereHas('recurrenceParent', fn($p) => $p->where('title', 'like', "%{$search}%"));
            });
        }

        $trips = $query->paginate(10)->withQueryString();

        $trips->through(function ($trip) {
            $bookedCount = $trip->booking_seats_count ?? 0;
            $availableSeats = $trip->total_seats - $bookedCount;

            return (object)[
                'id'                  => $trip->id,
                'title'                => $trip->title,
                'display_name'         => $trip->schedule_name,
                'is_scheduled'         => (bool) $trip->recurrence_parent_id,
                'parent_title'         => $trip->recurrenceParent?->title,
                'recurrence_parent_id' => $trip->recurrence_parent_id,
                'day_name'             => Carbon::parse($trip->departure_at)->locale('ar')->translatedFormat('l'),
                'date'                => Carbon::parse($trip->departure_at)->format('Y-m-d'),
                'departure_at'        => Carbon::parse($trip->departure_at)->format('h:i A'),
                'days'                => $trip->duration_days ?? 1,
                'price'               => $trip->price,
                'booked_count'        => $bookedCount,
                'available_seats'     => $availableSeats < 0 ? 0 : $availableSeats,
                'total_seats'         => $trip->total_seats,
                'status'              => $trip->status,
                'transport_type'      => $trip->transport_type,
                'allows_shared_rooms' => $trip->allows_shared_rooms,
                'allow_to_add_seat'   => $trip->allow_to_add_seat,
                'is_security_approved' => $trip->is_security_approved,
                'auto_split'          => $trip->auto_split,
                'room_options'        => is_array($trip->room_options) ? $trip->room_options : (json_decode($trip->room_options, true) ?: []),
            ];
        });

        $trip = null;
        $booked_seats_details = [];
        $booked_seats = [];
        $availableSeats = [];
        $mealOptions = [];
        $roomOptions = [];
        $features = [];
        $mealPrices = [];
        $halfSeats = 0;
        $layoutConfig = [];

        if ($request->has('selected_trip_id')) {
            $selectedId = $request->query('selected_trip_id');
            $trip = Trip::with('agency')->where('agency_id', $agencyId)->find($selectedId);

            if ($trip) {
                $bookedSeatsData = BookingSeat::with(['booking', 'parentSeat'])
                    ->where('trip_id', $selectedId)
                    ->get();

                // 1. تجميع أرقام المقاعد المحجوزة في مصفوفة رقمية مسطحة
                foreach ($bookedSeatsData as $seatItem) {
                    $booked_seats = array_merge($booked_seats, $this->extractSeatNumbers($seatItem->seat_number));
                }

                // إزالة التكرارات وضمان الترتيب
                $booked_seats = array_values(array_unique($booked_seats));

                $nationalIds = $bookedSeatsData->pluck('passenger_national_id')->filter()->unique()->toArray();
                $usersMap = User::whereIn('national_id', $nationalIds)->get()->keyBy('national_id');
                $totalSeats = $trip->total_seats ?? 50;

                // 2. احتساب المقاعد المتاحة استناداً إلى جميع المقاعد المأخوذة
                $allSeatNumbers = range(1, $totalSeats);
                $availableSeats = array_values(array_diff($allSeatNumbers, $booked_seats));

                $isFlight = $trip->transport_type === 'flight';

                if ($isFlight) {
                    $halfSeats = ceil($totalSeats / 2);
                    $layoutConfig = [];
                    $seatsRemaining = $totalSeats;
                    while ($seatsRemaining > 0) {
                        if ($seatsRemaining >= 6) {
                            $layoutConfig[] = 'SSS.SSS';
                            $seatsRemaining -= 6;
                        } else {
                            $rowStr = '';
                            for ($i = 0; $i < $seatsRemaining; $i++) {
                                if ($i == 3) $rowStr .= '.';
                                $rowStr .= 'S';
                            }
                            $layoutConfig[] = $rowStr;
                            $seatsRemaining = 0;
                        }
                    }
                } else {
                    $halfSeats = ceil($totalSeats / 2);
                    $layoutConfig = [
                        '...SS',
                        'SS.SS',
                        'SS.SS',
                        'SS.SS',
                        'SS.SS',
                        'SS.SS',
                        'SS.SS',
                        'SS...',
                        'SS...',
                        'SS...',
                        'SS.SS',
                        'SS.SS',
                        'SS.SS',
                        'SSSSS'
                    ];
                }

                // ✅ تم النقل: حساب خيارات الغرف والوجبات والأسعار قبل حلقة المقاعد
                // (سابقاً كانت تُحسب بعدها فيصير $basePrice بقيم فاضية)
                $mealOptions = is_array($trip->meal_options) ? $trip->meal_options : (json_decode($trip->meal_options, true) ?: []);
                $roomOptions = is_array($trip->room_options) ? $trip->room_options : (json_decode($trip->room_options, true) ?: []);

                $trip->room_prices = [
                    'single' => floatval($roomOptions['single']['price'] ?? ($trip->price_single ?? $trip->price)),
                    'double' => floatval($roomOptions['double']['price'] ?? ($trip->price_double ?? ($trip->price * 2))),
                    'triple' => floatval($roomOptions['triple']['price'] ?? ($trip->price_triple ?? ($trip->price * 3))),
                    'quad'   => floatval($roomOptions['quad']['price']   ?? ($trip->price_quad   ?? ($trip->price * 4))),
                ];

                $mealPrices = [
                    'breakfast' => floatval($mealOptions['individual']['breakfast']['price'] ?? ($trip->price_breakfast ?? 0)),
                    'lunch'     => floatval($mealOptions['individual']['lunch']['price']    ?? ($trip->price_lunch    ?? 0)),
                    'dinner'    => floatval($mealOptions['individual']['dinner']['price']   ?? ($trip->price_dinner   ?? 0)),
                ];

                $femaleCount = 0;
                $maleCount = 0;

                // 3. ربط كل مقعد (أساسي أو إضافي) بالتفاصيل الخاصة به بشكل منفصل
                foreach ($bookedSeatsData as $seat) {
                    $associatedUser = $usersMap->get($seat->passenger_national_id);
                    $gender = ($associatedUser && $associatedUser->gender) ? $associatedUser->gender : ($seat->gender ?: 'male');

                    if ($gender === 'female') {
                        $femaleCount++;
                    } else {
                        $maleCount++;
                    }

                    $seatMealOptions = is_array($seat->meal_options)
                        ? $seat->meal_options
                        : (json_decode($seat->meal_options, true) ?: []);

                    $packageName = $seatMealOptions['package_name'] ?? 'الباقة الأساسية';

                    $seatMeals = [];
                    if ($seat->with_breakfast == 1) $seatMeals[] = 'breakfast';
                    if ($seat->with_lunch == 1) $seatMeals[] = 'lunch';
                    if ($seat->with_dinner == 1) $seatMeals[] = 'dinner';

                    $roomType = $seat->room_type ?? 'shared';
                    $sharedType = $seat->shared_room_type ?? null;

                    // استخراج نوع الغرفة ذكياً من نص room_type في حال كان الحجز مسجلاً بالنص العربي
                    if (!$sharedType && (str_contains($roomType, 'مشاركة') || str_contains($roomType, 'مشترك') || $roomType === 'shared')) {
                        if (str_contains($roomType, 'فردية') || str_contains($roomType, 'single')) $sharedType = 'single';
                        elseif (str_contains($roomType, 'ثنائية') || str_contains($roomType, 'double')) $sharedType = 'double';
                        elseif (str_contains($roomType, 'ثلاثية') || str_contains($roomType, 'triple')) $sharedType = 'triple';
                        elseif (str_contains($roomType, 'رباعية') || str_contains($roomType, 'quad')) $sharedType = 'quad';
                    }

                    $isShared = ($roomType === 'shared' || str_contains($roomType, 'مشترك') || str_contains($roomType, 'مشاركة'));
                    $isPrivateRoom = in_array($roomType, ['single', 'double', 'triple', 'quad']);

                    // احتساب السعر الأساسي بناءً على نوع الغرفة
                    if ($isPrivateRoom) {
                        $basePrice = 0;
                    } elseif ($isShared && $sharedType) {
                        $basePrice = floatval($trip->room_prices[$sharedType] ?? $roomOptions[$sharedType]['price'] ?? $trip->price ?? 0);
                    } else {
                        $basePrice = floatval($trip->price ?? 0);
                    }

                    // ✅ التصحيح الأساسي: تعريف $seatsArray (كان غير معرّف فيتخطى الكود كل التفاصيل)
                    $seatsArray = $this->extractSeatNumbers($seat->seat_number);

                    foreach ($seatsArray as $index => $sNumClean) {
                        if ($sNumClean > 0) {
                            $isExtra = ($seat->is_extra == 1) || ($index > 0);
                            $baseName = $seat->passenger_name ?? 'راكب مسجل';

                            $booked_seats_details[$sNumClean] = [
                                'id'                    => $seat->id,
                                'booking_id'            => $seat->booking_id,
                                'name'                  => $baseName . (($isExtra && !str_contains($baseName, 'مقعد إضافي')) ? ' (مقعد إضافي)' : ''),
                                'passenger_name'        => $baseName,
                                'identity'              => $seat->passenger_national_id ?? '',
                                'passenger_national_id' => $seat->passenger_national_id ?? '',
                                'seat_number'           => $sNumClean,
                                'status'                => $seat->booking->status ?? 'confirmed',
                                'gender'                => $gender,
                                'assignment'            => $isExtra ? 'additional' : ($isShared ? 'shared' : $roomType),
                                'room_type'             => $isShared ? 'shared' : $seat->room_type,
                                'shared_room_type'      => $sharedType,
                                'package_name'          => $packageName,
                                'meals'                 => $isExtra ? [] : $seatMeals,
                                'qr_code'               => $seat->qr_code_path ? asset('storage/' . $seat->qr_code_path) : null,
                                'booking_price'         => floatval($seat->booking->total_amount ?? 0),
                                'base_price'            => $basePrice,
                                'breakfast_price'       => floatval($seat->with_breakfast ? ($seat->breakfast_price ?? 0) : 0),
                                'lunch_price'           => floatval($seat->with_lunch ? ($seat->lunch_price ?? 0) : 0),
                                'dinner_price'          => floatval($seat->with_dinner ? ($seat->dinner_price ?? 0) : 0),
                                'is_extra_seat'         => $isExtra,
                                'parent_seat_id'        => $seat->parent_seat_id,
                                'parent_name'           => $seat->parentSeat->passenger_name ?? null,
                                'parent_identity'       => $seat->parentSeat->passenger_national_id ?? null,
                            ];
                        }
                    }
                }

                if (isset($trip->auto_split) && $trip->auto_split == 1 && !$trip->is_security_approved) {
                    $defaultBoundary = max(0, min($totalSeats, intval($trip->split_boundary ?: 28)));
                    $availableMaleSeats = $defaultBoundary;
                    $availableFemaleSeats = $totalSeats - $defaultBoundary;

                    if ($femaleCount >= ($availableFemaleSeats * 0.80)) {
                        $trip->split_boundary = max(5, $defaultBoundary - 5);
                    } elseif ($maleCount >= ($availableMaleSeats * 0.80)) {
                        $trip->split_boundary = max(0, min($totalSeats - 5, $defaultBoundary + 5));
                    }
                }

                $rawFeatures = is_array($trip->features) ? $trip->features : json_decode($trip->features, true);
                $features = !empty($rawFeatures) ? array_unique($rawFeatures) : [];
            }
        }

        return view('agency.bookings.addBookings', [
            'trips'                => $trips,
            'trip'                 => $trip,
            'nationalities'        => \App\Support\Nationalities::all(),
            'extra_bed_price'      => $trip?->extra_bed_price ?? config('bookings.extra_bed_default_price', 0),
            'max_extra_beds'       => $trip?->max_extra_beds ?? 1,
            'booked_seats_details' => $booked_seats_details,
            'meal_options'         => $mealOptions,
            'meal_prices'          => $mealPrices,
            'room_options'         => $roomOptions,
            'booked_seats'         => $booked_seats,
            'availableSeats'       => $availableSeats,
            'features'             => $features,
            'halfSeats'            => $halfSeats,
            'layoutConfig'         => $layoutConfig,
            'tab'                  => $tab,
            'regularCount'        => $regularCount,
            'scheduledCount'     => $scheduledCount
        ]);
    }

    public function changeSeatNumber(Request $request)
    {
        $request->validate([
            'seat_id'         => 'required|exists:booking_seats,id',
            'new_seat_number' => 'required|integer|min:1',
        ]);

        $seat = BookingSeat::findOrFail($request->seat_id);

        // التأكد أن الرحلة تابعة للوكالة الحالية
        $trip = Trip::where('id', $seat->trip_id)
            ->where('agency_id', $this->getAgencyId())
            ->first();

        if (!$trip) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح لك بتعديل هذا المقعد.'
            ], 403);
        }

        $new = (int) $request->new_seat_number;

        // التأكد أن رقم المقعد ضمن سعة الرحلة
        if ($new > ($trip->total_seats ?? 0)) {
            return response()->json([
                'success' => false,
                'message' => 'رقم المقعد خارج سعة الرحلة.'
            ], 422);
        }

        // 1. حماية: منع تغيير المقاعد الإضافية أو المقاعد المرتبطة بمقاعد إضافية
        $hasExtraSeats = BookingSeat::where('parent_seat_id', $seat->id)->exists();
        if ($seat->is_extra || !empty($seat->parent_seat_id) || $hasExtraSeats) {
            return response()->json([
                'success' => false,
                'message' => 'عذراً، لا يمكن تغيير رقم مقعد مرتبط بمقاعد إضافية.'
            ], 422);
        }

        // 2. التحقق والحفظ داخل Transaction مع قفل الرحلة (يمنع حجز نفس المقعد بطلبين متزامنين)
        $oldSeat = $seat->seat_number;

        $saved = DB::transaction(function () use ($trip, $seat, $new) {
            Trip::lockForUpdate()->findOrFail($trip->id);

            $taken = BookingSeat::where('trip_id', $trip->id)
                ->where('id', '!=', $seat->id)
                ->pluck('seat_number')
                ->flatMap(fn($raw) => $this->extractSeatNumbers($raw))
                ->contains($new);

            if ($taken) {
                return false;
            }

            $seat->seat_number = (string) $new;
            $seat->save();

            return true;
        });

        if (!$saved) {
            return response()->json([
                'success' => false,
                'message' => 'المقعد المختار محجوز بالفعل، يرجى اختيار مقعد آخر.'
            ], 422);
        }

        Audit::record(
            'booking',
            'update',
            "تغيير مقعد ({$seat->passenger_name}) من " . (is_array($oldSeat) ? implode(',', $oldSeat) : $oldSeat) . " إلى {$new} - حجز #{$seat->booking_id}.",
            ['trip_id' => $trip->id, 'booking_id' => $seat->booking_id]
        );


        \App\Models\Agency\TripSeatLog::create([
            'trip_id' => $trip->id,
            'booking_seat_id' => $seat->id,
            'passenger_name' => $seat->passenger_name,
            'old_seat' => is_array($oldSeat) ? implode(',', $oldSeat) : (string) $oldSeat,
            'new_seat' => (string) $new,
            'reason' => $request->input('reason', 'تغيير مقعد من لوحة الوكالة'),
        ]);

        if ($seat->booking) {
            app(\App\Services\BookingChangeLogger::class)->log(
                $seat->booking,
                'seat_changed',
                ['seat_number' => $oldSeat],
                ['seat_number' => $new],
                ['entity_type' => 'booking_seat', 'entity_id' => $seat->id, 'source' => 'agency']
            );
        }

        return response()->json([
            'success' => true,
            'message' => "تم بنجاح تغيير المقعد إلى ($new)"
        ]);
    }


    /**
     * حذف المقعد المحجوز
     */

    public function destroy($id)
    {
        $agencyId = $this->getAgencyId();
        abort_if(!$agencyId, 403, 'غير مصرح لك بتنفيذ هذه العملية.');

        // فحص الملكية: لا تحذف وكالة مقعداً من رحلة وكالة أخرى
        $seat = BookingSeat::with('booking.trip')
            ->whereHas('booking.trip', fn($q) => $q->where('agency_id', $agencyId))
            ->findOrFail($id);

        if (!$seat->booking->booked_by_agency && $seat->booking->payment_status === 'paid') {
            return response()->json([
                'success' => false,
                'message' => 'هذا الحجز مدفوع من العميل؛ استخدم إلغاء الحجز حتى يُسوّى المبلغ والعمولة.'
            ], 422);
        }

        DB::beginTransaction();
        try {
            $trip    = Trip::lockForUpdate()->findOrFail($seat->booking->trip_id);
            $booking = Booking::lockForUpdate()->findOrFail($seat->booking_id);
            $seat    = BookingSeat::lockForUpdate()->findOrFail($seat->id);

            // 1. تحديد ما إذا كان المقعد المراد حذفه مقعداً إضافياً أو مقعداً رئيسياً
            if ($this->isAdditionalSeat($seat)) {
                $seatsToDelete = collect([$seat]);
            } else {
                // جلب المقعد الرئيسي والمقاعد الإضافية التابعة له
                $childSeats = BookingSeat::where('parent_seat_id', $seat->id)->get();
                $seatsToDelete = $childSeats->prepend($seat);
            }

            $deletedSeatsCount = $seatsToDelete->count();
            $allSeats = BookingSeat::where('booking_id', $booking->id)->get();
            $deleteAll = $allSeats->count() <= $deletedSeatsCount;

            // 2. حساب المبالغ المراد خصمها والغرف التي ستتفرغ
            $roomOptions    = $this->toArray($trip->room_options);
            $roomQuantities = $this->toArray($booking->room_quantities);
            $remainingSeats = $allSeats->whereNotIn('id', $seatsToDelete->pluck('id')->all());

            $freedRooms = $this->freedRooms($allSeats, $remainingSeats);
            if ($deleteAll) {
                $freedRooms = array_map('intval', $roomQuantities);
            }

            $roomsDeduction = 0;
            foreach ($freedRooms as $type => $qty) {
                if (isset($roomQuantities[$type])) {
                    $qty = min($qty, (int) $roomQuantities[$type]);
                    $roomQuantities[$type] = (int) $roomQuantities[$type] - $qty;
                }
                if ($qty <= 0) continue;

                $roomsDeduction += $qty * $this->roomUnitPrice($trip, $roomOptions, $type);

                if (isset($roomOptions[$type])) {
                    $roomOptions[$type]['count'] = (int) ($roomOptions[$type]['count'] ?? 0) + $qty;
                }
            }

            if ($deleteAll) {
                $totalDeduction = (float) $booking->total_amount;
            } else {
                $totalDeduction = $roomsDeduction;
                foreach ($seatsToDelete as $s) {
                    $totalDeduction += $this->seatCharge($s, $trip, $roomOptions);
                }

                // إن كان على الحجز خصم: نخصم بنفس النسبة
                $subtotal = (float) ($booking->subtotal_amount ?? 0);
                $discount = (float) ($booking->discount_amount ?? 0);
                if ($subtotal > 0 && $discount > 0) {
                    $totalDeduction *= max(0, $subtotal - $discount) / $subtotal;
                }

                // سقف أعلى لضمان عدم تجاوز الخصم لإجمالي مبلغ الحجز
                $totalDeduction = round(min((float) $booking->total_amount, $totalDeduction), 2);
            }

            // 3. تنفيذ الحذف
            $seatIdsToDelete = $seatsToDelete->pluck('id');
            BookingSeat::whereIn('id', $seatIdsToDelete)->delete();

            foreach ($seatsToDelete as $s) {
                if ($s->qr_code_path) {
                    Storage::disk('public')->delete($s->qr_code_path);
                }
            }

            if (!empty($freedRooms)) {
                $trip->room_options = $roomOptions;
                $booking->room_quantities = $roomQuantities;
                $booking->room_count = array_sum($roomQuantities);
            }

            // 4. تحديث مبالغ الحجز وحالة الدفع
            if ($booking) {
                $ratio = (float) $booking->total_amount > 0 ? $totalDeduction / (float) $booking->total_amount : 0;
                if (isset($booking->subtotal_amount)) {
                    $booking->subtotal_amount = round((float) $booking->subtotal_amount * (1 - $ratio), 2);
                }
                if (isset($booking->discount_amount)) {
                    $booking->discount_amount = round((float) $booking->discount_amount * (1 - $ratio), 2);
                }

                $booking->total_amount = max(0, (float) $booking->total_amount - $totalDeduction);

                if ($booking->booked_by_agency) {
                    // net = الإجمالي - المدفوع، فيُعاد حسابه ولا يُنقَص منه الخصم
                    $booking->net_amount = max(0, (float) $booking->total_amount - (float) ($booking->cash_paid ?? 0));
                } elseif (isset($booking->net_amount)) {
                    $booking->net_amount = max(0, (float) $booking->net_amount - $totalDeduction);
                }
                if (isset($booking->agency_amount)) {
                    $booking->agency_amount = max(0, (float) $booking->agency_amount - $totalDeduction);
                }

                if (isset($booking->cash_paid)) {
                    if ($booking->total_amount <= 0 || $booking->cash_paid >= $booking->total_amount) {
                        $booking->payment_status = 'paidof';
                    } elseif ($booking->cash_paid > 0) {
                        $booking->payment_status = 'partial';
                    }
                }

                $booking->save();
            }

            // 5. مزامنة مقاعد الرحلة المتاحة
            if ($trip) {
                $this->syncTripAvailableSeats($trip);
            }

            // 6. توثيق العملية في سجل التدقيق
            Audit::record(
                'booking',
                'delete',
                "حذف مقعد ({$seat->seat_number}) من الحجز #{$booking->id} وخصم (" . number_format($totalDeduction, 2) . ' ر.س).',
                [
                    'trip_id' => $trip->id ?? null,
                    'booking_id' => $booking->id,
                    'amount' => -$totalDeduction,
                    'seats' => -$deletedSeatsCount
                ]
            );


            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'تم حذف المقعد وخصم مبلغ (' . number_format($totalDeduction, 2) . ' ر.س) من الحجز بنجاح.'
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء حذف المقعد، حاول مرة أخرى.'
            ], 500);
        }
    }

    /* =========================================================
       حذف جماعي لحجوزات رحلة محددة
    ========================================================= */

    /** حجز دفعه العميل بنفسه: ما ينحذف هنا، لازم يُلغى حتى يُسوّى المبلغ والعمولة */
    private function isProtectedBooking(Booking $booking): bool
    {
        return !$booking->booked_by_agency
            && in_array($booking->payment_status, ['paid', 'paidof', 'partial'], true);
    }

    /** بدون trip_id يرجع الرحلات، ومع trip_id يرجع حجوزات الرحلة */
    public function bulkList(Request $request)
    {
        $agencyId = $this->getAgencyId();
        abort_if(!$agencyId, 403);

        $notCancelled = fn($q) => $q->whereNull('status')->orWhere('status', '!=', 'cancelled');

        if (!$request->filled('trip_id')) {
            $trips = Trip::where('agency_id', $agencyId)
                ->whereIn('id', Booking::where($notCancelled)->select('trip_id'))
                ->orderByDesc('departure_at')
                ->get(['id', 'title', 'departure_at'])
                ->map(fn($t) => [
                    'id'    => $t->id,
                    'label' => $t->title . ($t->departure_at ? ' - ' . Carbon::parse($t->departure_at)->format('Y-m-d') : '') . " (#{$t->id})",
                ]);

            return response()->json(['trips' => $trips]);
        }

        $trip = Trip::where('agency_id', $agencyId)->findOrFail($request->query('trip_id'));

        $bookings = Booking::where('trip_id', $trip->id)
            ->where($notCancelled)
            ->withCount('bookingSeats')
            ->orderBy('id')
            ->get()
            ->map(fn($b) => [
                'id'        => $b->id,
                'name'      => $b->customer_name,
                'phone'     => $b->customer_phone,
                'seats'     => $b->booking_seats_count,
                'total'     => (float) $b->total_amount,
                'paid'      => (float) $b->cash_paid,
                'protected' => $this->isProtectedBooking($b),
            ]);

        return response()->json(['bookings' => $bookings]);
    }

    /** حذف مقاعد الحجوزات المحددة وتحويل الحجوزات إلى ملغية */
    public function bulkDestroy(Request $request)
    {
        $agencyId = $this->getAgencyId();
        abort_if(!$agencyId, 403, 'غير مصرح لك بتنفيذ هذه العملية.');

        $data = $request->validate([
            'trip_id'       => 'required|integer',
            'booking_ids'   => 'required|array|min:1',
            'booking_ids.*' => 'integer',
        ]);

        Trip::where('agency_id', $agencyId)->findOrFail($data['trip_id']);

        try {
            [$done, $skipped, $qrFiles] = DB::transaction(function () use ($data) {
                $trip = Trip::lockForUpdate()->findOrFail($data['trip_id']);

                $bookings = Booking::where('trip_id', $trip->id)
                    ->whereIn('id', $data['booking_ids'])
                    ->lockForUpdate()
                    ->get()
                    ->reject(fn($b) => $b->status === 'cancelled');

                $roomOptions = $this->toArray($trip->room_options);
                $done = 0;
                $skipped = 0;
                $qrFiles = [];

                foreach ($bookings as $booking) {
                    if ($this->isProtectedBooking($booking)) {
                        $skipped++;
                        continue;
                    }

                    // إرجاع الغرف المحجوزة إلى مخزون الرحلة
                    foreach ($this->toArray($booking->room_quantities) as $type => $qty) {
                        if (isset($roomOptions[$type]) && (int) $qty > 0) {
                            $roomOptions[$type]['count'] = (int) ($roomOptions[$type]['count'] ?? 0) + (int) $qty;
                        }
                    }

                    $seats = BookingSeat::where('booking_id', $booking->id)->get();
                    $qrFiles = array_merge($qrFiles, $seats->pluck('qr_code_path')->filter()->all());

                    // المقاعد الإضافية (التابعة) أولاً ثم الرئيسية
                    BookingSeat::where('booking_id', $booking->id)->whereNotNull('parent_seat_id')->delete();
                    BookingSeat::where('booking_id', $booking->id)->delete();

                    $oldStatus = $booking->status;
                    $booking->status = 'cancelled';
                    $booking->room_quantities = null;
                    $booking->room_count = 0;
                    $booking->save();

                    app(\App\Services\BookingChangeLogger::class)->log(
                        $booking,
                        'booking_cancelled',
                        ['status' => $oldStatus],
                        ['status' => 'cancelled'],
                        ['force' => true, 'source' => 'agency']
                    );

                    Audit::record(
                        'booking',
                        'delete',
                        "حذف جماعي: إلغاء الحجز #{$booking->id} وحذف {$seats->count()} مقعد من الرحلة ({$trip->title}).",
                        ['trip_id' => $trip->id, 'booking_id' => $booking->id, 'seats' => -$seats->count()]
                    );

                    $done++;
                }

                $trip->room_options = $roomOptions;
                $this->syncTripAvailableSeats($trip); // يحفظ الرحلة

                return [$done, $skipped, $qrFiles];
            });
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['success' => false, 'message' => 'تعذر حذف الحجوزات، لم يتم تغيير أي شيء.'], 500);
        }

        // حذف التذاكر بعد نجاح العملية فقط
        Storage::disk('public')->delete($qrFiles);

        $message = "تم حذف {$done} حجز.";
        if ($skipped) {
            $message .= " وتم تجاوز {$skipped} حجز مدفوع من العميل، استخدم «إلغاء الحجز» لها.";
        }

        return response()->json(['success' => true, 'message' => $message]);
    }

    private function toArray($value): array
    {
        // يفك حتى القيم المرمّزة JSON مرتين
        for ($i = 0; $i < 2 && is_string($value); $i++) {
            $value = json_decode($value, true);
        }
        return is_array($value) ? $value : [];
    }

    private function isAdditionalSeat($seat): bool
    {
        return (bool) $seat->is_extra || !empty($seat->parent_seat_id) || $seat->room_type === 'additional';
    }

    private function roomUnitPrice(Trip $trip, array $roomOptions, string $type): float
    {
        foreach (['price', 'room_price'] as $key) {
            if (isset($roomOptions[$type][$key]) && $roomOptions[$type][$key] !== '') {
                return (float) $roomOptions[$type][$key];
            }
        }
        return (float) ($trip->{'price_' . $type} ?? 0);
    }

    /** عدد الغرف الخاصة التي تتفرغ (الغرفة تُحاسب مرة واحدة وليس لكل راكب) */
    private function freedRooms($before, $after): array
    {
        $capacity = ['single' => 1, 'double' => 2, 'triple' => 3, 'quad' => 4];

        $count = function ($seats) use ($capacity) {
            $groups = [];
            foreach ($seats as $s) {
                if ($this->isAdditionalSeat($s)) continue;
                $key  = strtolower(trim((string) $s->room_type));
                $base = explode('_', $key)[0];
                if (!isset($capacity[$base])) continue;
                $groups[$base][$key] = ($groups[$base][$key] ?? 0) + 1;
            }
            $rooms = [];
            foreach ($groups as $base => $list) {
                foreach ($list as $passengers) {
                    $rooms[$base] = ($rooms[$base] ?? 0) + (int) ceil($passengers / $capacity[$base]);
                }
            }
            return $rooms;
        };

        $old = $count($before);
        $new = $count($after);
        $freed = [];
        foreach ($old as $type => $qty) {
            $diff = $qty - ($new[$type] ?? 0);
            if ($diff > 0) $freed[$type] = $diff;
        }
        return $freed;
    }

    /** ما دُفع مقابل هذا المقعد تحديداً (بدون سعر الغرفة الخاصة) */
    private function seatCharge($s, Trip $trip, array $roomOptions): float
    {
        $amount = 0;

        if ($this->isAdditionalSeat($s)) {
            $amount += (float) ($trip->price ?? 0);
        } else {
            $roomType = strtolower(trim((string) $s->room_type));
            $base = explode('_', $roomType)[0];

            if (!in_array($base, ['single', 'double', 'triple', 'quad', 'blocked', 'closed', 'none'], true)) {
                $sharedType = strtolower(trim((string) $s->shared_room_type));
                $shared = $sharedType ? $this->roomUnitPrice($trip, $roomOptions, $sharedType) : 0;
                $amount += $shared > 0 ? $shared : (float) ($trip->price ?? 0);
            }
        }

        $amount += (float) $s->breakfast_price + (float) $s->lunch_price + (float) $s->dinner_price;

        $meal = $this->toArray($s->meal_options);
        $room = $this->toArray($s->room_options);
        $amount += (float) ($meal['package_price'] ?? 0);
        if (array_key_exists('package_name', $room)) {
            $amount += (float) ($room['price'] ?? 0);
        }

        foreach ($this->toArray($s->extra_services) as $service) {
            $amount += (float) ($service['price'] ?? 0);
        }

        $amount += (int) $s->extra_bed_quantity * (float) $s->extra_bed_unit_price;

        return $amount;
    }


    public function storeAgencyBooking(Request $request)
    {
        abort_if(!$this->getAgencyId(), 403, 'غير مصرح لك بتنفيذ هذه العملية.');

        // 1. دمج وتأكيد صحة البيانات
        $this->mergeAndValidateBookingRequest($request);

        // 2. استخراج وتنظيف البيانات من الـ Request
        $parsed = $this->extractBookingInputs($request);
        $agentId = $this->getAgencyId();

        try {
            // 3. بدء عملية الحفظ داخل Database Transaction
            $booking = DB::transaction(function () use ($request, $parsed, $agentId) {

                $trip = Trip::where('agency_id', $agentId)->lockForUpdate()->findOrFail($request->trip_id);

                // 4. التحقق من توافر المقاعد وقواعد العمل
                $this->validateBookingBusinessRules($trip, $parsed, $agentId);

                // 5. حساب التكاليف (غرف، مقاعد، وجبات، خدمات) وتجهيز التفاصيل
                $costsAndDetails = $this->calculateBookingCostsAndDetails($trip, $parsed, $request);

                // 6. معالجة الدفع المتعدد وتحديد حالات الدفع
                $paymentInfo = $this->processSplitPayments($request, $costsAndDetails['totalAmount'], $parsed['isLocked']);

                // 7. إنشاء سجل الحجز الأساسي وحفظ الدفعات المتعددة
                $booking = $this->createBookingAndPayments($trip, $request, $parsed, $costsAndDetails, $paymentInfo, $agentId);

                // 8. إنشاء مقاعد الحجز وربط التذاكر (QR Codes)
                $this->createSeatsAndGenerateTickets($booking, $trip, $parsed, $costsAndDetails);

                $this->persistBookingExtras($booking, $parsed, $costsAndDetails);

                // 9. إنهاء العمليات (تحديث سعة الرحلة وتسجيل التدقيق)
                $this->finalizeTripAndLogAudit($booking, $trip, $parsed, $paymentInfo, $costsAndDetails, $agentId);

                return $booking;
            });

            // 10. إرجاع رسالة النجاح
            $message = $booking->is_locked
                ? '🔒 تم قفل المقاعد المحددة للرحلة بنجاح عبر لوحة التحكم!'
                : '✨ تم تسجيل وتأكيد الحجز بنجاح عبر لوحة تحكم الوكالة! رقم السجل الداخلي: #' . $booking->id;

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status'       => 'success',
                    'message'      => $message,
                    'redirect_url' => route('agency.addbookings')
                ]);
            }

            return redirect()->route('agency.addbookings')->with('success', $message);
        } catch (\Exception $e) {
            // لا نعرض تفاصيل قاعدة البيانات للمستخدم
            if ($e instanceof \Illuminate\Database\QueryException) {
                report($e);
                $e = new \Exception('حدث خطأ أثناء حفظ الحجز، حاول مرة أخرى.');
            }
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $e->getMessage()
                ], 422);
            }
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }
    /* =========================================================
       الدوال الفرعية لمعالجة الحجز (Refactored Methods)
    ========================================================= */

    // 1. دمج البيانات والتحقق من الـ Request
    private function mergeAndValidateBookingRequest(Request $request)
    {
        if (empty($request->input('selected_seats')) && $request->filled('seats')) $request->merge(['selected_seats' => $request->input('seats')]);
        elseif (empty($request->input('seats')) && $request->filled('selected_seats')) $request->merge(['seats' => $request->input('selected_seats')]);

        if (empty($request->input('room_quantities')) && $request->filled('room_quantities_json')) $request->merge(['room_quantities' => $request->input('room_quantities_json')]);
        if (empty($request->input('room_assignments')) && $request->filled('room_assignments_json')) $request->merge(['room_assignments' => $request->input('room_assignments_json')]);
        if (empty($request->input('passenger_meals')) && $request->filled('passenger_meals_json')) $request->merge(['passenger_meals' => $request->input('passenger_meals_json')]);
        if (empty($request->input('passenger_services')) && $request->filled('passenger_services_json')) $request->merge(['passenger_services' => $request->input('passenger_services_json')]);

        $request->validate([
            'trip_id'            => 'required|exists:trips,id',
            'payments_data'      => 'nullable|string', // الحقل الجديد للدفع المتعدد
            'cash_paid'          => 'nullable|numeric|min:0', // احتياطي للطريقة القديمة
            'room_quantities'    => 'nullable',
            'room_assignments'   => 'nullable',
            'selected_seats'     => 'required',
            'passenger_names'    => 'required',
            'passenger_ids'      => 'required',
            'passenger_genders'  => 'required',
            'seat_number'        => 'nullable|string',
            'parent_seats'       => 'nullable',
            'passenger_meals'    => 'nullable',
            'shared_room_types' => 'nullable',
            'passenger_services' => 'nullable',
            'customer_phone'     => 'required|string',
            'customer_email'     => 'nullable|email',
            'payment_method'     => 'nullable|in:balance,card,bank,cash,pos,moyasar,bank_transfer',
            'card_name'          => 'nullable|required_if:payment_method,card|string|max:255',
            'bank_receipt'       => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'is_locked'          => 'nullable|boolean',
        ], [
            'customer_phone.required'  => 'رقم هاتف العميل أساسي للتواصل وإرسال التذاكر.',
        ]);
    }

    // 2. استخراج وتنظيف البيانات وتجميعها في مصفوفة واحدة مرتبة
    private function extractBookingInputs(Request $request): array
    {
        $parsed = [];
        $parsed['isLocked'] = $request->boolean('is_locked', false);

        // cleanSeatNum يحذف المسافات، لذلك يُستخدم للمقاعد فقط وليس للأسماء
        $parsed['seatsArray']            = array_map([$this, 'cleanSeatNum'], $this->parseIncomingData($request->input('selected_seats')));
        $parsed['passengerNamesArray']   = $this->parseIncomingData($request->input('passenger_names'));
        // لا نحذف الهويات الفارغة حتى لا تنزاح الهويات بين الركاب
        $parsed['passengerIdsArray']     = $this->parseIncomingData($request->input('passenger_ids'), true);
        $parsed['passengerGendersArray'] = $this->parseIncomingData($request->input('passenger_genders'));

        $parsed['extraSeatNum'] = $request->filled('seat_number') ? $this->cleanSeatNum($request->input('seat_number')) : null;

        $parentSeatsInput = $request->input('parent_seats');
        $parsed['parentSeatsMap'] = is_array($parentSeatsInput) ? $parentSeatsInput : (json_decode($parentSeatsInput, true) ?: []);

        $allExtraSeatNumbers = [];
        foreach ($parsed['parentSeatsMap'] as $parent => $extras) {
            if (is_array($extras)) {
                foreach ($extras as $ex) $allExtraSeatNumbers[] = (string)$this->cleanSeatNum($ex);
            }
        }
        if ($parsed['extraSeatNum'] !== null && !in_array((string)$parsed['extraSeatNum'], $allExtraSeatNumbers)) {
            $allExtraSeatNumbers[] = (string)$parsed['extraSeatNum'];
        }
        if ($parsed['extraSeatNum'] !== null && !in_array($parsed['extraSeatNum'], $parsed['seatsArray'])) {
            $parsed['seatsArray'][] = $parsed['extraSeatNum'];
        }
        $parsed['allExtraSeatNumbers'] = $allExtraSeatNumbers;

        $parsed['roomAssignments']   = $this->parseJsonOrArray($request->input('room_assignments'));
        $parsed['roomQuantities']    = $this->parseJsonOrArray($request->input('room_quantities'));
        $parsed['passengerMeals']    = $this->parseJsonOrArray($request->input('passenger_meals'));
        $parsed['passengerServices'] = $this->parseJsonOrArray($request->input('passenger_services'));
        $profilesRaw = $this->parseJsonOrArray($request->input('passenger_profiles'));
        $parsed['passengerProfiles'] = is_array($profilesRaw) ? $profilesRaw : [];
        $parsed['customServices'] = $this->parseJsonOrArray($request->input('custom_services'));
        $parsed['discountCode'] = trim((string) $request->input('discount_code', ''));
        $parsed['bedTypes'] = $this->parseJsonOrArray($request->input('passenger_bed_types'));
        $parsed['extraBeds'] = $this->parseJsonOrArray($request->input('passenger_extra_beds'));
        $parsed['allowPartialConfirm'] = $request->boolean('confirm_partial_payment');

        // كميات موجبة فقط (القيمة السالبة كانت تخفّض الإجمالي)
        $parsed['roomQuantities'] = is_array($parsed['roomQuantities'])
            ? array_filter(array_map('intval', $parsed['roomQuantities']), fn($q) => $q > 0)
            : [];

        $parsed['roomCount'] = $parsed['isLocked'] ? 0 : array_sum(is_array($parsed['roomQuantities']) ? $parsed['roomQuantities'] : []);
        $chosenRoomTypes = is_array($parsed['roomQuantities']) ? array_keys(array_filter($parsed['roomQuantities'], fn($qty) => $qty > 0)) : [];
        $parsed['finalRoomType'] = $parsed['isLocked'] ? 'none' : (!empty($chosenRoomTypes) ? implode(', ', $chosenRoomTypes) : 'shared');

        $sharedRaw = $this->parseJsonOrArray($request->input('shared_room_types'));
        $parsed['sharedRoomTypes'] = [];
        if (is_array($sharedRaw)) {
            foreach ($sharedRaw as $seat => $type) {
                $cleanKey = (string) $this->cleanSeatNum($seat);
                $parsed['sharedRoomTypes'][$cleanKey] = strtolower(trim((string) $type));
                $parsed['sharedRoomTypes'][(int)$cleanKey] = strtolower(trim((string) $type));
            }
        }
        return $parsed;
    }

    // 3. التحقق من قواعد العمل (الأقفال، التكرار، السعة)
    private function validateBookingBusinessRules(Trip $trip, array $parsed, $agentId)
    {
        // حساب المقاعد الرئيسية
        $mainSeatsCount = 0;
        foreach ($parsed['seatsArray'] as $s) {
            if (!in_array((string)$s, $parsed['allExtraSeatNumbers']) && ($parsed['roomAssignments'][$s] ?? '') !== 'additional') {
                $mainSeatsCount++;
            }
        }

        if ($mainSeatsCount !== count($parsed['passengerGendersArray']) || $mainSeatsCount !== count($parsed['passengerNamesArray'])) {
            throw new \Exception('عذراً، حدث خطأ في مطابقة بيانات الركاب مع المقاعد المختارة بالجدول الهندسي.');
        }

        if ($parsed['isLocked']) {
            $maxAllowedLocks = 6;
            $currentLockedCount = BookingSeat::whereHas('booking', function ($q) use ($agentId, $trip) {
                $q->where('agency_id', $agentId)->where('trip_id', $trip->id)->where('is_locked', true);
            })->count();

            if (($currentLockedCount + count($parsed['seatsArray'])) > $maxAllowedLocks) {
                throw new \Exception("عذراً، تجاوزت الحد الأقصى المسموح به لإغلاق المقاعد لهذه الرحلة ({$maxAllowedLocks} مقاعد). المغلق حالياً: {$currentLockedCount} مقعد.");
            }
        }

        $seats = array_map('strval', $parsed['seatsArray']);
        if (empty($seats) || count($seats) !== count(array_unique($seats))) {
            throw new \Exception('قائمة المقاعد فارغة أو تحتوي مقعداً مكرراً.');
        }
        foreach ($seats as $s) {
            if (is_numeric($s) && ((int) $s < 1 || (int) $s > (int) $trip->total_seats)) {
                throw new \Exception("رقم المقعد {$s} خارج سعة الرحلة.");
            }
        }

        $ids = array_filter($parsed['passengerIdsArray'], fn($v) => $v !== '' && $v !== '0000000000');
        if (!$parsed['isLocked'] && count($ids) !== count(array_unique($ids))) {
            throw new \Exception('يوجد رقم هوية مكرر بين المسافرين.');
        }

        if (!empty($ids) && !$parsed['isLocked']) {
            $isAlreadyRegistered = BookingSeat::where('trip_id', $trip->id)
                ->whereIn('passenger_national_id', $ids)
                ->exists();
            if ($isAlreadyRegistered) throw new \Exception('🛑 تنبيه: أحد المسافرين مسجل بالفعل في كشوفات هذه الرحلة مسبقاً.');
        }

        // ✅ التحقق يعتمد على العدّ الفعلي من booking_seats داخل نفس الـ Transaction
        // (الرحلة مقفولة بـ lockForUpdate قبل هذي الدالة، فهذا يمنع تعارض الحجوزات المتزامنة)
        $occupiedSeats  = $this->countOccupiedSeats($trip->id);
        $availableSeats = max(0, ($trip->total_seats ?? 0) - $occupiedSeats);

        if (count($parsed['seatsArray']) > $availableSeats) {
            throw new \Exception('عذراً، عدد المقاعد المطلوبة أكبر من المقاعد المتاحة بالحافلة حالياً.');
        }

        // يشمل المقاعد الإضافية والقيم المخزنة كـ JSON
        $booked = BookingSeat::where('trip_id', $trip->id)->pluck('seat_number')
            ->flatMap(fn($raw) => is_array($raw) ? $raw : explode(',', (string) $raw))
            ->map(fn($v) => (string) $this->cleanSeatNum($v))
            ->all();
        $alreadyBooked = !empty(array_intersect($seats, $booked));
        if ($alreadyBooked) throw new \Exception('المقاعد المحددة تم حجزها للتو من نافذة أخرى. يرجى تحديث المخطط.');

        $companionIds = [];
        foreach ($parsed['passengerProfiles'] ?? [] as $profile) {
            if (!empty($profile['companion_id'])) {
                $cid = (int) $profile['companion_id'];
                if (in_array($cid, $companionIds, true)) {
                    throw new \Exception('لا يمكن إضافة نفس التابع أكثر من مرة في الحجز.');
                }
                $companionIds[] = $cid;
            }
            $dob = $profile['date_of_birth'] ?? null;
            if ($dob && strtotime($dob) >= strtotime('today')) {
                throw new \Exception('تاريخ الميلاد لا يمكن أن يكون في المستقبل.');
            }
        }
    }
    /**
     * حساب عدد المقاعد المشغولة فعلياً لرحلة معينة، اعتماداً مباشرة على سجلات booking_seats
     * (يُفكّك القيمة إذا كانت مخزّنة كمصفوفة JSON أو نص مفصول بفواصل، لضمان دقة العدّ)
     */
    private function countOccupiedSeats(int $tripId): int
    {
        $rawSeatNumbers = BookingSeat::where('trip_id', $tripId)->pluck('seat_number');

        $count = 0;
        foreach ($rawSeatNumbers as $raw) {
            $count += count($this->extractSeatNumbers($raw));
        }

        return $count;
    }

    /**
     * إعادة مزامنة عمود available_seats المخزّن بالرحلة ليطابق الواقع الفعلي دائماً.
     * يُستخدم كـ "كاش" للعرض فقط بأماكن ثانية بالتطبيق - لا يُعتمد عليه إطلاقاً
     * بقرارات الحجز؛ تلك تعتمد على countOccupiedSeats() مباشرة.
     */
    private function syncTripAvailableSeats(Trip $trip): int
    {
        $occupied  = $this->countOccupiedSeats($trip->id);
        $available = max(0, ($trip->total_seats ?? 0) - $occupied);

        $trip->available_seats = $available;
        $trip->save();

        return $available;
    }

    // 4. حساب التكاليف المالية وتجهيز تفاصيل الوجبات والخدمات
    private function calculateBookingCostsAndDetails(Trip $trip, array &$parsed, Request $request): array
    {
        $seatMealsDetails = [];
        $seatServicesDetails = [];
        $roomOptions = is_array($trip->room_options) ? $trip->room_options : (json_decode($trip->room_options, true) ?: []);
        $mealOptions = is_array($trip->meal_options) ? $trip->meal_options : (json_decode($trip->meal_options, true) ?: []);
        $tripServices = is_array($trip->extra_services ?? $trip->services) ? ($trip->extra_services ?? $trip->services) : (json_decode($trip->extra_services ?? $trip->services, true) ?: []);

        $totalAmount = 0;
        $seatSharedTypes = [];

        if ($parsed['isLocked']) {
            foreach ($parsed['seatsArray'] as $seatNum) {
                $seatNum = $this->cleanSeatNum($seatNum);
                $seatMealsDetails[$seatNum] = ['bf' => 0, 'ln' => 0, 'dn' => 0, 'hasBf' => 0, 'hasLn' => 0, 'hasDn' => 0, 'package_name' => null, 'package_price' => 0];
                $seatServicesDetails[$seatNum] = [];
            }
        } else {
            // التحقق من مخزون الغرف وخصمه محلياً
            if (is_array($parsed['roomQuantities'])) {
                foreach ($parsed['roomQuantities'] as $type => $qty) {
                    $qty = intval($qty);
                    if ($qty > 0) {
                        $availableCount = isset($roomOptions[$type]['count']) ? intval($roomOptions[$type]['count']) : 0;
                        if ($qty > $availableCount) throw new \Exception("عذراً، الغرف من النوع المختار لم تعد كافية بالمخزون الحالي.");
                        $roomOptions[$type]['count'] = $availableCount - $qty;
                    }
                }
            }

            $requestPrices = $this->parseJsonOrArray($request->input('prices'));
            $getRoomPrice = function ($type) use ($roomOptions, $trip, $requestPrices) {
                if (isset($requestPrices[$type]) && floatval($requestPrices[$type]) > 0) return floatval($requestPrices[$type]);
                if (isset($roomOptions[$type]['price']) && $roomOptions[$type]['price'] !== '') return floatval($roomOptions[$type]['price']);
                if (isset($roomOptions[$type]['room_price']) && $roomOptions[$type]['room_price'] !== '') return floatval($roomOptions[$type]['room_price']);
                $tripField = 'price_' . $type;
                if (isset($trip->$tripField) && $trip->$tripField > 0) return floatval($trip->$tripField);
                return 0;
            };

            // لا يُسكَّن في الغرف الخاصة أكثر من سعة الغرف المحجوزة (كان المقعد يُحتسب مجاناً)
            $capacity = ['single' => 1, 'double' => 2, 'triple' => 3, 'quad' => 4];
            $used = [];
            foreach ($parsed['seatsArray'] as $seatNum) {
                if (in_array((string) $seatNum, $parsed['allExtraSeatNumbers'])) continue;
                $type = explode('_', (string) ($parsed['roomAssignments'][$seatNum] ?? 'shared'))[0];
                if (in_array($type, ['shared', 'additional'], true)) continue;
                if (!isset($parsed['roomQuantities'][$type])) {
                    throw new \Exception("المقعد {$seatNum} مسكّن في غرفة لم يتم حجزها.");
                }
                $used[$type] = ($used[$type] ?? 0) + 1;
                if (isset($capacity[$type]) && $used[$type] > $parsed['roomQuantities'][$type] * $capacity[$type]) {
                    throw new \Exception('عدد الركاب أكبر من سعة الغرف المحجوزة.');
                }
            }

            $totalRoomCost = 0;
            if (is_array($parsed['roomQuantities'])) {
                foreach ($parsed['roomQuantities'] as $type => $qty) {
                    $totalRoomCost += (intval($qty) * $getRoomPrice($type));
                }
            }

            $seatBasePrice = floatval($trip->price ?? 0);
            $totalSeatsCost = $totalPackagesCost = $totalMealsCost = $totalServicesCost = 0;
            $defaultMealPrices = [
                'breakfast' => (!empty($mealOptions['individual']['breakfast']['active'])) ? floatval($mealOptions['individual']['breakfast']['price'] ?? 0) : 0,
                'lunch'     => (!empty($mealOptions['individual']['lunch']['active'])) ? floatval($mealOptions['individual']['lunch']['price'] ?? 0) : 0,
                'dinner'    => (!empty($mealOptions['individual']['dinner']['active'])) ? floatval($mealOptions['individual']['dinner']['price'] ?? 0) : 0,
            ];
            $seatPkgSel = $this->parseJsonOrArray($request->input('seat_package_selection'));
            foreach ($parsed['seatsArray'] as $seatNum) {
                $seatNum = $this->cleanSeatNum($seatNum);
                $assignment = $parsed['roomAssignments'][$seatNum] ?? 'shared';
                $rType = $assignment !== 'shared' ? explode('_', $assignment)[0] : 'shared';

                if (in_array((string) $seatNum, $parsed['allExtraSeatNumbers'])) {
                    $rType = 'additional';
                }

                if ($rType === 'additional') {
                    $totalSeatsCost += $seatBasePrice;
                } elseif ($rType === 'shared') {
                    $sharedType = $parsed['sharedRoomTypes'][$seatNum] ?? null;

                    if (!in_array($sharedType, ['single', 'double', 'triple', 'quad'], true)) {
                        throw new \Exception("حدد نوع الغرفة المشتركة للمقعد رقم {$seatNum}.");
                    }

                    $sharedPrice = $getRoomPrice($sharedType);
                    if ($sharedPrice <= 0) {
                        throw new \Exception("نوع الغرفة المشتركة المختار للمقعد رقم {$seatNum} غير متاح.");
                    }

                    $totalSeatsCost += $sharedPrice;
                    $seatSharedTypes[$seatNum] = $sharedType;
                }

                $isPackageSelected = false;
                if (is_array($seatPkgSel) && isset($seatPkgSel[$seatNum])) $isPackageSelected = ($seatPkgSel[$seatNum] === 'package');
                elseif (!empty($parsed['passengerMeals'][$seatNum]['package_name']) && $parsed['passengerMeals'][$seatNum]['package_name'] !== 'الباقة الأساسية') $isPackageSelected = true;
                elseif (in_array($rType, ['single', 'double', 'triple', 'quad'])) $isPackageSelected = true;

                $roomPackage = (in_array($rType, ['single', 'double', 'triple', 'quad']) && isset($roomOptions[$rType]['packages'])) ? ($roomOptions[$rType]['packages'][0] ?? null) : null;

                // الباقة تُطبَّق فقط إن كانت موجودة فعلاً؛ وأي وجبة خارجها تُحاسب منفردة
                $packageApplies = $isPackageSelected && $roomPackage;
                if ($packageApplies) {
                    $totalPackagesCost += floatval($roomPackage['price'] ?? ($roomPackage['package_price'] ?? 0));
                }

                $has = [];
                $mealCharge = [];
                foreach (['breakfast', 'lunch', 'dinner'] as $meal) {
                    $chosen   = !empty($parsed['passengerMeals'][$seatNum][$meal]);
                    $included = $packageApplies && !empty($roomPackage['meals'][$meal]);
                    $has[$meal] = $chosen || $included;
                    $mealCharge[$meal] = ($chosen && !$included) ? $defaultMealPrices[$meal] : 0;
                    $totalMealsCost += $mealCharge[$meal];
                }

                $seatMealsDetails[$seatNum] = [
                    'bf' => $mealCharge['breakfast'],
                    'ln' => $mealCharge['lunch'],
                    'dn' => $mealCharge['dinner'],
                    'hasBf' => $has['breakfast'] ? 1 : 0,
                    'hasLn' => $has['lunch'] ? 1 : 0,
                    'hasDn' => $has['dinner'] ? 1 : 0,
                    'package_name' => $parsed['passengerMeals'][$seatNum]['package_name'] ?? ($isPackageSelected && $roomPackage ? ($roomPackage['name'] ?? $rType) : 'الباقة الأساسية'),
                    'package_price' => ($isPackageSelected && $roomPackage) ? floatval($roomPackage['price'] ?? ($roomPackage['package_price'] ?? 0)) : 0
                ];

                // Services Processing
                $chosenServices = $parsed['passengerServices'][$seatNum] ?? $parsed['passengerServices'][(string)$seatNum] ?? [];
                if (is_string($chosenServices)) {
                    $decoded = json_decode($chosenServices, true);
                    $chosenServices = is_array($decoded) ? $decoded : array_filter(array_map('trim', explode(',', $chosenServices)));
                }

                $seatServTotal = 0;
                $seatServList = [];
                if (is_array($chosenServices) && !empty($chosenServices)) {
                    foreach ($tripServices as $index => $serv) {
                        $servId = $serv['id'] ?? $index;
                        $servName = $serv['name'] ?? ($serv['title'] ?? '');
                        $servPrice = floatval($serv['price'] ?? ($serv['cost'] ?? 0));

                        $isChosen = in_array($servId, $chosenServices) || in_array((string)$servId, $chosenServices) || in_array($index, $chosenServices) || in_array((string)$index, $chosenServices);
                        if (!$isChosen && isset($chosenServices[$servId])) $isChosen = filter_var($chosenServices[$servId], FILTER_VALIDATE_BOOLEAN);

                        if ($isChosen) {
                            $seatServTotal += $servPrice;
                            $seatServList[] = ['id' => $servId, 'name' => $servName, 'price' => $servPrice];
                        }
                    }
                }
                $totalServicesCost += $seatServTotal;
                $seatServicesDetails[$seatNum] = $seatServList;
            }
            $totalExtraBeds = 0;
            $maxExtraBeds = (int) ($trip->max_extra_beds ?? 1);
            $extraBedPrice = floatval($trip->extra_bed_price ?? config('bookings.extra_bed_default_price', 0));
            $mainIdx = 0;
            $profiles = $parsed['passengerProfiles'];
            foreach ($parsed['seatsArray'] as $seatNum) {
                $seatNum = $this->cleanSeatNum($seatNum);
                $isExtra = in_array((string) $seatNum, $parsed['allExtraSeatNumbers'])
                    || ($parsed['roomAssignments'][$seatNum] ?? '') === 'additional';
                $profile = $isExtra ? [] : ($profiles[$seatNum] ?? (array_is_list($profiles) ? ($profiles[$mainIdx] ?? []) : []));
                if (!$isExtra) $mainIdx++;

                // نفس مصدر الكمية المستخدم عند حفظ المقعد، حتى لا يُحفظ سرير بلا رسوم
                $qty = (int) ($parsed['extraBeds'][$seatNum] ?? $profile['extra_bed_quantity'] ?? 0);
                if ($qty < 0 || $qty > $maxExtraBeds) {
                    throw new \Exception("تجاوز عدد الأسرة الإضافية المسموح للمقعد {$seatNum}.");
                }
                $totalExtraBeds += $qty * $extraBedPrice;
            }

            $totalCustomServices = 0;
            if (is_array($parsed['customServices'])) {
                foreach ($parsed['customServices'] as $svc) {
                    $qty = max(0, (int) ($svc['quantity'] ?? 0));
                    $price = floatval($svc['unit_price'] ?? $svc['price'] ?? 0);
                    if ($qty <= 0 || $price < 0) {
                        throw new \Exception('خدمة مخصصة غير صالحة: الكمية والسعر يجب أن يكونا موجبين.');
                    }
                    $totalCustomServices += $qty * $price;
                }
            }

            $subtotal = $totalRoomCost + $totalSeatsCost + $totalPackagesCost + $totalMealsCost + $totalServicesCost + $totalExtraBeds + $totalCustomServices;
            $discountAmount = 0;
            if (!empty($parsed['discountCode'])) {
                $preview = app(\App\Services\DiscountCodeService::class)->preview(
                    $parsed['discountCode'],
                    $subtotal,
                    $trip->agency_id,
                    $trip->id,
                    $request->input('customer_phone')
                );
                if (empty($preview['ok'])) {
                    throw new \Exception($preview['message'] ?? 'كود الخصم غير صالح.');
                }
                $discountAmount = floatval($preview['amount'] ?? 0);
            }
            $subtotal = round($subtotal, 2);
            $totalAmount = round(max(0, $subtotal - $discountAmount), 2);
        }

        return [
            'totalAmount' => $totalAmount,
            'subtotalAmount' => $subtotal ?? $totalAmount,
            'discountAmount' => $discountAmount ?? 0,
            'seatMealsDetails' => $seatMealsDetails,
            'seatServicesDetails' => $seatServicesDetails,
            'roomOptions' => $roomOptions,
            'seatSharedTypes' => $seatSharedTypes,
            'extraBedPrice' => $extraBedPrice ?? 0,
        ];
    }

    // 5. معالجة الدفع المتعدد (Split Payments)
    private function processSplitPayments(Request $request, $totalAmount, $isLocked): array
    {
        $rawPaymentsData = $request->input('payments_data');
        $paymentsData = is_string($rawPaymentsData) ? (json_decode($rawPaymentsData, true) ?? []) : (is_array($rawPaymentsData) ? $rawPaymentsData : []);

        // إذا لم تصل مصفوفة تفصيلية ولكن العميل أدخل كاش مع طريقة أخرى بالطريقة القديمة
        $cashInput = floatval($request->input('cash_paid', 0));
        if (empty($paymentsData) && $cashInput > 0) {
            $paymentsData[] = ['method' => 'cash', 'amount' => $cashInput];
            $rem = $totalAmount - $cashInput;
            if ($rem > 0 && $request->filled('payment_method') && $request->payment_method !== 'cash') {
                $paymentsData[] = ['method' => $request->payment_method, 'amount' => $rem];
            }
        }

        $actualTotalPaid = 0;
        $hasBankTransfer = false;
        $normalizedPayments = [];

        foreach ($paymentsData as $payment) {
            // مرونة في قراءة الحقول سواء كُتبت method أو payment_method
            $method = $payment['method'] ?? $payment['payment_method'] ?? 'cash';
            $amount = floatval($payment['amount'] ?? 0);
            $ref    = $payment['reference'] ?? $payment['reference_id'] ?? null;

            if ($amount > 0) {
                $actualTotalPaid += $amount;
                if (in_array($method, ['bank_transfer', 'bank'])) {
                    $hasBankTransfer = true;
                }
                $normalizedPayments[] = [
                    'method'    => $method,
                    'amount'    => $amount,
                    'reference' => $ref,
                ];
            }
        }

        $primaryMethod = count($normalizedPayments) > 1 ? 'split' : ($normalizedPayments[0]['method'] ?? ($request->payment_method ?? 'cash'));
        $cashPaid      = min($actualTotalPaid, $totalAmount);
        $netAgencyAmount = max(0, $totalAmount - $cashPaid);

        if ($isLocked) {
            $bookingStatus = 'locked';
            $paymentStatus = 'unpaid';
        } else {
            if ($cashPaid >= $totalAmount - 0.009) $paymentStatus = 'paidof';
            elseif ($cashPaid > 0) $paymentStatus = 'partial';
            else $paymentStatus = 'unpaid';
            $bookingStatus = 'confirmed';

            $remaining = $totalAmount - $cashPaid;
            if ($remaining > 0.009 && !config('bookings.allow_confirm_with_remaining', true) && !$request->boolean('confirm_partial_payment')) {
                throw new \Exception('يوجد مبلغ متبقٍ. أكّد اعتماد الحجز غير مكتمل الدفع أو أكمل الدفع.');
            }
        }

        return [
            'cashPaid'        => $cashPaid,
            'netAgencyAmount' => $netAgencyAmount,
            'bookingStatus'   => $bookingStatus,
            'paymentStatus'   => $paymentStatus,
            'primaryMethod'   => $primaryMethod,
            'hasBankTransfer' => $hasBankTransfer,
            'paymentsData'    => $normalizedPayments
        ];
    }

    // 6. إنشاء الحجز الأساسي وحفظ دفعاته
    private function createBookingAndPayments(Trip $trip, Request $request, array $parsed, array $costs, array $pay, $agentId)
    {
        $leadPassengerName = $parsed['passengerNamesArray'][0] ?? 'عميل محجوز بواسطة الوكالة';
        $leadPassengerId   = ($parsed['passengerIdsArray'][0] ?? '') ?: null;

        $booking = Booking::create([
            'agency_id'            => $agentId,
            'user_id'              => null,
            'trip_id'              => $trip->id,
            'customer_name'        => $leadPassengerName,
            'customer_email'       => $request->input('customer_email') ?? 'agency-guest@abur.com',
            'customer_phone'       => $request->input('customer_phone'),
            'customer_national_id' => $leadPassengerId,
            'room_type'            => $parsed['finalRoomType'],
            'room_count'           => $parsed['roomCount'],
            'payment_method'       => $pay['primaryMethod'],
            'card_name'            => (!$parsed['isLocked'] && in_array($pay['primaryMethod'], ['card', 'moyasar'])) ? $request->input('card_name') : null,
            'status'               => $pay['bookingStatus'],
            'payment_status'       => $pay['paymentStatus'],
            'total_amount'         => $costs['totalAmount'],
            'subtotal_amount'      => $costs['subtotalAmount'] ?? $costs['totalAmount'],
            'discount_amount'      => $costs['discountAmount'] ?? 0,
            'discount_code'        => $parsed['discountCode'] ?: null,
            'cash_paid'            => $pay['cashPaid'],
            'net_amount'           => $pay['netAgencyAmount'],
            'booked_by_agency'     => true,
            'is_locked'            => $parsed['isLocked'],
            'room_quantities'      => $parsed['isLocked'] ? null : (is_array($parsed['roomQuantities']) ? $parsed['roomQuantities'] : json_decode($parsed['roomQuantities'], true)),
            'room_assignments'     => $parsed['isLocked'] ? null : (is_array($parsed['roomAssignments']) ? $parsed['roomAssignments'] : json_decode($parsed['roomAssignments'], true)),
            'passenger_meals'      => $parsed['isLocked'] ? null : (is_array($parsed['passengerMeals']) ? $parsed['passengerMeals'] : json_decode($parsed['passengerMeals'], true)),
            'extra_services'       => $parsed['isLocked'] ? null : $costs['seatServicesDetails'],
        ]);

        if ($request->hasFile('bank_receipt') && $pay['hasBankTransfer'] && !$parsed['isLocked']) {
            $path = $request->file('bank_receipt')->store('bank_receipts', 'public');
            $booking->update(['bank_receipt' => $path]);
        }

        // حفظ جميع الدفعات المتعددة في جدول booking_payments
        if (!$parsed['isLocked'] && !empty($pay['paymentsData'])) {
            foreach ($pay['paymentsData'] as $payment) {
                $booking->payments()->create([
                    'payment_method' => $payment['method'],
                    'amount'         => $payment['amount'],
                    'reference_id'   => $payment['reference'],
                ]);
            }
        }

        return $booking;
    }

    // 7. إنشاء المقاعد والتذاكر
    private function createSeatsAndGenerateTickets($booking, $trip, array $parsed, array $costs)
    {
        $mainSeats = [];
        $extraSeats = [];

        // يحوّل النص الفارغ إلى null (أعمدة date لا تقبل '')
        $nullable = fn($v) => (is_string($v) && trim($v) === '') ? null : $v;

        // خريطة أسماء الغرف المشتركة
        $sharedTypeNames = [
            'single' => 'فردية',
            'double' => 'ثنائية',
            'triple' => 'ثلاثية',
            'quad'   => 'رباعية',
        ];

        foreach ($parsed['seatsArray'] as $rawSeatNum) {
            $cleanSeat = $this->cleanSeatNum($rawSeatNum);
            $rType = $parsed['isLocked'] ? 'none' : ($parsed['roomAssignments'][$cleanSeat] ?? 'shared');
            $isExtra = in_array((string)$cleanSeat, $parsed['allExtraSeatNumbers']) || ($rType === 'additional');
            if ($isExtra) $extraSeats[] = ['cleanSeat' => $cleanSeat, 'rType' => 'additional'];
            else $mainSeats[] = ['cleanSeat' => $cleanSeat, 'rType' => $rType];
        }

        $createdMainSeats = [];
        $usedCompanions = []; // محلي لكل حجز (بدل static الذي يبقى بين الطلبات في Octane/الطوابير)
        $leadName = $parsed['passengerNamesArray'][0] ?? 'عميل محجوز';

        foreach ($mainSeats as $mainIdx => $item) {
            $cleanSeat = $item['cleanSeat'];
            $md = $costs['seatMealsDetails'][$cleanSeat] ?? ['bf' => 0, 'ln' => 0, 'dn' => 0, 'hasBf' => 0, 'hasLn' => 0, 'hasDn' => 0, 'package_name' => null, 'package_price' => 0];

            // جلب نوع الغرفة الفرعي من المصفوفة مع دعم المفاتيح بأكثر من صيغة
            $sharedSubtype = $item['rType'] === 'shared'
                ? ($costs['seatSharedTypes'][$cleanSeat] ?? $costs['seatSharedTypes'][(int)$cleanSeat] ?? $parsed['sharedRoomTypes'][$cleanSeat] ?? $parsed['sharedRoomTypes'][(int)$cleanSeat] ?? null)
                : null;

            // صياغة نص الغرفة مطابقة لعملية العميل: "غرفة مشتركة (فردية)"
            $formattedRoomType = $item['rType'];
            if ($item['rType'] === 'shared' && $sharedSubtype) {
                $formattedRoomType = 'غرفة مشتركة (' . ($sharedTypeNames[$sharedSubtype] ?? $sharedSubtype) . ')';
            }

            $profile = $parsed['passengerProfiles'][$cleanSeat]
                ?? $parsed['passengerProfiles'][(string) $cleanSeat]
                ?? (array_is_list($parsed['passengerProfiles']) ? ($parsed['passengerProfiles'][$mainIdx] ?? []) : []);

            // تنظيف كل القيم الفارغة في الملف الشخصي
            $profile = array_map($nullable, $profile);

            $dob    = $profile['date_of_birth'] ?? null;
            $expiry = $profile['identity_expiry_date'] ?? null;

            if ($dob) {
                $dobTs = strtotime($dob);
                if ($dobTs === false) {
                    throw new \Exception('تاريخ الميلاد غير صالح.');
                }
                if ($dobTs >= strtotime('today')) {
                    throw new \Exception('تاريخ الميلاد لا يمكن أن يكون في المستقبل.');
                }
            }

            if ($expiry) {
                $expTs = strtotime($expiry);
                if ($expTs === false) {
                    throw new \Exception('تاريخ انتهاء الوثيقة غير صالح.');
                }
                if ($expTs < strtotime('today') && config('bookings.identity_expiry_blocks_booking')) {
                    throw new \Exception('وثيقة الهوية منتهية ولا يمكن إتمام الحجز وفق سياسة النظام.');
                }
            }

            $companionId = $profile['companion_id'] ?? null;
            if ($companionId) {
                if (in_array((int) $companionId, $usedCompanions, true)) {
                    throw new \Exception('لا يمكن إضافة التابع نفسه أكثر من مرة في الحجز.');
                }
                $usedCompanions[] = (int) $companionId;
            }

            $extraBedQty = (int) ($parsed['extraBeds'][$cleanSeat] ?? $profile['extra_bed_quantity'] ?? 0);

            // ?: بدل ?? لأن القيمة قد تكون '' وليست null
            $bedType = $nullable($parsed['bedTypes'][$cleanSeat] ?? null) ?: ($profile['bed_type'] ?? null);

            $bookedSeat = $booking->bookingSeats()->create([
                'trip_id'               => $trip->id,
                'seat_number'           => $cleanSeat,
                'passenger_name'        => $profile['name'] ?? ($parsed['passengerNamesArray'][$mainIdx] ?? $leadName),
                'gender'                => $profile['gender'] ?? ($parsed['passengerGendersArray'][$mainIdx] ?? 'male'),
                'passenger_national_id' => $profile['national_id'] ?? ($parsed['passengerIdsArray'][$mainIdx] ?? ''),
                'nationality_code'      => $profile['nationality_code'] ?? null,
                'identity_version'      => $profile['identity_version'] ?? null,
                'identity_issue_place'  => $profile['identity_issue_place'] ?? null,
                'identity_expiry_date'  => $expiry,
                'date_of_birth'         => $dob,
                'companion_id'          => $companionId ?: null,
                'bed_type'              => $bedType ?: null,
                'extra_bed_quantity'    => $extraBedQty,
                'extra_bed_unit_price'  => $extraBedQty > 0 ? ($costs['extraBedPrice'] ?? 0) : 0,
                'room_type'             => $formattedRoomType,
                'with_breakfast'        => $md['hasBf'],
                'with_lunch'            => $md['hasLn'],
                'with_dinner'           => $md['hasDn'],
                'breakfast_price'       => $md['bf'],
                'lunch_price'           => $md['ln'],
                'dinner_price'          => $md['dn'],
                'extra_services'        => $costs['seatServicesDetails'][$cleanSeat] ?? [],
                'meal_options'          => ['package_name' => $md['package_name'], 'package_price' => $md['package_price']],
                'is_extra'              => 0,
                'parent_seat_id'        => null,
                'shared_room_type'      => $sharedSubtype,
            ]);

            $createdMainSeats[(string)$cleanSeat] = $bookedSeat;
            $this->generateSeatQRCode($bookedSeat, $booking, $trip, $cleanSeat);
        }

        $firstMainSeatObj = reset($createdMainSeats) ?: null;

        foreach ($extraSeats as $item) {
            $cleanSeat = $item['cleanSeat'];
            $parentSeatNum = null;
            foreach ($parsed['parentSeatsMap'] as $pSeat => $extras) {
                if (is_array($extras) && in_array((string)$cleanSeat, array_map([$this, 'cleanSeatNum'], $extras))) {
                    $parentSeatNum = (string)$this->cleanSeatNum($pSeat);
                    break;
                }
            }
            $parentBookedSeat = ($parentSeatNum && isset($createdMainSeats[$parentSeatNum])) ? $createdMainSeats[$parentSeatNum] : $firstMainSeatObj;
            $md = $costs['seatMealsDetails'][$cleanSeat] ?? ['bf' => 0, 'ln' => 0, 'dn' => 0, 'hasBf' => 0, 'hasLn' => 0, 'hasDn' => 0, 'package_name' => null, 'package_price' => 0];

            $extraBookedSeat = $booking->bookingSeats()->create([
                'trip_id'               => $trip->id,
                'seat_number'           => $cleanSeat,
                'passenger_name'        => ($parentBookedSeat ? $parentBookedSeat->passenger_name : $leadName) . ' (مقعد إضافي)',
                'gender'                => $parentBookedSeat ? $parentBookedSeat->gender : 'male',
                'passenger_national_id' => '',
                'room_type'             => 'additional',
                'with_breakfast'        => $md['hasBf'],
                'with_lunch'            => $md['hasLn'],
                'with_dinner'           => $md['hasDn'],
                'breakfast_price'       => $md['bf'],
                'lunch_price'           => $md['ln'],
                'dinner_price'          => $md['dn'],
                'extra_services'        => $costs['seatServicesDetails'][$cleanSeat] ?? [],
                'meal_options'          => ['package_name' => $md['package_name'], 'package_price' => $md['package_price']],
                'is_extra'              => 1,
                'parent_seat_id'        => $parentBookedSeat ? $parentBookedSeat->id : null,
            ]);

            $this->generateSeatQRCode($extraBookedSeat, $booking, $trip, $cleanSeat);
        }
    }

    // 8. إنشاء الـ QR Code (مفصولة لترتيب الكود)
    private function generateSeatQRCode($bookedSeat, $booking, $trip, $cleanSeat)
    {
        $qrPayload = [
            'ticket_no'  => 'TKT-' . $bookedSeat->id,
            'booking_no' => 'BK-' . $booking->id,
            'trip'       => $trip->title ?? $trip->id,
            'seat'       => $cleanSeat,
            'passenger'  => $bookedSeat->passenger_name,
            // الـ QR على قرص عام: نُظهر آخر 4 أرقام فقط من الهوية
            'id_number'  => $bookedSeat->passenger_national_id
                ? '******' . substr((string) $bookedSeat->passenger_national_id, -4)
                : null,
            'date'       => $trip->departure_at ? \Carbon\Carbon::parse($trip->departure_at)->format('Y-m-d') : now()->format('Y-m-d'),
        ];
        $image = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->encoding('UTF-8')->size(300)->generate(json_encode($qrPayload, JSON_UNESCAPED_UNICODE));
        $fullPath = 'qrcodes/bookings/' . $booking->id . '/ticket_' . $bookedSeat->id . '_' . \Illuminate\Support\Str::random(16) . '.svg';
        \Illuminate\Support\Facades\Storage::disk('public')->put($fullPath, $image);
        $bookedSeat->update(['qr_code_path' => $fullPath]);
    }

    // 9. إنهاء العمليات وتحديث سجل التدقيق مع التفاصيل الدقيقة للدفع المتعدد
    private function finalizeTripAndLogAudit($booking, $trip, array $parsed, array $pay, array $costs, $agentId)
    {
        if (!$parsed['isLocked']) $trip->room_options = $costs['roomOptions'];

        $this->syncTripAvailableSeats($trip);
        $trip->openOverflowIfFull();


        $auditDesc = $booking->is_locked
            ? "🔒 قفل مقاعد للرحلة: ({$trip->title}) برقم حجز #{$booking->id}."
            : "✨ إضافة حجز جديد للرحلة: ({$trip->title}) برقم حجز #{$booking->id}.";

        if (!$booking->is_locked && $pay['cashPaid'] > 0) {
            // خريطة لترجمة وسائط الدفع إلى العربية
            $methodTranslations = [
                'cash'          => 'كاش',
                'bank_transfer' => 'تحويل بنكي',
                'bank'          => 'تحويل بنكي',
                'moyasar'       => 'دفع إلكتروني (ميسر)',
                'card'          => 'بطاقة مدى/ائتمان',
                'pos'           => 'جهاز نقاط البيع (POS)',
                'balance'       => 'من الرصيد',
            ];

            $paymentDetailsList = [];
            if (!empty($pay['paymentsData'])) {
                foreach ($pay['paymentsData'] as $p) {
                    $translatedMethod = $methodTranslations[$p['method']] ?? $p['method'];
                    $refInfo = !empty($p['reference']) ? " [مرجع: {$p['reference']}]" : '';
                    $paymentDetailsList[] = "{$translatedMethod}: {$p['amount']} ر.س{$refInfo}";
                }
            }

            if (!empty($paymentDetailsList)) {
                $auditDesc .= " | 💳 تفاصيل الدفع: (" . implode(' + ', $paymentDetailsList) . ")";
            } else {
                $translatedMethod = $methodTranslations[$pay['primaryMethod']] ?? $pay['primaryMethod'];
                $auditDesc .= " | 💳 تم دفع: {$pay['cashPaid']} ر.س بواسطة ({$translatedMethod})";
            }
        }

        Audit::record(
            'booking',
            $booking->is_locked ? 'lock' : 'create',
            $auditDesc,
            [
                'agency_id' => $agentId,
                'trip_id' => $trip->id,
                'booking_id' => $booking->id,
                'amount' => $costs['totalAmount'],
                'seats' => count($parsed['seatsArray'])
            ]
        );
    }

    // ================== دوال مساعدة صغيرة للـ Parsing ==================
    private function cleanSeatNum($val)
    {
        if (is_null($val)) return null;
        return trim(str_replace(['"', "'", '\\', ' ', '[', ']'], '', (string)$val));
    }

    private function parseIncomingData($source, bool $keepEmpty = false): array
    {
        if ($source === null || $source === '' || $source === []) return [];

        if (is_array($source)) {
            $result = array_values($source);
        } else {
            $decoded = json_decode($source, true);
            $result = is_array($decoded) ? array_values($decoded) : explode(',', (string) $source);
        }

        $result = array_map(fn($v) => is_scalar($v) ? trim((string) $v) : '', $result);

        return $keepEmpty ? $result : array_values(array_filter($result, fn($v) => $v !== ''));
    }

    private function parseJsonOrArray($input)
    {
        if (is_array($input)) return $input;
        if ((is_string($input) || is_numeric($input)) && !empty($input)) {
            $decoded = json_decode((string)$input, true);
            return (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) ? $decoded : $input;
        }
        return [];
    }

    private function persistBookingExtras($booking, array $parsed, array $costs): void
    {
        if (!empty($parsed['customServices']) && is_array($parsed['customServices'])) {
            foreach ($parsed['customServices'] as $svc) {
                $qty = max(1, (int) ($svc['quantity'] ?? 1));
                $price = floatval($svc['unit_price'] ?? $svc['price'] ?? 0);
                $booking->customServices()->create([
                    'booking_seat_id' => null,
                    'name' => $svc['name'] ?? 'خدمة مخصصة',
                    'description' => $svc['description'] ?? null,
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'total_price' => $qty * $price,
                    'applies_to_booking' => empty($svc['seat']),
                ]);
            }
        }

        if (!empty($parsed['discountCode']) && !empty($costs['discountAmount'])) {
            app(\App\Services\DiscountCodeService::class)->applyForBooking(
                $parsed['discountCode'],
                $booking,
                (float) ($costs['subtotalAmount'] ?? $costs['totalAmount'])
            );
        }

        app(\App\Services\BookingChangeLogger::class)->log(
            $booking,
            'booking_created',
            [],
            ['total_amount' => $booking->total_amount, 'seats' => $parsed['seatsArray'] ?? []],
            ['force' => true, 'source' => 'agency']
        );
    }
}