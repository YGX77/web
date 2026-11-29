<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Production-safe seed: roles, the first administrator and default settings.
     * Demo content: php artisan db:seed --class=DemoSeeder
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        User::firstOrCreate(['email' => env('ADMIN_EMAIL', 'admin@jad-institute.test')], [
            'name' => 'مدير المنصة',
            'password' => env('ADMIN_PASSWORD', 'password'),
            'role_id' => Role::where('name', 'admin')->value('id'),
            'email_verified_at' => now(),
        ]);

        $defaults = [
            'site_name' => 'المعهد الدولي جاد',
            'site_tagline' => 'منهج · تدريب · تطوير — المقر الإلكتروني الرسمي لبرامج الدكتور أحمد جاد أبو الوفا التدريبية.',
            'site_description' => 'منصة تعليمية متكاملة تضم الدورات المسجلة والمباشرة والبرامج التدريبية المتكاملة مع الشهادات المعتمدة.',
            'home_intro' => 'تعلّم بإشراف الدكتور أحمد جاد أبو الوفا من خلال دورات مسجلة ومباشرة وبرامج تدريبية متكاملة بمستويات متدرجة وشهادات قابلة للتحقق.',
            'founder_name' => 'الدكتور أحمد جاد أبو الوفا',
            'founder_title' => 'مؤسس المعهد الدولي جاد',
            'about_body' => 'المعهد الدولي جاد مؤسسة تدريبية تقدم برامج نوعية عبر الإنترنت.',
            'about_vision' => 'أن نكون المرجع الأول للتدريب المتخصص عن بعد في العالم العربي.',
            'about_mission' => 'تقديم تعليم عملي عالي الجودة يسهل الوصول إليه من أي مكان.',
            'bank_details' => "اسم البنك: ...\nاسم الحساب: المعهد الدولي جاد\nرقم الحساب / IBAN: ...",
        ];
        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
        \Illuminate\Support\Facades\Cache::forget('settings');
    }
}
