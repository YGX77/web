<?php

/*
|--------------------------------------------------------------------------
| Feature switches
|--------------------------------------------------------------------------
| Every feature can be turned on/off from Admin → الميزات. State is stored in the
| settings table; the values below are the defaults.
|
|   label     shown in the admin page
|   help      one-line explanation
|   default   initial state
|   requires  parent feature that must also be on
|   routes    route-name patterns that return 404 while the feature is off
|
| In code: feature('blog') — in Blade: @feature('blog') ... @endfeature
*/

return [
    'groups' => [
        'pages' => 'صفحات الموقع العامة',
        'home' => 'أقسام الصفحة الرئيسية',
        'accounts' => 'الحسابات والدخول',
        'catalog' => 'الدورات والبرامج',
        'learning' => 'قاعة التعلم',
        'commerce' => 'التسجيل والدفع',
        'marketing' => 'التسويق',
        'notifications' => 'الإشعارات والتذكيرات',
        'support' => 'الدعم والتواصل',
        'system' => 'النظام',
    ],

    'features' => [
        // ---- Public pages
        'about' => ['group' => 'pages', 'label' => 'صفحة من نحن', 'routes' => ['about']],
        'founder' => ['group' => 'pages', 'label' => 'صفحة الدكتور أحمد جاد', 'routes' => ['founder']],
        'blog' => ['group' => 'pages', 'label' => 'المدونة (المقالات)', 'routes' => ['blog.index']],
        'library' => ['group' => 'pages', 'label' => 'المكتبة التعليمية', 'routes' => ['library.*']],
        'events' => ['group' => 'pages', 'label' => 'الفعاليات والمحاضرات العامة', 'routes' => ['events.*', 'admin.resources.*:events', 'admin.resources.*:event-registrations']],
        'events_registration' => ['group' => 'pages', 'label' => 'التسجيل في الفعاليات', 'requires' => 'events', 'routes' => ['events.register']],
        'testimonials' => ['group' => 'pages', 'label' => 'صفحة آراء المتدربين', 'routes' => ['testimonials.*']],
        'testimonials_submit' => ['group' => 'pages', 'label' => 'إرسال المتدربين لآرائهم', 'requires' => 'testimonials', 'routes' => ['testimonials.store']],
        'faq' => ['group' => 'pages', 'label' => 'الأسئلة الشائعة', 'routes' => ['faq', 'admin.resources.*:faqs']],
        'certificate_verify' => ['group' => 'pages', 'label' => 'صفحة التحقق من الشهادات', 'requires' => 'certificates', 'routes' => ['certificates.verify']],
        'sitemap' => ['group' => 'pages', 'label' => 'خريطة الموقع لمحركات البحث (sitemap.xml)', 'routes' => ['sitemap']],

        // ---- Home page sections
        'home_search' => ['group' => 'home', 'label' => 'مربع البحث في الواجهة'],
        'home_features' => ['group' => 'home', 'label' => 'شريط المزايا (وصول مرن، شهادات...)'],
        'home_categories' => ['group' => 'home', 'label' => 'قسم المجالات / التصنيفات'],
        'home_popular' => ['group' => 'home', 'label' => 'قسم الدورات الأكثر شعبية'],
        'home_programs' => ['group' => 'home', 'label' => 'قسم البرامج المتكاملة'],
        'home_events' => ['group' => 'home', 'label' => 'قسم الفعاليات القادمة', 'requires' => 'events'],
        'home_testimonials' => ['group' => 'home', 'label' => 'قسم آراء المتدربين', 'requires' => 'testimonials'],
        'home_blog' => ['group' => 'home', 'label' => 'قسم أحدث المقالات', 'requires' => 'blog'],
        'home_cta' => ['group' => 'home', 'label' => 'شريط الدعوة للتسجيل'],

        // ---- Accounts
        'registration' => ['group' => 'accounts', 'label' => 'إنشاء حسابات جديدة', 'help' => 'عند الإيقاف لا يمكن لأحد التسجيل؛ يمكن للإدارة إنشاء الحسابات يدوياً.', 'routes' => ['register']],
        'password_reset' => ['group' => 'accounts', 'label' => 'استعادة كلمة المرور بالبريد', 'routes' => ['password.*']],
        'profile_edit' => ['group' => 'accounts', 'label' => 'تعديل المتدرب لبياناته الشخصية', 'routes' => ['student.profile.update']],
        'two_factor' => ['group' => 'accounts', 'label' => 'التحقق بخطوتين (2FA) عبر تطبيق المصادقة', 'help' => 'Google Authenticator / Microsoft Authenticator / Authy.', 'routes' => ['security', 'two-factor.*']],
        'two_factor_required_staff' => ['group' => 'accounts', 'label' => 'إلزام فريق الإدارة بالتحقق بخطوتين', 'default' => false, 'requires' => 'two_factor', 'help' => 'من لم يفعّله لا يستطيع دخول لوحة الإدارة حتى يفعّله.'],
        'impersonation' => ['group' => 'accounts', 'label' => 'دخول الإدارة بحساب المستخدم (للدعم)', 'routes' => ['admin.users.impersonate']],

        // ---- Catalog
        'type_recorded' => ['group' => 'catalog', 'label' => 'الدورات المسجلة', 'help' => 'عند الإيقاف تختفي من الموقع (يبقى وصول المسجلين قائماً).'],
        'type_live' => ['group' => 'catalog', 'label' => 'الدورات المباشرة'],
        'type_program' => ['group' => 'catalog', 'label' => 'البرامج التدريبية المتكاملة'],
        'catalog_filters' => ['group' => 'catalog', 'label' => 'البحث والتصفية في صفحة الدورات'],
        'packages' => ['group' => 'catalog', 'label' => 'باقات الدورات', 'routes' => ['admin.resources.*:packages']],
        'subscriptions' => ['group' => 'catalog', 'label' => 'الاشتراكات الزمنية', 'routes' => ['admin.resources.*:subscriptions']],
        'categories' => ['group' => 'catalog', 'label' => 'التصنيفات', 'routes' => ['admin.resources.*:categories']],

        // ---- Learning
        'lesson_preview' => ['group' => 'learning', 'label' => 'دروس المعاينة المجانية لغير المسجلين'],
        'lesson_resume' => ['group' => 'learning', 'label' => 'حفظ نقطة التوقف والاستكمال منها', 'routes' => ['learn.progress']],
        'favorites' => ['group' => 'learning', 'label' => 'الدروس المفضلة', 'routes' => ['learn.favorite', 'student.favorites']],
        'notes' => ['group' => 'learning', 'label' => 'ملاحظات المتدرب على الدروس', 'routes' => ['learn.note']],
        'downloads' => ['group' => 'learning', 'label' => 'الملفات والمواد التعليمية المرفقة', 'routes' => ['learn.download']],
        'drip' => ['group' => 'learning', 'label' => 'المحتوى المتدرج (فتح الدروس بعد أيام)'],
        'live_sessions' => ['group' => 'learning', 'label' => 'المحاضرات المباشرة وصفحة المواعيد', 'routes' => ['student.schedule']],
        'quizzes' => ['group' => 'learning', 'label' => 'الاختبارات والتقييمات', 'help' => 'عند الإيقاف لا تُشترط الاختبارات للحصول على الشهادة.', 'routes' => ['quizzes.*']],
        'certificates' => ['group' => 'learning', 'label' => 'الشهادات', 'routes' => ['student.certificates', 'certificates.show', 'admin.certificates.*', 'admin.resources.*:certificates']],
        'certificates_auto' => ['group' => 'learning', 'label' => 'الإصدار التلقائي للشهادة عند الإكمال', 'requires' => 'certificates'],

        // ---- Commerce
        'paid_enrollment' => ['group' => 'commerce', 'label' => 'التسجيل المدفوع (الشراء)', 'help' => 'عند الإيقاف يظهر «التسجيل مغلق» على الدورات المدفوعة.', 'routes' => ['checkout.*']],
        'free_enrollment' => ['group' => 'commerce', 'label' => 'التسجيل في الدورات المجانية'],
        'installments' => ['group' => 'commerce', 'label' => 'التقسيط'],
        'coupons' => ['group' => 'commerce', 'label' => 'أكواد الخصم', 'routes' => ['admin.resources.*:coupons']],
        'gateway_sandbox' => ['group' => 'commerce', 'label' => 'بوابة الدفع التجريبية (للاختبار فقط)', 'default' => true],
        'gateway_stripe' => ['group' => 'commerce', 'label' => 'الدفع بالبطاقة (Stripe)'],
        'bank_transfer' => ['group' => 'commerce', 'label' => 'التحويل البنكي ورفع الإيصال', 'routes' => ['payments.transfer']],
        'manual_orders' => ['group' => 'commerce', 'label' => 'التسجيل اليدوي من الإدارة', 'routes' => ['admin.orders.create', 'admin.orders.store']],

        // ---- Marketing
        'affiliates' => ['group' => 'marketing', 'label' => 'التسويق بالعمولة', 'routes' => ['student.affiliate*', 'admin.commissions.*', 'admin.resources.*:affiliates', 'admin.resources.*:commissions']],
        'newsletter' => ['group' => 'marketing', 'label' => 'النشرة البريدية', 'routes' => ['newsletter.*', 'admin.resources.*:subscribers']],
        'campaigns' => ['group' => 'marketing', 'label' => 'الحملات والإشعارات الجماعية', 'routes' => ['admin.campaigns.*', 'admin.resources.*:campaigns']],

        // ---- Notifications
        'notify_database' => ['group' => 'notifications', 'label' => 'الإشعارات داخل المنصة', 'routes' => ['student.notifications*']],
        'notify_mail' => ['group' => 'notifications', 'label' => 'إشعارات البريد الإلكتروني'],
        'notify_whatsapp' => ['group' => 'notifications', 'label' => 'إشعارات واتساب'],
        'reminders_live' => ['group' => 'notifications', 'label' => 'تذكير بالمحاضرات والفعاليات'],
        'reminders_installments' => ['group' => 'notifications', 'label' => 'تذكير بمواعيد الأقساط', 'requires' => 'installments'],
        'whatsapp_button' => ['group' => 'notifications', 'label' => 'زر واتساب العائم في الموقع'],

        // ---- Support
        'support_tickets' => ['group' => 'support', 'label' => 'تذاكر الدعم الفني والإداري', 'routes' => ['student.support*', 'admin.tickets.*']],
        'contact' => ['group' => 'support', 'label' => 'صفحة ونموذج اتصل بنا', 'routes' => ['contact', 'contact.send', 'admin.messages.*']],

        // ---- System
        'reports' => ['group' => 'system', 'label' => 'التقارير', 'routes' => ['admin.reports*']],
        'backups' => ['group' => 'system', 'label' => 'النسخ الاحتياطي اليومي التلقائي'],
        'activity_log' => ['group' => 'system', 'label' => 'سجل النشاط', 'routes' => ['admin.resources.*:activity']],
        'language_switch' => ['group' => 'system', 'label' => 'مبدّل اللغات (عند تفعيل أكثر من لغة)'],
    ],
];
