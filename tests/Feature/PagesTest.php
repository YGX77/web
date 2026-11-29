<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Smoke test: every GET page renders for the audience it is meant for. */
class PagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    public function test_public_pages_render(): void
    {
        $course = Course::first();
        $urls = ['/', '/about', '/dr-ahmed-gad', '/courses', '/courses?type=live&q=دورة', '/courses/'.$course->slug,
            '/packages', '/events', '/blog', '/library', '/testimonials', '/faq', '/contact', '/certificates/verify',
            '/certificates/verify?code=NOPE', '/sitemap.xml', '/robots.txt', '/login', '/register', '/forgot-password'];
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
        $this->get(route('packages.show', \App\Models\Package::first()))->assertOk();
        $this->get(route('events.show', \App\Models\Event::first()))->assertOk();
        $this->get(route('blog.show', \App\Models\Post::first()))->assertOk();
    }

    public function test_newsletter_subscription(): void
    {
        $this->post('/newsletter', ['email' => 'Fan@Example.com'])->assertRedirect()->assertSessionHas('success');
        $this->post('/newsletter', ['email' => 'fan@example.com'])->assertRedirect();
        $this->assertSame(1, \App\Models\Subscriber::where('email', 'fan@example.com')->count());
    }

    public function test_static_site_export(): void
    {
        config(['app.url' => 'https://example.github.io/web']);
        $dir = 'storage/framework/testing/static-export';
        $this->artisan('site:export', ['dir' => $dir])->assertSuccessful();
        $index = file_get_contents(base_path($dir.'/index.html'));
        $this->assertStringContainsString('https://example.github.io/web/css/app.css', $index);
        $this->assertStringContainsString('static-banner', $index);
        $this->assertStringContainsString('https://example.github.io/web/courses/type-live/', $index);
        $this->assertFileExists(base_path($dir.'/courses/'.Course::first()->slug.'/index.html'));
        $this->assertFileExists(base_path($dir.'/404.html'));
        \Illuminate\Support\Facades\File::deleteDirectory(base_path($dir));
    }

    public function test_guest_is_redirected_from_private_areas(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_student_pages_render(): void
    {
        $student = User::where('email', 'student@jad-institute.test')->first();
        foreach (['/dashboard', '/my/courses', '/my/favorites', '/my/schedule', '/my/certificates', '/my/orders',
            '/my/notifications', '/my/profile', '/my/support', '/my/support/new', '/my/affiliate'] as $url) {
            $this->actingAs($student)->get($url)->assertOk();
        }
        $this->actingAs($student)->get('/admin')->assertForbidden();
    }

    public function test_every_admin_screen_renders_for_admin(): void
    {
        $admin = User::whereHas('role', fn ($q) => $q->where('name', 'admin'))->first();
        $course = Course::first();
        $this->actingAs($admin);

        foreach (array_keys(config('admin.resources')) as $slug) {
            $this->get(route('admin.resources.index', $slug))->assertOk();
            if (config("admin.resources.$slug")::$canCreate) {
                $this->get(route('admin.resources.create', $slug))->assertOk();
            }
            $resource = config("admin.resources.$slug");
            $first = $resource::scope($resource::$model::query(), request()->setUserResolver(fn () => $admin))->first();
            if ($first && config("admin.resources.$slug")::$canEdit) {
                $this->get(route('admin.resources.edit', [$slug, $first->getKey()]))->assertOk();
            }
            $this->get(route('admin.resources.export', $slug))->assertOk();
        }

        foreach (['/admin', '/admin/orders', '/admin/orders/create', '/admin/payments', '/admin/tickets', '/admin/messages',
            '/admin/reports', '/admin/settings', '/admin/reports/export/sales', '/admin/reports/export/courses'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get(route('admin.curriculum', $course))->assertOk();
        $this->get(route('admin.courses.learners', $course))->assertOk();
        $this->get(route('admin.lessons.edit', $course->lessons()->first()))->assertOk();
        $this->get(route('admin.lessons.create', $course->modules()->first()))->assertOk();
        $this->get(route('admin.quizzes.edit', $course->quizzes()->first()))->assertOk();
    }

    public function test_instructor_only_sees_own_courses_and_limited_menu(): void
    {
        $instructor = User::where('email', 'dr.ahmed@jad-institute.test')->first();
        $other = Course::create(['title' => 'دورة مدرب آخر', 'status' => 'published']);
        $this->actingAs($instructor);

        $this->get(route('admin.resources.index', 'courses'))->assertOk()->assertDontSee('دورة مدرب آخر');
        $this->get(route('admin.curriculum', $other))->assertForbidden();
        $this->get(route('admin.orders.index'))->assertForbidden();
        $this->get(route('admin.resources.index', 'roles'))->assertForbidden();
    }
}
