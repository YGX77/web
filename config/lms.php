<?php

return [
    /*
    | Permission keys used by roles. Roles are stored in the `roles` table and can be
    | edited from the admin panel; the special key "*" grants everything.
    */
    'permissions' => [
        'dashboard.view' => 'الدخول إلى لوحة التحكم',
        'courses.manage' => 'إدارة الدورات الخاصة به (مدرب)',
        'courses.manage_all' => 'إدارة جميع الدورات والبرامج',
        'students.manage' => 'إدارة المتدربين وحساباتهم',
        'staff.manage' => 'إدارة المدربين والمشرفين',
        'enrollments.manage' => 'إدارة التسجيلات',
        'orders.manage' => 'إدارة الطلبات والمدفوعات',
        'packages.manage' => 'إدارة الاشتراكات والباقات',
        'coupons.manage' => 'إدارة كوبونات الخصم والعروض',
        'affiliates.manage' => 'إدارة المسوقين بالعمولة',
        'certificates.manage' => 'إدارة الشهادات وإصدارها',
        'events.manage' => 'إدارة الفعاليات والمحاضرات',
        'content.manage' => 'إدارة المقالات والمحتوى',
        'notifications.manage' => 'إدارة الإشعارات والحملات',
        'support.manage' => 'إدارة الدعم والرسائل',
        'reports.view' => 'عرض التقارير',
        'roles.manage' => 'إدارة الصلاحيات والأدوار',
        'settings.manage' => 'إعدادات المنصة',
    ],

    'default_roles' => [
        'admin' => ['label' => 'مدير النظام', 'permissions' => ['*']],
        'manager' => ['label' => 'مشرف إداري', 'permissions' => [
            'dashboard.view', 'courses.manage_all', 'students.manage', 'enrollments.manage', 'orders.manage',
            'packages.manage', 'coupons.manage', 'certificates.manage', 'events.manage', 'content.manage',
            'notifications.manage', 'support.manage', 'reports.view',
        ]],
        'instructor' => ['label' => 'مدرب', 'permissions' => ['dashboard.view', 'courses.manage', 'support.manage']],
        'supervisor' => ['label' => 'مشرف أكاديمي', 'permissions' => [
            'dashboard.view', 'students.manage', 'enrollments.manage', 'certificates.manage', 'events.manage', 'support.manage',
        ]],
        'student' => ['label' => 'متدرب', 'permissions' => []],
    ],

    'default_role' => 'student',

    'currency' => env('LMS_CURRENCY', 'USD'),

    // Default affiliate commission (percent) and whether new affiliates are auto-approved.
    'affiliate' => [
        'default_rate' => env('AFFILIATE_RATE', 10),
        'auto_approve' => env('AFFILIATE_AUTO_APPROVE', true),
        'cookie_days' => 30,
    ],

    // Days between installments.
    'installment_interval_days' => 30,

    // Enabled online gateways (bank transfer is always available when bank details are set).
    'gateways' => array_filter(explode(',', env('PAYMENT_GATEWAYS', 'sandbox'))),

    'backup' => [
        'disk' => env('BACKUP_DISK', 'local'),
        'keep' => env('BACKUP_KEEP', 14), // number of archives to keep
    ],
];
