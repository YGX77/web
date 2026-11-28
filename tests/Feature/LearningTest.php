<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\CheckoutService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LearningTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->student = User::factory()->role('student')->create();
        $this->course = Course::create(['title' => 'برنامج', 'type' => 'program', 'status' => 'published', 'price' => 10]);
        $level = $this->course->levels()->create(['title' => 'المستوى 1']);
        $module = $this->course->modules()->create(['level_id' => $level->id, 'title' => 'وحدة']);
        foreach ([1, 2] as $i) {
            $module->lessons()->create(['course_id' => $this->course->id, 'title' => "درس $i", 'type' => 'video', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ', 'position' => $i]);
        }
        $quiz = $this->course->quizzes()->create(['title' => 'نهائي', 'pass_score' => 50, 'is_final' => true, 'max_attempts' => 2]);
        $quiz->questions()->create(['body' => 'س1', 'type' => 'single', 'options' => ['أ', 'ب'], 'correct' => [1]]);
        $quiz->questions()->create(['body' => 'س2', 'type' => 'multiple', 'options' => ['أ', 'ب', 'ج'], 'correct' => [0, 2]]);
    }

    private function enroll(): Enrollment
    {
        return app(CheckoutService::class)->enroll($this->student, $this->course, 'manual');
    }

    public function test_content_is_locked_without_enrollment_except_previews(): void
    {
        $lesson = $this->course->lessons()->first();
        $this->actingAs($this->student)->get(route('learn.lesson', [$this->course, $lesson]))->assertRedirect(route('courses.show', $this->course));
        $this->post(route('learn.complete', $lesson))->assertForbidden();

        $lesson->update(['is_preview' => true]);
        $this->get(route('learn.lesson', [$this->course, $lesson]))->assertOk()->assertSee('درس معاينة');
    }

    public function test_full_learning_path_issues_certificate(): void
    {
        $this->enroll();
        $this->actingAs($this->student);
        [$l1, $l2] = $this->course->orderedLessons()->all();

        $this->get(route('learn.course', $this->course))->assertOk();
        $this->get(route('learn.lesson', [$this->course, $l1]))->assertOk();
        $this->postJson(route('learn.progress', $l1), ['position' => 95])->assertOk();
        $this->assertSame(95, $this->student->lessonProgress()->first()->position_seconds);
        $this->assertSame($l1->id, Enrollment::first()->last_lesson_id);

        $this->post(route('learn.complete', $l1), ['next' => $l2->id])->assertRedirect(route('learn.lesson', [$this->course, $l2]));
        $this->post(route('learn.complete', $l2));
        $this->assertSame(66, Enrollment::first()->progress); // 2 lessons of 3 items (quiz is required)
        $this->assertDatabaseCount('certificates', 0);

        $quiz = $this->course->quizzes()->first();
        [$q1, $q2] = $quiz->questions->all();
        $this->get(route('quizzes.show', [$this->course, $quiz]))->assertOk();
        $this->post(route('quizzes.submit', [$this->course, $quiz]), ['answers' => [$q1->id => 0, $q2->id => [0]]]);
        $this->assertDatabaseCount('certificates', 0);
        $this->get(route('quizzes.show', [$this->course, $quiz]))->assertOk();
        $this->post(route('quizzes.submit', [$this->course, $quiz]), ['answers' => [$q1->id => 1, $q2->id => [2, 0]]]);

        $certificate = Certificate::first();
        $this->assertNotNull($certificate);
        $this->assertSame('ممتاز', $certificate->grade);
        $this->assertSame(100, Enrollment::first()->progress);
        $this->assertNotNull(Enrollment::first()->completed_at);

        // Attempts are capped.
        $this->post(route('quizzes.submit', [$this->course, $quiz]), ['answers' => []])->assertSessionHas('error');

        // Public verification.
        auth()->logout();
        $this->get(route('certificates.verify', ['code' => strtolower($certificate->code)]))->assertOk()->assertSee($this->student->name);
        $this->get(route('certificates.show', $certificate->code))->assertOk();
    }

    public function test_access_expires(): void
    {
        $this->course->update(['access_days' => 10]);
        $this->enroll();
        $this->actingAs($this->student)->get(route('learn.course', $this->course))->assertOk();
        $this->travel(11)->days();
        $this->get(route('learn.course', $this->course))->assertRedirect(route('courses.show', $this->course));
        $this->artisan('lms:expire-access')->assertSuccessful();
        $this->assertSame('expired', Enrollment::first()->status);
    }

    public function test_drip_content_unlocks_after_days(): void
    {
        $this->enroll();
        $lesson = $this->course->lessons()->first();
        $lesson->update(['drip_days' => 7]);
        $this->actingAs($this->student)->get(route('learn.lesson', [$this->course, $lesson]))->assertRedirect(route('learn.course', $this->course));
        $this->travel(8)->days();
        $this->get(route('learn.lesson', [$this->course, $lesson]))->assertOk();
    }

    public function test_attachments_are_private_and_favorites_work(): void
    {
        Storage::fake('local');
        $lesson = $this->course->lessons()->first();
        $admin = User::factory()->role('admin')->create();
        $this->actingAs($admin)->post(route('admin.attachments.store', $lesson), ['file' => UploadedFile::fake()->create('guide.pdf', 20, 'application/pdf'), 'downloadable' => '1']);
        $attachment = $lesson->attachments()->first();

        $this->actingAs($this->student)->get(route('learn.download', $attachment))->assertForbidden();
        $this->enroll();
        $this->get(route('learn.download', $attachment))->assertOk();

        $this->post(route('learn.favorite', $lesson));
        $this->assertTrue($this->student->favorites()->whereKey($lesson->id)->exists());
        $this->get(route('student.favorites'))->assertSee($lesson->title);
    }

    public function test_admin_builds_course_curriculum(): void
    {
        $admin = User::factory()->role('admin')->create();
        $this->actingAs($admin)->post(route('admin.resources.store', 'courses'), [
            'type' => 'recorded', 'title' => 'دورة جديدة', 'price' => 20, 'currency' => 'USD', 'status' => 'published',
            'completion_threshold' => 100, 'max_installments' => 1,
        ])->assertRedirect();
        $course = Course::where('title', 'دورة جديدة')->first();
        $this->assertNotNull($course->published_at);
        $module = $course->modules()->first();
        $this->assertNotNull($module, 'a default level/module is created');

        $this->post(route('admin.lessons.store', $module), ['title' => 'محاضرة', 'type' => 'live', 'live_starts_at' => now()->addDay()->format('Y-m-d H:i'), 'meeting_url' => 'https://zoom.us/j/1'])
            ->assertRedirect();
        $this->post(route('admin.quizzes.store', $course), ['title' => 'اختبار', 'pass_score' => 70])->assertRedirect();
        $quiz = $course->quizzes()->first();
        $this->post(route('admin.questions.store', $quiz), ['body' => 'صح؟', 'type' => 'true_false', 'correct' => [0]])->assertRedirect();
        $this->assertSame(['صح', 'خطأ'], $quiz->questions()->first()->options);
        $this->assertSame(1, $course->lessons()->count());
    }

    public function test_live_reminders_are_sent_once(): void
    {
        $this->enroll();
        $lesson = $this->course->lessons()->first();
        $lesson->update(['type' => 'live', 'live_starts_at' => now()->addMinutes(30)]);
        $before = $this->student->notifications()->count();
        $this->artisan('lms:reminders')->assertSuccessful();
        $this->artisan('lms:reminders')->assertSuccessful();
        $this->assertSame($before + 1, $this->student->notifications()->count());
    }
}
