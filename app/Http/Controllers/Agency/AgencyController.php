<?php

namespace App\Http\Controllers\Agency;

// Controllers
use App\Http\Controllers\Controller;

// Models
use App\Models\Agency\Agency;
use App\Models\Booking\Booking;
use App\Models\Agency\Vehicle;
use App\Models\Booking\BookingSeat;
use App\Models\Agency\Driver;
use App\Models\Agency\Trip;
use App\Models\Agency\AuditLog;
use App\Models\Agency\TripRoom;
use App\Models\Agency\Staff;
use App\Models\Agency\AgencyBankAccount;
use App\Models\Agency\AgencyRating;
use App\Models\Agency\AgencyEmployee;
use App\Models\Client\User;

use App\Mail\PassengerMessageMail;

use App\Models\Booking\BookingExtraCharge;

use IntlDateFormatter;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

use App\Services\AuditLogger as Audit;
use Illuminate\Support\Facades\Schema;

// Facades & Utilities
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Carbon\Carbon;

class AgencyController extends Controller
{
    /**
     * جلب معرف الوكالة الحالي من الجارد المفعّل فقط (وكالة أو موظف).
     * لا نعتمد على قيم الجلسة، ونرفض الوكالات غير الفعّالة (مجمّدة/قيد المراجعة).
     */
    private function getAgencyId(): ?int
    {
        if (auth('agency')->check()) {
            $agency = auth('agency')->user();
            return $agency->status === 'active' ? (int) $agency->id : null;
        }

        if (auth('employee')->check()) {
            $employee = auth('employee')->user();
            $employee->loadMissing('agency');

            if ($employee->is_active && $employee->agency && $employee->agency->status === 'active') {
                return (int) $employee->agency_id;
            }
        }

        return null;
    }

    /** يوقف الطلب (403) إذا لم تكن هناك وكالة فعّالة مسجّلة الدخول. */
    private function requireAgencyId(): int
    {
        $id = $this->getAgencyId();
        abort_if(!$id, 403, 'غير مصرح لك بتنفيذ هذه العملية.');

        return $id;
    }

    /** عمليات حسّاسة (بنوك/إعدادات) لمالك الوكالة فقط وليس للموظفين. */
    private function requireOwner(): void
    {
        abort_if(auth('employee')->check() || !auth('agency')->check(), 403, 'هذه العملية لمالك الوكالة فقط.');
        $this->requireAgencyId();
    }

    /** هل الحجز يتبع رحلة من رحلات الوكالة الحالية؟ */
    private function ownsBooking(Booking $booking): bool
    {
        $agencyId = $this->getAgencyId();
        if (!$agencyId) {
            return false;
        }

        $tripAgencyId = $booking->trip?->agency_id ?? $booking->trip()->withoutGlobalScopes()->value('agency_id');

        return $tripAgencyId !== null && (int) $tripAgencyId === $agencyId;
    }

    /** جلب حجز تابع للوكالة الحالية أو 404 */
    private function ownedBooking($id, array $with = []): Booking
    {
        $agencyId = $this->requireAgencyId();

        return Booking::with($with)
            ->where('id', $id)
            ->whereHas('trip', fn($q) => $q->where('agency_id', $agencyId))
            ->firstOrFail();
    }

    /** تهريب محارف LIKE الخاصة (% _ \) حتى لا يتحول مدخل المستخدم إلى نمط بحث */
    private function likeEscape(string $value): string
    {
        return addcslashes($value, '%_\\');
    }

    private function money($value): float
    {
        return round((float) $value, 2);
    }

    /** إظهار آخر 4 خانات فقط من رقم الهوية (الـ QR مخزّن على قرص عام) */
    private function maskNationalId($id): ?string
    {
        $id = (string) $id;
        if ($id === '') {
            return null;
        }

        return str_repeat('*', max(0, strlen($id) - 4)) . substr($id, -4);
    }

    private function normalizeIban($value): string
    {
        return strtoupper(preg_replace('/\s+/', '', (string) $value));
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
     * إرسال إيميل "تم تأكيد حجزك" للمسافر الذي دفع بتحويل بنكي
     * بعد أن تعدّل الوكالة حالة الدفع إلى مدفوع وحالة الحجز إلى مؤكد.
     */
    private function sendBookingConfirmedEmail(Booking $booking): void
    {

        $email = $booking->customer_email ?: $booking->user?->email;

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL) || $email === 'agency-guest@abur.com') {
            return;
        }

        try {
            Mail::to($email)->send(new \App\Mail\BookingConfirmedMail($booking->loadMissing(['trip', 'bookingSeats'])));
        } catch (\Throwable $e) {
            Log::error("فشل إرسال إيميل تأكيد الحجز #{$booking->id}: " . $e->getMessage());
        }
    }


    private function shouldNotifyBankConfirmation(Booking $booking, string $oldStatus, string $oldPaymentStatus): bool
    {
        $isBank = in_array(strtolower((string) $booking->payment_method), ['bank', 'bank_transfer'], true);
        if (!$isBank || $booking->booked_by_agency) {
            return false;
        }

        $wasBoth = $oldPaymentStatus === 'paid' && in_array($oldStatus, ['confirmed', 'approved'], true);
        $isBoth  = $booking->payment_status === 'paid' && in_array($booking->status, ['confirmed', 'approved'], true);

        // نرسل مرة وحدة فقط عند الانتقال إلى (مدفوع + مؤكد) لتجنب تكرار الإيميل
        return $isBoth && !$wasBoth;
    }
    //ارسال ايميل لموقع الحافلة
    public function sendTrackingLink(Request $request)
    {
        $agencyId = $this->requireAgencyId();

        $data = $request->validate([
            'trip_id'      => 'required|integer',
            // http/https فقط (منع javascript: وغيرها)
            'tracking_url' => ['required', 'string', 'max:500', 'url', 'regex:/^https?:\/\//i'],
            'message'      => 'nullable|string|max:500',
        ]);

        $trip = Trip::where('id', $data['trip_id'])->where('agency_id', $agencyId)->firstOrFail();

        $bookings = Booking::with('user')
            ->where('trip_id', $trip->id)
            ->whereIn('status', ['confirmed', 'approved'])
            ->get();

        $sent = 0;
        $failed = 0;
        $noEmail = 0;
        $alreadyDone = [];

        foreach ($bookings as $booking) {
            $email = $booking->customer_email ?: $booking->user?->email;

            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL) || $email === 'agency-guest@abur.com') {
                $noEmail++;
                continue;
            }

            $key = strtolower($email);
            if (isset($alreadyDone[$key])) {
                continue; // نفس الإيميل في أكثر من حجز: يوصله مرة وحدة
            }
            $alreadyDone[$key] = true;

            try {
                Mail::to($email)->send(new \App\Mail\TripTrackingLinkMail(
                    $trip,
                    $booking,
                    $data['tracking_url'],
                    $data['message'] ?? null
                ));
                $sent++;
            } catch (\Throwable $e) {
                $failed++;
                Log::error("فشل إرسال رابط الحافلة للحجز #{$booking->id}: " . $e->getMessage());
            }
        }

        AuditLog::create([
            'agency_id'      => $agencyId,
            'trip_id'        => $trip->id,
            'action_type'    => 'update',
            'category'       => 'booking',
            'amount_changed' => 0,
            'seats_changed'  => 0,
            'description'    => "إرسال رابط موقع الحافلة لعملاء الرحلة ({$trip->title}): تم {$sent}، فشل {$failed}، بدون إيميل {$noEmail}.",
            'operator_name'  => $this->getOperatorName(),
        ]);

        $msg = "تم إرسال رابط الحافلة إلى {$sent} عميل.";
        if ($noEmail > 0) {
            $msg .= " ({$noEmail} حجز بدون إيميل صالح، تواصل معهم عبر SMS أو واتساب)";
        }
        if ($failed > 0) {
            $msg .= " فشل الإرسال لعدد {$failed}.";
        }

        return back()->with($sent > 0 ? 'success' : 'error', $sent > 0 ? $msg : 'لم يتم إرسال أي رسالة. ' . $msg);
    }


    private function ownedTrip($tripId): Trip
    {
        return Trip::where('agency_id', $this->requireAgencyId())->findOrFail($tripId);
    }

    /** مسافرو الرحلة الأساسيون (بدون المقاعد الإضافية) في الحجوزات المؤكدة */
    private function eligibleSeats(Trip $trip)
    {
        return BookingSeat::with('booking.user')
            ->where('trip_id', $trip->id)
            ->where(fn($q) => $q->whereNull('is_extra')->orWhere('is_extra', 0))
            ->whereNull('parent_seat_id')
            ->whereHas('booking', fn($q) => $q->whereIn('status', ['confirmed', 'approved']))
            ->get();
    }

    private function resolveEmail($seat, $usersMap): ?string
    {
        $booking = $seat->booking;

        $candidates = [
            $booking->customer_email ?? null,       // إيميل الحجز
            $booking->user?->email,                 // إيميل صاحب الحساب (الأهم لحجوزات العملاء)
            $usersMap->get($seat->passenger_national_id)?->email, // احتياطي
        ];

        foreach ($candidates as $e) {
            $e = trim((string) $e);
            if ($e !== '' && $e !== 'agency-guest@abur.com' && filter_var($e, FILTER_VALIDATE_EMAIL)) {
                return $e;
            }
        }

        return null;
    }

    private function usersMap($seats)
    {
        $ids = $seats->pluck('passenger_national_id')->filter()->unique()->all();
        return User::whereIn('national_id', $ids)->get()->keyBy('national_id');
    }

    public function passengers($tripId)
    {
        $trip  = $this->ownedTrip($tripId);
        $seats = $this->eligibleSeats($trip);
        $users = $this->usersMap($seats);

        $data = $seats->map(function ($s) use ($users) {
            $email = $this->resolveEmail($s, $users);
            return [
                'seat_id'    => $s->id,
                'name'       => $s->passenger_name,
                'seat'       => trim((string) $s->seat_number, '[]" '),
                'booking_id' => $s->booking_id,
                'has_email'  => (bool) $email,
                'owner' => $s->booking->customer_name,
            ];
        })->values();

        return response()->json(['data' => $data]);
    }

    public function send(Request $request)
    {
        $request->validate([
            'trip_id'   => 'required|integer',
            'mode'      => 'required|in:all,selected',
            'seat_ids'  => 'required_if:mode,selected|array',
            'seat_ids.*' => 'integer',
            'subject'   => 'required|string|max:150',
            'message'   => 'required|string|max:2000',
        ], [
            'seat_ids.required_if' => 'اختر مسافراً واحداً على الأقل.',
        ]);

        $trip  = $this->ownedTrip($request->trip_id);
        $seats = $this->eligibleSeats($trip);

        if ($request->mode === 'selected') {
            $seats = $seats->whereIn('id', $request->seat_ids);
        }

        $users = $this->usersMap($seats);

        $sent = 0;
        $failed = 0;
        $noEmail = 0;
        $done = [];

        foreach ($seats as $seat) {
            $email = $this->resolveEmail($seat, $users);

            if (!$email) {
                $noEmail++;
                continue;
            }
            if (isset($done[strtolower($email)])) continue; // نفس الإيميل مرة وحدة
            $done[strtolower($email)] = true;

            try {
                Mail::to($email)->send(new PassengerMessageMail(
                    $seat->booking->customer_name ?: $seat->passenger_name,
                    $trip->title,
                    $request->subject,
                    $request->message
                ));
                $sent++;
            } catch (\Throwable $e) {
                report($e);
                $failed++;
            }
        }
        Audit::record(
            'messaging',
            'send',
            "إرسال رسالة ({$request->subject}) لمسافري ({$trip->title}): تم {$sent}، بدون إيميل {$noEmail}، فشل {$failed}.",
            ['trip_id' => $trip->id, 'meta' => ['mode' => $request->mode]]
        );

        $msg = "تم إرسال الرسالة إلى {$sent} مسافر/عميل.";
        if ($noEmail) $msg .= " ({$noEmail} بدون إيميل)";
        if ($failed)  $msg .= " ({$failed} فشل إرسالها)";

        return back()->with($sent > 0 ? 'success' : 'error', $sent > 0 ? $msg : 'لم يتم إرسال أي رسالة. ' . $msg);
    }




    // =========================================================================
    // 1. AUTHENTICATION & DASHBOARD (إدارة الحسابات ولوحة التحكم)
    // =========================================================================

    public function register(Request $request)
    {
        // توحيد صيغة الآيبان قبل التحقق
        $request->merge(['ibanA' => $this->normalizeIban($request->input('ibanA'))]);

        $request->validate([
            'name'           => ['required', 'string', 'max:255'],
            'commercial_name' => ['required', 'string', 'max:200'],
            'email'          => ['required', 'email', 'max:255', 'unique:agencies,email'],
            'iconA'          => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'phone'          => ['required', 'regex:/^(05|01|9200|800)\d{7,8}$|^(?:\+966|00966)5\d{8}$/'],
            'password'       => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::min(8)->letters()->numbers()],
            'ibanA'          => ['required', 'string', 'regex:/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/'],
            'commercial_id'  => ['required', 'string', 'max:50', 'unique:agencies,commercial_id'],
            'cr_expiry_date' => ['required', 'date', 'after:today'],
            'cr_document'          => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'license_number'       => ['required', 'string', 'max:50'],
            'license_expiry_date'  => ['required', 'date', 'after:today'],
            'license_document'     => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $crDocPath      = $request->file('cr_document')->store('agency_documents/cr', 'public');
        $licenseDocPath = $request->file('license_document')->store('agency_documents/license', 'public');

        $iconAPath = null;
        if ($request->hasFile('iconA')) {
            $iconAPath = $request->file('iconA')->store('uploads/iconA', 'public');
        }

        $agency = Agency::create([
            'name'           => strip_tags($request->name),
            'commercial_name' => strip_tags($request->commercial_name),
            'email'          => $request->email,
            'iconA'          => $iconAPath,
            'phone'          => $request->phone,
            'password'       => Hash::make($request->password),
            'ibanA'          => $request->ibanA,
            'commercial_id'  => $request->commercial_id,
            'cr_expiry_date' => $request->cr_expiry_date,
            'cr_document_path'      => $crDocPath,
            'license_number'        => $request->license_number,
            'license_expiry_date'   => $request->license_expiry_date,
            'license_document_path' => $licenseDocPath,
            'status'                => 'pending',   // لا يُفعَّل إلا باعتماد الأدمن
        ]);

        Audit::record(
            'security',
            'create',
            "تسجيل وكالة جديدة ({$agency->name}) بانتظار الاعتماد.",
            ['agency_id' => $agency->id, 'operator' => $agency->name]
        );

        // لا تسجيل دخول تلقائي: الحساب قيد المراجعة ولا يدخل لوحة التحكم قبل اعتماد الأدمن
        return redirect()->route('agency.login')->with(
            'success',
            'تم استلام طلب التسجيل بنجاح، وسيتم إشعارك بعد مراجعة الإدارة واعتماد حسابك.'
        );
    }
    public function create(Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => 'يرجى استخدام بروتوكول POST لإنشاء الحساب الجديد.'], 405);
        }
        return view('agency.auth.register');
    }


    public function showLoginForm(Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => 'يرجى استخدام بروتوكول POST لتسجيل الدخول.'], 405);
        }
        return view('agency.auth.login');
    }
    ////////////////////////
    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($request->input('email')) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'email' => "تجاوزت عدد محاولات الدخول المسموح بها. يرجى الانتظار {$seconds} ثانية قبل المحاولة مجدداً.",
            ])->onlyInput('email');
        }

        $agency = Agency::where('email', $credentials['email'])->first();

        if ($agency && Hash::check($credentials['password'], $agency->password)) {

            if ($agency->status !== 'active') {
                return back()->withErrors([
                    'email' => 'عذراً، حساب الوكالة هذا قيد المراجعة حالياً أو تم تجميده من قبل الإدارة.',
                ])->onlyInput('email');
            }

            RateLimiter::clear($throttleKey);
            auth('employee')->logout();   // منع تعدد الجلسات بين الجاردين
            auth()->guard('agency')->login($agency, $request->boolean('remember'));

            session([
                'agency_logged_in' => true,
                'agency_id'        => $agency->id,
                'agency_name'      => $agency->name,
                'user_type'        => 'owner',
            ]);

            $request->session()->regenerate();

            Audit::record('security', 'login', "تسجيل دخول مالك الوكالة ({$agency->name}).", [
                'agency_id' => $agency->id,
                'operator'  => $agency->name . ' (مالك الوكالة)',
            ]);

            return redirect()->route('agency.dashboard');
        }

        $employee = AgencyEmployee::with('agency')->where('email', $credentials['email'])->first();

        if ($employee && Hash::check($credentials['password'], $employee->password)) {

            if (!$employee->is_active) {
                return back()->withErrors([
                    'email' => 'عذراً، حساب الموظف هذا معطل حالياً من قبل إدارة الوكالة.',
                ])->onlyInput('email');
            }

            if (!$employee->agency || $employee->agency->status !== 'active') {
                return back()->withErrors([
                    'email' => 'عذراً، حساب الوكالة التابع لها قيد المراجعة أو معطل حالياً.',
                ])->onlyInput('email');
            }

            RateLimiter::clear($throttleKey);
            auth('agency')->logout();
            auth()->guard('employee')->login($employee, $request->boolean('remember'));

            session([
                'employee_logged_in' => true,
                'employee_id'        => $employee->id,
                'employee_name'      => $employee->name,
                'employee_role'      => $employee->role,
                'agency_id'          => $employee->agency_id,
                'agency_name'        => $employee->agency->name,
                'user_type'          => 'employee',
            ]);

            $request->session()->regenerate();

            Audit::record('security', 'login', "تسجيل دخول الموظف ({$employee->name}).", [
                'agency_id' => $employee->agency_id,
                'operator'  => $employee->name . ' (موظف)',
            ]);

            return redirect()->route('agency.dashboard');
        }
        if (!$agency && !$employee) {
            // تسوية زمن الاستجابة حتى لا يمكن معرفة وجود البريد من سرعة الرد
            Hash::make($credentials['password']);
        }

        if ($agency ?? $employee) {
            Audit::record(
                'security',
                'login_failed',
                "محاولة دخول فاشلة على ({$credentials['email']}).",
                ['agency_id' => $agency?->id ?? $employee?->agency_id, 'operator' => 'غير مسجل دخول']
            );
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors([
            'email' => 'بيانات الدخول غير صحيحة.',
        ])->onlyInput('email');
    }
    /////////////////////////////////


    public function logout(Request $request)
    {
        Audit::record('security', 'logout', 'تسجيل خروج.');
        auth('agency')->logout();
        auth('employee')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/agency/login');
    }

    public function sendResetLinkEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        // لإعادة تعيين كلمة المرور (حد لكل IP ولكل بريد)
        $throttleKey = 'password-reset|' . $request->ip() . '|' . Str::lower($request->input('email'));
        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return redirect()->back()->withErrors(['email' => "يرجى الانتظار {$seconds} ثانية قبل إعادة طلب رابط إعادة التعيين."]);
        }
        RateLimiter::hit($throttleKey, 60);

        try {
            Password::broker('agencies')->sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            report($e);
        }

        // رد موحّد سواء كان البريد موجوداً أم لا (منع تعداد الحسابات)
        return redirect()->back()->with('status', 'إذا كان البريد مسجلاً لدينا فسيصلك رابط إعادة تعيين كلمة المرور قريباً.');
    }

    public function agencyDashboard()
    {
        $agencyId = $this->getAgencyId();
        if (!$agencyId) {
            return redirect()->route('agency.login')->with('error', 'يرجى تسجيل الدخول أولاً.');
        }

        $agency = Agency::findOrFail($agencyId);

        // 🟢 حساب الأرصدة والأرباح للوكالة
        $availableBalance = $agency->available_balance ?? 0;
        $pendingBalance   = $agency->pending_balance ?? 0;

        $totalApprovedPayouts = $agency->payoutRequests()
            ->whereIn('status', ['approved', 'completed'])
            ->sum('requested_amount');

        // إجمالي الأرباح الصافية التاريخية
        $totalEarnings = $totalApprovedPayouts;

        // جلب جميع رحلات الوكالة (مع إضافة حقل vehicle_model للاستفادة منه في الحسابات)
        $trips = Trip::where('agency_id', $agencyId)
            ->select('id', 'title', 'from_city', 'to_city', 'transport_type', 'status', 'price', 'total_seats', 'available_seats', 'departure_at', 'vehicle_model')
            ->latest()
            ->get();

        // جلب القوائم المساعدة
        $drivers  = Driver::where('agency_id', $agencyId)->latest()->get();
        $vehicles = Vehicle::where('agency_id', $agencyId)->latest()->get();
        $banks    = AgencyBankAccount::where('agency_id', $agencyId)->latest()->get();

        // ⚡ تحسين الأداء: حساب الإحصائيات مباشرة من الذاكرة (Collection) لتقليل الاستعلامات على قاعدة البيانات
        $busesCount = $trips->pluck('vehicle_model')->filter()->unique()->count();

        $activeTripsCount = $trips->filter(function ($trip) {
            return in_array(trim($trip->status), ['active', 'on_way', 'نشطة']);
        })->count();

        // نستثني الرحلات المكتملة والمدموجة والملغاة حتى لا تتضخم المقاعد المتاحة
        $totalAvailableSeats = $trips->whereNotIn('status', ['completed', 'merged', 'cancelled'])->sum('available_seats');


        $isOwner = !auth('employee')->check();

        $alerts         = app(\App\Services\AgencyAlertsService::class)->build($agency, $isOwner);
        $recentActivity = AuditLog::where('agency_id', $agencyId)->latest()->limit(10)->get();

        return view('agency.dashboard', compact(
            'trips',
            'drivers',
            'vehicles',
            'banks',
            'busesCount',
            'activeTripsCount',
            'totalAvailableSeats',
            'agency',
            'totalEarnings',
            'availableBalance',
            'pendingBalance',
            'alerts',
            'recentActivity'
        ));
    }
    /**
     * تحديث إعدادات الوكالة وتقديم طلب تحديث السجل التجاري
     */
    /**
     * طلب تعديل بيانات الوكالة (أساسية + سجل تجاري + ترخيص)
     * لا يُطبَّق أي تعديل مباشرة: يُحفظ كطلب معلّق حتى يعتمده الأدمن.
     */
    public function updateSettings(Request $request)
    {
        // الموظف ما يعدّل بيانات الوكالة
        abort_if(auth('employee')->check(), 403);

        $agencyId = $this->getAgencyId();

        if (!$agencyId) {
            return redirect()->back()->with('error', 'تعذر العثور على حساب الوكالة الخاص بك.');
        }

        $agency = Agency::findOrFail($agencyId);

        $v = $request->validate([
            'name'                => 'required|string|max:255',
            'commercial_name'     => 'nullable|string|max:255',
            'email'               => 'required|email|max:255|unique:agencies,email,' . $agency->id,
            'phone'               => ['nullable', 'string', 'max:20', 'regex:/^(05|01|9200|800)\d{7,8}$|^(?:\+966|00966)5\d{8}$/'],

            'commercial_id'       => 'required|string|max:50|unique:agencies,commercial_id,' . $agency->id,
            'cr_expiry_date'      => 'required|date',
            'cr_document'         => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',

            'license_number'      => 'required|string|max:50',
            'license_expiry_date' => 'required|date',
            'license_document'    => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ], [
            'cr_document.max'      => 'حجم ملف السجل يجب ألا يتجاوز 5 ميجا.',
            'license_document.max' => 'حجم ملف الترخيص يجب ألا يتجاوز 5 ميجا.',
            'cr_document.mimes'      => 'ملف السجل يجب أن يكون صورة أو PDF.',
            'license_document.mimes' => 'ملف الترخيص يجب أن يكون صورة أو PDF.',
        ]);

        $data    = [];
        $changes = [];

        // توحيد صيغة التواريخ حتى لا يُحتسب اختلاف الصيغة تغييراً
        $v['cr_expiry_date']      = Carbon::parse($v['cr_expiry_date'])->format('Y-m-d');
        $v['license_expiry_date'] = Carbon::parse($v['license_expiry_date'])->format('Y-m-d');
        $v['name']                = strip_tags($v['name']);
        $v['commercial_name']     = isset($v['commercial_name']) ? strip_tags($v['commercial_name']) : null;

        // ---------- 1) البيانات الأساسية ----------
        $labels = [
            'name'            => 'الاسم',
            'commercial_name' => 'الاسم التجاري',
            'email'           => 'البريد الإلكتروني',
            'phone'           => 'رقم الجوال',
        ];
        $profileNew = [];
        foreach ($labels as $field => $label) {
            if ((string) $agency->{$field} !== (string) ($v[$field] ?? '')) {
                $profileNew[$field] = $v[$field] ?? null;
                $changes[] = $label;
            }
        }
        if (!empty($profileNew)) {
            $data['pending_profile']          = $profileNew;
            $data['profile_status']           = 'pending';
            $data['profile_rejection_reason'] = null;
        }

        // ---------- 2) السجل التجاري ----------
        $currentCrDate = $agency->cr_expiry_date ? Carbon::parse($agency->cr_expiry_date)->format('Y-m-d') : null;

        $hasCr = $v['commercial_id'] !== (string) $agency->commercial_id
            || $v['cr_expiry_date'] !== $currentCrDate
            || $request->hasFile('cr_document');

        // أي تاريخ جديد يجب أن يكون في المستقبل (نفس شرط التسجيل)
        if ($v['cr_expiry_date'] !== $currentCrDate && Carbon::parse($v['cr_expiry_date'])->lte(today())) {
            return back()->withInput()->withErrors(['cr_expiry_date' => 'تاريخ انتهاء السجل التجاري يجب أن يكون بعد اليوم.']);
        }

        if ($hasCr) {
            if ($request->hasFile('cr_document')) {
                if ($agency->pending_cr_document_path) {
                    Storage::disk('public')->delete($agency->pending_cr_document_path);
                }
                $data['pending_cr_document_path'] = $request->file('cr_document')
                    ->store('agency_documents/pending', 'public');
            }
            $data['pending_commercial_id']  = $v['commercial_id'];
            $data['pending_cr_expiry_date'] = $v['cr_expiry_date'];
            $data['cr_status']              = 'pending';
            $data['cr_rejection_reason']    = null;
            $changes[] = 'السجل التجاري';
        }

        // ---------- 3) ترخيص المزاولة ----------
        $currentLicDate = $agency->license_expiry_date ? Carbon::parse($agency->license_expiry_date)->format('Y-m-d') : null;

        $hasLic = $v['license_number'] !== (string) $agency->license_number
            || $v['license_expiry_date'] !== $currentLicDate
            || $request->hasFile('license_document');

        if ($v['license_expiry_date'] !== $currentLicDate && Carbon::parse($v['license_expiry_date'])->lte(today())) {
            return back()->withInput()->withErrors(['license_expiry_date' => 'تاريخ انتهاء الترخيص يجب أن يكون بعد اليوم.']);
        }

        if ($hasLic) {
            if ($request->hasFile('license_document')) {
                if ($agency->pending_license_document_path) {
                    Storage::disk('public')->delete($agency->pending_license_document_path);
                }
                $data['pending_license_document_path'] = $request->file('license_document')
                    ->store('agency_documents/pending', 'public');
            }
            $data['pending_license_number']      = $v['license_number'];
            $data['pending_license_expiry_date'] = $v['license_expiry_date'];
            $data['license_status']              = 'pending';
            $data['license_rejection_reason']    = null;
            $changes[] = 'ترخيص المزاولة';
        }

        if (empty($changes)) {
            return redirect()->back()->with('success', 'لم يتم رصد أي تغيير على البيانات.');
        }

        $agency->update($data);

        AuditLog::create([
            'agency_id'      => $agencyId,
            'trip_id'        => null,
            'action_type'    => 'update',
            'category'       => 'agency_profile',
            'amount_changed' => 0,
            'seats_changed'  => 0,
            'description'    => "الوكالة ({$agency->name}) قدّمت طلب تعديل بانتظار اعتماد الأدمن: " . implode('، ', $changes) . '.',
            'operator_name'  => $this->getOperatorName(),
        ]);

        return redirect()->back()->with(
            'success',
            'تم إرسال طلب التعديل للإدارة (' . implode('، ', $changes) . ')، ولن يُطبَّق إلا بعد المراجعة والاعتماد.'
        );
    }

    // =========================================================================
    // 2. BOOKING MANAGEMENT (إدارة الحجوزات والتذاكر للوكالة)
    // =========================================================================

    public function indexBooking(Request $request)
    {
        $agencyId = $this->requireAgencyId();
        $trips = Trip::where('agency_id', $agencyId)
            ->where('is_template', false)
            ->where('is_overflow_standby', false)
            ->with('recurrenceParent:id,title')
            ->orderByDesc('departure_at')
            ->get();

        $bookingsQuery = Booking::query()
            ->whereHas('trip', function ($query) use ($agencyId) {
                $query->where('agency_id', $agencyId);
            })

            ->with([
                'agency',
                'trip.agency',
                'trip.recurrenceParent:id,title',
                'bookingSeats.room',
                'invoices',
                'user',
                'customServices',
                'modificationRequests' => fn($q) => $q->latest(),
                'cashReceipts',
                'extraCharges',
                'payments',
                'refunds',
            ]);
        $search = trim((string) $request->input('x_search', $request->input('search', '')));

        if ($search !== '') {
            $like = '%' . $this->likeEscape($search) . '%';
            $bookingsQuery->where(function ($q) use ($search, $like) {
                $q->where('id', 'LIKE', $like)
                    ->orWhere('customer_name', 'LIKE', $like)
                    ->orWhere('customer_phone', 'LIKE', $like)
                    ->orWhereHas('bookingSeats', function ($sq) use ($search, $like) {
                        $sq->where('passenger_name', 'LIKE', $like)
                            ->orWhere('passenger_national_id', 'LIKE', $like);

                        if (is_numeric($search)) {
                            $sq->orWhereJsonContains('seat_number', (int)$search)
                                ->orWhereJsonContains('seat_number', (string)$search);
                        }
                    });
            });
        }

        if ($request->filled('trip_id')) {
            $bookingsQuery->where('trip_id', $request->integer('trip_id'));
        }

        $confirmedCount = (clone $bookingsQuery)->where('status', 'confirmed')->count();
        $pendingCount   = (clone $bookingsQuery)->where('status', 'pending')->count();

        foreach (['status', 'payment_status'] as $f) {
            if ($request->filled($f)) {
                $bookingsQuery->where($f, $request->string($f)->toString());
            }
        }
        if ($request->boolean('bank')) {
            $bookingsQuery->whereIn('payment_method', ['bank', 'bank_transfer'])
                ->where(fn($q) => $q->whereNull('booked_by_agency')->orWhere('booked_by_agency', false));
        }
        if ($request->boolean('note'))   $bookingsQuery->where('agency_note_status', 'pending');
        if ($request->boolean('edit'))   $bookingsQuery->whereNotNull('edit_notes')->where('edit_notes', '!=', '')->where('edit_notes', '!=', 'done');
        if ($request->boolean('locked')) $bookingsQuery->where('is_locked', true);
        if ($request->boolean('soon_unpaid')) {
            $bookingsQuery->where('status', 'confirmed')->whereIn('payment_status', ['partial', 'unpaid'])
                ->whereHas('trip', fn($q) => $q->whereBetween('departure_at', [now(), now()->addDays(3)]));
        }
        $bookings = $bookingsQuery->latest()->paginate(10)->withQueryString();

        // توحيد مصفوفة room_type لجميع المقاعد ليفهمها Alpine.js كـ "shared"
        $bookings->getCollection()->transform(function ($booking) {
            $booking->bookingSeats->transform(function ($seat) {
                if (\Illuminate\Support\Str::contains($seat->room_type, ['مشتركة', 'shared']) || !is_null($seat->trip_room_id)) {
                    $seat->normalized_room_type = 'shared';
                } else {
                    $seat->normalized_room_type = strtolower(trim($seat->room_type));
                }
                return $seat;
            });
            return $booking;
        });

        return view("agency.bookings.index", compact('bookings', 'trips', 'confirmedCount', 'pendingCount'));
    }


    public function show(Booking $booking)
    {
        $booking->load(['bookingSeats', 'trip.agency', 'agency']);
        $trip = $booking->trip;
        abort_if(!$trip, 404);
        // لا يعرض الفاتورة إلا الوكالة صاحبة الرحلة
        abort_unless($this->ownsBooking($booking), 403);

        $agency = $booking->agency ?? $trip->agency;

        $total        = $this->total($booking);
        $extraTotal   = (float) ($booking->extraCharges ?? collect())->where('status', 'paid')->sum('amount');
        $refundsTotal = (float) ($booking->refunds ?? collect())->where('status', 'completed')->sum('amount');

        $paid = $this->paymentRows($booking, $total, $extraTotal)->sum('amount')
            - $refundsTotal;

        return view('agency.bookings.partials.invoice', [
            'booking'   => $booking,
            'trip'      => $booking->trip,
            'agency'    => $agency,
            'total'     => $total,
            'paid'      => $paid,
            'remaining' => max(0, $total - $paid),
        ]);
    }

    public function showT(Request $request, Booking $booking)
    {
        $booking->load(['bookingSeats', 'trip.agency']);
        $trip = $booking->trip;
        abort_if(!$trip, 404);

        $agency = $trip->agency ?? ($booking->agency ?? null);
        $dep    = $trip->departure_at ? Carbon::parse($trip->departure_at)->setTimezone('Asia/Riyadh') : null;
        $ret    = !empty($trip->return_at) ? Carbon::parse($trip->return_at)->setTimezone('Asia/Riyadh') : null;

        // الركاب الفعليون فقط (بدون المقاعد الإضافية)
        $mainSeats = $booking->bookingSeats->filter(
            fn($s) => !$s->is_extra && empty($s->parent_seat_id) && ($s->room_type ?? '') !== 'additional'
        );

        $from  = trim((string) ($trip->from_city ?? ''));
        $to    = trim((string) ($trip->to_city ?? ''));
        $route = ($from && $to) ? "من {$from} الى {$to} الى {$from}" : ($trip->title ?? '-');

        return view('agency.bookings.partials.ticket', [
            'booking'     => $booking,
            'trip'        => $trip,
            'agencyName'  => $agency->name ?? config('app.name'),
            'agencyPhone' => $agency->phone ?? null,
            'licenseNo'   => $agency->license_number ?? ($agency->license_no ?? null),
            'passengers'  => $mainSeats->pluck('passenger_name')->filter()->unique()->values(),
            'seatsCount'  => $booking->bookingSeats->count(),
            'route'       => $route,
            'dep'         => $dep,
            'ret'         => $ret,
            'arriveAt'    => $dep?->copy()->subMinutes(30),
            'issue'       => $booking->created_at,
            'depHijri'    => $this->hijri($dep),
            'retHijri'    => $this->hijri($ret),
            'issueHijri'  => $this->hijri($booking->created_at),
            // true فقط إذا فُتح الرابط من QR موقّع؛ غير ذلك تُقنَّع الأسماء في الـ Blade
            'full'        => $request->hasValidSignature(),
        ]);
    }

    private function hijri(?Carbon $d): ?string
    {
        if (!$d || !class_exists(IntlDateFormatter::class)) {
            return null;
        }
        $f = new IntlDateFormatter(
            'ar_SA@calendar=islamic-umalqura',
            IntlDateFormatter::NONE,
            IntlDateFormatter::NONE,
            'Asia/Riyadh',
            IntlDateFormatter::TRADITIONAL,
            'EEEE d MMMM y'
        );
        return $f->format($d) ?: null;
    }
    public function publicInvoice(Booking $booking)
    {
        $booking->load(['bookingSeats', 'trip.agency', 'agency', 'extraCharges', 'refunds', 'payments', 'cashReceipts']);
        $trip = $booking->trip;
        abort_if(!$trip, 404);

        $agency       = $booking->agency ?? $trip->agency;
        $total        = $this->total($booking);
        $extraTotal   = (float) $booking->extraCharges->where('status', 'paid')->sum('amount');
        $refundsTotal = (float) $booking->refunds->where('status', 'completed')->sum('amount');
        $paid         = $this->paymentRows($booking, $total, $extraTotal)->sum('amount') - $refundsTotal;

        return view('agency.bookings.partials.invoice', [
            'booking'   => $booking,
            'trip'      => $trip,
            'agency'    => $agency,
            'total'     => $total,
            'paid'      => $paid,
            'remaining' => max(0, $total - $paid),
        ]);
    }


    // صفحة سند القبض العامة (يفتحها رمز QR)
    public function receipt(Request $request, Booking $booking)
    {
        abort_unless(is_string($request->query('no')) && $request->query('no') !== '', 404);

        $booking->load(['trip.agency', 'agency']);

        $total = $this->total($booking);
        $extraTotal = (float) ($booking->extraCharges ?? collect())->where('status', 'paid')->sum('amount');

        $row = $this->paymentRows($booking, $total, $extraTotal)->first(function ($r) use ($request) {
            $year = $r['date']
                ? Carbon::parse($r['date'])->setTimezone('Asia/Riyadh')->format('Y')
                : now()->format('Y');
            $no = is_numeric($r['id']) ? sprintf('RCPT-%s-%07d', $year, $r['id']) : $r['id'];

            return (string) $no === (string) $request->query('no');
        });

        abort_if(! $row || $row['amount'] <= 0, 404);

        return view('agency.bookings.partials.receipt', [
            'booking' => $booking,
            'trip' => $booking->trip,
            'agency' => $booking->agency ?? $booking->trip?->agency,
            'no' => $request->query('no'),
            'full' => $request->hasValidSignature(),
            'row' => $row,
        ]);
    }

    private function total(Booking $booking): float
    {
        $commission = (float) ($booking->platform_commission ?? 0);
        $agencyAmount = (float) ($booking->agency_amount ?? 0);
        $totalAmount = (float) ($booking->total_amount ?? 0);
        $gross = $agencyAmount > 0
            ? $agencyAmount + $commission
            : ($totalAmount > 0
                ? $totalAmount
                : (float) ($booking->net_amount ?? 0) + $commission + (float) ($booking->cash_paid ?? 0));

        return $gross
            + (float) ($booking->extraCharges ?? collect())->where('status', 'paid')->sum('amount')
            + (float) ($booking->vat_amount ?? 0);
    }

    // نفس صفوف المدفوعات في صفحة الحجوزات (بدون المرتجعات)
    private function paymentRows(Booking $booking, float $total, float $extraTotal)
    {
        $rows = collect();
        $refunds = ($booking->refunds ?? collect())->where('status', 'completed');
        $refundsTotal = (float) $refunds->sum('amount');
        $reduced = (float) $refunds->where('type', 'price_reduction')->sum('amount');
        $payments = method_exists($booking, 'payments') ? $booking->payments : collect();

        $add = fn($id, $date, $method, $amount, $notes = '', $ref = null) => $rows->push(
            compact('id', 'date', 'method', 'amount', 'notes', 'ref')
        );

        if ($payments->count() > 0) {
            foreach ($payments as $p) {
                $add(
                    $p->id,
                    $p->created_at,
                    $p->method ?? ($p->payment_method ?? ''),
                    (float) $p->amount,
                    $p->notes ?? '',
                    $p->reference ?? ($p->transaction_id ?? null)
                );
            }
        } elseif (in_array($booking->payment_status, ['paid', 'paidof'])) {
            $add(
                $booking->id,
                $booking->updated_at ?? $booking->created_at,
                $booking->payment_method,
                $total - $extraTotal + $reduced,
                $booking->payment_status === 'paidof' ? 'دفع وكالة' : ''
            );
        } elseif ((float) ($booking->cash_paid ?? 0) + $refundsTotal > 0) {
            $add(
                $booking->id,
                $booking->updated_at ?? $booking->created_at,
                'cash',
                (float) $booking->cash_paid + $refundsTotal
            );
        }

        foreach (($booking->extraCharges ?? collect())->where('status', 'paid') as $ex) {
            $add(
                'E' . $ex->id,
                $ex->paid_at ?? $ex->updated_at,
                ($ex->paid_method ?? '') === 'cash' ? 'cash' : 'card',
                (float) $ex->amount,
                'دفعة إضافية: ' . $ex->description,
                $ex->transaction_id ?? null
            );
        }

        foreach (($booking->cashReceipts ?? collect())->whereNull('extra_charge_id') as $cr) {
            $add($cr->receipt_no, $cr->received_at, 'cash', (float) $cr->amount, $cr->note ?? '');
        }

        return $rows;
    }


    public function storeExtraCharge(Request $request, Booking $booking)
    {
        abort_unless($this->ownsBooking($booking), 403);
        $agencyId = $this->requireAgencyId();

        if (in_array($booking->status, ['cancelled', 'requestC', 'locked'], true)) {
            return back()->with('error', 'لا يمكن إنشاء فاتورة إضافية لهذا الحجز.');
        }

        $data = $request->validate([
            'amount'      => 'required|numeric|min:1|max:1000000',
            'description' => 'required|string|max:255',
        ]);
        $data['amount']      = $this->money($data['amount']);
        $data['description'] = strip_tags($data['description']);

        // الدفع يتم في صفحة الدفع الموحدة عندنا، فما نحتاج فاتورة من ميسر
        $charge = BookingExtraCharge::create([
            'booking_id'  => $booking->id,
            'agency_id'   => $agencyId,
            'amount'      => $data['amount'],
            'description' => $data['description'],
            'token'       => Str::random(40),
            'status'      => 'pending',
            'created_by'  => $this->getOperatorName(),
        ]);
        Audit::record(
            'money',
            'create',
            "إنشاء فاتورة إضافية ({$data['amount']} ر.س) للحجز #{$booking->id}: {$data['description']}",
            ['trip_id' => $booking->trip_id, 'booking_id' => $booking->id, 'amount' => '0']
        );

        if ($booking->agency_note_status === 'pending') {
            $booking->update(['agency_note_status' => 'answered']);
        }

        $emailSent = false;
        $email = $booking->customer_email;

        if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL) && $email !== 'agency-guest@abur.com') {
            try {
                Mail::to($email)->send(new \App\Mail\ExtraChargeMail($booking, $charge));
                $emailSent = true;
            } catch (\Throwable $e) {
                Log::error("فشل إرسال إيميل الفاتورة الإضافية للحجز #{$booking->id}: " . $e->getMessage());
            }
        }

        return back()->with(
            'success',
            $emailSent
                ? 'تم إنشاء رابط الدفع وإرساله للمسافر بالإيميل.'
                : 'تم إنشاء رابط الدفع، لكن تعذر إرساله بالإيميل. سيظهر للمسافر في صفحة حسابه.'
        );
    }

    public function cancelExtraCharge(BookingExtraCharge $charge)
    {
        $agencyId = $this->requireAgencyId();
        abort_unless((int) $charge->agency_id === $agencyId, 403);

        // تحديث ذري: لا نلغي طلباً دُفع للتو في نفس اللحظة
        $affected = BookingExtraCharge::where('id', $charge->id)
            ->where('status', 'pending')
            ->update(['status' => 'cancelled']);

        if ($affected) {
            Audit::record(
                'money',
                'delete',
                "إلغاء طلب دفع إضافي ({$charge->amount} ر.س) للحجز #{$charge->booking_id}.",
                ['trip_id' => $charge->booking?->trip_id, 'booking_id' => $charge->booking_id]
            );
        }

        return back()->with('success', 'تم إلغاء طلب الدفع.');
    }

    public function noteHandled(Booking $booking)
    {
        abort_unless($this->ownsBooking($booking), 403);
        $booking->update(['agency_note_status' => 'answered']);
        Audit::record(
            'booking',
            'update',
            "إغلاق ملاحظة العميل على الحجز #{$booking->id}.",
            ['trip_id' => $booking->trip_id, 'booking_id' => $booking->id]
        );
        return back()->with('success', 'تم إغلاق الملاحظة.');
    }

    public function dismissNote($id)
    {
        $agencyId = $this->requireAgencyId();

        Booking::where('id', $id)
            ->whereHas('trip', fn($q) => $q->where('agency_id', $agencyId))
            ->firstOrFail()
            ->update(['agency_note_status' => 'dismissed']);

        return back()->with('success', 'تم إغلاق الملاحظة.');
    }

    public function updateBooking(Request $request, $id)
    {
        $agencyId = $this->requireAgencyId();

        $request->validate([
            'customer_name'                         => 'required|string|max:255',
            'customer_phone'                        => 'nullable|string|max:20',
            'status'                                => 'required|in:pending,confirmed,cancelled,completed,requestC',
            'payment_status'                        => 'required|in:pending,unpaid,partial,paid,paidof,failed,refunded',
            'cash_paid'                             => 'nullable|numeric|min:0|max:10000000',
            'seats'                                 => 'nullable|array',
            'seats.*.room_type'                     => ['required', 'string', 'max:30', 'regex:/^(single|double|triple|quad|shared|additional|blocked|closed)(_\d+)?$/i'],
            'seats.*.room_package'                  => 'nullable|string|max:150',
            'seats.*.is_room_shared'                => 'nullable|boolean',
            'seats.*.meal_package'                  => 'nullable|string|max:50',
            'seats.*.bf'                            => 'nullable|boolean',
            'seats.*.ln'                            => 'nullable|boolean',
            'seats.*.dn'                            => 'nullable|boolean',
            'seats.*.extra_services'                => 'nullable|array',
            'seats.*.extra_services.*.selected'     => 'nullable|boolean',
            'seats.*.extra_services.*.name'         => 'nullable|string|max:150',
            'seats.*.extra_services.*.price'        => 'nullable|numeric|min:0|max:100000',
            'seats.*.extra_services.*.description'  => 'nullable|string|max:255',
        ]);

        // التحقق من ملكية الحجز (كان يوجد IDOR: أي وكالة تستطيع تعديل أي حجز)
        $existing = $this->ownedBooking($id);

        // الإلغاء له مسار مستقل يعيد المقاعد والغرف والمبالغ؛ لا نسمح بتمريره كتعديل حالة عادي
        if ($request->status === 'cancelled' && $existing->status !== 'cancelled') {
            return $this->cancel($request, $id);
        }
        if ($existing->status === 'cancelled' && $request->status !== 'cancelled') {
            return back()->with('error', 'لا يمكن إعادة تفعيل حجز ملغى؛ أنشئ حجزاً جديداً بدلاً منه.');
        }

        $notifyConfirmed = false;

        try {
            DB::transaction(function () use ($request, $id, $agencyId, &$notifyConfirmed) {
                // قفل الصف لمنع التعديلات/التسويات المتزامنة
                $booking = Booking::with(['trip', 'bookingSeats'])
                    ->where('id', $id)
                    ->whereHas('trip', fn($q) => $q->where('agency_id', $agencyId))
                    ->lockForUpdate()
                    ->firstOrFail();

                $oldTotalAmount   = (float) $booking->total_amount;
                $oldStatus        = $booking->status;
                $oldPaymentStatus = $booking->payment_status;
                $oldCustomerName  = $booking->customer_name;

                $booking->customer_name  = strip_tags($request->customer_name);
                $booking->customer_phone = $request->customer_phone;
                $booking->status         = $request->status;
                $booking->payment_status = $request->payment_status;

                if ($request->has('cash_paid')) {
                    $booking->cash_paid = $this->money($request->cash_paid);
                }

                $trip            = $booking->trip;
                $roomOptionsAll  = $this->asArray($trip?->room_options);
                $tripMealOptions = $this->asArray($trip?->meal_options);

                // تفاصيل الغرف بحسب النوع (single/double/...) بمفاتيح موحّدة
                $roomDetails = [];
                foreach ($roomOptionsAll as $key => $details) {
                    $roomDetails[strtolower(trim((string) $key))] = is_array($details) ? $details : [];
                }

                $mealPackages    = is_array($tripMealOptions['packages'] ?? null) ? $tripMealOptions['packages'] : [];
                $individualMeals = is_array($tripMealOptions['individual'] ?? null) ? $tripMealOptions['individual'] : [];

                $capacities = [
                    'single' => 1,
                    'double' => 2,
                    'triple' => 3,
                    'quad'   => 4,
                ];

                $baseTripPrice           = (float) ($trip->price ?? 0);
                $roomGroups              = [];   // [النوع][مفتاح الغرفة] => عدد الركاب
                $totalPackageAndMealCost = 0.0;
                $updatedRoomTypes        = [];
                $roomChangesDetails      = [];

                // لا نعيد حساب الإجمالي إلا إذا وصلت بيانات المقاعد (كان الإجمالي يُصفَّر عند غيابها)
                $recalculate = $request->filled('seats') && is_array($request->input('seats'));
                $seatsInput  = $recalculate ? $request->input('seats') : [];

                if ($recalculate) {
                    foreach ($booking->bookingSeats as $seat) {
                        $seatData = $seatsInput[$seat->id] ?? null;

                        if ($seatData === null) {
                            if (in_array($seat->room_type, ['blocked', 'closed'], true)) {
                                continue;
                            }
                            if ($this->seatIsExtra($seat)) {
                                // المقعد الإضافي لا يظهر دائماً في النموذج: يُسعَّر بسعر المقعد الأساسي
                                // مع وجباته وخدماته وأسرّته المحفوظة
                                $totalPackageAndMealCost += $baseTripPrice
                                    + (float) $seat->breakfast_price + (float) $seat->lunch_price + (float) $seat->dinner_price
                                    + array_sum(array_map(fn($x) => (float) ($x['price'] ?? 0), $this->asArray($seat->extra_services)))
                                    + (int) $seat->extra_bed_quantity * (float) $seat->extra_bed_unit_price;
                                continue;
                            }
                            throw new \RuntimeException('بيانات أحد مقاعد الحجز غير مكتملة، أعد فتح نافذة التعديل وحاول مرة أخرى.');
                        }

                        $mealCost               = 0.0;
                        $includedMealsInPackage = ['breakfast' => false, 'lunch' => false, 'dinner' => false];

                        $oldRoomType = strtolower(trim((string) $seat->room_type));
                        $newRoomType = strtolower(trim((string) ($seatData['room_type'] ?? '')));
                        $roomPackage = trim((string) ($seatData['room_package'] ?? ''));

                        // نفس النوع بدون رقم غرفة: نحافظ على رقم الغرفة القديم (double_1 ...) حتى لا يضيع تجميع الغرف
                        if (!str_contains($newRoomType, '_') && explode('_', $oldRoomType)[0] === $newRoomType) {
                            $newRoomType = $oldRoomType;
                        }
                        $newBase = explode('_', $newRoomType)[0];

                        $flagShared  = !empty($seatData['is_room_shared']) && in_array((string) $seatData['is_room_shared'], ['1', 'true'], true);
                        $isNewShared = ($newBase === 'shared') || $flagShared;
                        $isOldShared = Str::contains($oldRoomType, ['مشتركة', 'shared']) || !is_null($seat->trip_room_id);

                        // تغيّر نوع الغرفة فقط عند الانتقال بين مشتركة وخاصة أو بين نوعين خاصين
                        $roomTypeChanged = false;
                        if ($isOldShared && !$isNewShared) {
                            $roomTypeChanged = true;
                        } elseif (!$isOldShared && $newRoomType !== $oldRoomType) {
                            $roomTypeChanged = true;
                        }

                        if (!$isNewShared && !in_array($newBase, ['additional', 'blocked', 'closed'], true)) {
                            if (!isset($capacities[$newBase]) || !isset($roomDetails[$newBase])) {
                                throw new \RuntimeException("نوع الغرفة ({$newBase}) غير متاح في هذه الرحلة.");
                            }
                        }

                        if ($roomTypeChanged) {
                            $seatIdentifier = is_array($seat->seat_number) ? implode(', ', $seat->seat_number) : ($seat->seat_number ?? $seat->id);
                            $roomChangesDetails[] = "مقعد {$seatIdentifier}: [{$oldRoomType} -> {$newRoomType}]";

                            // تصفير الغرفة المشتركة عند التحول لغرفة غير مشتركة
                            $seat->trip_room_id = null;
                        }

                        $seat->room_type    = $isNewShared ? 'shared' : $newRoomType;
                        $updatedRoomTypes[] = $seat->room_type;

                        // المقعد المشترك يُسعَّر بسعر نوع الغرفة المشتركة المختار عند الحجز
                        $sharedType  = strtolower(trim((string) $seat->shared_room_type));
                        $sharedPrice = (float) ($roomDetails[$sharedType]['price'] ?? $roomDetails[$sharedType]['room_price'] ?? 0);
                        $totalPackageAndMealCost += (int) $seat->extra_bed_quantity * (float) $seat->extra_bed_unit_price;

                        if ($isNewShared) {
                            $totalPackageAndMealCost += $sharedPrice > 0 ? $sharedPrice : $baseTripPrice;
                        } elseif ($newBase === 'additional') {
                            $totalPackageAndMealCost += $baseTripPrice;
                        } elseif (isset($capacities[$newBase])) {
                            $roomGroups[$newBase][$newRoomType] = ($roomGroups[$newBase][$newRoomType] ?? 0) + 1;
                        }

                        // ---- باقة الغرفة ----
                        $matchedRoomDetails = $roomDetails[$newBase] ?? null;
                        $packagePrice       = 0.0;
                        $packageFound       = false;

                        if ($roomPackage !== '' && !empty($matchedRoomDetails['packages']) && is_array($matchedRoomDetails['packages'])) {
                            foreach ($matchedRoomDetails['packages'] as $pkg) {
                                if (trim((string) ($pkg['name'] ?? '')) === $roomPackage) {
                                    $packagePrice           = (float) ($pkg['price'] ?? 0);
                                    $includedMealsInPackage = $pkg['meals'] ?? $includedMealsInPackage;
                                    $packageFound           = true;
                                    break;
                                }
                            }
                        }

                        if ($roomPackage !== '' && !$packageFound) {
                            // الباقة لم تعد موجودة في الرحلة: نقبلها فقط إذا كانت هي نفس الباقة المحفوظة سابقاً بسعرها
                            $prev = $this->asArray($seat->room_options);
                            if (($prev['package_name'] ?? null) === $roomPackage) {
                                $packagePrice           = (float) ($prev['price'] ?? 0);
                                $includedMealsInPackage = $prev['included_meals'] ?? $includedMealsInPackage;
                            } else {
                                throw new \RuntimeException("الباقة ({$roomPackage}) غير موجودة في هذه الرحلة.");
                            }
                        }

                        $seat->room_options = [
                            'package_name'   => $roomPackage,
                            'price'          => $packagePrice,
                            'included_meals' => $includedMealsInPackage,
                            'is_shared'      => $isNewShared,
                        ];

                        // ---- الوجبات ----
                        $mealPackage = $seatData['meal_package'] ?? null;

                        if (!empty($mealPackage)) {
                            if (!array_key_exists($mealPackage, $mealPackages)) {
                                throw new \RuntimeException('باقة الوجبات المختارة غير متاحة في هذه الرحلة.');
                            }
                            $rawMealPrice     = $mealPackages[$mealPackage];
                            $packagePriceMeal = (float) (is_array($rawMealPrice) ? ($rawMealPrice['price'] ?? 0) : $rawMealPrice);
                            $mealCost         = $packagePriceMeal;

                            $seat->with_breakfast = in_array($mealPackage, ['all', 'bf_ln', 'bf_dn', 'full'], true);
                            $seat->with_lunch     = in_array($mealPackage, ['all', 'bf_ln', 'ln_dn', 'full'], true);
                            $seat->with_dinner    = in_array($mealPackage, ['all', 'ln_dn', 'bf_dn', 'full'], true);

                            $seat->breakfast_price = 0;
                            $seat->lunch_price     = 0;
                            $seat->dinner_price    = 0;

                            $seat->meal_options = [
                                'type'          => 'package',
                                'package_key'   => $mealPackage,
                                'package_price' => $packagePriceMeal,
                            ];
                        } else {
                            $seat->with_breakfast = (isset($seatData['bf']) && (string) $seatData['bf'] === '1') || ($includedMealsInPackage['breakfast'] ?? false);
                            $seat->with_lunch     = (isset($seatData['ln']) && (string) $seatData['ln'] === '1') || ($includedMealsInPackage['lunch'] ?? false);
                            $seat->with_dinner    = (isset($seatData['dn']) && (string) $seatData['dn'] === '1') || ($includedMealsInPackage['dinner'] ?? false);

                            $seat->breakfast_price = ($seat->with_breakfast && !($includedMealsInPackage['breakfast'] ?? false)) ? (float) ($individualMeals['breakfast']['price'] ?? 0) : 0;
                            $seat->lunch_price     = ($seat->with_lunch && !($includedMealsInPackage['lunch'] ?? false)) ? (float) ($individualMeals['lunch']['price'] ?? 0) : 0;
                            $seat->dinner_price    = ($seat->with_dinner && !($includedMealsInPackage['dinner'] ?? false)) ? (float) ($individualMeals['dinner']['price'] ?? 0) : 0;

                            $mealCost = $seat->breakfast_price + $seat->lunch_price + $seat->dinner_price;

                            $seat->meal_options = [
                                'type'        => 'individual',
                                'package_key' => null,
                            ];
                        }

                        // ---- الخدمات الإضافية ----
                        $extraServicesCost  = 0.0;
                        $savedExtraServices = [];

                        if (!empty($seatData['extra_services']) && is_array($seatData['extra_services'])) {
                            foreach ($seatData['extra_services'] as $srv) {
                                if (isset($srv['selected']) && in_array((string) $srv['selected'], ['1', 'true'], true)) {
                                    $srvPrice = max(0, (float) ($srv['price'] ?? 0));
                                    $extraServicesCost += $srvPrice;

                                    $savedExtraServices[] = [
                                        'name'        => strip_tags((string) ($srv['name'] ?? '')),
                                        'price'       => $srvPrice,
                                        'description' => strip_tags((string) ($srv['description'] ?? '')),
                                    ];
                                }
                            }
                        }

                        $seat->extra_services = !empty($savedExtraServices) ? $savedExtraServices : null;
                        $seat->save();

                        // ملاحظة: حُذف تحديث TripRoom من هنا؛ كان يغيّر room_uid/room_type للغرفة المشتركة
                        // (وهي مشتركة بين عدة ركاب) فيُفسد مخطط التسكين لباقي الركاب.

                        $totalPackageAndMealCost += ($packagePrice + $mealCost + $extraServicesCost);
                    }

                    // سعر الغرف الخاصة: عدد الغرف الفعلي (مجمّعة بحسب رقم الغرفة) × سعر الغرفة
                    $totalRoomsCost = 0.0;
                    foreach ($roomGroups as $base => $groups) {
                        $cap   = $capacities[$base] ?? 1;
                        $rooms = 0;
                        foreach ($groups as $passengers) {
                            $rooms += (int) ceil($passengers / $cap);
                        }
                        $totalRoomsCost += $rooms * (float) ($roomDetails[$base]['price']
                            ?? $roomDetails[$base]['room_price'] ?? $trip->{'price_' . $base} ?? 0);
                    }

                    // المبلغ المدفوع ليس خصماً؛ الخصم هو المسجل على الحجز
                    $discount        = $this->money($booking->discount_amount ?? 0);
                    $calculatedTotal = $this->money($totalRoomsCost + $totalPackageAndMealCost
                        + (float) $booking->customServices->sum('total_price'));
                    $newTotalAmount  = max(0, $this->money($calculatedTotal - $discount));

                    if (!empty($updatedRoomTypes)) {
                        // نفس صيغة الإنشاء: أنواع الغرف بدون رقم الغرفة
                        $baseTypes = array_unique(array_map(fn($rt) => explode('_', (string) $rt)[0], $updatedRoomTypes));
                        $booking->room_type = implode(', ', $baseTypes);
                    }

                    $booking->total_amount = $newTotalAmount;
                    if (isset($booking->subtotal_amount)) {
                        $booking->subtotal_amount = $calculatedTotal;
                    }
                } else {
                    $newTotalAmount = $oldTotalAmount;
                }

                if ($booking->booked_by_agency) {
                    $booking->net_amount = max(0, $this->money((float) $booking->total_amount - (float) $booking->cash_paid));
                }

                $booking->save();
                $notifyConfirmed = $this->shouldNotifyBankConfirmation($booking, $oldStatus, $oldPaymentStatus);

                // تسوية العمولة/المحفظة بنفس منطق updateBookingStatus (كان التعديل هنا يتجاوزها)
                $settlement = app(\App\Services\BookingSettlement::class);
                if ($booking->payment_status === 'paid' && $oldPaymentStatus !== 'paid' && !$booking->booked_by_agency) {
                    $settlement->settle($booking);
                } elseif ($oldPaymentStatus === 'paid' && in_array($booking->payment_status, ['pending', 'unpaid', 'failed', 'refunded'], true)) {
                    $settlement->reverse($booking);
                }

                $amountDifference = round($newTotalAmount - $oldTotalAmount, 2);

                $logDescription = "تم تحديث الحجز رقم #{$booking->id} | " .
                    "العميل: [{$oldCustomerName} -> {$booking->customer_name}] | " .
                    "حالة الحجز: [{$oldStatus} -> {$booking->status}] | " .
                    "حالة الدفع: [{$oldPaymentStatus} -> {$booking->payment_status}] | " .
                    "المبلغ الإجمالي: [{$oldTotalAmount} -> {$newTotalAmount}] (الفرق: {$amountDifference})";

                if (!empty($roomChangesDetails)) {
                    $logDescription .= " | تغييرات الغرف: (" . implode('، ', $roomChangesDetails) . ")";
                }

                AuditLog::create([
                    'agency_id'      => $agencyId,
                    'trip_id'        => $booking->trip_id,
                    'action_type'    => 'update',
                    'category'       => 'booking',
                    'amount_changed' => $amountDifference,
                    'seats_changed'  => 0,
                    'description'    => $logDescription,
                    'operator_name'  => $this->getOperatorName(),
                ]);

                app(\App\Services\BookingChangeLogger::class)->log(
                    $booking,
                    'booking_updated',
                    [
                        'customer_name'  => $oldCustomerName,
                        'status'         => $oldStatus,
                        'payment_status' => $oldPaymentStatus,
                        'total_amount'   => $oldTotalAmount,
                    ],
                    [
                        'customer_name'  => $booking->customer_name,
                        'status'         => $booking->status,
                        'payment_status' => $booking->payment_status,
                        'total_amount'   => $newTotalAmount,
                        'room_changes'   => $roomChangesDetails,
                    ],
                    ['source' => 'agency']
                );
            });
        } catch (\RuntimeException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        if ($notifyConfirmed) {
            $this->sendBookingConfirmedEmail(Booking::find($id));
        }

        return redirect()->back()->with('success', 'تم تحديث الحجز بنجاح.');
    }

    public function updateBookingStatus(Request $request, $id, \App\Services\BookingSettlement $settlement)
    {
        $request->validate([
            'status'         => 'required|in:pending,confirmed,cancelled,completed',
            'payment_status' => 'required|in:unpaid,partial,paid,paidof,failed,refunded',
        ]);

        $agencyId = $this->requireAgencyId();
        $booking  = $this->ownedBooking($id);

        // الإلغاء عبر مساره الكامل (إعادة المقاعد والغرف والاسترداد)
        if ($request->status === 'cancelled' && $booking->status !== 'cancelled') {
            return $this->cancel($request, $id);
        }
        // لا يُعاد تفعيل حجز ملغى (مقاعده حُذفت)؛ يُسمح فقط بتحديث حالة الدفع (مثل إتمام استرداد يدوي)
        if ($booking->status === 'cancelled' && $request->status !== 'cancelled') {
            return redirect()->back()->with('error', 'لا يمكن إعادة تفعيل حجز ملغى؛ أنشئ حجزاً جديداً بدلاً منه.');
        }

        $newPaymentStatus = $request->payment_status;
        $old = ['status' => null, 'payment' => null];

        // قراءة الحالة القديمة داخل القفل: يمنع تكرار التسوية (إضافة العمولة/المحفظة مرتين) عند الضغط المزدوج
        $booking = DB::transaction(function () use ($booking, $request, $settlement, $newPaymentStatus, &$old) {
            $locked = Booking::lockForUpdate()->findOrFail($booking->id);

            $old['status']  = $locked->status;
            $old['payment'] = $locked->payment_status;

            $locked->update([
                'status'         => $request->status,
                'payment_status' => $newPaymentStatus,
            ]);

            if ($newPaymentStatus === 'paid' && $old['payment'] !== 'paid' && !$locked->booked_by_agency) {
                // حجز عميل تأكد دفعه (تحويل بنكي): تسوية العمولة وإضافة المستحق للمحفظة
                $settlement->settle($locked);
            } elseif ($old['payment'] === 'paid' && in_array($newPaymentStatus, ['unpaid', 'failed', 'refunded'], true)) {
                // تراجع عن الدفع أو استرداد: عكس الحركة والعمولة
                $settlement->reverse($locked);
            }

            return $locked;
        });

        $oldStatus        = $old['status'];
        $oldPaymentStatus = $old['payment'];

        // إيميل ثاني للمسافر: تم تأكيد حجزك (تحويل بنكي)
        if ($this->shouldNotifyBankConfirmation($booking->fresh(), (string) $oldStatus, (string) $oldPaymentStatus)) {
            $this->sendBookingConfirmedEmail($booking->fresh());
        }

        $desc = "تحديث حالة الحجز رقم (#{$booking->id}) إلى [{$request->status}] وحالة الدفع إلى [{$newPaymentStatus}].";
        $actionType = 'update';
        $category = 'booking';
        $amountChanged = 0;

        if ($newPaymentStatus === 'refunded' && $oldPaymentStatus !== 'refunded') {
            $actionType = 'decrease';
            $category = 'money';
            $amountChanged = -$booking->total_amount;
            $desc = "تم رد وإرجاع المبلغ المالي بالكامل بقيمة ({$booking->total_amount}) للحجز رقم (#{$booking->id}) نظير إلغاء أو تسوية الطلب.";
        } elseif ($newPaymentStatus === 'paid' && $oldPaymentStatus !== 'paid') {
            $actionType = 'increase';
            $category = 'money';
            $amountChanged = $booking->total_amount;
        }

        AuditLog::create([
            'agency_id'      => $agencyId,
            'trip_id'        => $booking->trip_id,
            'action_type'    => $actionType,
            'category'       => $category,
            'amount_changed' => $amountChanged ?: 0,
            'seats_changed'  => 0,
            'description'    => $desc,
            'operator_name'  => $this->getOperatorName(),
        ]);

        return redirect()->back()->with('success', 'تم تحديث حالة الحجز بنجاح! 🎉');
    }

    public function editBooking($id)
    {
        $agencyId = $this->requireAgencyId();

        $booking = Booking::where('id', $id)
            ->whereHas('trip', function ($query) use ($agencyId) {
                $query->where('agency_id', $agencyId);
            })
            ->with(['trip', 'bookingSeats'])
            ->firstOrFail();

        return view('agency.bookings.edit', compact('booking'));
    }

    public function cancel(Request $request, $id)
    {
        $agencyId = $this->requireAgencyId();

        // 1. البحث عن الحجز المراد إلغاؤه
        $booking = Booking::where('id', $id)
            ->where(function ($query) use ($agencyId) {
                $query->where('agency_id', $agencyId)
                    ->orWhereHas('trip', function ($q) use ($agencyId) {
                        $q->where('agency_id', $agencyId);
                    });
            })
            ->with(['seats', 'bookingSeats', 'trip'])
            ->first();

        if (!$booking) {
            return redirect()->back()->with('error', 'عذراً، لم يتم العثور على الحجز أو لا تملك صلاحية إلغائه.');
        }

        if ($booking->status === 'cancelled') {
            return redirect()->back()->with('error', 'هذا الحجز ملغى بالفعل مسبقاً.');
        }

        DB::beginTransaction();

        try {
            // قفل الحجز وإعادة قراءته: يمنع الإلغاء/الاسترداد المزدوج عند الطلبات المتزامنة
            Booking::whereKey($booking->id)->lockForUpdate()->first();
            $booking->refresh()->loadMissing(['seats', 'bookingSeats', 'trip']);

            if ($booking->status === 'cancelled') {
                DB::rollBack();
                $msg = 'هذا الحجز ملغى بالفعل مسبقاً.';
                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 409, [], JSON_UNESCAPED_UNICODE)
                    : redirect()->back()->with('error', $msg);
            }

            $trip = $booking->trip_id ? Trip::lockForUpdate()->find($booking->trip_id) : null;
            $seatsCollection = $booking->seats ?? $booking->bookingSeats;
            $seatsCount = $seatsCollection ? $seatsCollection->count() : 0;

            $originalAmount = floatval($booking->total_amount ?? $booking->total_price ?? $booking->amount ?? 0);
            $deductedAmount = -abs($originalAmount);
            $moyasarPaymentId = $booking->moyasar_payment_id ?? $booking->payment_id ?? null;

            $paymentStatus = 'cancelled';
            $refundLogNote = '';

            // 2. إلغاء المعاملات السابقة المرتبطة بالحجز أولاً
            app(\App\Services\BookingSettlement::class)->reverse($booking);

            // 3. معالجة إعادة المبلغ حسب طريقة الدفع
            if ($booking->payment_status === 'paid' && $originalAmount > 0) {
                if (!empty($moyasarPaymentId)) {
                    $refundResult = $this->refundMoyasarPayment($moyasarPaymentId, $originalAmount);
                    if ($refundResult['success']) {
                        $paymentStatus = 'refunded';
                        $refundLogNote = " وتم استرداد مبلغ ({$originalAmount}) ريال للبطاقة عبر ميسر.";
                    } else {
                        $paymentStatus = 'refund_failed';
                        $refundLogNote = " وتأجل الإرجاع التلقائي لتعثره: " . ($refundResult['message'] ?? '');
                    }
                } elseif ($booking->payment_method === 'balance') {
                    // نرجع بالضبط المبلغ اللي انخصم فعلاً من الرصيد وقت الحجز
                    $debited = abs((float) \App\Models\Agency\AgencyTransaction::where('booking_id', $booking->id)
                        ->where('type', 'booking_debit')
                        ->sum('amount'));

                    if ($debited > 0) {
                        \App\Models\Agency\AgencyTransaction::create([
                            'agency_id'   => $booking->agency_id ?? $agencyId,
                            'booking_id'  => $booking->id,
                            'type'        => 'refund',
                            'amount'      => $debited,
                            'status'      => 'available',
                            'description' => "إعادة مبلغ الحجز الملغى رقم (#{$booking->id}) لرصيد الوكالة",
                        ]);

                        $paymentStatus = 'refunded';
                        $refundLogNote = " وتمت إعادة مبلغ ({$debited}) ريال إلى رصيد الوكالة المتاح.";
                    }
                } elseif ($booking->payment_method === 'bank') {
                    $paymentStatus = 'refund_failed';
                    $refundLogNote = " والمبلغ ({$originalAmount}) ريال يحتاج استرداداً يدوياً للعميل.";
                }
            }
            // 3.5 استرداد الفواتير الإضافية (دفعات مستقلة في ميسر)
            $extraResult = app(\App\Services\ExtraChargeRefunder::class)->refundAll($booking);
            $refundLogNote .= $extraResult['note'];

            // 4. إعادة الغرف والمقاعد للمخزون
            if ($trip) {
                $roomOptions = $this->asArray($trip->room_options);
                $quantities  = $this->asArray($booking->room_quantities);

                if (!empty($quantities)) {
                    // الحجز قد يحتوي عدة أنواع غرف (room_type = "double, single")؛ نعيد كل نوع بكميته الفعلية
                    foreach ($quantities as $type => $qty) {
                        $qty = (int) $qty;
                        if ($qty > 0 && isset($roomOptions[$type])) {
                            $roomOptions[$type]['count'] = (int) ($roomOptions[$type]['count'] ?? 0) + $qty;
                        }
                    }
                } else {
                    $bookingRoomType = $booking->room_type;
                    $roomsToRestore  = (int) ($booking->room_count ?? $booking->rooms_count ?? 1);

                    if (!empty($bookingRoomType) && isset($roomOptions[$bookingRoomType])) {
                        $roomOptions[$bookingRoomType]['count'] = (int) ($roomOptions[$bookingRoomType]['count'] ?? 0) + $roomsToRestore;
                    }
                }

                $trip->room_options = $roomOptions;

                if ($seatsCount > 0) {
                    $restored = (int) $trip->available_seats + $seatsCount;
                    // لا نتجاوز السعة الكلية للرحلة
                    $trip->available_seats = $trip->total_seats ? min((int) $trip->total_seats, $restored) : $restored;
                }

                $trip->save();
            }

            app(\App\Services\LoyaltyService::class)->refund($booking, $this->getOperatorName());
            app(\App\Services\BookingChangeLogger::class)->log(
                $booking,
                'booking_cancelled',
                ['status' => $booking->status, 'payment_status' => $booking->payment_status],
                ['status' => 'cancelled', 'payment_status' => $paymentStatus],
                ['force' => true, 'source' => 'agency']
            );

            // 5. تحديث حالة الحجز وتصفير القيم
            $booking->update([
                'status'              => 'cancelled',
                'payment_status'      => $paymentStatus,
                'platform_commission' => 0,
                'agency_amount'       => 0,
            ]);

            // 6. حذف المقاعد المحجوزة
            if (method_exists($booking, 'seats') && $booking->seats()) {
                $booking->seats()->delete();
            } elseif (method_exists($booking, 'bookingSeats') && $booking->bookingSeats()) {
                $booking->bookingSeats()->delete();
            }

            // 7. تسجيل الحدث في السجلات
            AuditLog::create([
                'agency_id'      => $agencyId,
                'trip_id'        => $booking->trip_id,
                'action_type'    => 'cancel_booking',
                'category'       => 'booking',
                'amount_changed' => $deductedAmount,
                'seats_changed'  => -$seatsCount,
                'description'    => "تم إلغاء الحجز رقم (#{$booking->id}) بواسطة الوكالة{$refundLogNote}.",
                'operator_name'  => $this->getOperatorName(),
            ]);

            DB::commit();

            $successMessage = 'تم إلغاء الحجز وإعادة الرصيد والمقاعد بنجاح.' . $refundLogNote;

            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => $successMessage], 200, [], JSON_UNESCAPED_UNICODE);
            }

            return redirect()->back()->with('success', $successMessage);
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);   // التفاصيل في السجلات فقط، لا تُعرض للمستخدم

            $msg = 'حدث خطأ أثناء إلغاء الحجز. حاول مرة أخرى، وإن تكرر الخطأ تواصل مع الدعم.';

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 500, [], JSON_UNESCAPED_UNICODE);
            }

            return redirect()->back()->with('error', $msg);
        }
    }

    /**
     * دالة مساعدة للاسترداد التلقائي عبر API ميسر
     */
    private function refundMoyasarPayment($paymentId, $amountInRiyal)
    {
        try {
            $amountInHalalas = (int) round($amountInRiyal * 100);

            $response = \Illuminate\Support\Facades\Http::withBasicAuth(config('services.moyasar.secret_key'), '')
                ->post("https://api.moyasar.com/v1/payments/{$paymentId}/refund", [
                    'amount' => $amountInHalalas,
                ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data'    => $response->json(),
                ];
            }

            \Illuminate\Support\Facades\Log::error('Moyasar Refund Error: ' . $response->body());
            return [
                'success' => false,
                'message' => $response->json('message') ?? 'فشلت عملية الاسترداد من ميسر',
            ];
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Moyasar Exception: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function confirmEdit($id)
    {
        $booking = Booking::where('id', $id)
            ->whereHas('trip', fn($q) => $q->where('agency_id', $this->requireAgencyId()))
            ->firstOrFail();
        $booking->update(['edit_notes' => 'done']);
        Audit::record(
            'booking',
            'update',
            "تأكيد وإغلاق طلب تعديل الحجز #{$booking->id}.",
            ['trip_id' => $booking->trip_id, 'booking_id' => $booking->id]
        );

        return back()->with('success', 'تم تأكيد وإغلاق طلب التعديل بنجاح.');
    }

    public function storeAgencyBooking(Request $request)
    {
        $this->requireAgencyId();

        if ($request->has('seats') && !$request->has('selected_seats')) {
            $request->merge(['selected_seats' => $request->input('seats')]);
        } elseif ($request->has('selected_seats') && !$request->has('seats')) {
            $request->merge(['seats' => $request->input('selected_seats')]);
        }

        if (!$request->has('room_quantities') && $request->has('room_quantities_json')) {
            $request->merge(['room_quantities' => $request->input('room_quantities_json')]);
        }
        if (!$request->has('room_assignments') && $request->has('room_assignments_json')) {
            $request->merge(['room_assignments' => $request->input('room_assignments_json')]);
        }
        if (!$request->has('passenger_meals') && $request->has('passenger_meals_json')) {
            $request->merge(['passenger_meals' => $request->input('passenger_meals_json')]);
        }

        $request->validate([
            'trip_id'           => 'required|integer',
            'room_quantities'   => 'nullable',
            'room_assignments'  => 'nullable',
            'selected_seats'    => 'required|string|max:2000',
            'passenger_names'   => 'required|string|max:10000',
            'passenger_ids'     => 'required|string|max:3000',
            'passenger_genders' => 'required|string|max:1000',
            'passenger_meals'   => 'nullable',
            'customer_phone'    => 'required|string|max:20',
            'customer_email'    => 'nullable|email',
            'payment_method'    => 'nullable|in:balance,card,bank,cash,pos',
            'card_name'         => 'nullable|required_if:payment_method,card|string|max:255',
            'bank_receipt'      => 'nullable|required_if:payment_method,bank|image|mimes:jpeg,png,jpg,webp|max:4096',
            'is_locked'         => 'nullable|boolean',
        ], [
            'bank_receipt.required_if' => 'يرجى إرفاق صورة إيصال التحويل البنكي لاعتماد الحجز.',
            'card_name.required_if'    => 'يرجى كتابة اسم صاحب البطاقة البنكية.',
            'customer_phone.required'  => 'رقم هاتف العميل أساسي للتواصل وإرسال التذاكر.',
        ]);

        $parseIncomingData = function ($source) {
            if (empty($source)) return [];
            if (is_array($source)) return $source;
            $decoded = json_decode($source, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
            return collect(explode(',', $source))
                ->map(fn($item) => trim($item))
                ->filter(fn($val) => $val !== '')
                ->values()
                ->all();
        };

        // تنظيف المدخلات: قيم نصية فقط، أسماء بدون وسوم، جنس male/female فقط
        $scalarList = fn($list) => array_values(array_filter(is_array($list) ? $list : [], fn($v) => is_scalar($v)));
        $clean      = fn($v, $max) => mb_substr(trim(strip_tags((string) $v)), 0, $max);

        $seatsArray          = array_map(fn($s) => trim((string) $s), $scalarList($parseIncomingData($request->input('selected_seats'))));
        $passengerNamesArray = array_map(fn($n) => $clean($n, 255), $scalarList($parseIncomingData($request->input('passenger_names'))));
        // نُبقي الفراغات حتى تبقى كل هوية مطابقة لراكبها
        $passengerIdsArray   = array_map(fn($i) => $clean($i, 30), $scalarList($parseIncomingData($request->input('passenger_ids'))));
        $filledIds           = array_values(array_filter($passengerIdsArray, fn($v) => $v !== ''));
        $passengerGendersArray = array_map(function ($g) {
            $g = strtolower(trim((string) $g));
            return in_array($g, ['male', 'female'], true) ? $g : 'male';
        }, $scalarList($parseIncomingData($request->input('passenger_genders'))));

        if (empty($seatsArray) || count($seatsArray) > 100) {
            return redirect()->back()->withInput()->with('error', 'عدد المقاعد المختارة غير صالح.');
        }
        foreach ($seatsArray as $s) {
            if (!preg_match('/^[A-Za-z0-9_\-]{1,10}$/', $s)) {
                return redirect()->back()->withInput()->with('error', 'رقم مقعد غير صالح.');
            }
        }
        // منع تكرار المقعد أو الهوية داخل نفس الطلب (كان يمرّ لأن الفحص يتم قبل الإدخال)
        if (count($seatsArray) !== count(array_unique($seatsArray))) {
            return redirect()->back()->withInput()->with('error', 'يوجد مقعد مكرر في الطلب.');
        }
        if (count($filledIds) !== count(array_unique($filledIds))) {
            return redirect()->back()->withInput()->with('error', 'يوجد رقم هوية مكرر بين المسافرين.');
        }

        if (count($seatsArray) !== count($passengerGendersArray) || count($seatsArray) !== count($passengerNamesArray)) {
            return redirect()->back()->withInput()->with('error', 'عذراً، حدث خطأ في مطابقة بيانات الركاب مع المقاعد المختارة بالجدول الهندسي.');
        }

        $agentId = $this->requireAgencyId();

        $decode = fn($raw) => is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);

        // كميات الغرف: أنواع معروفة فقط وكميات موجبة (القيم السالبة كانت تخفّض الإجمالي!)
        $roomQuantities = [];
        foreach ($decode($request->input('room_quantities')) as $type => $qty) {
            $type = strtolower(trim((string) $type));
            $qty  = (int) $qty;
            if (in_array($type, ['single', 'double', 'triple', 'quad'], true) && $qty > 0 && $qty <= 100) {
                $roomQuantities[$type] = $qty;
            }
        }

        // توزيع المقاعد على الغرف: أي قيمة غير صالحة أو لنوع غرفة لم يُحجز تتحول إلى "shared"
        $roomAssignments = [];
        foreach ($decode($request->input('room_assignments')) as $seatKey => $assignment) {
            $assignment = strtolower(trim((string) $assignment));
            $type       = explode('_', $assignment)[0];
            $valid      = $assignment === 'shared'
                || (preg_match('/^(single|double|triple|quad)(_\d+)?$/', $assignment) && isset($roomQuantities[$type]));
            $roomAssignments[(string) $seatKey] = $valid ? $assignment : 'shared';
        }

        $passengerMeals = $decode($request->input('passenger_meals'));

        $roomCount       = array_sum($roomQuantities);
        $chosenRoomTypes = array_keys($roomQuantities);
        $finalRoomType   = !empty($chosenRoomTypes) ? implode(', ', $chosenRoomTypes) : 'shared';

        try {
            $booking = DB::transaction(function () use ($request, $seatsArray, $passengerNamesArray, $passengerIdsArray, $passengerGendersArray, $agentId, $roomCount, $roomQuantities, $finalRoomType, $roomAssignments, $passengerMeals) {

                // الرحلة يجب أن تتبع الوكالة (كان يمكن لأي وكالة الحجز على رحلات غيرها وخصم رصيدها)
                $trip = Trip::where('agency_id', $agentId)->lockForUpdate()->findOrFail($request->trip_id);

                if ($trip->is_template || in_array($trip->status, ['completed', 'merged', 'cancelled'], true)) {
                    throw new \RuntimeException('لا يمكن إنشاء حجز على هذه الرحلة في حالتها الحالية.');
                }

                $filledIds = array_values(array_filter($passengerIdsArray, fn($v) => $v !== ''));
                if (!empty($filledIds)) {
                    $isAnyPassengerAlreadyRegistered = BookingSeat::where('trip_id', $trip->id)
                        ->whereIn('passenger_national_id', $filledIds)
                        ->exists();

                    if ($isAnyPassengerAlreadyRegistered) {
                        throw new \RuntimeException('🛑 تنبيه: أحد المسافرين مسجل بالفعل في كشوفات هذه الرحلة مسبقاً.');
                    }
                }

                if (count($seatsArray) > $trip->available_seats) {
                    throw new \RuntimeException('عذراً، عدد المقاعد المطلوبة أكبر من المقاعد المتاحة بالحافلة حالياً.');
                }

                $alreadyBooked = BookingSeat::where('trip_id', $trip->id)
                    ->whereIn('seat_number', $seatsArray)
                    ->exists();

                if ($alreadyBooked) {
                    throw new \RuntimeException('المقاعد المحددة تم حجزها للتو من نافذة أخرى. يرجى تحديث المخطط.');
                }

                $roomOptions = is_array($trip->room_options) ? $trip->room_options : (json_decode($trip->room_options, true) ?: []);
                $mealOptions = is_array($trip->meal_options) ? $trip->meal_options : (json_decode($trip->meal_options, true) ?: []);

                foreach ($roomQuantities as $type => $qty) {
                    $qty = intval($qty);
                    if ($qty > 0) {
                        $availableCount = isset($roomOptions[$type]['count']) ? intval($roomOptions[$type]['count']) : 0;
                        if ($qty > $availableCount) {
                            throw new \RuntimeException("عذراً، الغرف من النوع المختار لم تعد كافية بالمخزون الحالي.");
                        }
                        // الخصم الصحيح من مخزون الغرف المتاحة
                        $roomOptions[$type]['count'] = $availableCount - $qty;
                    }
                }

                $room_prices = [
                    'single' => floatval($roomOptions['single']['price'] ?? ($trip->price_single ?? 0)),
                    'double' => floatval($roomOptions['double']['price'] ?? ($trip->price_double ?? 0)),
                    'triple' => floatval($roomOptions['triple']['price'] ?? ($trip->price_triple ?? 0)),
                    'quad'   => floatval($roomOptions['quad']['price']   ?? ($trip->price_quad   ?? 0)),
                ];

                $totalRoomCost = 0;
                foreach ($roomQuantities as $type => $qty) {
                    $totalRoomCost += (intval($qty) * ($room_prices[$type] ?? 0));
                }

                $seatBasePrice  = floatval($trip->price ?? 0);
                $totalSeatsCost = 0;
                $roomCapacities = ['single' => 1, 'double' => 2, 'triple' => 3, 'quad' => 4];

                $availableFreeSlots = [];
                foreach ($roomQuantities as $type => $qty) {
                    if ($qty > 0) {
                        $availableFreeSlots[$type] = intval($qty) * ($roomCapacities[$type] ?? 0);
                    }
                }

                foreach ($seatsArray as $seatNum) {
                    $assignment = $roomAssignments[$seatNum] ?? 'shared';
                    if ($assignment === 'shared') {
                        $totalSeatsCost += $seatBasePrice;
                    } else {
                        $roomType = explode('_', $assignment)[0];
                        if (isset($availableFreeSlots[$roomType]) && $availableFreeSlots[$roomType] > 0) {
                            $availableFreeSlots[$roomType]--;
                        } else {
                            $totalSeatsCost += $seatBasePrice;
                        }
                    }
                }

                $defaultMealPrices = [
                    'breakfast' => (!empty($mealOptions['individual']['breakfast']['active'])) ? floatval($mealOptions['individual']['breakfast']['price'] ?? 0) : 0,
                    'lunch'     => (!empty($mealOptions['individual']['lunch']['active'])) ? floatval($mealOptions['individual']['lunch']['price'] ?? 0) : 0,
                    'dinner'    => (!empty($mealOptions['individual']['dinner']['active'])) ? floatval($mealOptions['individual']['dinner']['price'] ?? 0) : 0,
                ];

                $totalMealsCost    = 0;
                $totalPackagesCost = 0;
                $seatMealsDetails  = [];

                foreach ($seatsArray as $seatNum) {
                    $assignment  = $roomAssignments[$seatNum] ?? 'shared';
                    $roomType    = $assignment !== 'shared' ? explode('_', $assignment)[0] : 'shared';

                    $roomPackage = null;
                    if ($roomType !== 'shared' && isset($roomOptions[$roomType]['packages'])) {
                        $packagesList = $roomOptions[$roomType]['packages'];
                        $roomPackage  = $packagesList[0] ?? null;
                    }

                    $hasBf = !empty($passengerMeals[$seatNum]['breakfast']) || ($roomPackage && !empty($roomPackage['meals']['breakfast']));
                    $hasLn = !empty($passengerMeals[$seatNum]['lunch']) || ($roomPackage && !empty($roomPackage['meals']['lunch']));
                    $hasDn = !empty($passengerMeals[$seatNum]['dinner']) || ($roomPackage && !empty($roomPackage['meals']['dinner']));

                    $calculatedBf = $hasBf ? (($roomPackage && !empty($roomPackage['meals']['breakfast'])) ? 0 : $defaultMealPrices['breakfast']) : 0;
                    $calculatedLn = $hasLn ? (($roomPackage && !empty($roomPackage['meals']['lunch'])) ? 0 : $defaultMealPrices['lunch']) : 0;
                    $calculatedDn = $hasDn ? (($roomPackage && !empty($roomPackage['meals']['dinner'])) ? 0 : $defaultMealPrices['dinner']) : 0;

                    $totalMealsCost += ($calculatedBf + $calculatedLn + $calculatedDn);

                    $packagePrice = 0;
                    if ($roomPackage) {
                        $packagePrice = floatval($roomPackage['price'] ?? ($roomPackage['package_price'] ?? 0));
                        $totalPackagesCost += $packagePrice;
                    }

                    $packageName = isset($passengerMeals[$seatNum]['package_name']) && is_string($passengerMeals[$seatNum]['package_name'])
                        ? mb_substr(strip_tags($passengerMeals[$seatNum]['package_name']), 0, 100)
                        : null;
                    if (!$packageName) {
                        if ($roomPackage && !empty($roomPackage['name'])) {
                            $packageName = $roomPackage['name'];
                        } elseif ($hasBf || $hasLn || $hasDn) {
                            $packageName = 'وجبات اختيارية';
                        } else {
                            $packageName = 'الباقة الأساسية';
                        }
                    }

                    $seatMealsDetails[$seatNum] = [
                        'bf'            => $calculatedBf,
                        'ln'            => $calculatedLn,
                        'dn'            => $calculatedDn,
                        'hasBf'         => $hasBf ? 1 : 0,
                        'hasLn'         => $hasLn ? 1 : 0,
                        'hasDn'         => $hasDn ? 1 : 0,
                        'package_name'  => $packageName,
                        'package_price' => $packagePrice
                    ];
                }

                $totalAmount = $this->money($totalRoomCost + $totalSeatsCost + $totalMealsCost + $totalPackagesCost);
                $isLocked = $request->boolean('is_locked', false);

                // المقاعد المقفلة ليست بيعاً: بلا مبلغ ولا خصم غرف
                if ($isLocked) {
                    $totalAmount     = 0;
                    $roomCount       = 0;
                    $roomQuantities  = [];
                    $roomAssignments = [];
                    $roomOptions     = $this->asArray($trip->room_options);
                }

                if ($isLocked) {
                    $bookingStatus = 'locked';
                    $paymentStatus = 'unpaid';
                } else {
                    $isDirectPayment = in_array($request->payment_method, ['balance', 'card', 'cash', 'pos']);
                    $bookingStatus   = $isDirectPayment ? 'confirmed' : 'pending';
                    $paymentStatus   = $isDirectPayment ? 'paid' : 'pending';
                }

                $leadPassengerName = $passengerNamesArray[0] ?? 'عميل محجوز بواسطة الوكالة';
                $leadPassengerId   = ($passengerIdsArray[0] ?? '') ?: null;

                $booking = Booking::create([
                    'agency_id'            => $agentId,
                    'user_id'              => null,
                    'trip_id'              => $trip->id,
                    'customer_name'        => $leadPassengerName,
                    'customer_email'       => $request->input('customer_email') ?? 'agency-guest@abur.com',
                    'customer_phone'       => $request->input('customer_phone'),
                    'customer_national_id' => $leadPassengerId,
                    'room_type'            => $finalRoomType,
                    'room_count'           => $roomCount,
                    'payment_method'       => $request->payment_method,
                    'card_name'            => ($request->payment_method === 'card') ? $request->input('card_name') : null,
                    'status'               => $bookingStatus,
                    'payment_status'       => $paymentStatus,
                    'total_amount'         => $totalAmount,
                    'cash_paid'            => $paymentStatus === 'paid' ? $totalAmount : 0,
                    'net_amount'           => $paymentStatus === 'paid' ? 0 : $totalAmount,
                    'booked_by_agency'     => true,
                    'is_locked'            => $isLocked,
                    // الموديل يحوّلها إلى JSON؛ json_encode هنا كان يرمّزها مرتين
                    'room_quantities'      => $roomQuantities,
                    'room_assignments'     => $roomAssignments,
                    'passenger_meals'      => $passengerMeals,
                ]);

                $agency = Agency::lockForUpdate()->find($agentId);

                // التحقق والخصم في حال كانت طريقة الدفع عن طريق المحفظة (balance)
                if ($request->payment_method === 'balance' && !$isLocked) {
                    if (!$agency) {
                        throw new \RuntimeException('تعذر العثور على حساب الوكالة لإتمام الدفع من المحفظة.');
                    }

                    // 1. التحقق من أن الرصيد المتاح كافٍ لإتمام العملية
                    if ($this->money($agency->available_balance) < $totalAmount) {
                        throw new \RuntimeException('عذراً، الرصيد المتاح في المحفظة غير كافٍ لإتمام الحجز. الرصيد المتاح: ' . number_format($agency->available_balance, 2) . ' ر.س');
                    }

                    // 2. عدد المسافرين
                    // تنبيه: كانت العمولة تُحسب هنا ($agency->calculateBookingCommission) ولا تُستخدم إطلاقاً؛
                    // إن كان المطلوب تسجيلها على الحجز/المحفظة فيجب إضافتها صراحةً.
                    $passengersCount = count($seatsArray);

                    // 3. تسجيل عملية الخصم بقيمة سالبة
                    $agency->transactions()->create([
                        'booking_id'  => $booking->id,
                        'type'        => 'booking_debit',
                        'amount'      => -$totalAmount, // قيمة سالبة للخصم من المحفظة
                        'description' => "خصم قيمة حجز من رصيد المحفظة - رحلة: ({$trip->title}) - حجز #{$booking->id} (عدد المسافرين: {$passengersCount})",
                        'status'      => 'completed',
                    ]);
                }

                if ($request->hasFile('bank_receipt') && $request->payment_method === 'bank' && !$isLocked) {
                    $path = $request->file('bank_receipt')->store('bank_receipts', 'public');
                    $booking->update(['bank_receipt' => $path]);
                }

                foreach ($seatsArray as $index => $seatNum) {
                    $pName   = $passengerNamesArray[$index] ?? $leadPassengerName;
                    $pId     = $passengerIdsArray[$index] ?? ''; // لا ننسخ هوية القائد لغيره
                    $pGender = $passengerGendersArray[$index] ?? 'male';
                    $rType   = $roomAssignments[$seatNum] ?? 'shared';
                    $md      = $seatMealsDetails[$seatNum];

                    $bookedSeat = $booking->bookingSeats()->create([
                        'trip_id'               => $trip->id,
                        'seat_number'           => $seatNum,
                        'passenger_name'        => $pName,
                        'gender'                => $pGender,
                        'passenger_national_id' => $pId,
                        'room_type'             => $rType,
                        'with_breakfast'        => $md['hasBf'],
                        'with_lunch'            => $md['hasLn'],
                        'with_dinner'           => $md['hasDn'],
                        'breakfast_price'       => $md['bf'],
                        'lunch_price'           => $md['ln'],
                        'dinner_price'          => $md['dn'],
                        'trip_room_id'          => null,
                        'meal_options'          => [
                            'package_name'  => $md['package_name'],
                            'package_price' => $md['package_price']
                        ],
                    ]);

                    $qrPayload = [
                        'ticket_no'  => 'TKT-' . $bookedSeat->id,
                        'booking_no' => 'BK-' . $booking->id,
                        'trip'       => $trip->title ?? $trip->id,
                        'seat'       => $seatNum,
                        'passenger'  => $pName,
                        'id_number'  => $this->maskNationalId($pId),
                        'date'       => $trip->departure_at ? \Carbon\Carbon::parse($trip->departure_at)->format('Y-m-d') : now()->format('Y-m-d'),
                    ];

                    $image    = QrCode::format('svg')->encoding('UTF-8')->size(300)->generate(json_encode($qrPayload, JSON_UNESCAPED_UNICODE));
                    // اسم عشوائي: المسار على قرص عام فلا نتركه قابلاً للتخمين بالأرقام المتسلسلة
                    $fullPath = 'qrcodes/bookings/' . $booking->id . '/ticket_' . $bookedSeat->id . '_' . Str::random(16) . '.svg';

                    Storage::disk('public')->put($fullPath, $image);
                    $bookedSeat->update(['qr_code_path' => $fullPath]);
                }

                $trip->room_options     = $roomOptions;
                $trip->available_seats -= count($seatsArray);
                $trip->save();

                AuditLog::create([
                    'agency_id'      => $agentId,
                    'trip_id'        => $trip->id,
                    'action_type'    => $booking->is_locked ? 'lock' : 'create',
                    'category'       => 'booking',
                    'amount_changed' => $totalAmount,
                    'seats_changed'  => count($seatsArray),
                    'description'    => $booking->is_locked
                        ? "قفل مقاعد للرحلة: ({$trip->title}) برقم حجز #{$booking->id}."
                        : "إضافة حجز جديد للرحلة: ({$trip->title}) برقم حجز #{$booking->id}.",
                    'operator_name'  => $this->getOperatorName(),
                ]);

                return $booking;
            });

            $message = $booking->is_locked
                ? '🔒 تم قفل المقاعد المحددة للرحلة بنجاح عبر لوحة التحكم!'
                : '✨ تم تسجيل وتأكيد الحجز بنجاح عبر لوحة تحكم الوكالة! رقم السجل الداخلي: #' . $booking->id;

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status'       => 'success',
                    'message'      => $message,
                    'redirect_url' => route('agency.trips.index')
                ]);
            }

            return redirect()->route('agency.trips.index')->with('success', $message);
        } catch (\RuntimeException $e) {
            // رسائل مقصودة للمستخدم
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $e->getMessage()
                ], 422);
            }

            return redirect()->back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);   // لا نعرض تفاصيل قاعدة البيانات/النظام للمستخدم
            $msg = 'حدث خطأ غير متوقع أثناء إنشاء الحجز. لم يتم حفظ أي شيء، حاول مرة أخرى.';

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $msg], 500);
            }

            return redirect()->back()->withInput()->with('error', $msg);
        }
    }

    public function releaseLockedBooking($bookingId)
    {
        $agencyId = $this->requireAgencyId();

        try {
            DB::transaction(function () use ($bookingId, $agencyId) {
                // لا نفك إلا الحجوزات المقفلة فعلاً والتابعة لرحلات هذه الوكالة
                // (كان الدالة بلا فحص ملكية وتحذف أي حجز، حتى المدفوع، وتبحث أيضاً برقم المقعد)
                $lockedOwned = fn() => Booking::whereHas('trip', fn($q) => $q->where('agency_id', $agencyId))
                    ->where(fn($q) => $q->where('is_locked', true)->orWhere('status', 'locked'));

                $booking = $lockedOwned()->where('id', $bookingId)->lockForUpdate()->first();

                // إن لم يوجد حجز بهذا الرقم: نعتبر الرقم معرّف مقعد ضمن رحلات الوكالة
                if (!$booking) {
                    $seat = BookingSeat::where('id', $bookingId)
                        ->whereIn('trip_id', Trip::where('agency_id', $agencyId)->select('id'))
                        ->first();

                    if ($seat) {
                        $booking = $lockedOwned()->where('id', $seat->booking_id)->lockForUpdate()->first();
                    }
                }

                if (!$booking) {
                    throw new \RuntimeException("لم يتم العثور على حجز مقفل يتبع وكالتك بالرقم المُرسل (#{$bookingId}).");
                }

                $trip = Trip::lockForUpdate()->findOrFail($booking->trip_id);

                $roomQuantities = $this->asArray($booking->room_quantities);
                $roomOptions    = $this->asArray($trip->room_options);

                foreach ($roomQuantities as $type => $qty) {
                    $qty = intval($qty);
                    if ($qty > 0 && isset($roomOptions[$type])) {
                        $roomOptions[$type]['count'] = (isset($roomOptions[$type]['count']) ? intval($roomOptions[$type]['count']) : 0) + $qty;
                    }
                }
                $trip->room_options = $roomOptions;

                $seatsCount = $booking->bookingSeats()->count();
                $restored   = (int) $trip->available_seats + $seatsCount;
                $trip->available_seats = $trip->total_seats ? min((int) $trip->total_seats, $restored) : $restored;
                $trip->save();

                foreach ($booking->bookingSeats as $seatItem) {
                    if ($seatItem->qr_code_path && Storage::disk('public')->exists($seatItem->qr_code_path)) {
                        Storage::disk('public')->delete($seatItem->qr_code_path);
                    }
                }

                $booking->bookingSeats()->delete();
                $booking->delete();

                AuditLog::create([
                    'agency_id'      => $agencyId,
                    'trip_id'        => $trip->id,
                    'action_type'    => 'unlock',
                    'category'       => 'booking',
                    'amount_changed' => 0,
                    'seats_changed'  => -$seatsCount,
                    'description'    => "إلغاء قفل المقاعد وإعادتها للرحلة: ({$trip->title}) للحجز رقم #{$booking->id}.",
                    'operator_name'  => $this->getOperatorName(),
                ]);
            });

            return redirect()->back()->with('success', '🔓 تم إلغاء قفل المقاعد بنجاح وإعادتها للرحلة لتكون متاحة للجميع.');
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return redirect()->back()->with('error', 'حدث خطأ أثناء فك قفل المقاعد. حاول مرة أخرى.');
        }
    }

    public function deletebooking($id)
    {
        $agencyId = $this->requireAgencyId();   // كان الفحص يُتجاوز إذا كان معرّف الوكالة فارغاً

        $bookingSeat = BookingSeat::with('booking.trip')->find($id);

        if (!$bookingSeat || !$bookingSeat->booking) {
            return redirect()->back()->with('error', 'عذراً، حجز هذا المقعد غير موجود في النظام! ⚠️');
        }

        $seatTrip = $bookingSeat->booking->trip;
        if (!$seatTrip || (int) $seatTrip->agency_id !== $agencyId) {
            return redirect()->back()->with('error', 'غير مصرح لك بإلغاء حجز هذا المقعد! ❌');
        }

        // حجز عميل مدفوع: حذف مقعد منه يغيّر المبلغ دون استرداد ولا تسوية للعمولة
        if (!$bookingSeat->booking->booked_by_agency && $bookingSeat->booking->payment_status === 'paid') {
            return redirect()->back()->with('error', 'هذا الحجز مدفوع من العميل؛ استخدم إلغاء الحجز أو طلب التعديل حتى يُسوّى المبلغ والعمولة بشكل صحيح.');
        }

        // نفس حساب الخصم وإرجاع الغرف المستخدم في BookingController (بدل متوسط سعر المقعد)
        $bookingId = $bookingSeat->booking_id;
        $result    = app(BookingController::class)->destroy($bookingSeat->id)->getData(true);

        if (empty($result['success'])) {
            return redirect()->back()->with('error', $result['message'] ?? 'تعذر حذف المقعد.');
        }

        // آخر مقعد: يُحذف الحجز
        DB::transaction(function () use ($bookingId) {
            $booking = Booking::lockForUpdate()->find($bookingId);
            if ($booking && !$booking->bookingSeats()->exists()) {
                $booking->delete();
            }
        });

        return redirect()->back()->with('success', $result['message']);
    }

    public function updateSeat(Request $request, $id)
    {
        $agencyId = $this->requireAgencyId();

        $request->validate([
            'new_seat_number' => 'required|integer|min:1|max:500',
        ]);

        $bookingSeat = BookingSeat::with('booking.trip')->find($id);

        if (!$bookingSeat || !$bookingSeat->booking) {
            return redirect()->back()->with('error', 'عذراً، حجز هذا المقعد غير موجود! ⚠️');
        }

        $seatTrip = $bookingSeat->booking->trip;
        if (!$seatTrip || (int) $seatTrip->agency_id !== $agencyId) {
            return redirect()->back()->with('error', 'غير مصرح لك بتعديل هذا الحجز! ❌');
        }

        if ($request->integer('new_seat_number') > (int) $seatTrip->total_seats) {
            return redirect()->back()->with('error', 'رقم المقعد خارج سعة الرحلة.');
        }

        $newSeatNumber = (string) $request->integer('new_seat_number');
        $tripId        = $bookingSeat->booking->trip_id;

        try {
            DB::transaction(function () use ($id, $tripId, $newSeatNumber) {
                // قفل الرحلة لتسلسل عمليات تغيير المقاعد ومنع حجز نفس المقعد لراكبين
                Trip::lockForUpdate()->findOrFail($tripId);
                $seat = BookingSeat::lockForUpdate()->findOrFail($id);

                $isSeatTaken = BookingSeat::where('seat_number', $newSeatNumber)
                    ->whereHas('booking', fn($q) => $q->where('trip_id', $tripId))
                    ->where('id', '!=', $id)
                    ->exists();

                if ($isSeatTaken) {
                    throw new \RuntimeException('عذراً، المقعد الجديد رقم (' . $newSeatNumber . ') محجوز بالفعل لمسافر آخر في هذه الرحلة! ⚠️');
                }

                $oldSeat = is_array($seat->seat_number) ? implode(', ', $seat->seat_number) : $seat->seat_number;
                $seat->update(['seat_number' => $newSeatNumber]);

                Audit::record(
                    'booking',
                    'update',
                    "تغيير مقعد ({$seat->passenger_name}) من {$oldSeat} إلى {$newSeatNumber} - حجز #{$seat->booking_id}.",
                    ['trip_id' => $tripId, 'booking_id' => $seat->booking_id]
                );
            });
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'تم تغيير رقم مقعد المسافر بنجاح إلى المقعد (' . $newSeatNumber . ') 💺');
    }

    public function printInvoice($id)
    {
        $agencyId = $this->requireAgencyId();

        $booking = Booking::where('id', $id)
            ->whereHas('trip', function ($query) use ($agencyId) {
                $query->where('agency_id', $agencyId);
            })
            ->with(['trip', 'bookingSeats'])
            ->firstOrFail();

        return view('agency.bookings.invoice', compact('booking'));
    }

    // =========================================================================
    // 4. ROOMS & PASSENGER DISTRIBUTION (التسكين وتوزيع الغرف المشتركة)
    // =========================================================================

    public function showshared(Request $request)
    {
        $agencyId = $this->requireAgencyId();
        $trips = Trip::where('agency_id', $agencyId)
            ->where('is_template', false)
            ->where('is_overflow_standby', false)
            ->orderByDesc('departure_at')
            ->get();
        $selectedTripId = $request->input('trip_id');

        $unassignedMales = collect();
        $unassignedFemales = collect();
        $allpeopleintrip = collect();
        $roomsList = [];

        $totalRooms = 0;
        $totalBeds = 0;
        $occupiedBeds = 0;
        $availableBeds = 0;

        if (!empty($selectedTripId)) {
            $trip = Trip::where('id', $selectedTripId)
                ->where('agency_id', $agencyId)
                ->first();

            if ($trip) {
                $allpeopleintrip = BookingSeat::with(['room', 'booking'])
                    ->where('trip_id', $trip->id)
                    ->get();

                $allTripRooms = TripRoom::where('trip_id', $trip->id)->get();
                $roomsByUid = $allTripRooms->keyBy('room_uid');

                $typeToCapacity = [
                    'single' => 1,
                    'double' => 2,
                    'triple' => 3,
                    'quad'   => 4,
                ];

                $roomOptions = is_array($trip->room_options)
                    ? $trip->room_options
                    : (json_decode($trip->room_options, true) ?: []);

                foreach ($typeToCapacity as $type => $capacity) {
                    $expectedCount = $roomOptions[$type]['count'] ?? 0;

                    for ($i = 1; $i <= $expectedCount; $i++) {
                        $roomUid = "room_{$capacity}_{$i}";
                        $roomObj = $roomsByUid->get($roomUid);

                        $seatsInRoom = $allpeopleintrip->filter(function ($seat) use ($roomUid, $roomObj) {
                            if ($seat->trip_room_id == $roomUid) {
                                return true;
                            }
                            if ($roomObj && $seat->trip_room_id == $roomObj->id) {
                                return true;
                            }
                            return false;
                        })->values();

                        $roomGender = $seatsInRoom->first()->gender ?? 'none';
                        $displayRoomNumber = $roomObj?->room_number ?? $i;
                        $notes = $roomObj?->notes ?? '';

                        $actualType = $roomObj?->room_type ?? $type;
                        $actualCapacity = $typeToCapacity[$actualType] ?? $capacity;
                        $occupiedCount = $seatsInRoom->filter(fn($seat) => $seat->isActualGuest())->count();
                        $isFull = ($occupiedCount >= $actualCapacity);

                        $bookingIds = $seatsInRoom->pluck('booking_id')->filter()->unique();
                        $isSameBooking = ($isFull && $bookingIds->count() === 1);

                        $roomsList[] = (object)[
                            'id'              => $roomObj?->id,
                            'room_uid'        => $roomUid,
                            'room_type'       => $actualType,
                            'capacity'        => $actualCapacity,
                            'occupied_count'  => $occupiedCount,
                            'room_number'     => $displayRoomNumber,
                            'notes'           => $notes,
                            'gender_type'     => $roomGender,
                            'seats'           => $seatsInRoom,
                            'room_obj'        => $roomObj,
                            'is_full'         => $isFull,
                            'is_same_booking' => $isSameBooking
                        ];
                    }
                }

                $roomsList = collect($roomsList)->sortBy([
                    ['is_full', 'asc'],
                    ['occupied_count', 'desc'],
                    ['capacity', 'asc'],
                    ['room_number', 'asc'],
                ])->values()->all();

                $totalRooms = count($roomsList);
                $totalBeds  = array_sum(array_column($roomsList, 'capacity'));

                // تم التعديل هنا: جلب المسافرين الـ shared فقط
                $unassignedMales = $allpeopleintrip
                    ->whereNull('trip_room_id')
                    ->where('gender', 'male')
                    ->where('room_type', 'shared')
                    ->filter(function ($seat) {
                        return $seat->room_type !== 'blocked' && !str_contains($seat->passenger_name ?? '', 'مغلق');
                    })
                    ->values();

                // تم التعديل هنا: جلب المسافرات الـ shared فقط
                $unassignedFemales = $allpeopleintrip
                    ->whereNull('trip_room_id')
                    ->where('gender', 'female')
                    ->where('room_type', 'shared')
                    ->filter(function ($seat) {
                        return $seat->room_type !== 'blocked' && !str_contains($seat->passenger_name ?? '', 'مغلق');
                    })
                    ->values();

                // نفس معيار الغرف (نزلاء فعليون فقط) حتى لا تتضارب الأرقام مع عدّاد كل غرفة
                $occupiedBeds  = (int) collect($roomsList)->sum('occupied_count');
                $availableBeds = max(0, $totalBeds - $occupiedBeds);
            }
        }

        $nonSharedMales = $allpeopleintrip->where('gender', 'male')->where('room_type', '!=', 'shared')->count();
        $nonSharedFemales = $allpeopleintrip->where('gender', 'female')->where('room_type', '!=', 'shared')->count();

        return view("agency.bookings.rooms", compact(
            'trips',
            'selectedTripId',
            'unassignedMales',
            'unassignedFemales',
            'nonSharedMales',
            'nonSharedFemales',
            'allpeopleintrip',
            'roomsList',
            'totalRooms',
            'totalBeds',
            'occupiedBeds',
            'availableBeds'
        ));
    }

    public function assignPassenger(Request $request)
    {
        $agencyId = $this->requireAgencyId();

        $v = $request->validate([
            'booking_seat_id' => 'required|integer',
            'trip_room_id'    => 'required|string|max:50',
            'trip_id'         => 'required|integer',
        ]);

        $trip = Trip::where('id', $v['trip_id'])->where('agency_id', $agencyId)->firstOrFail();

        try {
            $seat = DB::transaction(function () use ($v, $trip) {
                $seat = BookingSeat::where('id', $v['booking_seat_id'])
                    ->where('trip_id', $trip->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($seat->trip_room_id) {
                    throw new \RuntimeException('هذا المسافر مسكّن بالفعل في غرفة.');
                }
                if ($seat->room_type === 'blocked' || $this->seatIsExtra($seat) || !$this->seatIsShared($seat)) {
                    throw new \RuntimeException('لا يمكن تسكين هذا المقعد في غرفة مشتركة.');
                }

                $room         = $this->resolveSharedRoom($trip, (string) $v['trip_room_id']);
                $roomCapacity = self::ROOM_CAP[$room->room_type] ?? 1;

                // السعة تُحسب بالنزلاء الفعليين (نفس معيار صفحة التسكين) وبقفل لمنع تجاوزها بطلبين متزامنين
                $occupied = BookingSeat::where('trip_id', $trip->id)
                    ->where('trip_room_id', $room->id)
                    ->lockForUpdate()
                    ->get()
                    ->filter(fn($s) => $s->isActualGuest())
                    ->count();

                if ($occupied >= $roomCapacity) {
                    throw new \RuntimeException('عذراً، هذه الغرفة ممتلئة بالكامل ولن تستوعب أسرة إضافية!');
                }

                $seat->trip_room_id = $room->id;
                $seat->save();

                Audit::record(
                    'rooms',
                    'assign',
                    "تسكين ({$seat->passenger_name}) في الغرفة " . ($room->room_number ?: $room->room_uid) . " - حجز #{$seat->booking_id}.",
                    ['trip_id' => $trip->id, 'booking_id' => $seat->booking_id]
                );

                return $seat;
            });
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', "تمت عملية تسكين المسافر ({$seat->passenger_name}) بنجاح وتحديث المخطط الفندقي للرحلة.");
    }

    public function removePassenger(Request $request)
    {
        $agencyId = $this->requireAgencyId();

        $v = $request->validate(['booking_seat_id' => 'required|integer']);

        $seat = BookingSeat::findOrFail($v['booking_seat_id']);
        $trip = Trip::where('id', $seat->trip_id)->where('agency_id', $agencyId)->firstOrFail();

        $seat->trip_room_id = null;
        $seat->save();

        Audit::record(
            'rooms',
            'remove',
            "إخراج ({$seat->passenger_name}) من غرفته وإعادته للانتظار - حجز #{$seat->booking_id}.",
            ['trip_id' => $trip->id, 'booking_id' => $seat->booking_id]
        );

        return redirect()->back()->with('success', 'تم إخراج المسافر من الغرفة وإعادته لقائمة الانتظار.');
    }
    private const ROOM_CAP = ['single' => 1, 'double' => 2, 'triple' => 3, 'quad' => 4];

    private function seatIsShared(BookingSeat $s): bool
    {
        $rt = mb_strtolower(trim((string) $s->room_type));
        return $rt === 'shared' || str_contains($rt, 'مشترك') || str_contains($rt, 'مشاركة') || !empty($s->shared_room_type);
    }

    private function seatIsExtra(BookingSeat $s): bool
    {
        return (bool) ($s->is_extra ?? false) || filled($s->parent_seat_id) || $s->room_type === 'additional';
    }

    /** نفس منطق الـ Blade: يثبّت أرقام الغرف (double_1, double_2...) حتى يصبح التجميع ثابتاً بعد النقل */
    private function ensureRoomSuffixes(int $tripId, int $bookingId, string $base): void
    {
        $cap = self::ROOM_CAP[$base] ?? 1;

        $seats = BookingSeat::where('trip_id', $tripId)
            ->where('booking_id', $bookingId)
            ->where('room_type', 'like', $base . '%')
            ->orderBy('id')->get()
            ->reject(fn($s) => $this->seatIsExtra($s))->values();

        if ($seats->isEmpty()) return;

        $by   = $seats->groupBy(fn($s) => explode('_', (string) $s->room_type, 2)[1] ?? '');
        $need = (int) ceil($seats->count() / $cap);
        $ok   = !$by->has('') && $by->count() === $need && $by->every(fn($g) => $g->count() <= $cap);
        if ($ok) return;

        foreach ($seats->chunk($cap)->values() as $i => $chunk) {
            foreach ($chunk as $s) {
                $s->room_type = $base . '_' . ($i + 1);
                $s->save();
            }
        }
    }

    private function resolveSharedRoom(Trip $trip, string $uid): TripRoom
    {
        if (ctype_digit($uid)) {
            return TripRoom::where('id', $uid)->where('trip_id', $trip->id)->firstOrFail();
        }
        if (!preg_match('/^room_(\d+)_(\d+)$/', $uid, $m)) {
            throw new \RuntimeException('معرف الغرفة غير صالح.');
        }
        $type   = [1 => 'single', 2 => 'double', 3 => 'triple', 4 => 'quad'][(int) $m[1]] ?? null;
        $number = (int) $m[2];

        // نتأكد أن رقم الغرفة ضمن غرف الرحلة فعلاً (لا ننشئ غرفاً وهمية بمعرّفات عشوائية)
        $roomOptions = $this->asArray($trip->room_options);
        $max         = $type ? (int) ($roomOptions[$type]['count'] ?? 0) : 0;
        if (!$type || $number < 1 || $number > $max) {
            throw new \RuntimeException('الغرفة المختارة غير موجودة في هذه الرحلة.');
        }

        return TripRoom::firstOrCreate(
            ['trip_id' => $trip->id, 'room_uid' => $uid],
            ['room_type' => $type, 'room_number' => $number]
        );
    }

    public function movePassenger(Request $request)
    {
        $d = $request->validate([
            'trip_id'         => 'required|integer',
            'seat_id'         => 'required|integer',
            'mode'            => 'required|in:swap,move',
            'target_seat_id'  => 'nullable|integer',   // للتبديل
            'target_room_uid' => 'nullable|string',    // للنقل لغرفة مشتركة
            'anchor_seat_id'  => 'nullable|integer',   // للنقل لغرفة خاصة (أي مسافر فيها)
        ]);

        $trip = $this->ownedTrip($d['trip_id']);
        $log  = '';

        try {
            DB::transaction(function () use ($d, $trip, &$log) {
                $find = fn($id) => BookingSeat::where('trip_id', $trip->id)->lockForUpdate()->findOrFail($id);

                $a = $find($d['seat_id']);
                if ($a->room_type === 'blocked' || $this->seatIsExtra($a)) {
                    throw new \RuntimeException('لا يمكن نقل هذا المقعد.');
                }
                $aShared = $this->seatIsShared($a);

                /* ---------------- تبديل ---------------- */
                if ($d['mode'] === 'swap') {
                    $b = $find($d['target_seat_id'] ?? 0);

                    if ($a->id === $b->id || $b->room_type === 'blocked' || $this->seatIsExtra($b)) {
                        throw new \RuntimeException('اختيار غير صالح للتبديل.');
                    }
                    if ($aShared !== $this->seatIsShared($b)) {
                        throw new \RuntimeException('لا يمكن التبديل بين غرفة مشتركة وغرفة خاصة.');
                    }

                    if ($aShared) {
                        if (!$a->trip_room_id || !$b->trip_room_id) {
                            throw new \RuntimeException('التبديل متاح بين مسافرين مسكّنين فقط.');
                        }
                        if ($a->trip_room_id == $b->trip_room_id) {
                            throw new \RuntimeException('المسافران في نفس الغرفة.');
                        }
                        [$a->trip_room_id, $b->trip_room_id] = [$b->trip_room_id, $a->trip_room_id];
                    } else {
                        if ($a->booking_id != $b->booking_id) {
                            throw new \RuntimeException('التبديل بين الغرف الخاصة متاح داخل نفس الحجز فقط.');
                        }
                        $baseA = explode('_', (string) $a->room_type)[0];
                        $baseB = explode('_', (string) $b->room_type)[0];

                        $this->ensureRoomSuffixes($trip->id, $a->booking_id, $baseA);
                        if ($baseB !== $baseA) {
                            $this->ensureRoomSuffixes($trip->id, $a->booking_id, $baseB);
                        }

                        $a->refresh();
                        $b->refresh();
                        if ($a->room_type === $b->room_type) {
                            throw new \RuntimeException('المسافران في نفس الغرفة.');
                        }
                        [$a->room_type, $b->room_type]       = [$b->room_type, $a->room_type];
                        [$a->trip_room_id, $b->trip_room_id] = [$b->trip_room_id, $a->trip_room_id];
                    }

                    $a->save();
                    $b->save();
                    $log = "تبديل غرفة المسافر ({$a->passenger_name}) مع ({$b->passenger_name}).";
                    return;
                }

                /* ---------------- نقل ---------------- */
                if ($aShared) {
                    $room = $this->resolveSharedRoom($trip, (string) ($d['target_room_uid'] ?? ''));
                    if ($a->trip_room_id == $room->id) {
                        throw new \RuntimeException('المسافر موجود بالفعل في هذه الغرفة.');
                    }
                    $cap   = self::ROOM_CAP[$room->room_type] ?? 1;
                    $taken = BookingSeat::where('trip_id', $trip->id)->where('trip_room_id', $room->id)
                        ->get()->filter(fn($s) => $s->isActualGuest())->count();
                    if ($taken >= $cap) {
                        throw new \RuntimeException('الغرفة المختارة ممتلئة.');
                    }
                    $a->trip_room_id = $room->id;
                    $a->save();
                    $log = "نقل المسافر ({$a->passenger_name}) إلى غرفة مشتركة أخرى.";
                    return;
                }

                $t = $find($d['anchor_seat_id'] ?? 0);
                if ($this->seatIsShared($t) || $a->booking_id != $t->booking_id) {
                    throw new \RuntimeException('النقل بين الغرف الخاصة متاح داخل نفس الحجز فقط.');
                }
                $base = explode('_', (string) $a->room_type)[0];
                if ($base !== explode('_', (string) $t->room_type)[0]) {
                    throw new \RuntimeException('النقل لغرفة من نوع مختلف يغيّر السعر؛ استخدم التبديل بدلاً منه.');
                }

                $this->ensureRoomSuffixes($trip->id, $a->booking_id, $base);
                $a->refresh();
                $t->refresh();

                if ($a->room_type === $t->room_type) {
                    throw new \RuntimeException('المسافر موجود بالفعل في هذه الغرفة.');
                }
                $cap   = self::ROOM_CAP[$base] ?? 1;
                $taken = BookingSeat::where('trip_id', $trip->id)->where('booking_id', $a->booking_id)
                    ->where('room_type', $t->room_type)->get()
                    ->reject(fn($s) => $this->seatIsExtra($s))->count();
                if ($taken >= $cap) {
                    throw new \RuntimeException('الغرفة المختارة ممتلئة.');
                }

                $a->room_type    = $t->room_type;
                $a->trip_room_id = $t->trip_room_id;
                $a->save();
                $log = "نقل المسافر ({$a->passenger_name}) إلى غرفة أخرى في نفس الحجز #{$a->booking_id}.";
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        try {
            Audit::record('rooms', 'move', $log, ['trip_id' => $trip->id]);
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', 'تم تحديث توزيع الغرف بنجاح.');
    }

    // =========================================================================
    // 5. AGENCY RESOURCES (إدارة السائقين، المركبات، والحسابات البنكية)
    // =========================================================================

    public function storeDriver(Request $request)
    {
        $agencyId = $this->requireAgencyId();

        $validated = $request->validate([
            'name'                => 'required|string|max:255',
            'phone'               => 'required|string|max:20',
            'national_id'         => 'required|string|unique:drivers,national_id|max:20',
            'license_number'      => 'required|string|max:30',
            'license_expiry_date' => 'required|date',
        ]);

        $limits = app(\App\Services\SubscriptionService::class);
        $error  = $limits->limitError(
            \App\Models\Agency\Agency::findOrFail($agencyId),
            'max_drivers',
            Driver::where('agency_id', $agencyId)->count(),
            'السائقين'
        );
        if ($error) {
            return back()->withInput()->with('error', $error);
        }

        $driver = Driver::create([
            'agency_id'           => $agencyId,
            'name'                => strip_tags($validated['name']),
            'phone'               => $validated['phone'],
            'national_id'         => $validated['national_id'],
            'license_number'      => $validated['license_number'],
            'license_expiry_date' => $validated['license_expiry_date'],
            'status'              => 'available',
        ]);
        Audit::record('resources', 'create', "إضافة كابتن ({$driver->name}) - هوية {$driver->national_id}.");


        return redirect()->back()->with('success', 'تم تسجيل الكابتن الجديد بنجاح وانضمامه لطاقم القيادة! 🎉');
    }

    public function storeVehicle(Request $request)
    {
        $agencyId = $this->requireAgencyId();

        $validated = $request->validate([
            'type'          => 'required|in:bus,flight',
            'plate_number'  => 'required|string|unique:vehicles,plate_number|max:30',
            'total_seats'   => 'required|integer|min:1|max:100',
            'vehicle_model' => 'required|string|max:255',
            'check_date'    => 'nullable|date',
        ]);

        $limits = app(\App\Services\SubscriptionService::class);
        $error  = $limits->limitError(
            \App\Models\Agency\Agency::findOrFail($agencyId),
            'max_vehicles',
            Vehicle::where('agency_id', $agencyId)->count(),
            'المركبات'
        );
        if ($error) {
            return back()->withInput()->with('error', $error);
        }

        $vehicle = Vehicle::create([
            'agency_id'     => $agencyId,
            'type'          => $validated['type'],
            'plate_number'  => $validated['plate_number'],
            'total_seats'   => $validated['total_seats'],
            'vehicle_model' => strip_tags($validated['vehicle_model']),
            'check_date'    => $validated['check_date'] ?? null,   // المفتاح غير موجود إن لم يُرسل الحقل
            'status'        => 'active',
        ]);
        Audit::record('resources', 'create', "إضافة مركبة ({$vehicle->plate_number}) - {$vehicle->vehicle_model}.");


        return redirect()->back()->with('success', 'تم إضافة المركبة الجديدة وتثبيتها في أسطول المنصة بنجاح! 🚀');
    }

    public function storeBank(Request $request)
    {
        // الحسابات البنكية يتحول إليها تحويلات العملاء: لمالك الوكالة فقط وليس للموظفين
        $this->requireOwner();

        $request->merge(['iban' => $this->normalizeIban($request->input('iban'))]);

        $request->validate([
            'bank_name'      => 'required|string|max:255',
            'account_number' => 'nullable|string|max:35',
            'iban'           => ['required', 'string', 'regex:/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/'],
            'qr_code'        => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $imagePath = null;
        if ($request->hasFile('qr_code')) {
            $imagePath = $request->file('qr_code')->store('banks_qr', 'public');
        }

        $bank = AgencyBankAccount::create([
            'agency_id'      => $this->requireAgencyId(),
            'bank_name'      => strip_tags($request->bank_name),
            'account_number' => $request->account_number,
            'iban'           => $request->iban,
            'qr_code'        => $imagePath,
            'is_active'      => true,
        ]);
        Audit::record('resources', 'create', "إضافة حساب بنكي ({$bank->bank_name}).");

        return redirect()->back()->with('success', 'تم إضافة الحساب البنكي بنجاح ✅');
    }

    // =========================================================================
    // 6. REPORTS & LOGS (التقارير المالية والتدقيق الحسابي)
    // =========================================================================

    public function reports(Request $request)
    {
        $agencyId = $this->requireAgencyId();
        $range = $request->string('range', 'month')->toString();
        // الحجوزات التي تُحتسب إيراداً (كانت بعض الأرقام تعدّ confirmed فقط وتتجاهل approved/completed)
        $revenueStatuses = ['approved', 'confirmed', 'completed'];

        // ================= 1. استعلام الحجوزات حسب الفترة =================
        $dateQuery = Booking::whereHas('trip', function ($q) use ($agencyId) {
            $q->where('agency_id', $agencyId);
        });

        if ($range == 'week') {
            $dateQuery->where('created_at', '>=', now()->subDays(7));
        } elseif ($range == 'month') {
            $dateQuery->where('created_at', '>=', now()->subDays(30));
        }

        // ================= 2. استعلام التقييمات حسب الفترة =================
        $agencyRatingQuery = AgencyRating::where('agency_id', $agencyId);
        if ($range == 'week') {
            $agencyRatingQuery->where('created_at', '>=', now()->subDays(7));
        } elseif ($range == 'month') {
            $agencyRatingQuery->where('created_at', '>=', now()->subDays(30));
        }

        // حساب متوسط التقييم العام للفترة مع إهمال الحقول الخالية NULL
        $ratingsList = $agencyRatingQuery->get();
        $avgRating = $ratingsList->avg(function ($rating) {
            $scores = array_filter([
                $rating->transport_rating,
                $rating->staff_rating,
                $rating->organization_rating,
                $rating->price_value_rating,
                $rating->services_rating,
                $rating->accommodation_rating,
                $rating->meals_rating,
            ], fn($val) => !is_null($val) && $val > 0);

            return count($scores) > 0 ? array_sum($scores) / count($scores) : null;
        });

        // ================= 3. جلب السائقين والمركبات والكادر =================
        $drivers  = Driver::where('agency_id', $agencyId)->get();
        $vehicles = Vehicle::where('agency_id', $agencyId)->get();
        // جلب الكادر التابع للوكالة
        $staffMembers = Staff::where('agency_id', $agencyId)->get();
        // ================= 4. تجميع الإحصائيات الشاملة =================
        $stats = (object)[
            'total_revenue'       => (clone $dateQuery)->whereIn('status', $revenueStatuses)->sum('total_amount'),
            'net_revenue'         => (clone $dateQuery)->whereIn('status', $revenueStatuses)->sum('agency_amount'),
            'total_bookings'      => BookingSeat::whereIn('booking_id', (clone $dateQuery)->whereIn('status', $revenueStatuses)->select('id'))->count(),
            'pending_amount'      => (clone $dateQuery)->where('status', 'pending')->sum('total_amount'),
            'compliance_rate'     => 100,
            'average_rating'      => number_format($avgRating ?? 0, 1),

            // إحصائيات السائقين والمركبات
            'total_drivers'       => $drivers->count(),
            'active_drivers'      => $drivers->whereIn('status', ['active', 'available'])->count(),
            'total_vehicles'      => $vehicles->count(),
            'active_vehicles'     => $vehicles->where('status', 'active')->count(),
            'total_vehicle_seats' => $vehicles->sum('total_seats'),
        ];

        // ================= 5. جلب الرحلات الأخيرة وتقييماتها ومواردها =================
        // تم إضافة (driver, vehicle, staff) لتقليل عدد الاستعلامات داخل العرض
        $tripsQuery = Trip::where('agency_id', $agencyId)
            ->where('status', '!=', 'merged')
            ->with(['ratings.user', 'bookings.bookingSeats', 'driver', 'vehicle', 'staff']);
        if ($range == 'week') {
            $tripsQuery->where('created_at', '>=', now()->subDays(7));
        } elseif ($range == 'month') {
            $tripsQuery->where('created_at', '>=', now()->subDays(30));
        }

        $recent_transactions = $tripsQuery->latest()->take(10)->get()->map(function ($trip) use ($revenueStatuses) {
            $ratings = $trip->ratings;

            // حساب صافي المستحق للوكالة المباشر من الحجوزات المقبولة/المؤكدة
            $agencyAmountSum = $trip->bookings
                ->whereIn('status', $revenueStatuses)
                ->sum('agency_amount');

            $avgRating = $ratings->avg(function ($r) {
                $scores = array_filter([
                    $r->transport_rating,
                    $r->staff_rating,
                    $r->organization_rating,
                    $r->price_value_rating,
                    $r->services_rating,
                    $r->accommodation_rating,
                    $r->meals_rating
                ], fn($val) => !is_null($val) && $val > 0);

                return count($scores) > 0 ? array_sum($scores) / count($scores) : null;
            });
            $excluded = ['cancelled', 'requestc'];

            // ===== تقرير العملاء: اسم العميل + رقم التواصل + التابعين معه =====
            $customers = $trip->bookings
                ->reject(fn($b) => in_array(strtolower((string) $b->status), array_merge($excluded, ['locked'])))
                ->map(function ($b) {
                    $owner = trim((string) $b->customer_name);

                    $companions = $b->bookingSeats
                        ->filter(fn($s) => empty($s->parent_seat_id) && !($s->is_extra ?? 0))
                        ->pluck('passenger_name')
                        ->map(fn($n) => trim(str_replace('(مقعد إضافي)', '', (string) $n)))
                        ->filter(fn($n) => $n !== '' && $n !== $owner)
                        ->unique()
                        ->values()
                        ->all();

                    return [
                        'booking_id' => $b->id,
                        'name'       => $owner ?: '---',
                        'phone'      => $b->customer_phone ?: '---',
                        'companions' => $companions,
                    ];
                })->values();

            // ===== خريطة المقاعد للكروكي =====
            $seatMap = [];
            foreach ($trip->bookings as $b) {
                $st = strtolower((string) $b->status);
                if (in_array($st, $excluded)) continue;

                foreach ($b->bookingSeats as $s) {
                    $raw  = $s->seat_number;
                    $nums = is_array($raw) ? $raw : [trim((string) $raw, '[]" ')];
                    $pName = trim(str_replace('(مقعد إضافي)', '', (string) ($s->passenger_name ?? $b->customer_name)));

                    $isLocked = $st === 'locked'
                        || in_array($s->room_type, ['blocked', 'closed'], true)
                        || str_contains($pName, 'مغلق');

                    foreach ($nums as $n) {
                        $n = trim((string) $n);
                        if ($n === '' || str_starts_with(strtoupper($n), 'H')) continue;

                        $seatMap[$n] = [
                            'name'   => $pName,
                            'gender' => strtolower((string) ($s->gender ?? 'male')),
                            'locked' => $isLocked,
                        ];
                    }
                }
            }



            return [
                'id'             => $trip->id,
                'type'           => $trip->title ?? 'رحلة نقل',
                'departure_at'   => $trip->departure_at ? $trip->departure_at->format('Y-m-d') : $trip->created_at->format('Y-m-d'),
                // استبعاد الملغاة/المقفلة: الإلغاء لا يصفّر total_amount فكانت تُحتسب ضمن المبيعات
                'amount'         => $trip->bookings
                    ->reject(fn($b) => in_array(strtolower((string) $b->status), ['cancelled', 'requestc', 'locked'], true))
                    ->sum('total_amount'),
                'agency_amount'  => $agencyAmountSum,
                'ratings_count'  => $ratings->count(),
                'average_rating' => round($avgRating ?? 0, 1),
                'ratings'        => $ratings,
                'driver'         => $trip->driver,
                'vehicle'        => $trip->vehicle,
                'staff'          => $trip->staff,
                'raw_trip'       => $trip,
                'customers'      => $customers,
                'seat_map'       => $seatMap,
            ];
        });

        // ================= 6. بيانات الرسم البياني =================
        $chartTrips = Trip::where('agency_id', $agencyId)
            ->where('status', '!=', 'merged')
            ->latest()
            ->take(6)
            ->get();
        $chartLabels = $chartTrips->pluck('title')->toArray();
        $chartSoldData = [];
        $chartTotalData = [];

        foreach ($chartTrips as $trip) {
            $sold = Booking::where('trip_id', $trip->id)->whereIn('status', $revenueStatuses)
                ->withCount('bookingSeats')->get()->sum('booking_seats_count');
            $chartSoldData[] = $sold ?: 0;
            $chartTotalData[] = $trip->bus_seats ?? $trip->total_seats ?? 50;
        }

        $mergeTargets = Trip::where('agency_id', $agencyId)
            ->where('is_template', false)->where('status', '!=', 'merged')
            ->orderByDesc('departure_at')->get(['id', 'title', 'departure_at', 'available_seats']);

        // ================= 7. إرجاع العرض ومشاركة المتغيرات =================
        return view('agency.trips.reports', compact(
            'stats',
            'recent_transactions',
            'chartLabels',
            'chartSoldData',
            'chartTotalData',
            'range',
            'drivers',
            'vehicles',
            'staffMembers',
            'mergeTargets'

        ));
    }
    private function asArray($v): array
    {
        if (is_array($v)) return $v;
        // يفك حتى القيم المرمّزة JSON مرتين (سجلات قديمة)
        for ($i = 0; $i < 2 && is_string($v); $i++) {
            $v = json_decode($v, true);
        }
        return is_array($v) ? $v : [];
    }
    private function seatKey($raw): string
    {
        if (is_array($raw)) $raw = implode('-', $raw);
        return trim((string) $raw, '[]" ');
    }

    /** مقاعد الرحلة المصدر التي ستنتقل (غير الملغاة)، الرئيسي قبل الإضافي */
    private function mergeSeats(Trip $source)
    {
        return BookingSeat::with('booking')
            ->where('trip_id', $source->id)
            ->whereHas('booking', fn($q) => $q->whereNotIn('status', ['cancelled', 'requestC', 'locked']))
            ->get()
            ->sortBy(fn($s) => [$s->booking_id, filled($s->parent_seat_id) ? 1 : 0, $s->id])
            ->values();
    }

    /** كل أرقام مقاعد الهدف الشاغرة */
    private function targetFreeSeats(Trip $target): array
    {
        $grid  = method_exists($target, 'seatGrid') ? $target->seatGrid() : [];
        $cells = collect($grid)->flatten()->filter(fn($c) => $c !== null && $c !== '')
            ->map(fn($c) => (string) $c)->values();

        if ($cells->isEmpty()) {
            $cells = collect(range(1, (int) $target->total_seats))->map(fn($n) => (string) $n);
        }

        $taken = BookingSeat::where('trip_id', $target->id)->get()
            ->map(fn($s) => $this->seatKey($s->seat_number))->all();

        return $cells->reject(fn($c) => in_array($c, $taken, true))->values()->all();
    }

    /** توزيع مقترح: يحافظ على نفس الرقم إن كان شاغراً، والباقي على أول شاغر */
    private function buildMergePlan(Trip $source, Trip $target): array
    {
        $seats = $this->mergeSeats($source);
        $free  = $this->targetFreeSeats($target);
        $plan  = [];

        // مرحلة 1: نفس الرقم
        foreach ($seats as $s) {
            $k = $this->seatKey($s->seat_number);
            if (($i = array_search($k, $free, true)) !== false) {
                $plan[$s->id] = $k;
                array_splice($free, $i, 1);
            }
        }
        // مرحلة 2: الباقي على أول شاغر
        foreach ($seats as $s) {
            if (!isset($plan[$s->id])) {
                $plan[$s->id] = array_shift($free);   // null إذا ما كفت
            }
        }

        return [
            'ok'    => $seats->count() <= count($this->targetFreeSeats($target)),
            'free'  => $this->targetFreeSeats($target),
            'seats' => $seats->map(fn($s) => [
                'id'        => $s->id,
                'name'      => $s->passenger_name,
                'old_seat'  => $this->seatKey($s->seat_number),
                'new_seat'  => $plan[$s->id],
                'booking'   => $s->booking_id,
                'extra'     => filled($s->parent_seat_id),
            ])->values(),
        ];
    }

    public function mergePreview(Request $request)
    {
        $d = $request->validate([
            'source_trip_id' => 'required|integer|different:target_trip_id',
            'target_trip_id' => 'required|integer',
        ]);

        return response()->json($this->buildMergePlan(
            $this->ownedTrip($d['source_trip_id']),
            $this->ownedTrip($d['target_trip_id'])
        ));
    }

    public function mergeTrips(Request $request)
    {
        $d = $request->validate([
            'source_trip_id' => 'required|integer|different:target_trip_id',
            'target_trip_id' => 'required|integer',
            'seat_map'       => 'required|array|min:1',   // [seat_id => new_seat_number]
            'seat_map.*'     => ['required', 'regex:/^[A-Za-z0-9_\-]{1,10}$/'],
        ]);

        $this->ownedTrip($d['source_trip_id']);
        $this->ownedTrip($d['target_trip_id']);

        try {
            DB::transaction(function () use ($d) {
                $source = Trip::lockForUpdate()->findOrFail($d['source_trip_id']);
                $target = Trip::lockForUpdate()->findOrFail($d['target_trip_id']);

                if ($source->status === 'merged' || $target->status === 'merged') {
                    throw new \RuntimeException('إحدى الرحلتين مدموجة مسبقاً.');
                }

                $seats = $this->mergeSeats($source);
                if ($seats->isEmpty()) throw new \RuntimeException('لا يوجد ركاب لنقلهم.');
                if ($seats->count() > (int) $target->available_seats) {
                    throw new \RuntimeException('عدد المقاعد المتاحة في الرحلة الهدف لا يكفي لنقل جميع الركاب.');
                }

                // --- التحقق من الأرقام الجديدة ---
                $free = $this->targetFreeSeats($target);
                $new  = [];
                foreach ($seats as $s) {
                    $n = isset($d['seat_map'][$s->id]) ? trim((string) $d['seat_map'][$s->id]) : '';
                    if ($n === '') throw new \RuntimeException("حدد مقعداً للمسافر ({$s->passenger_name}).");
                    if (!in_array($n, $free, true)) throw new \RuntimeException("المقعد {$n} غير متاح في الرحلة الهدف.");
                    if (isset($new[$n])) throw new \RuntimeException("المقعد {$n} مكرر.");
                    $new[$n] = $s->id;
                }

                // --- مخزون الغرف: يرجع في المصدر وينخصم من الهدف ---
                $srcRooms = $this->asArray($source->room_options);
                $tgtRooms = $this->asArray($target->room_options);
                $bookingIds = $seats->pluck('booking_id')->unique();

                foreach (Booking::whereIn('id', $bookingIds)->get() as $b) {
                    $q = $this->asArray($b->room_quantities);
                    foreach ($q as $type => $qty) {
                        $qty = (int) $qty;
                        if ($qty <= 0) continue;
                        $have = (int) ($tgtRooms[$type]['count'] ?? 0);
                        if ($have < $qty) {
                            throw new \RuntimeException("غرف ({$type}) في الرحلة الهدف لا تكفي للحجز #{$b->id}.");
                        }
                        $tgtRooms[$type]['count'] = $have - $qty;
                        if (isset($srcRooms[$type])) {
                            $srcRooms[$type]['count'] = (int) ($srcRooms[$type]['count'] ?? 0) + $qty;
                        }
                    }
                }

                // --- نقل المقاعد + إعادة الـ QR ---
                foreach ($seats as $s) {
                    $n = trim((string) $d['seat_map'][$s->id]);

                    if ($s->qr_code_path && Storage::disk('public')->exists($s->qr_code_path)) {
                        Storage::disk('public')->delete($s->qr_code_path);
                    }

                    $s->update([
                        'trip_id'      => $target->id,
                        'seat_number'  => $n,
                        'trip_room_id' => null,   // الغرف المشتركة تُعاد تسكينها من صفحة الغرف
                    ]);

                    $payload = [
                        'ticket_no'  => 'TKT-' . $s->id,
                        'booking_no' => 'BK-' . $s->booking_id,
                        'trip'       => $target->title ?? $target->id,
                        'seat'       => $n,
                        'passenger'  => $s->passenger_name,
                        'id_number'  => $this->maskNationalId($s->passenger_national_id),
                        'date'       => $target->departure_at ? Carbon::parse($target->departure_at)->format('Y-m-d') : now()->format('Y-m-d'),
                    ];
                    $svg  = QrCode::format('svg')->encoding('UTF-8')->size(300)
                        ->generate(json_encode($payload, JSON_UNESCAPED_UNICODE));
                    $path = 'qrcodes/bookings/' . $s->booking_id . '/ticket_' . $s->id . '_' . Str::random(16) . '.svg';
                    Storage::disk('public')->put($path, $svg);
                    $s->update(['qr_code_path' => $path]);
                }

                Booking::whereIn('id', $bookingIds)->update(['trip_id' => $target->id]);

                // --- السعات والحالة ---
                $count = $seats->count();
                $target->room_options     = $tgtRooms;
                $target->available_seats -= $count;
                $target->save();

                $source->room_options     = $srcRooms;
                $source->available_seats = min((int) $source->total_seats, (int) $source->available_seats + $count);
                $source->status           = 'merged';
                $source->save();

                AuditLog::create([
                    'agency_id'      => $this->getAgencyId(),
                    'trip_id'        => $target->id,
                    'action_type'    => 'update',
                    'category'       => 'booking',
                    'amount_changed' => 0,
                    'seats_changed'  => $count,
                    'description'    => "دمج رحلة ({$source->title}) في ({$target->title}) ونقل {$count} مقعد من {$bookingIds->count()} حجز.",
                    'operator_name'  => $this->getOperatorName(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'تم دمج الرحلتين. لا تنسَ إبلاغ العملاء وإعادة تسكين الغرف المشتركة.');
    }

    // استبدل الدالة القديمة بهذي داخل الكنترولر
    public function auditLogsIndex(Request $request)
    {
        $request->validate([
            'search'      => 'nullable|string|max:100',
            'category'    => 'nullable|string|max:50',
            'action_type' => 'nullable|string|max:50',
            'operator'    => 'nullable|string|max:150',
            'trip_id'     => 'nullable|integer',
            'booking'     => 'nullable|integer',
            'from'        => 'nullable|date',
            'to'          => 'nullable|date',
        ]);

        $agencyId   = $this->requireAgencyId();
        $base       = AuditLog::where('agency_id', $agencyId);
        $query      = clone $base;
        $hasBooking = Schema::hasColumn('audit_logs', 'booking_id');
        $legacy     = config('audit.legacy_categories', []);

        if ($request->filled('search')) {
            $s    = trim($request->search);
            $like = '%' . $this->likeEscape($s) . '%';

            // "#120" = الحجز 120 بالضبط (بدون ما يطلع #1200)
            if ($hasBooking && preg_match('/^#(\d+)$/', $s, $m)) {
                $query->where('booking_id', $m[1]);
            } else {
                $query->where(function ($q) use ($s, $like, $hasBooking) {
                    $q->where('description', 'like', $like)
                        ->orWhere('operator_name', 'like', $like);

                    if ($hasBooking && ctype_digit($s)) {
                        $q->orWhere('booking_id', $s);
                    }
                });
            }
        }

        if ($hasBooking && $request->filled('booking')) $query->where('booking_id', $request->booking);
        if ($request->filled('action_type')) $query->where('action_type', $request->action_type);
        if ($request->filled('trip_id'))     $query->where('trip_id', $request->trip_id);
        if ($request->filled('operator'))    $query->where('operator_name', $request->operator);
        if ($request->filled('from'))        $query->whereDate('created_at', '>=', $request->from);
        if ($request->filled('to'))          $query->whereDate('created_at', '<=', $request->to);

        // العدّادات تتأثر بكل الفلاتر ما عدا التصنيف نفسه
        $categoryCounts = (clone $query)->selectRaw('category, COUNT(*) as c')
            ->groupBy('category')->get()
            ->groupBy(fn($r) => $legacy[$r->category] ?? ($r->category ?: 'system'))
            ->map(fn($rows) => $rows->sum('c'))
            ->sortDesc();

        if ($request->filled('category')) {
            $cat  = $legacy[$request->category] ?? $request->category;
            $keys = array_merge([$cat], array_keys($legacy, $cat));

            $query->where(function ($q) use ($cat, $keys) {
                $q->whereIn('category', $keys);
                if ($cat === 'system') {
                    $q->orWhereNull('category')->orWhere('category', '');
                }
            });
        }

        $totals = (clone $query)->selectRaw('
            COALESCE(SUM(CASE WHEN amount_changed > 0 THEN amount_changed ELSE 0 END), 0) as money_in,
            COALESCE(SUM(CASE WHEN amount_changed < 0 THEN amount_changed ELSE 0 END), 0) as money_out,
            COALESCE(SUM(seats_changed), 0) as seats
        ')->first();

        $logs      = $query->with('trip:id,title')->latest()->latest('id')->paginate(20)->withQueryString();
        $operators = (clone $base)->whereNotNull('operator_name')->distinct()->orderBy('operator_name')->pluck('operator_name');
        $trips     = Trip::where('agency_id', $agencyId)->select('id', 'title')->latest()->get();

        return view('agency.reports.audit', compact('logs', 'totals', 'trips', 'categoryCounts', 'operators'));
    }
}