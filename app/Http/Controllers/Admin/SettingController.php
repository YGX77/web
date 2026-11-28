<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    /** Editable site settings: key => [label, type] */
    public const FIELDS = [
        'المعلومات العامة' => [
            'site_name' => ['اسم المنصة', 'text'],
            'site_tagline' => ['الشعار النصي', 'text'],
            'site_description' => ['وصف المنصة (SEO)', 'textarea'],
            'home_intro' => ['نص الترحيب في الصفحة الرئيسية', 'textarea'],
        ],
        'من نحن' => [
            'about_body' => ['نبذة عن المعهد', 'textarea'],
            'about_vision' => ['الرؤية', 'textarea'],
            'about_mission' => ['الرسالة', 'textarea'],
            'about_goals' => ['الأهداف (سطر لكل هدف)', 'textarea'],
        ],
        'الدكتور أحمد جاد' => [
            'founder_name' => ['الاسم', 'text'],
            'founder_title' => ['الصفة', 'text'],
            'founder_bio' => ['السيرة الذاتية', 'textarea'],
            'founder_experience' => ['الخبرات (سطر لكل خبرة)', 'textarea'],
            'founder_fields' => ['المجالات التدريبية (سطر لكل مجال)', 'textarea'],
        ],
        'التواصل' => [
            'contact_email' => ['البريد الإلكتروني', 'text'],
            'contact_phone' => ['الهاتف', 'text'],
            'contact_whatsapp' => ['واتساب (أرقام فقط مع رمز الدولة)', 'text'],
            'contact_address' => ['العنوان', 'text'],
            'social_facebook' => ['فيسبوك', 'text'],
            'social_youtube' => ['يوتيوب', 'text'],
            'social_instagram' => ['إنستغرام', 'text'],
            'social_x' => ['X / تويتر', 'text'],
            'social_telegram' => ['تيليغرام', 'text'],
        ],
        'الدفع' => [
            'bank_details' => ['بيانات التحويل البنكي (تظهر للمتدرب)', 'textarea'],
            'payment_terms' => ['شروط الدفع والاسترجاع', 'textarea'],
        ],
    ];

    public function edit()
    {
        $values = Setting::pluck('value', 'key');
        $backups = collect(Storage::disk(config('lms.backup.disk'))->files('backups'))->sortDesc()->values();

        return view('admin.settings', ['groups' => self::FIELDS, 'values' => $values, 'backups' => $backups]);
    }

    public function update(Request $request)
    {
        $keys = collect(self::FIELDS)->flatMap(fn ($g) => array_keys($g))->all();
        $rules = array_fill_keys($keys, 'nullable|string|max:20000');
        Setting::put($request->validate($rules));
        ActivityLog::record('settings:update');

        return back()->with('success', 'تم حفظ الإعدادات.');
    }

    public function backup()
    {
        Artisan::call('lms:backup');

        return back()->with('success', trim(Artisan::output()) ?: 'تم إنشاء نسخة احتياطية.');
    }

    public function downloadBackup(string $file)
    {
        $path = 'backups/'.basename($file);
        abort_unless(Storage::disk(config('lms.backup.disk'))->exists($path), 404);

        return Storage::disk(config('lms.backup.disk'))->download($path);
    }
}
