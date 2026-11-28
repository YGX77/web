<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Event;
use App\Models\Faq;
use App\Models\Package;
use App\Models\Post;
use App\Models\Role;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Sample catalog to try the platform end-to-end. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $instructor = User::firstOrCreate(['email' => 'dr.ahmed@jad-institute.test'], [
            'name' => 'د. أحمد جاد أبو الوفا', 'password' => 'password', 'headline' => 'مدرب ومستشار',
            'role_id' => Role::where('name', 'instructor')->value('id'),
        ]);
        User::firstOrCreate(['email' => 'student@jad-institute.test'], [
            'name' => 'متدرب تجريبي', 'password' => 'password', 'phone' => '+966500000000',
            'role_id' => Role::where('name', 'student')->value('id'),
        ]);

        $cats = collect(['التنمية الذاتية', 'الإدارة والقيادة', 'الإرشاد والتدريب'])
            ->map(fn ($n, $i) => Category::firstOrCreate(['name' => $n], ['position' => $i]));

        $definitions = [
            ['type' => 'recorded', 'title' => 'مهارات التواصل الفعال', 'price' => 49, 'access_days' => 365, 'featured' => true],
            ['type' => 'live', 'title' => 'دورة القيادة المباشرة', 'price' => 150, 'access_days' => null, 'featured' => true, 'installments' => 3],
            ['type' => 'program', 'title' => 'برنامج إعداد المدربين المحترفين', 'price' => 600, 'access_days' => 540, 'featured' => true, 'installments' => 6],
            ['type' => 'recorded', 'title' => 'مقدمة مجانية في التخطيط الشخصي', 'price' => 0, 'access_days' => null, 'featured' => false],
        ];

        $courses = [];
        foreach ($definitions as $i => $def) {
            $course = Course::firstOrCreate(['title' => $def['title']], [
                'type' => $def['type'],
                'category_id' => $cats[$i % 3]->id,
                'instructor_id' => $instructor->id,
                'summary' => 'وصف مختصر لـ'.$def['title'].' يوضح قيمة الدورة للمتدرب.',
                'description' => "<p>تفاصيل {$def['title']}.</p>",
                'outcomes' => "فهم الأساسيات\nتطبيقات عملية\nخطة شخصية للتطوير",
                'requirements' => "الرغبة في التعلم\nاتصال جيد بالإنترنت",
                'duration' => '10 ساعات',
                'price' => $def['price'],
                'access_days' => $def['access_days'],
                'allow_installments' => isset($def['installments']),
                'max_installments' => $def['installments'] ?? 1,
                'status' => 'published',
                'published_at' => now(),
                'is_featured' => $def['featured'],
                'completion_threshold' => 100,
                'starts_on' => $def['type'] === 'live' ? now()->addWeek() : null,
                'schedule_note' => $def['type'] === 'live' ? 'كل سبت الساعة 8 مساءً' : null,
            ]);
            $courses[] = $course;
            if ($course->lessons()->exists()) {
                continue;
            }

            $levelCount = $def['type'] === 'program' ? 2 : 1;
            for ($l = 1; $l <= $levelCount; $l++) {
                $level = $course->levels()->create(['title' => $def['type'] === 'program' ? "المستوى {$l}" : 'محتوى الدورة', 'position' => $l]);
                for ($m = 1; $m <= 2; $m++) {
                    $module = $course->modules()->create(['level_id' => $level->id, 'title' => "الوحدة {$m}", 'position' => $m]);
                    for ($n = 1; $n <= 3; $n++) {
                        $isLive = $def['type'] === 'live' && $n === 3;
                        $module->lessons()->create([
                            'course_id' => $course->id,
                            'title' => $isLive ? "لقاء مباشر {$m}" : "الدرس {$n}",
                            'type' => $isLive ? 'live' : 'video',
                            'video_url' => $isLive ? null : 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                            'duration_seconds' => 600,
                            'live_starts_at' => $isLive ? now()->addDays(7 * $m)->setTime(20, 0) : null,
                            'live_duration_minutes' => $isLive ? 90 : null,
                            'meeting_url' => $isLive ? 'https://zoom.us/j/000000000' : null,
                            'content' => '<p>ملخص الدرس والنقاط الرئيسية.</p>',
                            'is_preview' => $m === 1 && $n === 1,
                            'position' => $n,
                        ]);
                    }
                }
            }

            $quiz = $course->quizzes()->create(['title' => 'الاختبار النهائي', 'pass_score' => 60, 'is_final' => true, 'max_attempts' => 3]);
            $quiz->questions()->createMany([
                ['body' => 'ما أهم عنصر في التواصل الفعال؟', 'type' => 'single', 'options' => ['الاستماع', 'المقاطعة', 'الصمت التام'], 'correct' => [0], 'position' => 1],
                ['body' => 'التخطيط يسبق التنفيذ.', 'type' => 'true_false', 'options' => ['صح', 'خطأ'], 'correct' => [0], 'position' => 2],
                ['body' => 'اختر مهارات القائد:', 'type' => 'multiple', 'options' => ['التحفيز', 'التفويض', 'التسويف'], 'correct' => [0, 1], 'position' => 3],
            ]);
        }

        $bundle = Package::firstOrCreate(['title' => 'باقة التطوير الشامل'], [
            'type' => 'bundle', 'price' => 180, 'sale_price' => 149, 'status' => 'published', 'description' => 'دورتان بسعر مخفض.',
        ]);
        $bundle->courses()->syncWithoutDetaching([$courses[0]->id, $courses[1]->id]);

        Package::firstOrCreate(['title' => 'الاشتراك السنوي الشامل'], [
            'type' => 'subscription', 'price' => 299, 'duration_days' => 365, 'includes_all_courses' => true,
            'status' => 'published', 'description' => 'وصول إلى جميع الدورات المسجلة لمدة عام.', 'allow_installments' => true, 'max_installments' => 2,
        ]);

        Coupon::firstOrCreate(['code' => 'WELCOME20'], ['type' => 'percent', 'value' => 20, 'max_uses' => 100]);

        Event::firstOrCreate(['title' => 'ندوة: مستقبل التدريب عن بعد'], [
            'type' => 'seminar', 'starts_at' => now()->addDays(10)->setTime(19, 0), 'ends_at' => now()->addDays(10)->setTime(21, 0),
            'location' => 'عن بعد', 'meeting_url' => 'https://zoom.us/j/111111111', 'summary' => 'ندوة مفتوحة للجميع.', 'capacity' => 300,
        ]);

        Post::firstOrCreate(['title' => 'خمس نصائح للتعلم الفعال عن بعد'], [
            'type' => 'article', 'status' => 'published', 'published_at' => now(), 'excerpt' => 'نصائح عملية لتحقيق أقصى استفادة.',
            'body' => '<p>محتوى المقال...</p>', 'author_id' => $instructor->id,
        ]);
        Post::firstOrCreate(['title' => 'دليل المتدرب (PDF)'], ['type' => 'resource', 'status' => 'published', 'published_at' => now(), 'excerpt' => 'دليل استخدام المنصة.']);

        Testimonial::firstOrCreate(['name' => 'سارة م.'], ['course_id' => $courses[0]->id, 'rating' => 5, 'title' => 'معلمة', 'body' => 'دورة رائعة غيرت طريقة تواصلي مع طلابي.', 'is_approved' => true, 'is_featured' => true]);
        Testimonial::firstOrCreate(['name' => 'خالد ع.'], ['course_id' => $courses[2]->id, 'rating' => 5, 'title' => 'مدرب معتمد', 'body' => 'برنامج متكامل ومتابعة ممتازة.', 'is_approved' => true, 'is_featured' => true]);

        foreach ([
            ['التسجيل', 'كيف أسجل في دورة؟', 'اختر الدورة ثم اضغط «سجّل الآن» وأكمل خطوات الدفع.'],
            ['الدفع', 'ما طرق الدفع المتاحة؟', 'الدفع الإلكتروني بالبطاقة، أو التحويل البنكي مع رفع الإيصال، ويمكن تقسيط بعض البرامج.'],
            ['التعلم', 'هل يمكنني مشاهدة الدروس في أي وقت؟', 'نعم، الدورات المسجلة متاحة طوال مدة صلاحية الوصول، والمحاضرات المباشرة تُسجَّل.'],
            ['الشهادات', 'كيف أحصل على الشهادة؟', 'تصدر الشهادة تلقائياً عند إكمال الدروس واجتياز الاختبارات المطلوبة، ويمكن التحقق منها برمزها.'],
        ] as $i => [$group, $q, $a]) {
            Faq::firstOrCreate(['question' => $q], ['group' => $group, 'answer' => $a, 'position' => $i]);
        }
    }
}
