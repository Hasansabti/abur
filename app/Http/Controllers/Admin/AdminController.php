<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Agency\Trip;
use App\Models\Agency\Agency;
use App\Models\Booking\Booking;
use App\Models\Agency\TripSeatLog;
use App\Models\Client\User;
use App\Models\Agency\AuditLog;

use Illuminate\Validation\Rule;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

use Illuminate\Support\Facades\Log;


use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function index()
    {
        // 1. جلب بيانات بطاقات الإحصائيات
        $totalSales = Booking::where('payment_status', 'paid')->sum('total_amount');

        // آخر 20 عملية إزاحة مقاعد (تُستخدم في صندوق الإشعارات)
        $seatLogs = TripSeatLog::with('trip')->latest()->take(20)->get();

        $activeAgenciesCount = Agency::where('status', 'active')->count();
        $pendingAgenciesCount = Agency::where('status', 'pending')->count();

        // تنبيه: تأكد أن اسم الحقل في جدول الرحلات هو departure_at وليس start_date
        $pendingTripsCount = Trip::where('status', 'pending')->whereNull('recurrence_parent_id')->count();
        $activeTripsCount  = Trip::where('status', 'active')->where('is_template', false)->where('departure_at', '>=', now())->count();


        $onlineUsersCount = User::count();

        // 2. جلب القوائم بانتظار الاعتماد
        $pendingTrips = Trip::with(['agency', 'driver', 'vehicle'])
            ->withCount('occurrences')
            ->whereIn('status', ['published', 'pending'])
            ->whereNull('recurrence_parent_id')
            ->latest()->get();
        // الوكالات المعلقة مع عدد رحلاتها (لعرضها كاملة في نافذة المراجعة)
        $pendingAgencies = Agency::withCount('trips')->where('status', 'pending')->latest()->get();

        // المستخدمون المنتظرون لتوثيق الهوية (is_verified = 3) مع المرافقين وعدد الحجوزات
        $pendingUsers = User::with('companions')
            ->withCount('bookings')
            ->where('is_verified', 3)
            ->latest()
            ->get();

        // 3. صندوق إشعارات النظام
        $systemNotifications = $this->buildSystemNotifications(
            $pendingTrips,
            $pendingAgencies,
            $pendingUsers,
            $seatLogs
        );

        // تمرير كافة البيانات المتغيرة إلى صفحة الـ Blade
        return view('admin.dashboard', compact(
            'totalSales',
            'activeAgenciesCount',
            'pendingAgenciesCount',
            'activeTripsCount',
            'pendingTripsCount',
            'onlineUsersCount',
            'pendingTrips',
            'pendingAgencies',
            'pendingUsers',
            'seatLogs',
            'systemNotifications'
        ));
    }

    /**
     * تجميع إشعارات النظام الظاهرة في لوحة الإشراف.
     * level: action (يتطلب إجراء) | warning (تنبيه) | info (معلومة)
     * kind : agency | user | trip | null  (لتحديد وجهة زر "مراجعة")
     */
    private function buildSystemNotifications($pendingTrips, $pendingAgencies, $pendingUsers, $seatLogs)
    {
        $items = collect();

        // وكالات جديدة بانتظار التفعيل
        foreach ($pendingAgencies->take(5) as $agency) {
            $items->push([
                'key'     => 'agency-' . $agency->id,
                'kind'    => 'agency',
                'ref'     => $agency->id,
                'level'   => 'action',
                'icon'    => '🏢',
                'title'   => 'طلب انضمام وكالة جديدة',
                'message' => "الوكالة ({$agency->name}) بانتظار مراجعة بياناتها وتفعيلها.",
                'time'    => $agency->created_at,
            ]);
        }

        // طلبات توثيق الهوية
        foreach ($pendingUsers->take(5) as $user) {
            $items->push([
                'key'     => 'user-' . $user->id,
                'kind'    => 'user',
                'ref'     => $user->id,
                'level'   => 'action',
                'icon'    => '🪪',
                'title'   => 'طلب توثيق هوية',
                'message' => "المسافر ({$user->name}) أرسل بياناته للتوثيق.",
                'time'    => $user->created_at,
            ]);
        }

        // رحلات بانتظار الاعتماد
        foreach ($pendingTrips->take(5) as $trip) {
            $items->push([
                'key'     => 'trip-' . $trip->id,
                'kind'    => 'trip',
                'ref'     => $trip->id,
                'level'   => 'action',
                'icon'    => '🚌',
                'title'   => 'رحلة بانتظار الاعتماد',
                'message' => "({$trip->title}) من وكالة " . ($trip->agency->name ?? 'غير معروفة') . '.',
                'time'    => $trip->created_at,
            ]);
        }

        // طلبات تحديث سجل تجاري معلقة
        $crPending = Agency::where(function ($q) {
            $q->where('cr_status', 'pending')
                ->orWhere('license_status', 'pending')
                ->orWhere('profile_status', 'pending');
        })
            ->where('status', '!=', 'pending')
            ->latest('updated_at')
            ->take(5)
            ->get();

        foreach ($crPending as $agency) {
            $items->push([
                'key'     => 'cr-pending-' . $agency->id,
                'kind'    => null,
                'ref'     => $agency->id,
                'level'   => 'warning',
                'icon'    => '📄',
                'title'   => 'طلب تحديث بيانات وكالة',
                'message' => "الوكالة ({$agency->name}) رفعت طلب تعديل بانتظار الاعتماد، راجعه من صفحة الوكالات.",
                'time'    => $agency->updated_at,
            ]);
        }

        // سجلات تجارية منتهية أو قاربت على الانتهاء (خلال 30 يوماً)
        $expiring = Agency::where('status', 'active')
            ->whereNotNull('cr_expiry_date')
            ->whereDate('cr_expiry_date', '<=', now()->addDays(30))
            ->orderBy('cr_expiry_date')
            ->take(5)
            ->get();

        foreach ($expiring as $agency) {
            $expiry = Carbon::parse($agency->cr_expiry_date)->startOfDay();
            $days = (int) now()->startOfDay()->diffInDays($expiry, false);

            $message = $days < 0
                ? "السجل التجاري للوكالة ({$agency->name}) منتهي منذ " . abs($days) . ' يوم.'
                : "السجل التجاري للوكالة ({$agency->name}) ينتهي خلال {$days} يوم.";

            $items->push([
                'key'     => 'cr-expiry-' . $agency->id,
                'kind'    => null,
                'ref'     => $agency->id,
                'level'   => 'warning',
                'icon'    => $days < 0 ? '⛔' : '⏳',
                'title'   => $days < 0 ? 'سجل تجاري منتهي' : 'سجل تجاري قارب على الانتهاء',
                'message' => $message,
                'time'    => null,
            ]);
        }

        // تعديلات الوكالات على بياناتها (آخر 7 أيام)
        $agencyEdits = AuditLog::where('category', 'agency_profile')
            ->where('created_at', '>=', now()->subDays(7))
            ->latest()
            ->take(5)
            ->get();

        foreach ($agencyEdits as $log) {
            $items->push([
                'key'     => 'agency-edit-' . $log->id,
                'kind'    => null,
                'ref'     => $log->agency_id,
                'level'   => 'info',
                'icon'    => '✏️',
                'title'   => 'تعديل بيانات وكالة',
                'message' => $log->description . ' (بواسطة: ' . $log->operator_name . ')',
                'time'    => $log->created_at,
            ]);
        }

        // آخر عمليات إزاحة المقاعد
        foreach ($seatLogs->take(3) as $log) {
            $items->push([
                'key'     => 'seatlog-' . $log->id,
                'kind'    => null,
                'ref'     => $log->id,
                'level'   => 'info',
                'icon'    => '🔄',
                'title'   => 'إزاحة مقعد تلقائية',
                'message' => "نقل ({$log->passenger_name}) من المقعد {$log->old_seat} إلى {$log->new_seat}"
                    . ($log->reason ? ' — ' . Str::limit($log->reason, 70) : ''),
                'time'    => $log->created_at,
            ]);
        }

        // حجوزات اليوم
        $todayBookings = Booking::whereDate('created_at', today())->count();
        if ($todayBookings > 0) {
            $items->push([
                'key'     => 'bookings-today',
                'kind'    => null,
                'ref'     => null,
                'level'   => 'info',
                'icon'    => '🎟️',
                'title'   => 'حركة الحجوزات اليوم',
                'message' => "تم تسجيل {$todayBookings} حجز جديد منذ بداية اليوم.",
                'time'    => null,
            ]);
        }

        return $items
            ->sortByDesc(fn($item) => ($item['time'] ?? now())->timestamp)
            ->values()
            ->take(20);
    }


    public function showEdit(Request $request)
    {
        $search = $request->input('search');

        $users = User::select(
            'id',
            'name',
            'email',
            'phone',
            'city',
            'gender',
            'national_id',
            'is_verified',
            'created_at'
        )
            // إضافة الفلترة عند وجود كلمة بحث
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('national_id', 'like', "%{$search}%");
                });
            })
            ->withCount(['bookings' => function ($query) {
                $query->where('status', 'completed');
            }])
            ->latest()
            ->paginate(10)
            ->withQueryString(); // مهمة جداً للحفاظ على كلمة البحث أثناء الانتقال بين صفحات الترقيم

        return view('admin.users.updUsers', compact('users'));
    }

    public function edit($id)
    {
        // إضافة with('companions') لجلب المرافقين مع المستخدم
        $user = User::with('companions')->select(
            'id',
            'name',
            'email',
            'phone',
            'birth_date',
            'city',
            'gender',
            'national_id',
            'is_verified'
        )->findOrFail($id);

        return view('admin.users.edit', compact('user'));
    }

    //تحديث بيانات المستخدم
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        // 1. تحديث قواعد التحقق لتشمل المرافقين
        $validatedData = $request->validate([
            'name'         => 'required|string|max:255',
            'email'        => 'required|email|max:255|unique:users,email,' . $user->id,
            'national_id'  => 'nullable|string|max:20|unique:users,national_id,' . $user->id,
            'phone'        => 'nullable|string|max:20',
            'birth_date'   => 'nullable|date',
            'city'         => 'nullable|string|max:255',
            'gender'       => 'required|in:male,female',
            'is_verified'  => 'required|in:0,1,2',
            'password'     => 'nullable|string|min:8|confirmed',

            // التحقق من بيانات المرافقين (إن وجدت)
            'companions'                 => 'nullable|array',
            'companions.*.name'          => 'required|string|max:255',
            'companions.*.national_id'   => 'nullable|string|max:20',
            'companions.*.birth_date'    => 'nullable|date',
            'companions.*.gender'        => 'required|in:male,female',
            'companions.*.relationship'  => 'nullable|string|max:255',
        ], [
            'email.unique'       => 'البريد الإلكتروني مستخدم بالفعل لنظام آخر.',
            'national_id.unique' => 'رقم الهوية الوطنية مسجل مسبقاً في النظام.',
            'password.min'       => 'يجب أن لا تقل كلمة المرور عن 8 رموز.',
            'password.confirmed' => 'تأكيد كلمة المرور غير متطابق.',
        ]);

        // معالجة كلمة المرور
        if ($request->filled('password')) {
            $validatedData['password'] = Hash::make($request->password);
        } else {
            unset($validatedData['password']);
        }

        // 2. تحديث بيانات المستخدم الأساسية
        $user->update($validatedData);

        // 3. تحديث بيانات المرافقين
        if ($request->has('companions')) {
            foreach ($request->companions as $companionId => $companionData) {
                // نستخدم where للتأكد أن المرافق يتبع لنفس المستخدم
                $user->companions()->where('id', $companionId)->update([
                    'name'         => $companionData['name'],
                    'national_id'  => $companionData['national_id'],
                    'birth_date'   => $companionData['birth_date'],
                    'gender'       => $companionData['gender'],
                    'relationship' => $companionData['relationship'],
                ]);
            }
        }

        return redirect()->route('admin.users.showEdit', $user->id) // تأكد من تمرير الـ id هنا إذا كان المسار يطلبه
            ->with('success', 'تم تحديث بيانات المستخدم والمرافقين بنجاح! ✨');
    }


    public function approveCrUpdate($agencyId)
    {
        $agency = Agency::findOrFail($agencyId);
        if ($agency->cr_status !== 'pending') {
            return back()->with('error', 'لا يوجد طلب تحديث سجل تجاري معلق.');
        }

        // احذف القديم فقط لو فيه ملف جديد فعلاً
        if ($agency->pending_cr_document_path && $agency->cr_document_path) {
            Storage::disk('public')->delete($agency->cr_document_path);
        }

        $agency->update([
            'commercial_id'            => $agency->pending_commercial_id ?? $agency->commercial_id,
            'cr_expiry_date'           => $agency->pending_cr_expiry_date ?? $agency->cr_expiry_date,
            'cr_document_path'         => $agency->pending_cr_document_path ?? $agency->cr_document_path,
            'cr_status'                => 'approved',
            'cr_rejection_reason'      => null,
            'pending_commercial_id'    => null,
            'pending_cr_expiry_date'   => null,
            'pending_cr_document_path' => null,
        ]);

        return back()->with('success', 'تم اعتماد السجل التجاري الجديد.');
    }

    public function rejectCrUpdate(Request $request, $agencyId)
    {
        $request->validate(['reason' => 'nullable|string|max:500']);
        $agency = Agency::findOrFail($agencyId);

        if ($agency->pending_cr_document_path) {
            Storage::disk('public')->delete($agency->pending_cr_document_path);
        }
        $agency->update([
            'cr_status'                => 'rejected',
            'cr_rejection_reason'      => $request->reason,
            'pending_commercial_id'    => null,
            'pending_cr_expiry_date'   => null,
            'pending_cr_document_path' => null,
        ]);

        return back()->with('success', 'تم رفض طلب تحديث السجل.');
    }

    public function approveLicenseUpdate($agencyId)
    {
        $agency = Agency::findOrFail($agencyId);
        if ($agency->license_status !== 'pending') {
            return back()->with('error', 'لا يوجد طلب تحديث ترخيص معلق.');
        }

        if ($agency->pending_license_document_path && $agency->license_document_path) {
            Storage::disk('public')->delete($agency->license_document_path);
        }

        $agency->update([
            'license_number'                => $agency->pending_license_number ?? $agency->license_number,
            'license_expiry_date'           => $agency->pending_license_expiry_date ?? $agency->license_expiry_date,
            'license_document_path'         => $agency->pending_license_document_path ?? $agency->license_document_path,
            'license_status'                => 'approved',
            'license_rejection_reason'      => null,
            'pending_license_number'        => null,
            'pending_license_expiry_date'   => null,
            'pending_license_document_path' => null,
        ]);

        return back()->with('success', 'تم اعتماد ترخيص المزاولة الجديد.');
    }

    public function rejectLicenseUpdate(Request $request, $agencyId)
    {
        $request->validate(['reason' => 'nullable|string|max:500']);
        $agency = Agency::findOrFail($agencyId);

        if ($agency->pending_license_document_path) {
            Storage::disk('public')->delete($agency->pending_license_document_path);
        }
        $agency->update([
            'license_status'                => 'rejected',
            'license_rejection_reason'      => $request->reason,
            'pending_license_number'        => null,
            'pending_license_expiry_date'   => null,
            'pending_license_document_path' => null,
        ]);

        return back()->with('success', 'تم رفض طلب تحديث الترخيص.');
    }

    public function approveProfileUpdate($agencyId)
    {
        $agency = Agency::findOrFail($agencyId);
        $pending = $agency->pending_profile;

        if ($agency->profile_status !== 'pending' || empty($pending)) {
            return back()->with('error', 'لا يوجد طلب تعديل بيانات معلق.');
        }

        // تأكد أن الإيميل ما انأخذ بعد تقديم الطلب
        if (isset($pending['email']) && Agency::where('email', $pending['email'])->where('id', '!=', $agency->id)->exists()) {
            return back()->with('error', 'البريد الإلكتروني المطلوب مستخدم لحساب آخر، ارفض الطلب أو تواصل مع الوكالة.');
        }

        $agency->update(array_merge(
            collect($pending)->only(['name', 'commercial_name', 'email', 'phone'])->all(),
            ['pending_profile' => null, 'profile_status' => 'approved', 'profile_rejection_reason' => null]
        ));

        return back()->with('success', 'تم اعتماد تعديل بيانات الوكالة.');
    }

    public function rejectProfileUpdate(Request $request, $agencyId)
    {
        $request->validate(['reason' => 'nullable|string|max:500']);
        Agency::findOrFail($agencyId)->update([
            'pending_profile'          => null,
            'profile_status'           => 'rejected',
            'profile_rejection_reason' => $request->reason,
        ]);

        return back()->with('success', 'تم رفض تعديل البيانات.');
    }

    //اعتماد الرحلات
    public function pendingTrips()
    {
        $trips = Trip::with('agency')


            ->whereNull('recurrence_parent_id')
            ->latest()->paginate(12);

        return view('admin.trips.approveTrip', compact('trips'));
    }
    /**
     * الحصول على رابط صورة الغلاف بشكل جاهز ومباشر
     * (ملاحظة: مكان هذه الدالة الصحيح داخل موديل Trip وليس الكنترولر)
     */
    public function getCoverImageUrlAttribute()
    {
        // 1. إذا لم تكن هناك صورة، ارجاع الصورة الافتراضية
        if (!$this->cover_image) {
            return $this->transport_type === 'flight'
                ? 'https://media.istockphoto.com/id/481413202/photo/passenger-airliner-flight-in-the-blue-sky.jpg?s=2048x2048&w=is&k=20&c=C8STBVw9bykfUx2b6zU3NDyR17-gEerpy31Ok2i-Rzs='
                : 'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&q=80&w=800';
        }

        // 2. إذا كانت الصورة رابطاً خارجياً يبدأ بـ http
        if (str_starts_with($this->cover_image, 'http')) {
            return $this->cover_image;
        }

        // 3. إذا كان المسار يحتوي بالفعل على storage/
        if (str_starts_with($this->cover_image, 'storage/')) {
            return asset($this->cover_image);
        }

        // 4. المسار الافتراضي للملفات المرفوعة
        return asset('storage/' . $this->cover_image);
    }
    // رفض طلب الإلغاء وإعادة الرحلة لحالتها المعتمدة
    public function rejectCancellation($id)
    {
        $trip = Trip::find($id);

        if (!$trip) {
            return redirect()->back()->with('error', 'عذراً، الرحلة غير موجودة! ⚠️');
        }

        // إعادة حالة الرحلة إلى 'approved'
        $trip->update([
            'status' => 'active'
        ]);

        return redirect()->back()->with('success', 'تم رفض طلب الإلغاء وإعادة الرحلة للحالة المعتمدة بنجاح. 🛡️');
    }

    public function approveTrip($id)
    {
        $trip = Trip::findOrFail($id);

        DB::transaction(function () use ($trip) {
            $trip->update(['status' => 'active']);

            if ($trip->is_template) {
                Trip::where('recurrence_parent_id', $trip->id)
                    ->where('status', 'pending')
                    ->update(['status' => 'active']);
            }
        });

        return redirect()->back()->with('success', 'تم اعتماد الرحلة بنجاح ✅');
    }

    public function rejectTrip($id)
    {
        $trip = Trip::findOrFail($id);

        DB::transaction(function () use ($trip) {
            $trip->update(['status' => 'rejected']);

            if ($trip->is_template) {
                Trip::where('recurrence_parent_id', $trip->id)
                    ->where('status', 'pending')
                    ->update(['status' => 'rejected']);
            }
        });

        return redirect()->back()->with('success', 'تم رفض الرحلة.');
    }

    // حذف الرحلة بواسطة الأدمن
    public function destroyTrip($id)
    {
        $trip = Trip::find($id);

        if (!$trip) {
            return redirect()->back()->with('error', 'عذراً، هذه الرحلة غير موجودة في النظام! ⚠️');
        }

        // التحقق من وجود حجوزات نشطة على الرحلة
        $activeBookingsExists = $trip->bookings()
            ->whereNotIn('status', ['cancelled', 'ملغي', 'rejected', 'مرفوض'])
            ->exists();

        if ($activeBookingsExists) {
            return redirect()->back()->with('error', 'لا يمكن حذف هذه الرحلة لوجود حجوزات نشطة قائمة عليها حالياً! ⚠️');
        }
        if ($trip->is_template) {
            $children = Trip::where('recurrence_parent_id', $trip->id)->get();

            foreach ($children as $child) {
                $hasActive = $child->bookings()
                    ->whereNotIn('status', ['cancelled', 'ملغي', 'rejected', 'مرفوض'])->exists();
                if ($hasActive) {
                    return redirect()->back()->with('error', 'لا يمكن حذف الجدولة لوجود حجوزات على أحد مواعيدها.');
                }
            }

            foreach ($children as $child) {
                $child->bookings()->delete();
                $child->delete();
            }
        }

        // تسجيل العملية في السجلات وتحديد وكالة الرحلة المحذوفة
        AuditLog::create([
            'agency_id'      => $trip->agency_id, // ربط السجل بالوكالة التابعة لها الرحلة
            'trip_id'        => $trip->id,
            'action_type'    => 'delete',
            'category'       => 'trips',
            'amount_changed' => 0,
            'seats_changed'  => 0,
            'description'    => "تم حذف الرحلة ({$trip->title}) بواسطة الأدمن وتنظيف السجلات المرتبطة بها.",
            'operator_name'  => Auth::guard('admin')->user()->name ?? 'الأدمن',
        ]);

        // حذف الحجوزات التابعة ثم حذف الرحلة نهائياً
        $trip->bookings()->delete();
        $trip->delete();

        return redirect()->back()->with('success', 'تم حذف الرحلة بنجاح وتنظيف السجلات المرتبطة بها. 🗑️');
    }

    public function rejectUser($id)
    {
        $user = User::findOrFail($id);
        $user->update(['is_verified' => 2]);

        return redirect()->back()
            ->with('active_tab', 'users')
            ->with('success', 'تم رفض اعتماد الهوية!');
    }

    public function identityRequests(Request $request)
    {
        $query = User::where('is_verified', 3);

        // 1. البحث (الاسم، الهوية، الجوال، البريد)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('user_name', 'like', "%{$search}%")
                    ->orWhere('national_id', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // 2. التصفية حسب وجود صورة الهوية
        if ($request->filled('filter')) {
            if ($request->filter === 'with_photo') {
                $query->whereNotNull('id_image')->where('id_image', '!=', '');
            } elseif ($request->filter === 'without_photo') {
                $query->where(function ($q) {
                    $q->whereNull('id_image')->orWhere('id_image', '');
                });
            }
        }

        // جلب البيانات مع الحفاظ على معايير البحث عند التنقل بين الصفحات
        $users = $query->latest()->paginate(15)->withQueryString();

        return view('admin.users.pending', compact('users'));
    }

    public function verifyUser($id)
    {
        $user = User::findOrFail($id);
        $user->update(['is_verified' => 1]);

        return redirect()->back()
            ->with('active_tab', 'users')
            ->with('success', 'تم اعتماد وتوثيق هوية المسافر بنجاح! 🛂');
    }



    public function adminAgency()
    {
        $agencies = Agency::withCount('trips')->withSum('trips', 'price')->latest()->paginate(15);
        $activeCount = Agency::where('status', 'active')->count();
        $pendingCount = Agency::where('status', 'pending')->count();

        $topAgency = Agency::withCount('trips')->orderBy('trips_count', 'desc')->first();
        $topAgencyName = $topAgency ? $topAgency->name : 'لا يوجد حالياً';

        $crPendingCount = Agency::where(fn($q) => $q
            ->where('cr_status', 'pending')
            ->orWhere('license_status', 'pending')
            ->orWhere('profile_status', 'pending'))->count();
        return view('admin.agencies.index', compact('agencies', 'activeCount', 'pendingCount', 'topAgencyName', 'crPendingCount'));
    }

    public function approveAgency($id)
    {
        $agency = Agency::findOrFail($id);
        $agency->update(['status' => 'active']);

        return redirect()->back()
            ->with('active_tab', 'agencies')
            ->with('success', "تم اعتماد وتفعيل حساب ({$agency->name}) بنجاح! 🎉");
    }
    public function updateAgency(Request $request, $id)
    {
        $agency = Agency::findOrFail($id);

        $data = $request->validate([
            'name'                     => 'required|string|max:255',
            'commercial_name'          => 'nullable|string|max:255',
            'email'                    => 'required|email|max:255|unique:agencies,email,' . $agency->id,
            'phone'                    => 'nullable|string|max:20',
            'ibanA'                    => 'nullable|string|max:34',
            'status'                   => 'required|in:active,pending,blocked',

            'commercial_id'            => 'nullable|string|max:50',
            'cr_expiry_date'           => 'nullable|date',
            'cr_document'              => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',

            'license_number'           => 'nullable|string|max:50',
            'license_expiry_date'      => 'nullable|date',
            'license_document'         => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',

            'commission_per_passenger' => 'nullable|numeric|min:0',
            'min_booking_commission'   => 'nullable|numeric|min:0',
            'max_booking_commission' => [
                'nullable',
                'numeric',
                'min:0',
                Rule::when($request->filled('min_booking_commission'), 'gte:min_booking_commission'),
            ],
        ], [
            'email.unique'           => 'البريد الإلكتروني مستخدم لوكالة أخرى.',
            'max_booking_commission.gte' => 'الحد الأعلى للعمولة يجب أن يكون أكبر من أو يساوي الحد الأدنى.',
            'cr_document.mimes'      => 'وثيقة السجل يجب أن تكون صورة أو PDF.',
            'license_document.mimes' => 'وثيقة الترخيص يجب أن تكون صورة أو PDF.',
        ]);

        if (filled($data['ibanA'] ?? null)) {
            $data['ibanA'] = strtoupper(str_replace(' ', '', $data['ibanA']));
        }

        // رفع الملفات واستبدال القديم
        $uploads = [
            ['cr_document',      'cr_document_path',      'agencies/cr'],
            ['license_document', 'license_document_path', 'agencies/license'],
        ];

        foreach ($uploads as [$input, $column, $dir]) {
            if ($request->hasFile($input)) {
                if ($agency->$column) {
                    Storage::disk('public')->delete($agency->$column);
                }
                $data[$column] = $request->file($input)->store($dir, 'public');
            }
            unset($data[$input]);
        }

        $agency->update($data);

        return redirect()->back()->with('success', "تم تحديث بيانات ({$agency->name}) بنجاح ✅");
    }

    public function blockAgency($id)
    {
        $agency = Agency::findOrFail($id);
        $newStatus = $agency->status === 'blocked' ? 'active' : 'blocked';
        $agency->update(['status' => $newStatus]);

        $message = $newStatus === 'blocked' ? 'تم حظر الوكالة بنجاح 🔒' : 'تم إلغاء حظر الوكالة وتنشيطها ✅';
        return redirect()->back()->with('success', $message);
    }

    public function destroy($id)
    {
        $agency = Agency::findOrFail($id);
        if ($agency->commercial_image && file_exists(public_path($agency->commercial_image))) {
            @unlink(public_path($agency->commercial_image));
        }
        foreach (['cr_document_path', 'license_document_path'] as $col) {
            if ($agency->$col) {
                Storage::disk('public')->delete($agency->$col);
            }
        }

        $agency->delete();
        return redirect()->back()->with('success', 'تم حذف الوكالة وكافة بياناتها بنجاح 🗑️');
    }

    public function delUser($id)
    {
        try {
            $user = User::findOrFail($id);
            if (auth()->guard('admin')->id() == $user->id) {
                return redirect()
                    ->route('admin.users.showEdit')
                    ->with('error', 'لا يمكن حذف الحساب الحالي الذي تسجل الدخول به.');
            }

            // حذف صورة الهوية ومستندات المرافقين من التخزين قبل حذف السجل
            $this->deletePrivateFile($user->id_image);
            foreach ($user->companions as $companion) {
                $this->deletePrivateFile($companion->id_document_path);
            }

            $user->delete();
            return redirect()
                ->route('admin.users.showEdit')
                ->with('success', 'تم حذف المستخدم بنجاح');
        } catch (\Throwable $e) {
            report($e);
            return redirect()
                ->route('admin.users.showEdit')
                ->with('error', 'تعذر حذف المستخدم لوجود بيانات مرتبطة');
        }
    }

    public function login()
    {
        return view('admin.auth.login');
    }

    public function processLogin(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ], [
            'email.required' => 'حقل البريد الإلكتروني إجباري.',
            'email.email' => 'يرجى إدخال بريد إلكتروني صحيح.',
            'password.required' => 'حقل كلمة المرور إجباري.',
        ]);

        if (Auth::guard('admin')->attempt($credentials)) {
            $request->session()->regenerate();
            return redirect()->route('admin.dashboard');
        }

        return back()
            ->withInput($request->only('email'))
            ->with('error', 'عذراً، البيانات المدخلة غير متطابقة مع سجلات الإدارة.');
    }

    // عرض صورة هوية مستخدم (للأدمن فقط، الراوت داخل مجموعة الأدمن)
    public function userIdImage($id)
    {
        Log::info('userIdImage hit', [
            'id' => $id,
            'admin_id' => auth('admin')->id(),
            'path_in_db' => User::find($id)?->id_image,
        ]);
        $user = User::findOrFail($id);
        return $this->privateFileResponse($user->id_image);
    }

    // عرض مستند هوية مرافق (للأدمن فقط)
    public function companionDocument($id)
    {
        $companion = \App\Models\Client\Companion::findOrFail($id);
        return $this->privateFileResponse($companion->id_document_path);
    }

    /** يرجّع الملف من القرص الخاص، مع دعم المسار القديم قبل تشغيل أمر النقل */
    private function privateFileResponse(?string $path)
    {
        abort_unless($path, 404);

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->response($path);
        }

        $legacy = str_replace('storage/', '', $path);
        abort_unless(Storage::disk('public')->exists($legacy), 404);
        return Storage::disk('public')->response($legacy);
    }

    private function deletePrivateFile(?string $path): void
    {
        if (!$path) return;

        if (Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
            return;
        }

        $legacy = str_replace('storage/', '', $path);
        if (Storage::disk('public')->exists($legacy)) {
            Storage::disk('public')->delete($legacy);
        }
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.auth.login');
    }
}
