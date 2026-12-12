<?php

/**
 * تعريف مركزي لتصنيفات وأنواع حركات سجل التدقيق.
 * يستخدمه الكنترولر (الفلاتر) والـ Blade (الشارات) ليبقى كل شيء موحداً.
 * tone: emerald | sky | amber | rose | indigo | violet | slate
 */
return [

    'categories' => [
        'trips'          => ['label' => 'إدارة الرحلات',        'tone' => 'indigo'],
        'booking'        => ['label' => 'الحجوزات والمقاعد',    'tone' => 'sky'],
        'rooms'          => ['label' => 'التسكين والغرف',       'tone' => 'violet'],
        'money'          => ['label' => 'الحركات المالية',      'tone' => 'emerald'],
        'wallet'         => ['label' => 'المحفظة والسحوبات',    'tone' => 'emerald'],
        'subscription'   => ['label' => 'الاشتراك',             'tone' => 'amber'],
        'team'           => ['label' => 'الموظفون والصلاحيات',  'tone' => 'rose'],
        'resources'      => ['label' => 'السائقون والمركبات',   'tone' => 'slate'],
        'messaging'      => ['label' => 'المراسلة والتواصل',    'tone' => 'sky'],
        'agency_profile' => ['label' => 'بيانات الوكالة',       'tone' => 'indigo'],
        'security'       => ['label' => 'الدخول والأمان',       'tone' => 'rose'],
        'system'         => ['label' => 'عمليات أخرى',          'tone' => 'slate'],
    ],

    'actions' => [
        'create'               => ['label' => 'إنشاء',          'tone' => 'emerald'],
        'update'               => ['label' => 'تعديل',         'tone' => 'sky'],
        'delete'               => ['label' => 'حذف',           'tone' => 'rose'],
        'increase'             => ['label' => 'زيادة (+)',     'tone' => 'emerald'],
        'decrease'             => ['label' => 'نقصان (-)',     'tone' => 'amber'],
        'cancel_booking'       => ['label' => 'إلغاء حجز',     'tone' => 'rose'],
        'cancellation_request' => ['label' => 'طلب إلغاء',     'tone' => 'amber'],
        'refund'               => ['label' => 'استرجاع',       'tone' => 'amber'],
        'lock'                 => ['label' => 'قفل مقاعد',     'tone' => 'slate'],
        'unlock'               => ['label' => 'فك قفل',        'tone' => 'slate'],
        'assign'               => ['label' => 'تسكين',         'tone' => 'violet'],
        'remove'               => ['label' => 'إخراج',         'tone' => 'amber'],
        'move'                 => ['label' => 'نقل / تبديل',   'tone' => 'violet'],
        'approve'              => ['label' => 'اعتماد',        'tone' => 'emerald'],
        'reject'               => ['label' => 'رفض',           'tone' => 'rose'],
        'send'                 => ['label' => 'إرسال',         'tone' => 'sky'],
        'export'               => ['label' => 'تصدير / عرض',   'tone' => 'slate'],
        'login'                => ['label' => 'دخول',          'tone' => 'emerald'],
        'logout'               => ['label' => 'خروج',          'tone' => 'slate'],
        'login_failed'         => ['label' => 'دخول فاشل',     'tone' => 'rose'],
    ],

    // أسماء قديمة محفوظة في السجلات السابقة، تُدمج مع الجديدة في الفلاتر
    'legacy_categories' => [
        'bookings' => 'booking',
    ],

    /*
     | وصف احتياطي لأي مسار (route) يعدّل بيانات ولم يسجّل حركته بنفسه.
     | يستخدمه الـ middleware LogAgencyActivity كشبكة أمان.
     | الصيغة: 'route.name' => ['category', 'action', 'الوصف']
     */
    'routes' => [
        'agency.employees.store'         => ['team', 'create', 'إضافة موظف'],
        'agency.employees.update'        => ['team', 'update', 'تعديل موظف'],
        'agency.employees.toggle'        => ['team', 'update', 'تفعيل/تجميد موظف'],
        'agency.employees.destroy'       => ['team', 'delete', 'حذف موظف'],
        'agency.drivers.store'           => ['resources', 'create', 'إضافة كابتن'],
        'agency.vehicles.store'          => ['resources', 'create', 'إضافة مركبة'],
        'agency.bank.store'              => ['resources', 'create', 'إضافة حساب بنكي'],
        'agency.wallet.request-payout'   => ['wallet', 'create', 'طلب سحب أرباح'],
        'agency.subscription.checkout'   => ['subscription', 'create', 'بدء اشتراك'],
        'agency.modifications.quote'     => ['booking', 'update', 'تسعير طلب تعديل'],
        'agency.modifications.reject'    => ['booking', 'reject', 'رفض طلب تعديل'],
        'agency.modifications.confirm'   => ['money', 'increase', 'تأكيد دفع طلب تعديل'],
    ],
];