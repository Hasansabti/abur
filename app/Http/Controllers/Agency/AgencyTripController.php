<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;

// Models
use App\Models\Agency\Agency;
use App\Models\Agency\Vehicle;
use App\Models\Booking\BookingSeat;
use App\Models\Agency\Driver;
use App\Models\Agency\Staff;
use App\Models\Agency\Trip;
use App\Models\Agency\AuditLog;
use App\Models\Client\User;
use App\Models\Client\PrivateTripRequest;

use App\Services\AuditLogger as Audit;



// Facades & Utilities
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Crypt;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;


class AgencyTripController extends Controller
{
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
    //عرض الرحلات

    public function indexTrip(Request $request)
    {
        $agencyId = $this->getAgencyId();
        $search   = $request->query('search');
        $tab      = $request->query('tab', 'regular'); // regular | scheduled

        // الاستعلام الأساسي المشترك
        $baseQuery = Trip::where('agency_id', $agencyId)
            ->where('is_template', false)
            ->where('is_overflow_standby', false);

        // عدادات التبويبات (ما تتأثر بالبحث)
        $regularCount   = (clone $baseQuery)->whereNull('recurrence_parent_id')->count();
        $scheduledCount = (clone $baseQuery)->whereNotNull('recurrence_parent_id')->count();

        // استعلام القائمة
        $query = (clone $baseQuery)
            ->with('overflowTrip')
            ->withCount(['bookingSeats' => function ($q) {
                $q->where('room_type', '!=', 'blocked')
                    ->where('passenger_name', 'not like', '%مغلق%')
                    ->where('passenger_name', 'not like', '%حظر%')
                    ->where('passenger_name', 'not like', '%إغلاق%')
                    ->where('seat_number', 'not like', 'H%');
            }]);

        if ($tab === 'scheduled') {
            // المجدولة: الأقرب موعداً أولاً
            $query->whereNotNull('recurrence_parent_id')->orderBy('departure_at', 'asc');
        } else {
            $tab = 'regular';
            $query->whereNull('recurrence_parent_id')->latest();
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%");
            });
        }

        $trips = $query->paginate(10)->withQueryString();

        $trips->through(function ($t) {
            $bookedCount    = $t->booking_seats_count ?? 0;
            $availableSeats = $t->total_seats - $bookedCount;

            return (object) [
                'id'                   => $t->id,
                'agency_id'            => $t->agency_id,
                'title'                => $t->title,
                'date'                 => Carbon::parse($t->departure_at)->format('Y-m-d'),
                'departure_at'         => Carbon::parse($t->departure_at)->format('h:i A'),
                'days'                 => $t->duration_days ?? 1,
                'price'                => $t->price,
                'booked_count'         => $bookedCount,
                'available_seats'      => max($availableSeats, 0),
                'total_seats'          => $t->total_seats,
                'status'               => $t->status,
                'transport_type'       => $t->transport_type,
                'allows_shared_rooms'  => $t->allows_shared_rooms,
                'allow_to_add_seat'    => $t->allow_to_add_seat,
                'is_private'           => $t->is_private,
                'is_security_approved' => $t->is_security_approved,
                'auto_split'           => $t->auto_split,
                'room_options'         => is_array($t->room_options) ? $t->room_options : (json_decode($t->room_options, true) ?: []),
                'overflow_enabled'     => $t->overflow_enabled,
                'parent_trip_id'       => $t->parent_trip_id,
                'overflowTrip'         => $t->overflowTrip,
                'recurrence_parent_id' => $t->recurrence_parent_id,
                'needs_resources'      => $t->recurrence_parent_id && (!$t->vehicle_id || !$t->driver_id),
            ];
        });

        $trip                 = null;
        $booked_seats_details = [];
        $booked_seats         = [];
        $mealOptions          = [];
        $roomOptions          = [];
        $features             = [];
        $mealPrices           = [];
        $halfSeats            = 0;
        $layoutConfig         = [];

        if ($request->has('selected_trip_id')) {
            $selectedId = $request->query('selected_trip_id');
            $trip = Trip::with('agency')->where('agency_id', $agencyId)->find($selectedId);

            if ($trip) {
                $bookedSeatsData = BookingSeat::with('booking')->where('trip_id', $selectedId)->get();
                $booked_seats    = $bookedSeatsData->pluck('seat_number')->toArray();
                $nationalIds     = $bookedSeatsData->pluck('passenger_national_id')->filter()->unique()->toArray();

                $usersMap = User::whereIn('national_id', $nationalIds)->get()->keyBy('national_id');

                $totalSeats = $trip->total_seats ?? 50;
                $isFlight   = $trip->transport_type === 'flight';

                if ($isFlight) {
                    $halfSeats      = ceil($totalSeats / 2);
                    $layoutConfig   = [];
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
                    $halfSeats    = ceil($totalSeats / 2);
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
                        'SSSSS',
                    ];
                }
                if (!empty($trip->seat_layout['rows'])) {
                    $layoutConfig = collect($trip->seat_layout['rows'])
                        ->map(fn($row) => collect($row)->map(fn($c) => $c === null ? '.' : 'S')->implode(''))
                        ->all();
                    $halfSeats = ceil($trip->seat_layout['seat_count'] / 2);
                }

                $femaleCount = 0;
                $maleCount   = 0;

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
                    if ($seat->with_lunch == 1)     $seatMeals[] = 'lunch';
                    if ($seat->with_dinner == 1)    $seatMeals[] = 'dinner';

                    $booked_seats_details[$seat->seat_number] = [
                        'id'              => $seat->id,
                        'name'            => $seat->passenger_name ?? 'راكب مسجل',
                        'identity'        => $seat->passenger_national_id ?? '',
                        'gender'          => $gender,
                        'assignment'      => $seat->room_type ?? 'shared',
                        'package_name'    => $packageName,
                        'meals'           => $seatMeals,
                        'qr_code'         => $seat->qr_code_path ? asset('storage/' . $seat->qr_code_path) : null,
                        'booking_price'   => floatval($seat->booking->total_amount ?? 0),
                        'base_price'      => floatval($trip->price ?? 0),
                        'breakfast_price' => floatval($seat->with_breakfast ? ($seat->breakfast_price ?? 0) : 0),
                        'lunch_price'     => floatval($seat->with_lunch ? ($seat->lunch_price ?? 0) : 0),
                        'dinner_price'    => floatval($seat->with_dinner ? ($seat->dinner_price ?? 0) : 0),
                    ];
                }

                if (isset($trip->auto_split) && $trip->auto_split == 1 && !$trip->is_security_approved) {
                    $defaultBoundary      = intval($trip->split_boundary ?: 28);
                    $availableMaleSeats   = $defaultBoundary;
                    $availableFemaleSeats = $totalSeats - $defaultBoundary;

                    if ($femaleCount >= ($availableFemaleSeats * 0.80)) {
                        $trip->split_boundary = max(5, $defaultBoundary - 5);
                    } elseif ($maleCount >= ($availableMaleSeats * 0.80)) {
                        $trip->split_boundary = min($totalSeats - 5, $defaultBoundary + 5);
                    }
                }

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
                    'lunch'     => floatval($mealOptions['individual']['lunch']['price']     ?? ($trip->price_lunch     ?? 0)),
                    'dinner'    => floatval($mealOptions['individual']['dinner']['price']    ?? ($trip->price_dinner    ?? 0)),
                ];

                $rawFeatures = is_array($trip->features) ? $trip->features : json_decode($trip->features, true);
                $features    = !empty($rawFeatures) ? array_unique($rawFeatures) : [];
            }
        }

        return view('agency.trips.index', [
            'trips'                => $trips,
            'trip'                 => $trip,
            'tab'                  => $tab,
            'regularCount'         => $regularCount,
            'scheduledCount'       => $scheduledCount,
            'booked_seats_details' => $booked_seats_details,
            'meal_options'         => $mealOptions,
            'meal_prices'          => $mealPrices,
            'room_options'         => $roomOptions,
            'booked_seats'         => $booked_seats,
            'features'             => $features,
            'halfSeats'            => $halfSeats,
            'layoutConfig'         => $layoutConfig,
            'recurrence_parent_id' => $trip?->recurrence_parent_id,
            'seatLayout' => $trip?->seat_layout
        ]);
    }
    public function stopRecurrence($id)
    {
        $tpl = Trip::where('id', $id)->where('agency_id', $this->getAgencyId())
            ->where('is_template', true)->firstOrFail();

        $tpl->update(['recurrence_ends_on' => today()]);
        Audit::record('trips', 'update', "إيقاف توليد رحلات جديدة من الجدولة ({$tpl->title}).", ['trip_id' => $tpl->id]);

        return back()->with('success', 'تم إيقاف توليد رحلات جديدة. الرحلات الحالية ما تأثرت.');
    }


    //صفحة انشاء الرحلة
    public function create()
    {
        $agencyId = $this->getAgencyId() ?? 1;

        $drivers = Driver::where('agency_id', $agencyId)->where('status', 'available')->latest()->get();
        $vehicles = Vehicle::where('agency_id', $agencyId)->where('status', 'active')->latest()->get();

        $agency = Agency::with('bankAccounts')->find($agencyId);
        $bankAccounts = $agency ? $agency->bankAccounts : collect();

        $trip = new Trip();

        return view('agency.trips.create', compact('drivers', 'vehicles', 'trip', 'bankAccounts'));
    }


    // ------------------------------------------------------------------
    // معالجة إنشاء الرحلة
    // ------------------------------------------------------------------
    public function store(Request $request)
    {
        $isDraft       = $request->input('action') === 'draft';
        $isConditional = $request->boolean('is_conditional');

        $data = $request->validate([
            'agency_id'               => ['nullable', 'exists:agencies,id'],
            'user_id'                 => ['nullable', 'exists:users,id'],
            'private_trip_request_id' => ['nullable', 'exists:private_trip_requests,id'],
            'title'                   => ['required', 'string', 'max:255'],
            'route_type'              => [$isDraft ? 'nullable' : 'required', 'in:domestic,international'],

            'from_city'               => [$isDraft ? 'nullable' : 'required', 'string', 'max:255'],
            'to_city'                 => [$isDraft ? 'nullable' : 'required', 'string', 'max:255'],
            'transport_type'          => [$isDraft ? 'nullable' : 'required', 'in:bus,flight'],
            'trip_type'               => [$isDraft ? 'nullable' : 'required', 'in:one_way,round_trip'],
            'departure_at' => [Rule::requiredIf(!$isDraft && !$request->boolean('is_recurring')), 'nullable', 'date'],
            'arrival_at'              => ['nullable', 'date', 'after_or_equal:departure_at'],
            'return_at'               => ['nullable', 'date', 'after_or_equal:departure_at'],

            'is_conditional'          => ['nullable', 'boolean'],
            'min_seats_required'      => [Rule::requiredIf(!$isDraft && $isConditional), 'nullable', 'integer', 'min:1'],
            'threshold_deadline_at'   => [Rule::requiredIf(!$isDraft && $isConditional), 'nullable', 'date', 'before:departure_at'],

            'total_seats'             => [$isDraft ? 'nullable' : 'required', 'integer', 'min:1'],
            'available_seats'         => ['nullable', 'integer', 'min:0', 'lte:total_seats'],
            'price'                   => [$isDraft ? 'nullable' : 'required', 'numeric', 'min:0'],
            'cover_image'             => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],

            'duration_days'           => [$isDraft ? 'nullable' : 'required', 'integer', 'min:1'],
            'vehicle_model'           => ['nullable', 'string', 'max:255'],
            'auto_split'              => ['nullable'],
            'allows_shared_rooms'     => ['nullable'],
            'allow_to_add_seat'       => ['nullable'],
            'is_private'              => ['nullable'],
            'is_security_approved'    => ['nullable'],
            'features'                => ['nullable', 'array'],
            'notes'                   => ['nullable', 'string'],

            'driver_id'               => ['nullable', 'exists:drivers,id'],
            'vehicle_id'              => ['nullable', 'exists:vehicles,id'],

            'allow_accommodation_only'    => ['nullable', 'boolean'],
            'accommodation_only_discount' => ['nullable', 'numeric', 'min:0'],

            'bank_names'              => ['nullable', 'array'],
            'bank_names.*'            => ['nullable', 'string', 'max:255'],
            'iban_numbers'            => ['nullable', 'array'],
            'iban_numbers.*'          => ['nullable', 'string', 'max:35'],
            'bank_images'             => ['nullable', 'array'],
            'bank_images.*'           => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'account_number'          => ['nullable', 'array'],
            'account_number.*'        => ['nullable', 'string', 'max:255'],

            'breakfast_price'         => ['nullable', 'numeric', 'min:0'],
            'lunch_price'             => ['nullable', 'numeric', 'min:0'],
            'dinner_price'            => ['nullable', 'numeric', 'min:0'],
            'price_bf_ln'             => ['nullable', 'numeric', 'min:0'],
            'price_ln_dn'             => ['nullable', 'numeric', 'min:0'],
            'price_bf_dn'             => ['nullable', 'numeric', 'min:0'],
            'price_all_meals'         => ['nullable', 'numeric', 'min:0'],

            'room_options'                              => ['nullable', 'array'],
            'room_options.*.price'                      => ['nullable', 'numeric', 'min:0'],
            'room_options.*.count'                      => ['nullable', 'integer', 'min:0'],
            'room_options.*.shared'                     => ['nullable', 'boolean'],
            'room_options.*.packages'                   => ['nullable', 'array'],
            'room_options.*.packages.*.name'            => ['nullable', 'string', 'max:255'],
            'room_options.*.packages.*.price'           => ['nullable', 'numeric', 'min:0'],
            'room_options.*.packages.*.meals'           => ['nullable', 'array'],
            'room_options.*.packages.*.meals.breakfast' => ['nullable', 'boolean', 'in:0,1'],
            'room_options.*.packages.*.meals.lunch'     => ['nullable', 'boolean', 'in:0,1'],
            'room_options.*.packages.*.meals.dinner'    => ['nullable', 'boolean', 'in:0,1'],

            'extra_services'               => ['nullable', 'array'],
            'extra_services.*.name'        => ['required_with:extra_services', 'string', 'max:255'],
            'extra_services.*.price'       => ['nullable', 'numeric', 'min:0'],
            'extra_services.*.description' => ['nullable', 'string', 'max:500'],

            'overflow_enabled'     => ['nullable', 'boolean'],
            'overflow_total_seats' => [
                Rule::requiredIf(!$isDraft && $request->boolean('overflow_enabled') && $request->input('transport_type') === 'bus'),
                'nullable',
                'integer',
                'min:1',
            ],
            'overflow_vehicle_id'  => ['nullable', 'exists:vehicles,id', 'different:vehicle_id'],
            'overflow_driver_id'   => ['nullable', 'exists:drivers,id', 'different:driver_id'],

            'is_recurring'            => ['nullable', 'boolean'],
            'recurrence_type'         => [Rule::requiredIf(!$isDraft && $request->boolean('is_recurring')), 'nullable', 'in:daily,weekly,monthly'],
            'recurrence_interval'     => ['nullable', 'integer', 'min:1', 'max:12'],
            'recurrence_days'         => ['nullable', 'array'],
            'recurrence_days.*'       => ['integer', 'between:0,6'],
            'recurrence_ends_on'      => ['nullable', 'date', Rule::when($request->filled('departure_at'), ['after:departure_at'])],
            'recurrence_horizon_days' => ['nullable', 'integer', 'min:7', 'max:365'],
        ]);

        // ✅ validate() ترجّع فقط الحقول المرسلة، فنثبّت القيم الافتراضية للحقول الغائبة
        $data += [
            'breakfast_price' => null,
            'lunch_price'     => null,
            'dinner_price'    => null,
            'price_bf_ln'     => null,
            'price_ln_dn'     => null,
            'price_bf_dn'     => null,
            'price_all_meals' => null,
            'recurrence_type' => null,
        ];
        $data['overflow_enabled'] = $request->boolean('overflow_enabled');

        if (
            $request->boolean('is_recurring')
            && $data['overflow_enabled']
            && ($data['transport_type'] ?? '') === 'bus'
        ) {
            return redirect()->back()->withInput()->withErrors([
                'is_recurring' => 'لا يمكن الجمع بين الرحلة المجدولة والباص الثاني الاحتياطي. اختر أحدهما.',
            ]);
        }

        // حالة الرحلة بناءً على الزر
        $data['status'] = $isDraft ? 'draft' : 'pending';

        // تحديد الوكالة: إذا كان المستخدم وكالة مسجلة نستخدم حسابها دائماً (لا نثق بالقيمة المرسلة)
        if (auth('agency')->check()) {
            $data['agency_id'] = auth('agency')->id();
        } elseif (empty($data['agency_id'])) {
            return $request->wantsJson() || $request->is('api/*')
                ? response()->json(['message' => 'عذراً، يجب تسجيل الدخول أولاً.'], 401)
                : redirect()->back()->withErrors(['message' => 'عذراً، يجب تسجيل الدخول أولاً.']);
        }

        $data['auto_split']           = $request->has('auto_split');
        $data['allows_shared_rooms']  = $request->has('allows_shared_rooms');
        $data['is_security_approved'] = $request->has('is_security_approved');
        $data['allow_to_add_seat']    = $request->has('allow_to_add_seat');

        // الرحلة خاصة إذا حُدد الخيار أو رُبطت بعميل/طلب خاص
        $data['is_private'] = $request->has('is_private')
            || !empty($data['user_id'])
            || !empty($data['private_trip_request_id']);

        // الرحلة المشروطة (تجميع المسافرين)
        $data['is_conditional'] = $request->has('is_conditional');
        if (!$data['is_conditional']) {
            $data['min_seats_required']    = null;
            $data['threshold_deadline_at'] = null;
        }

        // الرحلة المتكررة
        $data['is_recurring'] = $request->boolean('is_recurring');
        if (!$data['is_recurring']) {
            $data['recurrence_type'] = $data['recurrence_ends_on'] = $data['recurrence_days'] = null;
        } elseif ($data['recurrence_type'] !== 'weekly') {
            $data['recurrence_days'] = null;
        }

        // السكن فقط
        $data['allow_accommodation_only']    = $request->has('allow_accommodation_only');
        $data['accommodation_only_discount'] = $request->input('accommodation_only_discount') ?? 0.00;

        [$seatLayout, $layoutError] = $this->parseSeatLayout($request);
        if ($layoutError) {
            return redirect()->back()->withInput()->withErrors(['seat_layout' => $layoutError]);
        }
        $data['seat_layout'] = $seatLayout;
        if ($seatLayout) {
            $data['total_seats']     = $seatLayout['seat_count'];
            $data['available_seats'] = $seatLayout['seat_count'];
        }
        $data['available_seats'] = $data['available_seats'] ?? ($data['total_seats'] ?? 0);

        // split_boundary تلقائياً
        $halfSeats = intdiv((int) ($data['total_seats'] ?? 0), 2);
        $data['split_boundary'] = (($data['transport_type'] ?? '') === 'bus') ? $halfSeats + 4 : $halfSeats;

        // الغرف + الوجبات + الخدمات الإضافية
        $data['room_options'] = $this->buildRoomOptions($request, (bool) $data['allows_shared_rooms']);
        if (!$isDraft && ($sharedError = $this->sharedRoomsError($data['room_options'], (bool) $data['allows_shared_rooms']))) {
            return redirect()->back()->withInput()->withErrors(['room_options' => $sharedError]);
        }

        $data = $this->applyMealOptions($request, $data);
        $data['extra_services'] = $this->formatExtraServices($request);

        // الحسابات البنكية
        $formattedBanks = [];
        foreach ((array) $request->input('bank_names', []) as $index => $name) {
            if (empty($name)) {
                continue;
            }
            $imagePath = null;
            if ($request->hasFile("bank_images.{$index}")) {
                $imagePath = $request->file("bank_images.{$index}")->store('banks_qr', 'public');
            } elseif ($old = $request->input("old_bank_images.{$index}")) {
                $imagePath = $this->copyPublicFile($old, 'banks_qr');
            }
            $formattedBanks[] = [
                'bank_name'      => $name,
                'iban'           => $request->input("iban_numbers.{$index}", ''),
                'qr_code'        => $imagePath,
                'account_number' => $request->input("account_number.{$index}", ''),
            ];
        }
        $data['bank_accounts'] = $formattedBanks;
        unset($data['bank_names'], $data['iban_numbers'], $data['bank_images'], $data['account_number']);

        // صورة الغلاف
        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('trips_covers', 'public');
        } else {
            unset($data['cover_image']);
        }

        // فحص الاشتراك عند النشر
        if (!$isDraft) {
            $subError = app(\App\Services\SubscriptionService::class)
                ->publishError(Agency::findOrFail($data['agency_id']), $data['overflow_enabled']);

            if ($subError) {
                return redirect()->back()->withInput()->withErrors(['subscription' => $subError]);
            }
        }

        // حقول الباص الاحتياطي تُعالج في syncOverflowTrip ولا تُحفظ مباشرة (مثل updateTrip)
        unset($data['overflow_total_seats'], $data['overflow_vehicle_id'], $data['overflow_driver_id']);

        // إنشاء الرحلة
        $trip = Trip::create($data)->load('agency');

        if ($trip->is_recurring && !$isDraft) {
            $trip->update(['is_template' => true]);
            app(\App\Services\RecurringTripService::class)->generate($trip);
        }
        $this->syncOverflowTrip($trip, $request);

        // تحديث حالة طلب الرحلة الخاصة إلى "مقبولة"
        if (!empty($data['private_trip_request_id'])) {
            PrivateTripRequest::where('id', $data['private_trip_request_id'])
                ->update(['status' => 'accepted']);
        }

        AuditLog::create([
            'agency_id'      => $trip->agency_id ?? $this->getAgencyId(),
            'trip_id'        => $trip->id,
            'action_type'    => 'create',
            'category'       => 'trips',
            'amount_changed' => 0,
            'seats_changed'  => 0,
            'description'    => "تم إنشاء الرحلة بنجاح " . ($isDraft ? "كمسودة 📁" : "ونشرها فوراً ✨")
                . ": العنوان ({$trip->title})، المسار من (" . ($trip->from_city ?? 'غير محدد')
                . ") إلى (" . ($trip->to_city ?? 'غير محدد') . ").",
            'operator_name'  => $this->getOperatorName(),
        ]);

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => $isDraft ? 'تم حفظ الرحلة كمسودة 📁' : 'تم نشر الرحلة بنجاح ✨',
                'trip'    => $trip,
            ], 201);
        }

        $msg = $isDraft ? 'تم حفظ الرحلة في المسودة بنجاح 📁' : 'تم نشر الرحلة بنجاح ✨';
        return redirect()->route('agency.dashboard')->with('success', $msg);
    }
    /** قراءة وفحص تصميم الباص. ترجع [layout|null, error|null] */
    private function parseSeatLayout(Request $request, ?Trip $trip = null): array
    {
        $raw = $request->input('seat_layout');
        if (blank($raw)) {
            return [null, null]; // بدون تخصيص: يبقى القالب الافتراضي
        }

        $rows = json_decode($raw, true)['rows'] ?? null;
        if (!is_array($rows) || !$rows || count($rows) > 40) {
            return [null, 'تصميم الباص غير صالح.'];
        }

        $clean = [];
        $labels = [];
        $width = 0;

        foreach ($rows as $row) {
            if (!is_array($row) || !$row || count($row) > 9) {
                return [null, 'تصميم الباص غير صالح.'];
            }
            $line = [];
            foreach (array_values($row) as $cell) {
                if ($cell === null || $cell === '') {
                    $line[] = null;
                    continue;
                }
                $cell = (string) $cell;
                if (!preg_match('/^\d{1,3}$/', $cell) || isset($labels[$cell])) {
                    return [null, 'ترقيم المقاعد غير صالح أو فيه رقم مكرر.'];
                }
                $labels[$cell] = true;
                $line[] = $cell;
            }
            $width   = max($width, count($line));
            $clean[] = $line;
        }

        foreach ($clean as &$line) {
            $line = array_pad($line, $width, null);
        }
        unset($line);

        $count = count($labels);
        if ($count < 1 || $count > 300) {
            return [null, 'لازم يكون في الباص مقعد واحد على الأقل (والحد الأعلى 300).'];
        }

        // حماية الحجوزات: ما نسمح بحذف مقعد عليه حجز
        if ($trip) {
            $missing = BookingSeat::where('trip_id', $trip->id)
                ->where('seat_number', 'not like', 'H%')
                ->where(fn($q) => $q->whereNull('room_type')->orWhere('room_type', '!=', 'blocked'))
                ->whereNotIn('seat_number', array_map('strval', array_keys($labels)))
                ->pluck('seat_number')->unique()->values();

            if ($missing->isNotEmpty()) {
                return [null, 'ما تقدر تحذف مقاعد عليها حجوزات: ' . $missing->implode('، ')];
            }
        }

        return [['version' => 1, 'rows' => $clean, 'seat_count' => $count], null];
    }

    // ------------------------------------------------------------------
    // تحديث الرحلة
    // ------------------------------------------------------------------
    public function updateTrip(Request $request, $id)
    {
        $agencyId = $this->getAgencyId();
        $trip     = Trip::where('id', $id)->where('agency_id', $agencyId)->firstOrFail();
        $isDraft  = $request->input('action') === 'draft';
        $isConditional = $request->boolean('is_conditional');

        $data = $request->validate([
            'agency_id'               => ['nullable', 'exists:agencies,id'],
            'user_id'                 => ['nullable', 'exists:users,id'],
            'private_trip_request_id' => ['nullable', 'exists:private_trip_requests,id'],
            'title'                   => ['required', 'string', 'max:255'],
            'route_type'              => [$isDraft ? 'nullable' : 'required', 'in:domestic,international'],

            'from_city'               => [$isDraft ? 'nullable' : 'required', 'string', 'max:255'],
            'to_city'                 => [$isDraft ? 'nullable' : 'required', 'string', 'max:255'],
            'transport_type'          => [$isDraft ? 'nullable' : 'required', 'in:bus,flight'],
            'trip_type'               => [$isDraft ? 'nullable' : 'required', 'in:one_way,round_trip'],
            'departure_at' => [Rule::requiredIf(!$isDraft && !$request->boolean('is_recurring')), 'nullable', 'date'],
            'arrival_at'              => ['nullable', 'date', 'after_or_equal:departure_at'],
            'return_at'               => ['nullable', 'date', 'after_or_equal:departure_at'],

            'is_conditional'          => ['nullable', 'boolean'],
            'min_seats_required'      => [Rule::requiredIf(!$isDraft && $isConditional), 'nullable', 'integer', 'min:1'],
            'threshold_deadline_at'   => [Rule::requiredIf(!$isDraft && $isConditional), 'nullable', 'date', 'before:departure_at'],

            'total_seats'             => [$isDraft ? 'nullable' : 'required', 'integer', 'min:1'],
            'available_seats'         => ['nullable', 'integer', 'min:0', 'lte:total_seats'],
            'price'                   => [$isDraft ? 'nullable' : 'required', 'numeric', 'min:0'],
            'cover_image'             => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'duration_days'           => [$isDraft ? 'nullable' : 'required', 'integer', 'min:1'],
            'vehicle_model'           => ['nullable', 'string', 'max:255'],
            'auto_split'              => ['nullable'],
            'allows_shared_rooms'     => ['nullable'],
            'allow_to_add_seat'       => ['nullable'],
            'is_private'              => ['nullable'],
            'is_security_approved'    => ['nullable'],
            'features'                => ['nullable', 'array'],
            'notes'                   => ['nullable', 'string'],
            'driver_id'               => ['nullable', 'exists:drivers,id'],
            'vehicle_id'              => ['nullable', 'exists:vehicles,id'],

            'allow_accommodation_only'    => ['nullable', 'boolean'],
            'accommodation_only_discount' => ['nullable', 'numeric', 'min:0'],

            'bank_names'              => ['nullable', 'array'],
            'bank_names.*'            => ['nullable', 'string', 'max:255'],
            'iban_numbers'            => ['nullable', 'array'],
            'iban_numbers.*'          => ['nullable', 'string', 'max:35'],
            'bank_images'             => ['nullable', 'array'],
            'bank_images.*'           => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'account_number'          => ['nullable', 'array'],
            'account_number.*'        => ['nullable', 'string', 'max:255'],

            'breakfast_price'         => ['nullable', 'numeric', 'min:0'],
            'lunch_price'             => ['nullable', 'numeric', 'min:0'],
            'dinner_price'            => ['nullable', 'numeric', 'min:0'],
            'price_bf_ln'             => ['nullable', 'numeric', 'min:0'],
            'price_ln_dn'             => ['nullable', 'numeric', 'min:0'],
            'price_bf_dn'             => ['nullable', 'numeric', 'min:0'],
            'price_all_meals'         => ['nullable', 'numeric', 'min:0'],

            'room_options'                              => ['nullable', 'array'],
            'room_options.*.price'                      => ['nullable', 'numeric', 'min:0'],
            'room_options.*.count'                      => ['nullable', 'integer', 'min:0'],
            'room_options.*.shared'                     => ['nullable', 'boolean'],
            'room_options.*.packages'                   => ['nullable', 'array'],
            'room_options.*.packages.*.name'            => ['nullable', 'string', 'max:255'],
            'room_options.*.packages.*.price'           => ['nullable', 'numeric', 'min:0'],
            'room_options.*.packages.*.meals'           => ['nullable', 'array'],
            'room_options.*.packages.*.meals.breakfast' => ['nullable', 'boolean', 'in:0,1'],
            'room_options.*.packages.*.meals.lunch'     => ['nullable', 'boolean', 'in:0,1'],
            'room_options.*.packages.*.meals.dinner'    => ['nullable', 'boolean', 'in:0,1'],

            'extra_services'               => ['nullable', 'array'],
            'extra_services.*.name'        => ['required_with:extra_services', 'string', 'max:255'],
            'extra_services.*.price'       => ['nullable', 'numeric', 'min:0'],
            'extra_services.*.description' => ['nullable', 'string', 'max:500'],

            'overflow_enabled'     => ['nullable', 'boolean'],
            'overflow_total_seats' => [
                Rule::requiredIf(!$isDraft && $request->boolean('overflow_enabled') && $request->input('transport_type') === 'bus'),
                'nullable',
                'integer',
                'min:1',
            ],
            'overflow_vehicle_id'  => ['nullable', 'exists:vehicles,id', function ($attribute, $value, $fail) use ($request) {
                if ($value && $value == $request->input('vehicle_id')) {
                    $fail('الباص الثاني لازم يكون غير باص الرحلة الأولى.');
                }
            }],
            'overflow_driver_id'   => ['nullable', 'exists:drivers,id', function ($attribute, $value, $fail) use ($request) {
                if ($value && $value == $request->input('driver_id')) {
                    $fail('كابتن الباص الثاني لازم يكون غير كابتن الرحلة الأولى.');
                }
            }],

            'is_recurring'            => ['nullable', 'boolean'],
            'recurrence_type'         => [Rule::requiredIf(!$isDraft && $request->boolean('is_recurring')), 'nullable', 'in:daily,weekly,monthly'],
            'recurrence_interval'     => ['nullable', 'integer', 'min:1', 'max:12'],
            'recurrence_days'         => ['nullable', 'array'],
            'recurrence_days.*'       => ['integer', 'between:0,6'],
            'recurrence_ends_on' => ['nullable', 'date', Rule::when($request->filled('departure_at'), ['after:departure_at'])],
            'recurrence_horizon_days' => ['nullable', 'integer', 'min:7', 'max:365'],
        ]);

        // ✅ قيم افتراضية للحقول الغائبة
        $data += [
            'breakfast_price' => null,
            'lunch_price'     => null,
            'dinner_price'    => null,
            'price_bf_ln'     => null,
            'price_ln_dn'     => null,
            'price_bf_dn'     => null,
            'price_all_meals' => null,
            'recurrence_type' => null,
        ];
        $data['overflow_enabled'] = $request->boolean('overflow_enabled');

        // 🔒 لا نسمح بنقل الرحلة لوكالة أخرى
        unset($data['agency_id']);

        // لا يجوز الجمع بين الرحلة المجدولة والباص الاحتياطي
        $willBeBus = ($data['transport_type'] ?? $trip->transport_type) === 'bus';
        $hasActiveOverflowNow = Trip::where('parent_trip_id', $trip->id)
            ->where('is_overflow_standby', false)->exists();

        if (
            $request->boolean('is_recurring')
            && $willBeBus
            && ($data['overflow_enabled'] || $hasActiveOverflowNow)
        ) {
            return redirect()->back()->withInput()->withErrors([
                'is_recurring' => 'لا يمكن الجمع بين الرحلة المجدولة والباص الثاني الاحتياطي. اختر أحدهما.',
            ]);
        }

        // فحص الاشتراك عند النشر
        if (!$isDraft) {
            $subError = app(\App\Services\SubscriptionService::class)->publishError(
                Agency::findOrFail($trip->agency_id),
                $data['overflow_enabled'] && !$trip->overflow_enabled,   // فقط لو يفعّله الحين
                $trip->status === 'draft'                                // يُحسب كرحلة جديدة فقط لو كانت مسودة
            );

            if ($subError) {
                return redirect()->back()->withInput()->withErrors(['subscription' => $subError]);
            }
        }

        unset($data['overflow_total_seats'], $data['overflow_vehicle_id'], $data['overflow_driver_id']);

        // حالة الرحلة
        $data['status'] = $isDraft
            ? 'draft'
            : (($trip->status === 'draft') ? 'pending' : $trip->status);

        $data['auto_split']           = $request->has('auto_split');
        $data['allows_shared_rooms']  = $request->has('allows_shared_rooms');
        $data['allow_to_add_seat']    = $request->has('allow_to_add_seat');
        $data['is_security_approved'] = $request->has('is_security_approved');

        $data['is_private'] = $request->has('is_private')
            || !empty($data['user_id'])
            || !empty($data['private_trip_request_id']);

        $data['is_conditional'] = $request->has('is_conditional');
        if (!$data['is_conditional']) {
            $data['min_seats_required']    = null;
            $data['threshold_deadline_at'] = null;
        }

        if ($trip->recurrence_parent_id) {
            // رحلة مولّدة: ممنوع تفعيل الجدولة عليها، ولا نلمس حقول التكرار المحفوظة
            $data['is_recurring'] = false;
            unset(
                $data['recurrence_type'],
                $data['recurrence_interval'],
                $data['recurrence_days'],
                $data['recurrence_ends_on'],
                $data['recurrence_horizon_days']
            );
        } else {
            $data['is_recurring'] = $request->boolean('is_recurring');
            if (!$data['is_recurring']) {
                $data['recurrence_type'] = $data['recurrence_ends_on'] = $data['recurrence_days'] = null;
            } elseif ($data['recurrence_type'] !== 'weekly') {
                $data['recurrence_days'] = null;
            }
        }

        $data['allow_accommodation_only']    = $request->has('allow_accommodation_only');
        $data['accommodation_only_discount'] = $request->input('accommodation_only_discount') ?? 0.00;

        [$seatLayout, $layoutError] = $this->parseSeatLayout($request, $trip);
        if ($layoutError) {
            return redirect()->back()->withInput()->withErrors(['seat_layout' => $layoutError]);
        }
        $data['seat_layout'] = $seatLayout;               // null = رجوع للقالب الافتراضي
        if ($seatLayout) {
            $data['total_seats'] = $seatLayout['seat_count']; // available_seats يتحسب بعدها تلقائياً
        }
        // المقاعد
        $bookedSeatsCount = BookingSeat::where('trip_id', $trip->id)->count();
        $newTotalSeats    = isset($data['total_seats']) ? (int) $data['total_seats'] : ($trip->total_seats ?? 50);
        $data['available_seats'] = max(0, $newTotalSeats - $bookedSeatsCount);

        $transportType = $data['transport_type'] ?? $trip->transport_type;
        $halfSeats     = intdiv($newTotalSeats, 2);
        $data['split_boundary'] = ($transportType === 'bus') ? $halfSeats + 4 : $halfSeats;

        // الغرف + الوجبات + الخدمات الإضافية
        $data['room_options'] = $this->buildRoomOptions($request, (bool) $data['allows_shared_rooms']);
        if (!$isDraft && ($sharedError = $this->sharedRoomsError($data['room_options'], (bool) $data['allows_shared_rooms']))) {
            return redirect()->back()->withInput()->withErrors(['room_options' => $sharedError]);
        }

        $data = $this->applyMealOptions($request, $data);
        $data['extra_services'] = $this->formatExtraServices($request);

        // الحسابات البنكية
        $formattedBanks  = [];
        $oldBankAccounts = is_array($trip->bank_accounts)
            ? $trip->bank_accounts
            : (json_decode($trip->bank_accounts ?? '[]', true) ?? []);

        foreach ((array) $request->input('bank_names', []) as $index => $name) {
            if (empty($name)) {
                continue;
            }
            $imagePath = $request->input("old_bank_images.{$index}") ?: null;
            if ($request->hasFile("bank_images.{$index}")) {
                $oldTripQrs = collect($oldBankAccounts)->pluck('qr_code')->filter()->all();
                if ($imagePath && in_array($imagePath, $oldTripQrs, true) && Storage::disk('public')->exists($imagePath)) {
                    Storage::disk('public')->delete($imagePath); // نحذف فقط ملف الرحلة نفسها، ما نلمس ملفات الوكالة
                }
                $imagePath = $request->file("bank_images.{$index}")->store('banks_qr', 'public');
            }
            $formattedBanks[] = [
                'bank_name'      => $name,
                'iban'           => $request->input("iban_numbers.{$index}", ''),
                'qr_code'        => $imagePath,
                'account_number' => $request->input("account_number.{$index}", ''),
            ];
        }
        $data['bank_accounts'] = $formattedBanks;
        unset($data['bank_names'], $data['iban_numbers'], $data['bank_images'], $data['account_number']);

        // صورة الغلاف
        if ($request->hasFile('cover_image')) {
            if ($trip->cover_image && Storage::disk('public')->exists($trip->cover_image)) {
                Storage::disk('public')->delete($trip->cover_image);
            }
            $data['cover_image'] = $request->file('cover_image')->store('trips_covers', 'public');
        } else {
            unset($data['cover_image']);
        }

        $trip->fill($data);

        $seatsChanged = 0;
        if ($trip->isDirty('available_seats')) {
            $seatsChanged = (int) $trip->available_seats - (int) $trip->getOriginal('available_seats');
        }

        $trip->save();

        if ($trip->is_recurring && !$isDraft && !$trip->recurrence_parent_id) {
            if (!$trip->is_template) {
                $trip->update(['is_template' => true]);
            }
            app(\App\Services\RecurringTripService::class)->generate($trip);
        }

        $this->syncOverflowTrip($trip, $request);
        $trip->openOverflowIfFull(); // لو التعديل خفّض السعة وصارت الرحلة ممتلئة

        // ربط وتعديل حالة طلب الرحلة الخاصة
        if (!empty($data['private_trip_request_id'])) {
            PrivateTripRequest::where('id', $data['private_trip_request_id'])
                ->update(['status' => 'accepted']);
        }

        $actionMsg = $isDraft ? 'تم حفظ تعديلات المسودة 📁' : 'تم نشر/تحديث الرحلة بنجاح ✨';

        AuditLog::create([
            'agency_id'      => $trip->agency_id ?? $this->getAgencyId(),
            'trip_id'        => $trip->id,
            'action_type'    => 'update',
            'category'       => 'trips',
            'amount_changed' => 0,
            'seats_changed'  => $seatsChanged,
            'description'    => "تم تحديث بيانات الرحلة ({$trip->title}) - الحالة: " . ($isDraft ? 'مسودة' : 'منشورة'),
            'operator_name'  => $this->getOperatorName(),
        ]);

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => $actionMsg,
                'trip'    => $trip->load('agency'),
            ], 200);
        }

        return redirect()->route('agency.dashboard')->with('success', $actionMsg);
    }

    // ------------------------------------------------------------------
    // دوال مساعدة (مشتركة بين store و updateTrip)
    // ------------------------------------------------------------------

    /** بناء هيكل JSON للغرف وباقات الوجبات */
    private function buildRoomOptions(Request $request, bool $allowsSharedRooms): array
    {
        $processedRooms = [];

        foreach (['single', 'double', 'triple', 'quad'] as $type) {
            $roomPackages = [];
            $packages = $request->input("room_options.{$type}.packages");

            if (is_array($packages)) {
                foreach ($packages as $pkg) {
                    $roomPackages[] = [
                        'name'  => $pkg['name'] ?? null,
                        'price' => (float) ($pkg['price'] ?? 0.0),
                        'meals' => [
                            'breakfast' => (bool) ($pkg['meals']['breakfast'] ?? false),
                            'lunch'     => (bool) ($pkg['meals']['lunch'] ?? false),
                            'dinner'    => (bool) ($pkg['meals']['dinner'] ?? false),
                        ],
                    ];
                }
            }

            $processedRooms[$type] = [
                'price'    => (float) ($request->input("room_options.{$type}.price") ?? 0.0),
                'count'    => (int) ($request->input("room_options.{$type}.count") ?? 0),
                'shared'   => $allowsSharedRooms && $request->boolean("room_options.{$type}.shared"),
                'packages' => $roomPackages,
            ];
        }

        return $processedRooms;
    }

    /** تصفير أسعار الوجبات غير المفعّلة وبناء meal_options ثم حذف الحقول المفردة من $data */
    private function applyMealOptions(Request $request, array $data): array
    {
        $bfActive = $request->boolean('bf_price_active');
        $lnActive = $request->boolean('ln_price_active');
        $dnActive = $request->boolean('dn_price_active');

        if (!$bfActive) {
            $data['breakfast_price'] = null;
            $data['price_bf_ln']     = null;
            $data['price_bf_dn']     = null;
            $data['price_all_meals'] = null;
        }
        if (!$lnActive) {
            $data['lunch_price']     = null;
            $data['price_bf_ln']     = null;
            $data['price_ln_dn']     = null;
            $data['price_all_meals'] = null;
        }
        if (!$dnActive) {
            $data['dinner_price']    = null;
            $data['price_ln_dn']     = null;
            $data['price_bf_dn']     = null;
            $data['price_all_meals'] = null;
        }

        $f = fn($v) => is_null($v) ? null : (float) $v;

        $data['meal_options'] = [
            'individual' => [
                'breakfast' => ['active' => $bfActive, 'price' => $f($data['breakfast_price']) ?? 0.0],
                'lunch'     => ['active' => $lnActive, 'price' => $f($data['lunch_price']) ?? 0.0],
                'dinner'    => ['active' => $dnActive, 'price' => $f($data['dinner_price']) ?? 0.0],
            ],
            'packages' => [
                'bf_ln' => $f($data['price_bf_ln']),
                'ln_dn' => $f($data['price_ln_dn']),
                'bf_dn' => $f($data['price_bf_dn']),
                'all'   => $f($data['price_all_meals']),
            ],
        ];

        unset(
            $data['breakfast_price'],
            $data['lunch_price'],
            $data['dinner_price'],
            $data['price_bf_ln'],
            $data['price_ln_dn'],
            $data['price_bf_dn'],
            $data['price_all_meals']
        );

        return $data;
    }

    /** تنسيق الخدمات الإضافية */
    private function formatExtraServices(Request $request): array
    {
        $formatted = [];

        foreach ((array) $request->input('extra_services', []) as $service) {
            if (empty($service['name'])) {
                continue;
            }
            $formatted[] = [
                'name'        => trim($service['name']),
                'price'       => isset($service['price']) && $service['price'] !== '' ? (float) $service['price'] : 0.00,
                'description' => !empty($service['description']) ? trim($service['description']) : null,
            ];
        }

        return $formatted;
    }
    /**
     * إذا فعّلت الوكالة الغرف المشتركة لازم تحدد نوعاً واحداً على الأقل، وبسعر.
     */
    private function sharedRoomsError(array $rooms, bool $allowsShared): ?string
    {
        if (!$allowsShared) {
            return null;
        }

        $labels   = ['single' => 'الفردية', 'double' => 'الثنائية', 'triple' => 'الثلاثية', 'quad' => 'الرباعية'];
        $selected = array_keys(array_filter($rooms, fn($r) => !empty($r['shared'])));

        if (empty($selected)) {
            return 'فعّلت الغرف المشتركة، حدد نوع غرفة واحد على الأقل متاحاً للمشاركة.';
        }

        foreach ($selected as $type) {
            if (($rooms[$type]['price'] ?? 0) <= 0) {
                return 'حدد سعراً للغرفة ' . ($labels[$type] ?? $type) . ' قبل تفعيلها كغرفة مشتركة.';
            }
        }

        return null;
    }
    /**
     * إنشاء/تحديث الباص الثاني الاحتياطي بناءً على بيانات الرحلة الأم.
     * - إذا الباص الثاني تفعّل وصار فيه حجوزات: ما نلمسه (نحمي أسعار وحجوزات الركاب).
     * - إذا ما زال احتياطياً: نحذفه ونعيد بناءه من بيانات الأم الحالية.
     */
    private function syncOverflowTrip(Trip $parent, Request $request): void
    {
        $existing = Trip::where('parent_trip_id', $parent->id)->first();

        if ($existing && !$existing->is_overflow_standby) {
            return;
        }

        if ($existing) {
            $this->deleteStandbyTrip($existing, $parent);
        }

        if (!$parent->overflow_enabled || $parent->is_private) {
            return;
        }

        $seats = (int) $request->input('overflow_total_seats');
        if ($seats < 1) {
            return; // مسودة ناقصة: ما نبني الباص الثاني لين تكتمل البيانات
        }

        $child = $parent->replicate();
        $child->unsetRelations();

        $child->title               = $parent->title . ' (الباص الثاني)';
        $child->parent_trip_id      = $parent->id;
        $child->overflow_enabled    = false;
        $child->is_overflow_standby = true;
        $child->status              = 'draft';

        $child->total_seats     = $seats;
        $child->seat_layout = null;
        $child->available_seats = $seats;
        $child->vehicle_id      = $request->input('overflow_vehicle_id') ?: null;
        $child->driver_id       = $request->input('overflow_driver_id') ?: null;

        $half = intdiv($seats, 2);
        $child->split_boundary = $parent->transport_type === 'bus' ? $half + 4 : $half;

        // الرحلة المشروطة ما تنطبق على الباص الثاني
        $child->is_conditional        = false;
        $child->min_seats_required    = null;
        $child->threshold_deadline_at = null;

        // الغرف: نفس الأسعار والباقات، لكن العدد صفر (حتى ما نبيع نفس الغرف مرتين)
        $rooms = is_array($parent->room_options)
            ? $parent->room_options
            : (json_decode($parent->room_options ?? '[]', true) ?: []);
        foreach ($rooms as $type => $room) {
            $rooms[$type]['count'] = 0;
        }
        $child->room_options = $rooms;

        // نسخة مستقلة من الملفات حتى لا ينكسر الباص الثاني لو الأم غيّرت الغلاف أو صور QR
        $child->cover_image = $this->copyPublicFile($parent->cover_image, 'trips_covers');

        $banks = is_array($parent->bank_accounts)
            ? $parent->bank_accounts
            : (json_decode($parent->bank_accounts ?? '[]', true) ?: []);
        foreach ($banks as $i => $bank) {
            $banks[$i]['qr_code'] = $this->copyPublicFile($bank['qr_code'] ?? null, 'banks_qr');
        }
        $child->bank_accounts = $banks;

        $child->save();
    }

    private function copyPublicFile(?string $path, string $dir): ?string
    {
        if (!$path || str_starts_with($path, 'http') || !Storage::disk('public')->exists($path)) {
            return $path;
        }

        $newPath = $dir . '/' . uniqid('copy_') . '.' . pathinfo($path, PATHINFO_EXTENSION);
        Storage::disk('public')->copy($path, $newPath);

        return $newPath;
    }

    private function deleteStandbyTrip(Trip $child, Trip $parent): void
    {
        $files = [];

        if ($child->cover_image && $child->cover_image !== $parent->cover_image) {
            $files[] = $child->cover_image;
        }

        $banks = is_array($child->bank_accounts)
            ? $child->bank_accounts
            : (json_decode($child->bank_accounts ?? '[]', true) ?: []);
        $parentQr = collect(is_array($parent->bank_accounts) ? $parent->bank_accounts : (json_decode($parent->bank_accounts ?? '[]', true) ?: []))
            ->pluck('qr_code')->filter()->all();

        foreach ($banks as $bank) {
            if (!empty($bank['qr_code']) && !in_array($bank['qr_code'], $parentQr, true)) {
                $files[] = $bank['qr_code'];
            }
        }

        foreach ($files as $file) {
            if (!str_starts_with($file, 'http') && Storage::disk('public')->exists($file)) {
                Storage::disk('public')->delete($file);
            }
        }

        $child->delete();
    }

    /**
     * فتح الباص الثاني يدوياً
     */
    public function openOverflow(Request $request, $id)
    {
        $parent = Trip::where('id', $id)->where('agency_id', $this->getAgencyId())->firstOrFail();

        $error = null;
        if (!$parent->overflow_enabled) {
            $error = 'هذي الرحلة ما فيها باص ثاني. فعّل الخيار واحفظ الرحلة أولاً.';
        } elseif (in_array($parent->status, ['draft', 'cancelled', 'cancellation_requested'], true)) {
            $error = 'لا يمكن فتح الباص الثاني لرحلة مسودة أو ملغاة أو عليها طلب إلغاء.';
        }

        $child = $error ? null : $parent->activateOverflow('manual', $this->getOperatorName());

        if (!$error && !$child) {
            $error = 'الباص الثاني مفعّل مسبقاً أو غير موجود. احفظ الرحلة أولاً ليتم تجهيزه.';
        }

        if ($error) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $error], 422, [], JSON_UNESCAPED_UNICODE)
                : redirect()->back()->with('error', $error);
        }

        $msg = "تم فتح الباص الثاني (رحلة #{$child->id}) وصار ظاهراً للعملاء ✅";

        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => $msg, 'trip_id' => $child->id], 200, [], JSON_UNESCAPED_UNICODE)
            : redirect()->back()->with('success', $msg);
    }

    /**
     * إغلاق الباص الثاني (إرجاعه لوضع احتياطي) - فقط إذا ما عليه حجوزات
     */
    public function closeOverflow(Request $request, $id)
    {
        $parent = Trip::where('id', $id)->where('agency_id', $this->getAgencyId())->firstOrFail();

        $error = $parent->deactivateOverflow($this->getOperatorName());

        if ($error) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $error], 422, [], JSON_UNESCAPED_UNICODE)
                : redirect()->back()->with('error', $error);
        }

        $msg = 'تم إغلاق الباص الثاني وإرجاعه لوضع احتياطي.';

        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => $msg], 200, [], JSON_UNESCAPED_UNICODE)
            : redirect()->back()->with('success', $msg);
    }

    //صفحة المسودات للرحلة
    public function drafts()
    {
        $draft = Trip::where('agency_id', $this->getAgencyId())
            ->where('is_template', false)
            ->where('status', 'draft')
            ->where('is_overflow_standby', false)
            ->latest()
            ->paginate(10);

        $draft->through(function ($trip) {
            $defaultImage = $trip->transport_type === 'flight'
                ? 'https://media.istockphoto.com/id/481413202/photo/passenger-airliner-flight-in-the-blue-sky.jpg?s=2048x2048&w=is&k=20&c=C8STBVw9bykfUx2b6zU3NDyR17-gEerpy31Ok2i-Rzs='
                : 'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&q=80&w=800';

            $trip->cover_image = $trip->cover_image ? asset('storage/' . $trip->cover_image) : $defaultImage;

            return $trip;
        });

        return view('agency.trips.draft', compact('draft'));
    }
    //بيانات تعديل الرحلة

    public function editTrip($id)
    {
        $agencyId = $this->getAgencyId();
        $trip = Trip::where('id', $id)->where('agency_id', $agencyId)->firstOrFail();

        $drivers = Driver::where('agency_id', $agencyId)->where('status', 'available')->latest()->get();
        $vehicles = Vehicle::where('agency_id', $agencyId)->where('status', 'active')->latest()->get();

        if ($trip->room_options) {
            $trip->price_single  = $trip->room_options['single']['price'] ?? 0;
            $trip->rooms_count_1 = $trip->room_options['single']['count'] ?? 0;
            $trip->price_double  = $trip->room_options['double']['price'] ?? 0;
            $trip->rooms_count_2 = $trip->room_options['double']['count'] ?? 0;
            $trip->price_triple  = $trip->room_options['triple']['price'] ?? 0;
            $trip->rooms_count_3 = $trip->room_options['triple']['count'] ?? 0;
            $trip->price_quad    = $trip->room_options['quad']['price'] ?? 0;
            $trip->rooms_count_4 = $trip->room_options['quad']['count'] ?? 0;
        }

        if ($trip->meal_options) {
            $trip->breakfast_price = $trip->meal_options['individual']['breakfast']['price'] ?? null;
            $trip->lunch_price     = $trip->meal_options['individual']['lunch']['price'] ?? null;
            $trip->dinner_price    = $trip->meal_options['individual']['dinner']['price'] ?? null;

            $trip->price_bf_ln     = $trip->meal_options['packages']['bf_ln'] ?? null;
            $trip->price_ln_dn     = $trip->meal_options['packages']['ln_dn'] ?? null;
            $trip->price_bf_dn     = $trip->meal_options['packages']['bf_dn'] ?? null;
            $trip->price_all_meals = $trip->meal_options['packages']['all'] ?? null;
        }

        $bookedSeatLabels = BookingSeat::where('trip_id', $trip->id)
            ->where(fn($q) => $q->whereNull('room_type')->orWhere('room_type', '!=', 'blocked'))
            ->pluck('seat_number')->map(fn($s) => (string) $s)->values();

        $agency = Agency::with('bankAccounts')->find($agencyId);
        $bankAccounts = $agency ? $agency->bankAccounts : collect();

        return view('agency.trips.create', compact('trip', 'drivers', 'bankAccounts', 'vehicles', 'bookedSeatLabels'));
    }

    //صفحة طلبات خاصة
    public function indexPrivateTrip(Request $request)
    {
        // افترضنا أن الوكالة المسجلة دخلت عبر Auth أو مرتبط حسابها بـ auth()->user()->agency_id
        $agencyId = $this->getAgencyId();

        // 🟢 استعلام جلب الطلبات الخاصة بهذه الوكالة أو الطلبات العامة (agency_id = null)
        $query = PrivateTripRequest::with('user')
            ->where(function ($q) use ($agencyId) {
                $q->where('agency_id', $agencyId)
                    ->orWhereNull('agency_id');
            });

        // 🔍 فلترة بحسب نوع الطلب (خاص بالوكالة / عام)
        if ($request->filled('type')) {
            if ($request->type === 'direct') {
                $query->where('agency_id', $agencyId);
            } elseif ($request->type === 'public') {
                $query->whereNull('agency_id');
            }
        }

        // 🔍 فلترة بحسب الحالة
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // 🔍 فلترة بحسب البحث بالمدينة أو الاسم
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('contact_name', 'like', "%{$search}%")
                    ->orWhere('from_city', 'like', "%{$search}%")
                    ->orWhere('to_city', 'like', "%{$search}%");
            });
        }

        $requests = $query->latest()->paginate(10);

        // إحصائيات سريعة للرأس
        $stats = [
            'total'    => PrivateTripRequest::where(fn($q) => $q->where('agency_id', $agencyId)->orWhereNull('agency_id'))->count(),
            'direct'   => PrivateTripRequest::where('agency_id', $agencyId)->count(),
            'public'   => PrivateTripRequest::whereNull('agency_id')->count(),
            'pending'  => PrivateTripRequest::where(fn($q) => $q->where('agency_id', $agencyId)->orWhereNull('agency_id'))->where('status', 'pending')->count(),
            'accepted' => PrivateTripRequest::where(fn($q) => $q->where('agency_id', $agencyId)->orWhereNull('agency_id'))->where('status', 'accepted')->count(), // 🟢 الإضافة هنا
        ];

        return view('agency.trips.private_trips', compact('requests', 'stats', 'agencyId'));
    }
    //رفض الطلبات الخاصة
    public function rejectRequestTrip($id)
    {
        $agencyId = $this->getAgencyId();
        $Rtrip = PrivateTripRequest::where(function ($q) use ($agencyId) {
            $q->where('agency_id', $agencyId)->orWhereNull('agency_id');
        })->findOrFail($id);

        $Rtrip->update([
            'status' => 'rejected',
        ]);
        Audit::record('trips', 'reject', "رفض طلب رحلة خاصة #{$Rtrip->id} ({$Rtrip->from_city} إلى {$Rtrip->to_city}).");

        return redirect()->back()->with('success', 'تم رفض طلب الرحلة بنجاح.');
    }





    // طلب إلغاء الرحلة
    public function requestCancellation($id)
    {
        $agencyId = $this->getAgencyId();
        $trip = Trip::find($id);

        if (!$trip) {
            return redirect()->back()->with('error', 'عذراً، هذه الرحلة غير موجودة في النظام! ⚠️');
        }

        if ($agencyId && $trip->agency_id != $agencyId) {
            return redirect()->back()->with('error', 'غير مصرح لك بطلب إلغاء هذه الرحلة! ❌');
        }

        // تحديث حالة الرحلة إلى طلب إلغاء
        $trip->update([
            'status' => 'cancellation_requested', // أو الحالة المعتمدة في قاعدة البيانات لديك مثل 'pending_cancellation'
        ]);

        AuditLog::create([
            'agency_id'      => $agencyId,
            'trip_id'        => $trip->id,
            'action_type'    => 'cancellation_request',
            'category'       => 'trips',
            'amount_changed' => 0,
            'seats_changed'  => 0,
            'description'    => "تم تقديم طلب إلغاء للرحلة ({$trip->title}).",
            'operator_name'  => $this->getOperatorName(),
        ]);

        return redirect()->back()->with('success', 'تم إرسال طلب إلغاء الرحلة بنجاح. 🚫');
    }

    //تحديث مخزون الغرف في صفحة التسكين
    public function updateRoomInventory(Request $request, $tripId)
    {
        $agencyId = $this->getAgencyId();
        $trip = Trip::where('id', $tripId)->where('agency_id', $agencyId)->firstOrFail();

        $request->validate([
            'rooms_count_1' => 'nullable|integer|min:0',
            'rooms_count_2' => 'nullable|integer|min:0',
            'rooms_count_3' => 'nullable|integer|min:0',
            'rooms_count_4' => 'nullable|integer|min:0',
        ]);

        $currentRoomOptions = is_array($trip->room_options)
            ? $trip->room_options
            : (json_decode($trip->room_options, true) ?? []);

        $roomTypesMap = [
            'single' => 'rooms_count_1',
            'double' => 'rooms_count_2',
            'triple' => 'rooms_count_3',
            'quad'   => 'rooms_count_4',
        ];

        foreach ($roomTypesMap as $type => $inputName) {
            $currentCount = $currentRoomOptions[$type]['count'] ?? 0;

            $newCount = $request->has($inputName)
                ? max(0, intval($request->input($inputName)))
                : $currentCount;

            if (isset($currentRoomOptions[$type])) {
                $currentRoomOptions[$type]['count'] = $newCount;
            } else {
                $currentRoomOptions[$type] = [
                    'price'    => 0.0,
                    'count'    => $newCount,
                    'packages' => []
                ];
            }
        }

        $trip->room_options = $currentRoomOptions;
        $trip->save();

        AuditLog::create([
            'agency_id'      => $agencyId,
            'trip_id'        => $trip->id,
            'action_type'    => 'update',
            'category'       => 'trips',
            'amount_changed' => 0,
            'seats_changed'  => 0,
            'description'    => "تعديل مخزون التوزيع الفندقي والغرف الخاص بالرحلة: ({$trip->title}).",
            'operator_name'  => $this->getOperatorName(),
        ]);

        return redirect()->back()->with('success', 'تم تحديث مخزون غرف الرحلة بنجاح.');
    }

    //عرض التقرير الامني
    public function getSecurityManifestData($id)
    {
        $agencyId = $this->getAgencyId();
        $trip = Trip::where('id', $id)
            ->where('agency_id', $agencyId)
            ->with('driver')
            ->firstOrFail();
        $driver = $trip->driver;
        $vehicle = $trip->vehicle;

        $plate = trim($vehicle?->plate_number ?? '');
        $plateNumbers = preg_replace('/\D/u', '', $plate);
        $plateLetters = trim(preg_replace('/\d/u', '', $plate));
        $plateLetters = preg_replace('/\s+/u', ' ', $plateLetters);

        if (empty($plateLetters)) {
            $plateLetters = 'أ ب ت';
        }
        if (empty($plateNumbers)) {
            $plateNumbers = '1234';
        }

        $agency = auth()->user()->agency ?? $trip->agency;

        $bookingSeats = BookingSeat::where('trip_id', $id)
            ->whereNotNull('passenger_name')
            ->where('passenger_name', '!=', '')
            ->orderBy('seat_number')
            ->get();

        $passengers = [];

        foreach ($bookingSeats as $seat) {
            if ($seat->room_type === 'blocked' || str_contains($seat->passenger_name, 'مغلق')) {
                continue;
            }

            $identity = $seat->passenger_national_id;

            if (!empty($identity)) {
                try {
                    if (str_starts_with($identity, 'eyJpdiI6')) {
                        $identity = Crypt::decryptString($identity);
                    }
                } catch (\Exception $e) {
                    //
                }
            }

            $passengers[] = [
                'seat_number' => $seat->seat_number,
                'name'        => $seat->passenger_name,
                'identity'    => $identity ?: 'غير محدد',
                'gender'      => $seat->gender ?? 'male',
            ];
        }
        Audit::record('security', 'export', "عرض البيان الأمني للرحلة ({$trip->title}) ويشمل " . count($passengers) . ' مسافر.',
    ['trip_id' => $trip->id]);

        return response()->json([
            'trip' => [
                'id'             => $trip->id,
                'title'          => $trip->title,
                'departure_at'   => $trip->departure_at,
                'from_city'      => $trip->from_city,
                'to_city'        => $trip->to_city,
                'total_seats'    => $trip->total_seats,
                'plate_letters'  => $plateLetters,
                'plate_numbers'  => $plateNumbers,
                'driver_1_name'  => $driver?->name ?? 'غير محدد',
                'driver_1_id'    => $driver?->national_id ?? 'غير محدد',
                'assistant_name' => $trip->assistant_name ?? 'غير محدد',
                'assistant_id'   => $trip->assistant_id,
            ],
            'agency' => [
                'iconA'         => $agency->iconA,
                'commercial_id' => $agency->commercial_id,
                'name'          => $agency->name ?? 'وكالة عُبور المعتمدة',
                'cr_number'     => $agency->cr_number ?? 'غير مسجل',
                'phone'         => $agency->phone ?? 'غير محدد',
                'email'         => $agency->email ?? 'غير محدد',
            ],
            'passengers' => $passengers,
        ]);
    }

    public function assignResources(Request $request, Trip $trip)
    {
        $agencyId = $this->getAgencyId();

        if (!$trip || $trip->agency_id !== $agencyId) {
            return redirect()->back()->with('error', 'الرحلة غير موجودة أو غير مصرح لك بتعديلها.');
        }

        // 1. قواعد التحقق
        $validated = $request->validate([
            // بيانات السائق الأول
            'driver_id'          => 'nullable|exists:drivers,id',
            'driver_name'        => 'nullable|string|max:255',
            'driver_phone'       => 'nullable|digits:10',
            'driver_national_id' => 'nullable|digits:10',

            // بيانات السائق الثاني
            'driver2_id'          => 'nullable|exists:drivers,id',
            'driver2_name'        => 'nullable|string|max:255',
            'driver2_phone'       => 'nullable|digits:10',
            'driver2_national_id' => 'nullable|digits:10',

            // بيانات المركبة
            'vehicle_id'          => 'nullable|exists:vehicles,id',
            'plate_number'        => 'nullable|string|max:20',
            'vehicle_model'       => 'nullable|string|max:255',
            'total_seats'         => 'nullable|integer|min:1',

            // بيانات الكادر
            'staff_ids'           => 'nullable|array',
            'staff_ids.*'         => 'exists:staffs,id',
            'staff_name'          => 'nullable|string|max:255',
            'staff_phone'         => 'nullable|digits:10',
            'staff_role'          => 'nullable|string|max:100',
            'staff_national_id'   => 'nullable|digits:10',

            // الكوادر الإضافية الديناميكية
            'new_staff'                 => 'nullable|array',
            'new_staff.*.name'          => 'required|string|max:255',
            'new_staff.*.phone'         => 'nullable|digits:10',
            'new_staff.*.role'          => 'nullable|string|max:100',
            'new_staff.*.national_id'   => 'nullable|digits:10',
        ], [
            'driver_phone.digits' => 'رقم جوال السائق يجب أن يكون 10 أرقام.',
            'driver_national_id.digits' => 'رقم هوية السائق يجب أن يكون 10 أرقام.',
            'driver2_phone.digits' => 'رقم جوال السائق الثاني يجب أن يكون 10 أرقام.',
            'driver2_national_id.digits' => 'رقم هوية السائق الثاني يجب أن يكون 10 أرقام.',
            'staff_phone.digits' => 'رقم جوال الكادر يجب أن يكون 10 أرقام.',
            'staff_national_id.digits' => 'رقم هوية الكادر يجب أن يكون 10 أرقام.',
            'new_staff.*.phone.digits' => 'رقم جوال الكادر يجب أن يكون 10 أرقام.',
            'new_staff.*.national_id.digits' => 'رقم هوية الكادر يجب أن يكون 10 أرقام.',
        ]);

        try {
            $before = [
                'driver' => $trip->driver_id,
                'vehicle' => $trip->vehicle_id,
                'staff'  => $trip->staff()->pluck('staffs.id')->map(fn($i) => (int) $i)->all()
            ];
            DB::transaction(function () use ($validated, $trip, $agencyId) {

                // أ. معالجة السائق الأول
                if (!empty($validated['driver_name'])) {
                    $driverPhone = !empty($validated['driver_phone']) ? $validated['driver_phone'] : '05' . rand(10000000, 99999999);

                    $searchCriteria = !empty($validated['driver_national_id'])
                        ? ['agency_id' => $agencyId, 'national_id' => $validated['driver_national_id']]
                        : ['agency_id' => $agencyId, 'phone' => $driverPhone];

                    $driver = Driver::updateOrCreate(
                        $searchCriteria,
                        [
                            'name'        => $validated['driver_name'],
                            'phone'       => $driverPhone,
                            'national_id' => $validated['driver_national_id'] ?? null,
                            'status'      => 'active'
                        ]
                    );
                    $trip->driver_id = $driver->id;
                } else {
                    $trip->driver_id = $validated['driver_id'] ?? null;

                    if ($trip->driver_id && !empty($validated['driver_national_id'])) {
                        Driver::where('id', $trip->driver_id)
                            ->where('agency_id', $agencyId)
                            ->update(['national_id' => $validated['driver_national_id']]);
                    }
                }

                // ب. معالجة السائق الثاني
                $driver2Field = Schema::hasColumn('trips', 'driver_2_id') ? 'driver_2_id' : 'driver2_id';

                if (!empty($validated['driver2_name'])) {
                    $driver2Phone = !empty($validated['driver2_phone']) ? $validated['driver2_phone'] : '05' . rand(10000000, 99999999);

                    $searchCriteria2 = !empty($validated['driver2_national_id'])
                        ? ['agency_id' => $agencyId, 'national_id' => $validated['driver2_national_id']]
                        : ['agency_id' => $agencyId, 'phone' => $driver2Phone];

                    $driver2 = Driver::updateOrCreate(
                        $searchCriteria2,
                        [
                            'name'        => $validated['driver2_name'],
                            'phone'       => $driver2Phone,
                            'national_id' => $validated['driver2_national_id'] ?? null,
                            'status'      => 'active'
                        ]
                    );
                    $trip->{$driver2Field} = $driver2->id;
                } else {
                    $trip->{$driver2Field} = $validated['driver2_id'] ?? null;

                    if ($trip->{$driver2Field} && !empty($validated['driver2_national_id'])) {
                        Driver::where('id', $trip->{$driver2Field})
                            ->where('agency_id', $agencyId)
                            ->update(['national_id' => $validated['driver2_national_id']]);
                    }
                }

                // ج. معالجة المركبة
                if (!empty($validated['vehicle_id'])) {
                    $vehicle = Vehicle::where('id', $validated['vehicle_id'])
                        ->where('agency_id', $agencyId)
                        ->first();

                    if ($vehicle) {
                        $updateData = [];
                        if (!empty($validated['plate_number']))  $updateData['plate_number']  = $validated['plate_number'];
                        if (!empty($validated['vehicle_model'])) $updateData['vehicle_model'] = $validated['vehicle_model'];
                        if (!empty($validated['total_seats']))   $updateData['total_seats']   = $validated['total_seats'];

                        if (!empty($updateData)) {
                            $vehicle->update($updateData);
                        }
                        $trip->vehicle_id = $vehicle->id;
                    }
                } elseif (!empty($validated['plate_number'])) {
                    $vehicle = Vehicle::updateOrCreate(
                        [
                            'agency_id'    => $agencyId,
                            'plate_number' => $validated['plate_number'],
                        ],
                        [
                            'vehicle_model' => $validated['vehicle_model'] ?? 'عام',
                            'total_seats'   => $validated['total_seats'] ?? 49,
                            'status'        => 'active'
                        ]
                    );
                    $trip->vehicle_id = $vehicle->id;
                } else {
                    $trip->vehicle_id = null;
                }

                $svc = app(\App\Services\RecurringTripService::class);

                foreach (['driver_id' => 'السائق', 'driver2_id' => 'السائق الثاني', 'vehicle_id' => 'المركبة'] as $col => $label) {
                    $field = $col === 'driver2_id' ? $driver2Field : $col;

                    if ($trip->{$field} && $svc->conflictsWith($trip, $field)) {
                        throw new \RuntimeException("{$label} مشغول برحلة أخرى تتقاطع مع موعد هذه الرحلة.");
                    }
                }

                // حفظ التغييرات على الرحلة
                $trip->save();

                // د. معالجة الكادر المساعد (Pivot)
                $staffIdsToSync = $validated['staff_ids'] ?? [];

                // كادر مباشر فردي — تم التصحيح: بحث ودمج national_id
                if (!empty($validated['staff_name'])) {
                    $staffPhone = !empty($validated['staff_phone']) ? $validated['staff_phone'] : '05' . rand(10000000, 99999999);

                    $searchCriteriaStaff = !empty($validated['staff_national_id'])
                        ? ['agency_id' => $agencyId, 'national_id' => $validated['staff_national_id']]
                        : ['agency_id' => $agencyId, 'phone' => $staffPhone];

                    $newStaff = Staff::updateOrCreate(
                        $searchCriteriaStaff,
                        [
                            'name'        => $validated['staff_name'],
                            'phone'       => $staffPhone,
                            'national_id' => $validated['staff_national_id'] ?? null,
                            'role'        => $validated['staff_role'] ?? 'مشرف رحلة',
                            'status'      => 'active'
                        ]
                    );
                    $staffIdsToSync[] = $newStaff->id;
                }

                // كوادر ديناميكية إضافية (مصفوفة new_staff) — تم التصحيح: بحث ودمج national_id
                if (!empty($validated['new_staff']) && is_array($validated['new_staff'])) {
                    foreach ($validated['new_staff'] as $staffItem) {
                        if (!empty($staffItem['name'])) {
                            $sPhone = !empty($staffItem['phone']) ? $staffItem['phone'] : '05' . rand(10000000, 99999999);

                            $searchCriteriaDynamic = !empty($staffItem['national_id'])
                                ? ['agency_id' => $agencyId, 'national_id' => $staffItem['national_id']]
                                : ['agency_id' => $agencyId, 'phone' => $sPhone];

                            $createdStaff = Staff::updateOrCreate(
                                $searchCriteriaDynamic,
                                [
                                    'name'        => $staffItem['name'],
                                    'phone'       => $sPhone,
                                    'national_id' => $staffItem['national_id'] ?? null,
                                    'role'        => $staffItem['role'] ?? 'كادر',
                                    'status'      => 'active'
                                ]
                            );
                            $staffIdsToSync[] = $createdStaff->id;
                        }
                    }
                }

                // دمج العناصر المحددة
                $trip->staff()->sync(array_unique($staffIdsToSync));
            });

            $trip->refresh();
$after = ['driver' => $trip->driver_id, 'vehicle' => $trip->vehicle_id,
          'staff'  => $trip->staff()->pluck('staffs.id')->map(fn($i) => (int) $i)->all()];
Audit::record('resources', 'update',
    "تحديث موارد الرحلة ({$trip->title}): " . (Audit::diff($before, $after, ['driver' => 'السائق', 'vehicle' => 'المركبة', 'staff' => 'الكادر']) ?: 'بدون تغيير'),
    ['trip_id' => $trip->id]);


            return redirect()->back()->with('success', 'تم تخصيص وتحديث السائقين والموارد بنجاح.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء الحفظ: ' . $e->getMessage());
        }
    }

    /**
     * إزالة كادر مساعد محدد من الرحلة
     */
    public function removeStaff(Trip $trip, $staffId)
    {
        $agencyId = $this->getAgencyId();

        // التحقق من صلاحية الوصول للرحلة
        if (!$trip || $trip->agency_id !== $agencyId) {
            return redirect()->back()->with('error', 'الرحلة غير موجودة أو غير مصرح لك بتعديلها.');
        }

        try {
            // فك ربط الكادر المساعد بالرحلة
            $trip->staff()->detach($staffId);
            Audit::record('resources', 'remove', "إزالة كادر #{$staffId} من الرحلة ({$trip->title}).", ['trip_id' => $trip->id]);


            return redirect()->back()->with('success', 'تمت إزالة الكادر المساعد من الرحلة بنجاح.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ أثناء إزالة الكادر: ' . $e->getMessage());
        }
    }
}
