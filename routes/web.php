<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AdminTicketController;
use App\Http\Controllers\Admin\MoyasarReconciliationController;
use App\Http\Controllers\Admin\PayoutController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\SubscriptionController as AdminSubscriptionController;
use App\Http\Controllers\Admin\LoyaltySettingController;


use App\Http\Controllers\Agency\AgencyController;
use App\Http\Controllers\Agency\RefundController;
use App\Http\Controllers\Agency\AgencyEmployeeController;
use App\Http\Controllers\Agency\AgencyModificationController;
use App\Http\Controllers\Agency\AgencyTripController;
use App\Http\Controllers\Agency\BookingController;
use App\Http\Controllers\Agency\BookingOperationsController;
use App\Http\Controllers\Agency\SubscriptionController as AgencySubscriptionController;
use App\Http\Controllers\Agency\WalletController;
use App\Http\Controllers\Agency\SubscriptionWebhookController;

use App\Http\Controllers\Client\BookingModificationController;
use App\Http\Controllers\Client\BookingShareController;
use App\Http\Controllers\Client\ClientController;
use App\Http\Controllers\Client\PaymentController;
use App\Http\Controllers\Client\RatingAgencyController;
use App\Http\Controllers\Client\TicketController;
use App\Http\Controllers\Client\GoogleAuthController;

use App\Models\Agency\Trip;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. مسارات عامة (بدون تسجيل دخول)
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('client.index');
});

// تسجيل دخول العميل من الصفحة الرئيسية (بدون اسم لتفادي تكرار client.auth.authenticate)
Route::post('/', [ClientController::class, 'authenticate'])->middleware('throttle:5,1');

// رابط مشاركة الحجز
Route::get('/b/{token}', [BookingShareController::class, 'show'])->name('booking.share');

// ويبهوك ميسر (مستثنى من CSRF في bootstrap/app.php)
Route::post('webhooks/moyasar/subscriptions', [SubscriptionWebhookController::class, 'moyasar'])
    ->name('webhooks.moyasar.subscriptions');

// صفحات من نحن والسياسات
Route::prefix('abur')->name('abur.')->group(function () {
    Route::get('/we', [ClientController::class, 'we'])->name('we');
    Route::get('/policies', [ClientController::class, 'policies'])->name('policies');
});

// استعادة كلمة المرور (عامة)
Route::get('password/reset/{token}', function ($token) {
    return view('client.auth.reset_password', ['token' => $token]);
})->name('password.reset');
Route::post('password/reset', [ClientController::class, 'resetPassword'])->name('password.update');

// اسم login الافتراضي في لارافيل (يُستخدم كاحتياط)
Route::get('/passenger/login', [ClientController::class, 'login'])->name('login');


/*
|--------------------------------------------------------------------------
| 2. الوكالات
|--------------------------------------------------------------------------
*/

// خارج البادئة: مفتوحة للعامة
Route::post('agency/forgot-password', [AgencyController::class, 'sendResetLinkEmail'])
    ->middleware('throttle:3,1')
    ->name('agency.password.email');

// الفاتورة العامة: رابط موقّع فقط (الـ QR الخاص بها موقّع دائماً)
Route::get('/invoice/{booking}', [AgencyController::class, 'publicInvoice'])
    ->middleware(['signed', 'throttle:60,1'])
    ->name('invoice.public');

// السند والتذكرة: بدون signed عمداً ليبقى الـ QR المطبوع القديم يعمل (يظهر الاسم مقنّعاً).
// الرابط الموقّع الجديد يعرض البيانات كاملة (full = hasValidSignature داخل الكنترولر).
Route::get('/receipt/{booking}', [AgencyController::class, 'receipt'])
    ->middleware('throttle:60,1')
    ->name('receipts.verify');

Route::get('/ticket/{booking}', [AgencyController::class, 'showT'])
    ->middleware('throttle:60,1')
    ->name('ticket.public');

// عودة الوكالة من دفع الاشتراك (ميسر)
Route::get('agency/subscription/{subscription}/callback', [AgencySubscriptionController::class, 'callback'])
    ->name('agency.subscription.callback');

Route::prefix('agency')->name('agency.')->group(function () {

    // ---------- 2.1 مفتوحة (دخول وتسجيل للمالك والموظفين) ----------
    Route::middleware('guest:agency,employee')->group(function () {
        Route::get('/login', [AgencyController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [AgencyController::class, 'authenticate'])->middleware('throttle:5,1')->name('authenticate');
        Route::get('/create', [AgencyController::class, 'create'])->name('auth.register');
        Route::post('/register', [AgencyController::class, 'register'])->middleware('throttle:5,10')->name('register');
    });

    // ---------- 2.2 تتطلب تسجيل دخول (مالك أو موظف) ----------
    Route::middleware(['auth:agency,employee', 'prevent-back', 'audit.agency'])->group(function () {

        Route::get('/dashboard', [AgencyController::class, 'agencyDashboard'])->name('dashboard');
        Route::post('/logout', [AgencyController::class, 'logout'])->name('logout');

        // الاشتراك (خارج check.agency.status ليقدر يجدد حتى لو الوكالة متوقفة)
        Route::get('subscription', [AgencySubscriptionController::class, 'index'])->name('subscription.index');
        Route::post('subscription/checkout', [AgencySubscriptionController::class, 'checkout'])->name('subscription.checkout');
        Route::get('subscription/{subscription}/pay', [AgencySubscriptionController::class, 'pay'])->name('subscription.pay');
        Route::delete('subscription/{subscription}/checkout', [AgencySubscriptionController::class, 'cancelCheckout'])->name('subscription.cancel-checkout');

        // ---------- 2.3 محمية بحالة الوكالة + الصلاحيات ----------
        Route::middleware('check.agency.status')->group(function () {

            // البيانات التأسيسية والإعدادات
            Route::post('/drivers/store', [AgencyController::class, 'storeDriver'])->name('drivers.store');
            Route::post('/vehicles/store', [AgencyController::class, 'storeVehicle'])->name('vehicles.store');
            Route::post('/bank/store', [AgencyController::class, 'storeBank'])->name('bank.store');
            Route::put('/settings', [AgencyController::class, 'updateSettings'])->name('settings.update');

            // === الموظفون (permission: employees) ===
            Route::middleware('permission:employees')->group(function () {
                Route::get('/employees', [AgencyEmployeeController::class, 'index'])->name('employees');
                Route::post('/employees/store', [AgencyEmployeeController::class, 'store'])->name('employees.store');
                Route::put('/employees/{id}', [AgencyEmployeeController::class, 'update'])->name('employees.update');
                Route::patch('/employees/{id}/toggle', [AgencyEmployeeController::class, 'toggleStatus'])->name('employees.toggle');
                Route::delete('/employees/{id}/destroy', [AgencyEmployeeController::class, 'destroy'])->name('employees.destroy');
            });

            // === الرحلات (permission: trips) ===
            Route::middleware('permission:trips')->group(function () {
                Route::get('/trips', [AgencyTripController::class, 'indexTrip'])->name('trips.index');
                Route::get('/trips/drafts', [AgencyTripController::class, 'drafts'])->name('trips.draft');
                Route::get('/trips/create', [AgencyTripController::class, 'create'])->name('trips.create');
                Route::post('/trips/store', [AgencyTripController::class, 'store'])->name('trips.store');
                Route::get('/trips/{id}/edit', [AgencyTripController::class, 'editTrip'])->name('trips.edit');
                Route::put('/trips/{id}', [AgencyTripController::class, 'updateTrip'])->name('trips.update');
                Route::patch('/trips/{id}/request-cancellation', [AgencyTripController::class, 'requestCancellation'])->name('trips.request-cancellation');

                // الباص الثاني والجدولة
                Route::post('trips/{id}/overflow/open', [AgencyTripController::class, 'openOverflow'])->name('trips.overflow.open');
                Route::post('trips/{id}/overflow/close', [AgencyTripController::class, 'closeOverflow'])->name('trips.overflow.close');
                Route::post('trips/{id}/recurrence/stop', [AgencyTripController::class, 'stopRecurrence'])->name('trips.recurrence.stop');

                // الرحلات الخاصة
                Route::get('/trips/private/private_trips', [AgencyTripController::class, 'indexPrivateTrip'])->name('trips.private_trips');
                Route::patch('/private_trips/reject/{id}', [AgencyTripController::class, 'rejectRequestTrip'])->name('private_trips.reject');

                // المقاعد
                Route::post('/seats/change-number', [BookingController::class, 'changeSeatNumber'])->name('seats.change-number');
                Route::delete('/seats/{id}', [BookingController::class, 'destroy'])->name('seats.destroy');

                // طاقم الرحلة
                Route::post('/trips/{trip}/assign-resources', [AgencyTripController::class, 'assignResources'])->name('trips.assign-resources');
                Route::delete('/trips/{trip}/staff/{staff}', [AgencyTripController::class, 'removeStaff'])->name('trips.staff.destroy');

                // طلبات تعديل الحجز من العملاء
                Route::get('modifications', [AgencyModificationController::class, 'index'])->name('modifications.index');
                Route::post('modifications/{id}/quote', [AgencyModificationController::class, 'quote'])->name('modifications.quote');
                Route::post('modifications/{id}/reject', [AgencyModificationController::class, 'reject'])->name('modifications.reject');
                Route::post('modifications/{id}/confirm-receipt', [AgencyModificationController::class, 'confirmReceipt'])->name('modifications.confirm');
            });

            // === الحجوزات والبيان الأمني (permission: bookings) ===
            Route::middleware('permission:bookings')->group(function () {

                // قائمة الحجوزات وإنشاؤها
                Route::get('/bookings', [AgencyController::class, 'indexBooking'])->name('bookings.index');
                Route::get('/addbookings', [BookingController::class, 'index'])->name('addbookings');
                Route::post('/trips/storeBooking', [AgencyController::class, 'storeAgencyBooking'])->name('trips.storeBooking');
                Route::post('/trips/addstoreBooking', [BookingController::class, 'storeAgencyBooking'])->name('trips.addstoreBooking');
                Route::get('/pending', [AgencyController::class, 'pendingApprovals'])->name('bookings.pending');

                // تعديل الحجز وحالته وإلغاؤه
                Route::put('/bookings/{id}', [AgencyController::class, 'updateBooking'])->name('bookings');
                Route::put('/bookings/{id}/update', [AgencyController::class, 'updateBookingStatus'])->name('bookings.update');
                Route::post('/bookings/{id}/cancel', [AgencyController::class, 'cancel'])->name('bookings.cancel');
                Route::patch('/bookings/{id}/confirm-edit', [AgencyController::class, 'confirmEdit'])->name('booking.confirm-edit');
                Route::delete('/bookings/{id}/seat-cancel', [AgencyController::class, 'deletebooking'])->name('bookings.seat-cancel');
                Route::put('/bookings/seat-update/{id}', [AgencyController::class, 'updateSeat'])->name('bookings.seat-update');
                Route::post('/bookings/release-locked/{bookingId}', [AgencyController::class, 'releaseLockedBooking'])->name('bookings.release-locked');

                Route::get('bookings-bulk', [BookingController::class, 'bulkList'])->name('bookings.bulk.list');
Route::delete('bookings-bulk', [BookingController::class, 'bulkDestroy'])->name('bookings.bulk.destroy');

                // الركاب والمراسلة والتتبع
                Route::get('trips/{trip}/passengers', [AgencyController::class, 'passengers'])->name('trips.passengers');
                Route::post('trips/send-message', [AgencyController::class, 'send'])->middleware('throttle:5,1')->name('trips.send_message');
                Route::post('/trips/send-tracking-link', [AgencyController::class, 'sendTrackingLink'])->middleware('throttle:5,1')->name('trips.send_tracking');
                Route::get('/trips/{id}/security-manifest-data', [AgencyTripController::class, 'getSecurityManifestData'])->name('trips.security-manifest-data');

                // الفواتير الإضافية وملاحظات العميل
                Route::post('/bookings/{booking}/extra-charge', [AgencyController::class, 'storeExtraCharge'])->name('bookings.extra_charge.store');
                Route::post('/bookings/{booking}/note-handled', [AgencyController::class, 'noteHandled'])->name('bookings.note_handled');
                Route::post('/extra-charges/{charge}/cancel', [AgencyController::class, 'cancelExtraCharge'])->name('extra_charge.cancel');
                Route::post('/bookings/{booking}/refunds', [RefundController::class, 'store'])->name('bookings.refunds.store');
                Route::get('/bookings/refunds/{refund}/print/{doc}', [RefundController::class, 'print'])
                    ->whereIn('doc', ['voucher', 'credit_note'])
                    ->name('bookings.refunds.print');

                // عمليات الحجز (BookingOperationsController)
                Route::get('/passengers/lookup', [BookingOperationsController::class, 'lookupPassenger'])->name('passengers.lookup');
                Route::get('/companions', [BookingOperationsController::class, 'companions'])->name('companions.index');
                Route::post('/companions', [BookingOperationsController::class, 'storeCompanion'])->name('companions.store');
                Route::post('/discount-codes/preview', [BookingOperationsController::class, 'previewDiscount'])->name('discount.preview');
                Route::post('/bookings/{booking}/invoice', [BookingOperationsController::class, 'issueInvoice'])->name('bookings.invoice.issue');
                Route::get('/invoices/{invoice}/print', [BookingOperationsController::class, 'printInvoice'])->name('bookings.invoice.print');
                Route::get('/bookings/{booking}/changes', [BookingOperationsController::class, 'changeLogs'])->name('bookings.changes');
                Route::post('/bookings/{booking}/sms', [BookingOperationsController::class, 'sendSms'])->name('bookings.sms');
                // Route::post('/bookings/{booking}/credit', [BookingOperationsController::class, 'addCredit'])->name('bookings.credit');
                Route::post('/bookings/{booking}/customer-link', [BookingOperationsController::class, 'customerLink'])->name('bookings.customer-link');
                Route::post('/bookings/{booking}/whatsapp', [BookingOperationsController::class, 'shareWhatsapp'])->name('bookings.whatsapp');
                Route::post('/bookings/{booking}/points', [BookingOperationsController::class, 'redeemPoints'])->name('bookings.points');
                Route::post('/bookings/{booking}/cash', [BookingOperationsController::class, 'receiveCash'])->name('bookings.cash.store');
                Route::get('/cash-receipts/{receipt}/print', [BookingOperationsController::class, 'printCashReceipt'])->name('bookings.cash.print');
            });

            // === الغرف والتوزيع (permission: rooms) ===
            Route::middleware('permission:rooms')->group(function () {
                Route::get('/bookings/rooms', [AgencyController::class, 'showshared'])->name('bookings.rooms');
                Route::get('/bookings/{trip_id}/rooms', [RoomController::class, 'index'])->name('bookings.rooms.details');
                Route::post('/bookings/room-number', [RoomController::class, 'updateRoomNumber'])->name('bookings.room_number.update');
                Route::post('/bookings/room-notes', [RoomController::class, 'updateNotes'])->name('bookings.room_notes.update');
                Route::post('/bookings/{trip_id}/auto-distribute', [RoomController::class, 'autoDistribute'])->name('bookings.auto_distribute');
                Route::get('/bookings/{trip_id}/export-pdf', [RoomController::class, 'exportPdf'])->name('bookings.export_pdf');
                Route::post('/bookings/{trip_id}/notify-clients', [RoomController::class, 'notifyClients'])->name('bookings.notify_clients');
                Route::post('/rooms/{trip}/update-inventory', [AgencyTripController::class, 'updateRoomInventory'])->name('bookings.update_rooms');
                Route::post('/rooms/assign', [AgencyController::class, 'assignPassenger'])->name('bookings.assign_passenger');
                Route::post('/bookings/move-passenger', [AgencyController::class, 'movePassenger'])
                    ->name('bookings.move_passenger');
                Route::post('/rooms/remove', [AgencyController::class, 'removePassenger'])->name('bookings.remove_passenger');
            });

            // === المالية والمحفظة (permission: finance) ===
            Route::middleware('permission:finance')->group(function () {
                Route::get('/wallet', [WalletController::class, 'indexWallet'])->name('wallet.index');
                Route::post('/wallet/request-payout', [WalletController::class, 'requestPayout'])->name('wallet.request-payout');
            });

            // === التقارير والخرائط (permission: reports) ===
            Route::middleware('permission:reports')->group(function () {
                Route::get('/trips/seatmap', [AgencyController::class, 'seat'])->name('trips.seatmap');
                Route::get('/flight/map', [AgencyController::class, 'flightmap'])->name('trips.flightmap');
                Route::get('/reports', [AgencyController::class, 'reports'])->name('trips.reports');
                Route::get('/reports/audit', [AgencyController::class, 'auditLogsIndex'])->name('reports.audit');
                Route::get('/reports/meals', [BookingOperationsController::class, 'mealsReport'])->name('reports.meals');
                Route::get('trips/merge/preview', [AgencyController::class, 'mergePreview'])->name('trips.merge.preview');
                Route::post('trips/merge',         [AgencyController::class, 'mergeTrips'])->name('trips.merge');
            });
        });
    });
});


/*
|--------------------------------------------------------------------------
| 3. العملاء
|--------------------------------------------------------------------------
*/

// استعادة كلمة مرور المسافر
Route::post('passenger/forgot-password', [ClientController::class, 'sendResetLinkEmail'])
    ->middleware('throttle:3,1')
    ->name('passenger.password.email');

Route::prefix('client')->name('client.')->group(function () {

    // ---------- 3.1 مفتوحة للعامة ----------
    Route::get('/', [ClientController::class, 'index'])->name('index');
    Route::get('/trips', [ClientController::class, 'trips'])->name('trips');
    Route::get('/trips/private_trip', [ClientController::class, 'indexT'])->name('trips.private_trip');
    Route::get('/trip/{id}', [ClientController::class, 'show'])->name('trip.show');
    Route::get('/agencies', [ClientController::class, 'agenciesshow'])->name('agency.agencies');

    // الدخول والتسجيل
    Route::get('/login', [ClientController::class, 'login'])->name('auth.login');
    Route::post('/login', [ClientController::class, 'authenticate'])->middleware('throttle:5,1')->name('auth.authenticate');
    Route::get('/register', [ClientController::class, 'create'])->name('auth.register');
    Route::post('/register', [ClientController::class, 'register'])->name('auth.register_store');

    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])
        ->name('auth.google');

    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->name('auth.google.callback');

    // تقييم الوكالة
    Route::get('/rate/{agency}', [RatingAgencyController::class, 'create'])->name('rate.public');
    Route::post('/rate/{agency}', [RatingAgencyController::class, 'store'])->name('rate.store');

    // الفواتير الإضافية (برابط التوكن، بدون تسجيل دخول)
    Route::get('/extra-charge/{token}/pay', [PaymentController::class, 'extraChargePay'])
        ->middleware('throttle:20,1')
        ->name('extra_charge.pay');
    Route::get('/extra-charge/{token}/return', [PaymentController::class, 'extraChargeReturn'])
        ->middleware('throttle:20,1')
        ->name('extra_charge.return');
    // عودة ميسر بعد دفع الحجز: خارج الجلسة حتى لا يضيع التأكيد إذا انتهت جلسة العميل أثناء الدفع.
    // التأكيد يتم من ميسر مباشرة، ولا يعتمد على الرابط.
    Route::get('/payment/callback', [PaymentController::class, 'handleCallback'])
        ->middleware('throttle:30,1')
        ->name('payment.callback');
    // تنبيه: هذا المسار بالـ id وليس التوكن، تأكد داخل الكونترولر من هوية صاحب الفاتورة
    Route::post('/extra-charges/{id}/reject', [PaymentController::class, 'rejectExtraCharge'])
        ->middleware('throttle:20,1')
        ->name('extra_charge.reject');

    // ---------- 3.2 صفحات الحجز ----------
    Route::middleware('auth:web,sanctum')->group(function () {
        Route::get('/select-seat/{id}', [ClientController::class, 'selectSeat'])->name('select_seat');
        Route::match(['get', 'post'], '/checkout', [ClientController::class, 'checkout'])->name('checkout');
        Route::post('/booking/store', [ClientController::class, 'storeBooking'])->name('booking.store');

        Route::get('/my/id-image', [ClientController::class, 'myIdImage'])->name('id_image');
        Route::get('/my/companions/{id}/document', [ClientController::class, 'companionDocument'])->name('companion_doc');
    });

    // ---------- 3.3 باقي الصفحات المحمية (مع prevent-back) ----------
    Route::middleware(['auth:web,sanctum', 'prevent-back'])->group(function () {

        Route::post('/logout', [ClientController::class, 'logout'])->name('logout');

        // الحساب الشخصي
        Route::get('/profile', [ClientController::class, 'profile'])->name('profile');
        Route::put('/profile/update', [ClientController::class, 'updateUser'])->name('profile.update');
        Route::post('/profile', [ClientController::class, 'uploadId'])->name('profile.id');

        // المرافقون
        Route::post('/companions', [ClientController::class, 'storeCompanion'])->name('companions.store');
        Route::put('/companions/update/{companion}', [ClientController::class, 'update'])->name('companions.update');
        Route::delete('/profile/companions/{id}', [ClientController::class, 'destroyCompanion'])->name('companions.destroy');

        // الحجوزات
        Route::get('/bookings', [ClientController::class, 'indexB'])->name('bookings');
        Route::get('/success/{id}', [ClientController::class, 'success'])->name('success');
        Route::delete('/cancel/{id}', [ClientController::class, 'cancel'])->name('cancel');
        Route::put('/update-booking-request', [ClientController::class, 'updateBookingRequest'])->name('booking.update-request');
        Route::post('/ratings', [ClientController::class, 'storeRating'])->name('ratings');

        // طلبات تعديل الحجز
        Route::get('/{booking}/modification-options', [BookingModificationController::class, 'options'])->name('modifications.options');
        Route::post('/{booking}/modifications', [BookingModificationController::class, 'store'])->name('modifications.store');
        Route::post('modifications/{mod}/accept', [BookingModificationController::class, 'accept'])->name('modifications.accept');
        Route::post('modifications/{mod}/decline', [BookingModificationController::class, 'decline'])->name('modifications.decline');
        Route::post('modifications/{mod}/receipt', [BookingModificationController::class, 'uploadReceipt'])->name('modifications.receipt');

        // الرحلات الخاصة
        Route::post('/private-trips/store', [ClientController::class, 'storePrivateTrip'])->name('private_trip.store');

        // الدفع
        Route::get('/payment/{booking}/pay', [PaymentController::class, 'showPaymentPage'])->name('payment.pay');
        Route::delete('/payment/{booking}/cancel', [PaymentController::class, 'cancelPayment'])->name('payment.cancel');
        Route::delete('/payment/{booking}/abort', [PaymentController::class, 'abortPayment'])->name('payment.abort');

        // التذاكر والتواصل
        Route::get('/my-tickets', [TicketController::class, 'index'])->name('tickets.index2');
        Route::post('/tickets/store', [TicketController::class, 'store'])->name('tickets.store');
        Route::get('/abur/connectUs', [ClientController::class, 'connectUs'])->name('abur.connectUs');
        Route::post('contact/send', [ClientController::class, 'sendContact'])->name('contact.send');
    });
});


/*
|--------------------------------------------------------------------------
| 4. الأدمن
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {

    // ---------- 4.1 الضيوف ----------
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [AdminController::class, 'login'])->name('auth.login');
        Route::post('/login', [AdminController::class, 'processLogin'])->name('auth.login.submit');
    });

    // ---------- 4.2 المحمية (أدمن مسجل) ----------
    Route::middleware(['auth:admin', 'prevent-back'])->group(function () {

        Route::post('/logout', [AdminController::class, 'logout'])->name('auth.logout');
        Route::get('/moyasar/payments', [MoyasarReconciliationController::class, 'index'])->name('moyasar.payments');
        Route::get('/users/{user}/id-image', [AdminController::class, 'userIdImage'])->name('user_id_image');

        Route::get('/admin/loyalty', [LoyaltySettingController::class, 'edit'])->name('loyalty.edit');
Route::post('/admin/loyalty', [LoyaltySettingController::class, 'update'])->name('loyalty.update');

Route::post('/settings/booking-verification', [AdminController::class, 'updateBookingVerification'])
    ->name('settings.booking_verification');

Route::post('subscriptions/access/open', [AdminSubscriptionController::class, 'openAccess'])->name('subscriptions.access.open');
Route::post('subscriptions/access/close', [AdminSubscriptionController::class, 'closeAccess'])->name('subscriptions.access.close');

        // === مشتركة: المدير العام + الشريك + الدعم الفني ===
        Route::middleware('admin.role:super_admin,partner,support')->group(function () {
            Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');

            // المستخدمون والهويات
            Route::get('/users', [AdminController::class, 'showEdit'])->name('users.showEdit');
            Route::get('/users/pending', [AdminController::class, 'identityRequests'])->name('users.pending');
            Route::get('/users/{id}/edit', [AdminController::class, 'edit'])->name('users.edit');
            Route::put('/users/{id}', [AdminController::class, 'update'])->name('users.update');
            Route::post('/users/verify/{id}', [AdminController::class, 'verifyUser'])->name('users.verify');
            Route::post('/users/reject/{id}', [AdminController::class, 'rejectUser'])->name('users.reject');
            Route::delete('/users/delete/{id}', [AdminController::class, 'delUser'])->name('users.delete');

            // الرحلات
            Route::get('/trips/approveTrip', [AdminController::class, 'pendingTrips'])->name('trips.approveTrip');
            Route::post('/approve/{id}', [AdminController::class, 'approveTrip'])->name('approve');
            Route::delete('/trips/{id}', [AdminController::class, 'destroyTrip'])->name('trips.destroy');
            Route::put('/trips/{id}/reject-cancellation', [AdminController::class, 'rejectCancellation'])->name('reject_cancellation');

            // التذاكر
            Route::get('/tickets', [AdminTicketController::class, 'index'])->name('tickets.index');
            Route::post('/tickets/{id}/reply', [AdminTicketController::class, 'reply'])->name('tickets.reply');

            // الاشتراكات والباقات
            Route::get('subscriptions', [AdminSubscriptionController::class, 'index'])->name('subscriptions');
            Route::post('subscriptions/assign', [AdminSubscriptionController::class, 'assign'])->name('subscriptions.assign');
            Route::post('subscriptions/{subscription}/approve', [AdminSubscriptionController::class, 'approve'])->name('subscriptions.approve');
            Route::post('subscriptions/{subscription}/reject', [AdminSubscriptionController::class, 'reject'])->name('subscriptions.reject');
            Route::post('subscriptions/{subscription}/extend', [AdminSubscriptionController::class, 'extend'])->name('subscriptions.extend');
            Route::post('subscriptions/{subscription}/cancel', [AdminSubscriptionController::class, 'cancel'])->name('subscriptions.cancel');

            Route::post('subscription-plans', [AdminSubscriptionController::class, 'storePlan'])->name('subscription-plans.store');
            Route::put('subscription-plans/{plan}', [AdminSubscriptionController::class, 'updatePlan'])->name('subscription-plans.update');
            Route::post('subscription-plans/{plan}/toggle', [AdminSubscriptionController::class, 'togglePlan'])->name('subscription-plans.toggle');
            Route::delete('subscription-plans/{plan}', [AdminSubscriptionController::class, 'destroyPlan'])->name('subscription-plans.destroy');
        });

        // === متقدمة: المدير العام + الشريك ===
        Route::middleware('admin.role:super_admin,partner')->group(function () {

            // الوكالات
            Route::get('/agencies/index', [AdminController::class, 'adminAgency'])->name('agencies.index');
            Route::post('/agencies/{id}/approve', [AdminController::class, 'approveAgency'])->name('agencies.approve');
            Route::put('/agencies/{id}', [AdminController::class, 'updateAgency'])->name('agencies.update');
            Route::post('/agencies/{id}/block', [AdminController::class, 'blockAgency'])->name('agencies.block');
            Route::delete('/agencies/{id}', [AdminController::class, 'destroy'])->name('agencies.destroy');

            // تحديث السجل التجاري
            Route::post('/agencies/{agency}/approve-cr', [AdminController::class, 'approveCrUpdate'])->name('agencies.approve-cr');
            Route::post('/agencies/{agency}/reject-cr', [AdminController::class, 'rejectCrUpdate'])->name('agencies.reject-cr');

            Route::post('agencies/{id}/approve-license', [AdminController::class, 'approveLicenseUpdate'])->name('agencies.approve-license');
            Route::post('agencies/{id}/reject-license',  [AdminController::class, 'rejectLicenseUpdate'])->name('agencies.reject-license');
            Route::post('agencies/{id}/approve-profile', [AdminController::class, 'approveProfileUpdate'])->name('agencies.approve-profile');
            Route::post('agencies/{id}/reject-profile',  [AdminController::class, 'rejectProfileUpdate'])->name('agencies.reject-profile');

            // رفض الرحلة
            Route::post('/reject/{id}', [AdminController::class, 'rejectTrip'])->name('reject_trip');

            // السحوبات والعمولات
            Route::get('/payouts', [PayoutController::class, 'index'])->name('payouts');
            Route::post('payouts/{payoutRequest}/approve', [PayoutController::class, 'approve'])->name('payouts.approve');
            Route::post('payouts/{payoutRequest}/reject', [PayoutController::class, 'reject'])->name('payouts.reject');
            Route::get('/agencies/{agency}/ledger', [PayoutController::class, 'ledger'])->name('agencies.ledger');
            Route::post('/agencies/{agency}/update-commission', [PayoutController::class, 'updateCommission'])->name('agencies.update-commission');
            Route::post('/agencies/update-all-commissions', [PayoutController::class, 'updateAllCommissions'])->name('agencies.update-all-commissions');
        });

        // === حصرية: المدير العام فقط ===
        Route::middleware('admin.role:super_admin')->group(function () {
            // تم تعطيله: كان يربط AdminController كاملاً بـ resource، فيصير DELETE /managers/{id} يحذف وكالة.
            // أنشئ ManagerController مخصص ثم فعّل: Route::resource('managers', ManagerController::class);
            // Route::resource('managers', AdminController::class);

            Route::get('/clear-config', function () {
                Artisan::call('config:clear');
                Artisan::call('route:clear');
                return 'تم تنظيف كاش الإعدادات والمسارات بنجاح على السيرفر الفعلي! ✨';
            })->name('clear-config');
        });
    });
});


/*
|--------------------------------------------------------------------------
| 5. السائقون (معطل حالياً)
|--------------------------------------------------------------------------
*/
// Route::prefix('driver')->name('driver.')->group(function () {
//     Route::get('/login', [DriverController::class, 'login'])->name('auth.login');
//     Route::middleware(['auth:driver', 'prevent-back'])->group(function () {
//         Route::get('/dashboard', [DriverController::class, 'dashboardDriver'])->name('dashboard');
//         Route::get('/passinger', [DriverController::class, 'passinger'])->name('passinger');
//     });
// });


/*
|--------------------------------------------------------------------------
| 6. أخرى (أبل باي، مهام، جولة)
|--------------------------------------------------------------------------
*/

// أبل باي: ⚠️ ارجع النص الأصلي الطويل (hex) مكان النص التجريبي أدناه
Route::get('/.well-known/apple-developer-merchantid-domain-association', function () {
    $content = 'PASTE_YOUR_ORIGINAL_HEX_STRING_HERE';

    return response($content, 200)->header('Content-Type', 'text/plain');
});

// تحديث الرحلات المنتهية (مسار عام يعدّل البيانات، الأفضل نقله إلى الـ Scheduler)
Route::get('/update-trips-now', function () {
    $updatedCount = Trip::shouldBeCompleted()->update(['status' => 'completed']);
    return "تم تحديث {$updatedCount} رحلة بنجاح إلى تمت الرحلة!";
});

// إخفاء الجولة التعريفية
Route::post('/tour/seen', function () {
    if (auth()->check()) {
        auth()->user()->update(['tour_seen' => true]);
    }
    return response()->noContent();
})->middleware('auth')->name('tour.seen');
