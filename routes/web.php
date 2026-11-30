<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\LearnController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\Student;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website
|--------------------------------------------------------------------------
*/
Route::controller(PublicController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/about', 'about')->name('about');
    Route::get('/dr-ahmed-gad', 'founder')->name('founder');
    Route::get('/courses', 'courses')->name('courses.index');
    Route::get('/courses/{course}', 'course')->name('courses.show');
    Route::get('/packages', 'packages')->name('packages.index');
    Route::get('/packages/{package}', 'package')->name('packages.show');
    Route::get('/events', 'events')->name('events.index');
    Route::get('/events/{event}', 'event')->name('events.show');
    Route::post('/events/{event}/register', 'registerEvent')->name('events.register')->middleware('throttle:10,1');
    Route::get('/blog', 'blog')->name('blog.index');
    Route::get('/library', 'library')->name('library.index');
    Route::get('/blog/{post}', 'post')->name('blog.show');
    Route::get('/library/{post}/download', 'downloadResource')->name('library.download');
    Route::get('/testimonials', 'testimonials')->name('testimonials.index');
    Route::post('/testimonials', 'storeTestimonial')->name('testimonials.store')->middleware(['auth', 'throttle:5,1']);
    Route::get('/certificates/verify', 'verifyCertificate')->name('certificates.verify');
    Route::get('/certificates/{code}', 'certificate')->name('certificates.show');
    Route::get('/faq', 'faq')->name('faq');
    Route::get('/contact', 'contact')->name('contact');
    Route::post('/newsletter', 'subscribe')->name('newsletter.subscribe')->middleware('throttle:5,1');
    Route::post('/contact', 'sendContact')->name('contact.send')->middleware('throttle:5,1');
    Route::get('/sitemap.xml', 'sitemap')->name('sitemap');
    Route::get('/robots.txt', 'robots');
});

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/forgot-password', [PasswordController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'sendLink'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/reset-password/{token}', [PasswordController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'reset'])->name('password.update');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Two-factor authentication
Route::get('/two-factor-challenge', [Auth\TwoFactorChallengeController::class, 'show'])->name('two-factor.challenge')->middleware('guest');
Route::post('/two-factor-challenge', [Auth\TwoFactorChallengeController::class, 'verify'])->name('two-factor.verify')->middleware(['guest', 'throttle:two-factor']);
Route::middleware('auth')->controller(Auth\TwoFactorController::class)->group(function () {
    Route::get('/my/security', 'show')->name('security');
    Route::post('/my/security/two-factor', 'enable')->name('two-factor.enable');
    Route::post('/my/security/two-factor/confirm', 'confirm')->name('two-factor.confirm')->middleware('throttle:two-factor');
    Route::delete('/my/security/two-factor', 'disable')->name('two-factor.disable');
    Route::post('/my/security/recovery-codes', 'recoveryCodes')->name('two-factor.recovery-codes');
});

/*
|--------------------------------------------------------------------------
| Checkout & payments
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/checkout/{type}/{id}', [CheckoutController::class, 'show'])->name('checkout.show')->whereIn('type', ['course', 'package']);
    Route::post('/checkout/{type}/{id}', [CheckoutController::class, 'store'])->name('checkout.store')->whereIn('type', ['course', 'package']);
    Route::post('/payments/{payment}/pay', [PaymentController::class, 'pay'])->name('payments.pay');
    Route::post('/payments/{payment}/transfer', [PaymentController::class, 'uploadTransfer'])->name('payments.transfer');
    Route::get('/payments/{payment}/return/{gateway}', [PaymentController::class, 'return'])->name('payments.return');
    Route::get('/payments/{payment}/sandbox', [PaymentController::class, 'sandbox'])->name('payments.sandbox');
});
Route::post('/payments/webhook/{gateway}', [PaymentController::class, 'webhook'])->name('payments.webhook');

/*
|--------------------------------------------------------------------------
| Learner area
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [Student\DashboardController::class, 'index'])->name('student.dashboard');
    Route::get('/my/courses', [Student\DashboardController::class, 'courses'])->name('student.courses');
    Route::get('/my/favorites', [Student\DashboardController::class, 'favorites'])->name('student.favorites');
    Route::get('/my/schedule', [Student\DashboardController::class, 'schedule'])->name('student.schedule');
    Route::get('/my/certificates', [Student\DashboardController::class, 'certificates'])->name('student.certificates');
    Route::get('/my/orders', [Student\OrderController::class, 'index'])->name('student.orders');
    Route::get('/my/orders/{order:number}', [Student\OrderController::class, 'show'])->name('student.orders.show');
    Route::get('/my/receipts/{payment}', [Student\OrderController::class, 'receipt'])->name('student.receipt');
    Route::get('/my/notifications', [Student\DashboardController::class, 'notifications'])->name('student.notifications');
    Route::post('/my/notifications/read', [Student\DashboardController::class, 'markNotificationsRead'])->name('student.notifications.read');
    Route::get('/my/profile', [Student\ProfileController::class, 'edit'])->name('student.profile');
    Route::put('/my/profile', [Student\ProfileController::class, 'update'])->name('student.profile.update');
    Route::put('/my/password', [Student\ProfileController::class, 'password'])->name('student.password');

    Route::get('/my/support', [Student\SupportController::class, 'index'])->name('student.support');
    Route::get('/my/support/new', [Student\SupportController::class, 'create'])->name('student.support.create');
    Route::post('/my/support', [Student\SupportController::class, 'store'])->name('student.support.store');
    Route::get('/my/support/{ticket}', [Student\SupportController::class, 'show'])->name('student.support.show');
    Route::post('/my/support/{ticket}/reply', [Student\SupportController::class, 'reply'])->name('student.support.reply');

    Route::get('/my/affiliate', [Student\AffiliateController::class, 'index'])->name('student.affiliate');
    Route::post('/my/affiliate', [Student\AffiliateController::class, 'join'])->name('student.affiliate.join');
    Route::put('/my/affiliate', [Student\AffiliateController::class, 'update'])->name('student.affiliate.update');

    // Learning hall
    Route::post('/courses/{course}/enroll', [LearnController::class, 'enroll'])->name('learn.enroll');
    Route::get('/learn/{course}', [LearnController::class, 'course'])->name('learn.course');
    Route::get('/learn/{course}/lessons/{lesson}', [LearnController::class, 'lesson'])->name('learn.lesson');
    Route::post('/learn/lessons/{lesson}/progress', [LearnController::class, 'progress'])->name('learn.progress');
    Route::post('/learn/lessons/{lesson}/complete', [LearnController::class, 'complete'])->name('learn.complete');
    Route::post('/learn/lessons/{lesson}/favorite', [LearnController::class, 'favorite'])->name('learn.favorite');
    Route::post('/learn/lessons/{lesson}/notes', [LearnController::class, 'note'])->name('learn.note');
    Route::get('/learn/attachments/{attachment}', [LearnController::class, 'download'])->name('learn.download');
    Route::get('/learn/{course}/quizzes/{quiz}', [QuizController::class, 'show'])->name('quizzes.show');
    Route::post('/learn/{course}/quizzes/{quiz}', [QuizController::class, 'submit'])->name('quizzes.submit');
    Route::get('/learn/{course}/attempts/{attempt}', [QuizController::class, 'result'])->name('quizzes.result');
});

/*
|--------------------------------------------------------------------------
| Admin panel (single central dashboard, permission based)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'can:dashboard.view', \App\Http\Middleware\RequireTwoFactorForStaff::class])->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    // Course builder: levels → modules → lessons / quizzes → questions
    Route::middleware('can:courses.manage-any')->controller(Admin\CurriculumController::class)->group(function () {
        Route::get('/courses/{course}/curriculum', 'show')->name('curriculum');
        Route::post('/courses/{course}/levels', 'storeLevel')->name('levels.store');
        Route::put('/levels/{level}', 'updateLevel')->name('levels.update');
        Route::delete('/levels/{level}', 'destroyLevel')->name('levels.destroy');
        Route::post('/courses/{course}/modules', 'storeModule')->name('modules.store');
        Route::put('/modules/{module}', 'updateModule')->name('modules.update');
        Route::delete('/modules/{module}', 'destroyModule')->name('modules.destroy');
        Route::get('/modules/{module}/lessons/create', 'createLesson')->name('lessons.create');
        Route::post('/modules/{module}/lessons', 'storeLesson')->name('lessons.store');
        Route::get('/lessons/{lesson}/edit', 'editLesson')->name('lessons.edit');
        Route::put('/lessons/{lesson}', 'updateLesson')->name('lessons.update');
        Route::delete('/lessons/{lesson}', 'destroyLesson')->name('lessons.destroy');
        Route::post('/lessons/{lesson}/attachments', 'storeAttachment')->name('attachments.store');
        Route::delete('/attachments/{attachment}', 'destroyAttachment')->name('attachments.destroy');
        Route::post('/courses/{course}/quizzes', 'storeQuiz')->name('quizzes.store');
        Route::get('/quizzes/{quiz}/edit', 'editQuiz')->name('quizzes.edit');
        Route::put('/quizzes/{quiz}', 'updateQuiz')->name('quizzes.update');
        Route::delete('/quizzes/{quiz}', 'destroyQuiz')->name('quizzes.destroy');
        Route::post('/quizzes/{quiz}/questions', 'storeQuestion')->name('questions.store');
        Route::put('/questions/{question}', 'updateQuestion')->name('questions.update');
        Route::delete('/questions/{question}', 'destroyQuestion')->name('questions.destroy');
        Route::post('/courses/{course}/reorder', 'reorder')->name('curriculum.reorder');
        Route::get('/courses/{course}/learners', 'learners')->name('courses.learners');
    });

    // Orders & payments
    Route::middleware('can:orders.manage')->controller(Admin\OrderController::class)->group(function () {
        Route::get('/orders', 'index')->name('orders.index');
        Route::get('/orders/create', 'create')->name('orders.create');
        Route::post('/orders', 'store')->name('orders.store');
        Route::get('/orders/{order}', 'show')->name('orders.show');
        Route::post('/orders/{order}/cancel', 'cancel')->name('orders.cancel');
        Route::get('/payments', 'payments')->name('payments.index');
        Route::post('/payments/{payment}/approve', 'approve')->name('payments.approve');
        Route::post('/payments/{payment}/reject', 'reject')->name('payments.reject');
        Route::get('/payments/{payment}/receipt-file', 'receiptFile')->name('payments.receipt-file');
    });

    Route::middleware('can:certificates.manage')->group(function () {
        Route::post('/certificates/issue', [Admin\ActionController::class, 'issueCertificate'])->name('certificates.issue');
        Route::post('/certificates/{certificate}/revoke', [Admin\ActionController::class, 'revokeCertificate'])->name('certificates.revoke');
    });
    Route::post('/campaigns/{campaign}/send', [Admin\ActionController::class, 'sendCampaign'])->name('campaigns.send')->middleware('can:notifications.manage');
    Route::post('/commissions/{commission}/status', [Admin\ActionController::class, 'commissionStatus'])->name('commissions.status')->middleware('can:affiliates.manage');
    Route::post('/users/{user}/impersonate', [Admin\ActionController::class, 'impersonate'])->name('users.impersonate')->middleware('can:roles.manage');
    Route::post('/users/{user}/reset-two-factor', [Admin\ActionController::class, 'resetTwoFactor'])->name('users.reset-two-factor')->middleware('can:roles.manage');

    Route::middleware('can:support.manage')->controller(Admin\SupportController::class)->group(function () {
        Route::get('/tickets', 'index')->name('tickets.index');
        Route::get('/tickets/{ticket}', 'show')->name('tickets.show');
        Route::post('/tickets/{ticket}/reply', 'reply')->name('tickets.reply');
        Route::post('/tickets/{ticket}/status', 'status')->name('tickets.status');
        Route::get('/messages', 'messages')->name('messages.index');
        Route::get('/messages/{message}', 'message')->name('messages.show');
    });

    Route::middleware('can:reports.view')->group(function () {
        Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports');
        Route::get('/reports/export/{report}', [Admin\ReportController::class, 'export'])->name('reports.export');
    });

    Route::middleware('can:settings.manage')->group(function () {
        Route::get('/features', [Admin\FeatureController::class, 'edit'])->name('features');
        Route::put('/features', [Admin\FeatureController::class, 'update'])->name('features.update');
        Route::get('/settings', [Admin\SettingController::class, 'edit'])->name('settings');
        Route::put('/settings', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/backup', [Admin\SettingController::class, 'backup'])->name('settings.backup');
        Route::get('/settings/backups/{file}', [Admin\SettingController::class, 'downloadBackup'])->name('settings.backups.download');
    });

    // Generic CRUD for every other resource (see app/Admin/Resources)
    Route::controller(Admin\ResourceController::class)->group(function () {
        Route::get('/r/{resource}', 'index')->name('resources.index');
        Route::get('/r/{resource}/create', 'create')->name('resources.create');
        Route::post('/r/{resource}', 'store')->name('resources.store');
        Route::get('/r/{resource}/{id}/edit', 'edit')->name('resources.edit');
        Route::put('/r/{resource}/{id}', 'update')->name('resources.update');
        Route::delete('/r/{resource}/{id}', 'destroy')->name('resources.destroy');
        Route::get('/r/{resource}/export/csv', 'export')->name('resources.export');
    });
});
Route::post('/admin/stop-impersonating', [Admin\ActionController::class, 'stopImpersonating'])->name('admin.stop-impersonating')->middleware('auth');
