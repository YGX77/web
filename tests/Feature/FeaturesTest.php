<?php

namespace Tests\Feature;

use App\Models\Affiliate;
use App\Models\Course;
use App\Models\Event;
use App\Models\Order;
use App\Models\Post;
use App\Models\User;
use App\Notifications\GeneralNotification;
use App\Services\CheckoutService;
use App\Support\Features;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    private function switchOff(string ...$keys): void
    {
        $features = app(Features::class);
        $states = [];
        foreach (array_keys($features->definitions()) as $key) {
            $states[$key] = ! in_array($key, $keys, true) && ($features->definitions()[$key]['default'] ?? true);
        }
        $features->save($states);
    }

    private function admin(): User
    {
        return User::whereHas('role', fn ($q) => $q->where('name', 'admin'))->first();
    }

    public function test_admin_can_switch_features_from_the_panel(): void
    {
        $this->actingAs($this->admin())->get(route('admin.features'))->assertOk()->assertSee('المدونة');

        $all = array_keys(config('features.features'));
        $this->put(route('admin.features.update'), ['features' => array_values(array_diff($all, ['blog']))])->assertRedirect();

        $this->assertFalse(feature('blog'));
        $this->assertTrue(feature('events'));
        $this->get('/blog')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee(route('blog.index').'"', false);
    }

    public function test_nothing_breaks_with_every_feature_switched_off(): void
    {
        $this->switchOff(...array_keys(config('features.features')));

        $course = Course::first();
        foreach (['/', '/courses', '/courses/'.$course->slug, '/login', '/admin/features'] as $url) {
            $response = $url === '/admin/features' ? $this->actingAs($this->admin())->get($url) : $this->get($url);
            $this->assertNotEquals(500, $response->status(), $url);
        }
        // Every public route is either fine or hidden — never a server error.
        auth()->logout();
        foreach (['/about', '/dr-ahmed-gad', '/packages', '/events', '/blog', '/library', '/testimonials', '/faq', '/contact',
            '/certificates/verify', '/register', '/forgot-password', '/sitemap.xml', '/robots.txt'] as $url) {
            $this->assertContains($this->get($url)->status(), [200, 302, 404], $url);
        }
        $student = User::where('email', 'student@jad-institute.test')->first();
        foreach (['/dashboard', '/my/courses', '/my/orders', '/my/profile', '/my/certificates', '/my/support', '/my/affiliate', '/my/schedule', '/my/favorites', '/my/notifications'] as $url) {
            $this->assertContains($this->actingAs($student)->get($url)->status(), [200, 404], $url);
        }
        $admin = $this->admin();
        foreach (array_keys(config('admin.resources')) as $slug) {
            $this->assertContains($this->actingAs($admin)->get(route('admin.resources.index', $slug))->status(), [200, 404], $slug);
        }
        foreach (['/admin', '/admin/orders', '/admin/payments', '/admin/settings', '/admin/tickets', '/admin/reports'] as $url) {
            $this->assertContains($this->actingAs($admin)->get($url)->status(), [200, 404], $url);
        }
    }

    public function test_pages_and_links_disappear(): void
    {
        $this->switchOff('events', 'registration', 'affiliates', 'support_tickets', 'library');

        $this->get('/events')->assertNotFound();
        $this->get(route('events.show', Event::first()))->assertNotFound();
        $this->get('/register')->assertNotFound();
        $this->get('/library')->assertNotFound();
        $this->get(route('blog.show', Post::where('type', 'resource')->first()))->assertNotFound();
        $this->get(route('blog.show', Post::where('type', 'article')->first()))->assertOk();
        $this->get('/')->assertOk()->assertDontSee(route('events.index').'"', false)->assertDontSee(route('register').'"', false);
        $this->assertFalse(feature('events_registration'), 'child features follow their parent');

        $student = User::where('email', 'student@jad-institute.test')->first();
        $this->actingAs($student)->get('/my/affiliate')->assertNotFound();
        $this->get('/my/support')->assertNotFound();
        $this->get('/dashboard')->assertOk()->assertDontSee(route('student.affiliate'));

        $this->actingAs($this->admin())->get(route('admin.resources.index', 'affiliates'))->assertNotFound();
        $this->get('/admin')->assertOk()->assertDontSee('المسوقون بالعمولة');
    }

    public function test_course_types_can_be_hidden(): void
    {
        $this->switchOff('type_live');
        $live = Course::withoutGlobalScopes()->where('type', 'live')->first();
        $this->get('/courses')->assertOk()->assertDontSee($live->title);
        $this->get('/courses/'.$live->slug)->assertNotFound();
    }

    public function test_commerce_switches(): void
    {
        $course = Course::where('allow_installments', true)->where('price', '>', 0)->first();
        $student = User::where('email', 'student@jad-institute.test')->first();
        \App\Models\Coupon::create(['code' => 'OFF50', 'type' => 'percent', 'value' => 50]);
        $marketer = Affiliate::create(['user_id' => User::factory()->role('student')->create()->id]);
        $this->switchOff('installments', 'coupons', 'affiliates');

        $checkout = app(CheckoutService::class);
        $this->assertSame(1, $checkout->maxInstallments($course));
        $order = $checkout->createOrder($student, $course, 'OFF50', 3, 'sandbox', $marketer->id);
        $this->assertCount(1, $order->payments);
        $this->assertEquals(0, (float) $order->discount);
        $this->assertNull($order->affiliate_id);

        $this->switchOff('paid_enrollment');
        $this->actingAs($student)->get(route('checkout.show', ['course', $course->id]))->assertNotFound();
        $this->get(route('courses.show', $course))->assertSee('التسجيل مغلق حالياً');
    }

    public function test_payment_methods_follow_switches(): void
    {
        \App\Models\Setting::put(['bank_details' => 'IBAN']);
        $course = Course::where('price', '>', 0)->first();
        $student = User::where('email', 'student@jad-institute.test')->first();

        $this->switchOff('bank_transfer');
        $this->actingAs($student)->get(route('checkout.show', ['course', $course->id]))->assertSee('بوابة دفع تجريبية')->assertDontSee('value="bank_transfer"', false);

        $this->switchOff('gateway_sandbox');
        $this->get(route('checkout.show', ['course', $course->id]))->assertSee('value="bank_transfer"', false)->assertDontSee('بوابة دفع تجريبية');
    }

    public function test_notification_channels_follow_switches(): void
    {
        $user = User::where('email', 'student@jad-institute.test')->first();
        $this->switchOff('notify_mail', 'notify_whatsapp');
        $channels = (new GeneralNotification('t', 'b', null, ['database', 'mail', 'whatsapp']))->via($user);
        $this->assertSame(['database'], $channels);
    }

    public function test_quizzes_off_removes_them_from_certificate_requirements(): void
    {
        $course = Course::first();
        $student = User::where('email', 'student@jad-institute.test')->first();
        app(CheckoutService::class)->enroll($student, $course);
        $this->switchOff('quizzes');
        foreach ($course->lessons as $lesson) {
            app(\App\Services\ProgressService::class)->complete($student, $lesson);
        }
        $this->assertSame(1, $student->certificates()->count());

        $this->actingAs($student)->get(route('quizzes.show', [$course, $course->quizzes()->first()]))->assertNotFound();
    }
}
