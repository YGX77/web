<?php

use App\Admin\Resources;

return [
    // slug => resource class (generic CRUD screens under /admin/r/{slug})
    'resources' => [
        'courses' => Resources\CourseResource::class,
        'categories' => Resources\CategoryResource::class,
        'students' => Resources\UserResource::class,
        'staff' => Resources\StaffResource::class,
        'roles' => Resources\RoleResource::class,
        'enrollments' => Resources\EnrollmentResource::class,
        'packages' => Resources\PackageResource::class,
        'subscriptions' => Resources\SubscriptionResource::class,
        'coupons' => Resources\CouponResource::class,
        'affiliates' => Resources\AffiliateResource::class,
        'commissions' => Resources\CommissionResource::class,
        'certificates' => Resources\CertificateResource::class,
        'events' => Resources\EventResource::class,
        'event-registrations' => Resources\EventRegistrationResource::class,
        'posts' => Resources\PostResource::class,
        'testimonials' => Resources\TestimonialResource::class,
        'faqs' => Resources\FaqResource::class,
        'campaigns' => Resources\CampaignResource::class,
        'subscribers' => Resources\SubscriberResource::class,
        'activity' => Resources\ActivityLogResource::class,
    ],

    // Sidebar: group => [label => [route, params, permission]]
    'menu' => [
        'التعليم' => [
            'الدورات والبرامج' => ['admin.resources.index', ['courses'], 'courses.manage-any'],
            'التصنيفات' => ['admin.resources.index', ['categories'], 'courses.manage_all'],
            'التسجيلات' => ['admin.resources.index', ['enrollments'], 'enrollments.manage'],
            'الشهادات' => ['admin.resources.index', ['certificates'], 'certificates.manage'],
            'الفعاليات والمحاضرات' => ['admin.resources.index', ['events'], 'events.manage'],
        ],
        'المستخدمون' => [
            'المتدربون' => ['admin.resources.index', ['students'], 'students.manage'],
            'المدربون والمشرفون' => ['admin.resources.index', ['staff'], 'staff.manage'],
            'الأدوار والصلاحيات' => ['admin.resources.index', ['roles'], 'roles.manage'],
        ],
        'المبيعات' => [
            'الطلبات' => ['admin.orders.index', [], 'orders.manage'],
            'المدفوعات والتحويلات' => ['admin.payments.index', [], 'orders.manage'],
            'الباقات والاشتراكات' => ['admin.resources.index', ['packages'], 'packages.manage'],
            'اشتراكات المتدربين' => ['admin.resources.index', ['subscriptions'], 'packages.manage'],
            'كوبونات الخصم' => ['admin.resources.index', ['coupons'], 'coupons.manage'],
            'المسوقون بالعمولة' => ['admin.resources.index', ['affiliates'], 'affiliates.manage'],
            'العمولات' => ['admin.resources.index', ['commissions'], 'affiliates.manage'],
        ],
        'المحتوى والتواصل' => [
            'المدونة والمكتبة' => ['admin.resources.index', ['posts'], 'content.manage'],
            'آراء المتدربين' => ['admin.resources.index', ['testimonials'], 'content.manage'],
            'الأسئلة الشائعة' => ['admin.resources.index', ['faqs'], 'content.manage'],
            'الإشعارات والحملات' => ['admin.resources.index', ['campaigns'], 'notifications.manage'],
            'النشرة البريدية' => ['admin.resources.index', ['subscribers'], 'notifications.manage'],
            'تذاكر الدعم' => ['admin.tickets.index', [], 'support.manage'],
            'رسائل التواصل' => ['admin.messages.index', [], 'support.manage'],
        ],
        'النظام' => [
            'التقارير' => ['admin.reports', [], 'reports.view'],
            'الإعدادات والنسخ الاحتياطي' => ['admin.settings', [], 'settings.manage'],
            'سجل النشاط' => ['admin.resources.index', ['activity'], 'roles.manage'],
        ],
    ],
];
