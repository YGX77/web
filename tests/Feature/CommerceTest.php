<?php

namespace Tests\Feature;

use App\Models\Affiliate;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommerceTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->student = User::factory()->role('student')->create();
        $this->course = Course::create([
            'title' => 'دورة اختبار', 'status' => 'published', 'price' => 100, 'access_days' => 30,
            'allow_installments' => true, 'max_installments' => 3,
        ]);
    }

    public function test_registration_creates_student_account(): void
    {
        $this->post('/register', [
            'name' => 'أحمد', 'email' => 'new@example.com', 'phone' => '+201000000000',
            'password' => 'secret123', 'password_confirmation' => 'secret123', 'terms' => '1',
        ])->assertRedirect(route('student.dashboard'));

        $user = User::where('email', 'new@example.com')->first();
        $this->assertSame('student', $user->role->name);
        $this->assertAuthenticatedAs($user);
    }

    public function test_online_payment_with_coupon_grants_access(): void
    {
        Coupon::create(['code' => 'HALF', 'type' => 'percent', 'value' => 50]);

        $this->actingAs($this->student)->get(route('checkout.show', ['course', $this->course->id, 'coupon' => 'half']))
            ->assertOk()->assertSee('50');

        $response = $this->post(route('checkout.store', ['course', $this->course->id]), [
            'coupon' => 'HALF', 'method' => 'sandbox', 'installments' => 1, 'terms' => '1',
        ]);
        $payment = Payment::first();
        $response->assertRedirect();
        $this->assertSame('50.00', $payment->amount);

        $this->get(route('payments.return', ['payment' => $payment, 'gateway' => 'sandbox', 'token' => $payment->fresh()->gateway_session, 'result' => 'success']))
            ->assertRedirect(route('student.orders.show', $payment->order));

        $order = $payment->order->fresh();
        $this->assertSame('paid', $order->status);
        $this->assertSame(1, Coupon::first()->used_count);
        $enrollment = Enrollment::where('user_id', $this->student->id)->first();
        $this->assertTrue($enrollment->isActive());
        $this->assertTrue($enrollment->expires_at->between(now()->addDays(29), now()->addDays(31)));
        $this->get(route('learn.course', $this->course))->assertOk();
        $this->get(route('student.receipt', $payment))->assertOk()->assertSee($payment->fresh()->receipt_number);
    }

    public function test_failed_or_forged_sandbox_payment_does_not_grant_access(): void
    {
        $this->actingAs($this->student)->post(route('checkout.store', ['course', $this->course->id]), ['method' => 'sandbox', 'terms' => '1']);
        $payment = Payment::first();
        $this->get(route('payments.return', ['payment' => $payment, 'gateway' => 'sandbox', 'token' => 'wrong', 'result' => 'success']));
        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertDatabaseCount('enrollments', 0);
        $this->get(route('learn.course', $this->course))->assertRedirect(route('courses.show', $this->course));
    }

    public function test_installments_are_scheduled_and_access_starts_after_first_payment(): void
    {
        $this->actingAs($this->student)->post(route('checkout.store', ['course', $this->course->id]), [
            'method' => 'sandbox', 'installments' => 3, 'terms' => '1',
        ]);
        $order = Order::first();
        $this->assertCount(3, $order->payments);
        $this->assertEquals(100.0, $order->payments->sum('amount'));
        $this->assertEquals(today()->addDays(60)->toDateString(), $order->payments[2]->due_date->toDateString());

        $first = $order->payments[0]->fresh();
        app(\App\Services\CheckoutService::class)->markPaid($first, 'sandbox', 'X1');
        $this->assertSame('partially_paid', $order->fresh()->status);
        $this->assertTrue(Enrollment::first()->isActive());

        foreach ($order->payments->slice(1) as $p) {
            app(\App\Services\CheckoutService::class)->markPaid($p, 'sandbox');
        }
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertEquals(100.0, (float) $order->fresh()->amount_paid);
    }

    public function test_bank_transfer_upload_and_admin_approval(): void
    {
        Storage::fake('local');
        Setting::put(['bank_details' => 'IBAN SA00 0000']);
        $admin = User::factory()->role('admin')->create();

        $this->actingAs($this->student)->post(route('checkout.store', ['course', $this->course->id]), ['method' => 'bank_transfer', 'terms' => '1'])
            ->assertRedirect();
        $payment = Payment::first();
        $this->post(route('payments.transfer', $payment), ['receipt' => UploadedFile::fake()->image('r.jpg'), 'reference' => 'TRX-1'])->assertRedirect();
        $this->assertSame('pending_review', $payment->fresh()->status);
        $this->assertDatabaseCount('enrollments', 0);

        // Another learner cannot touch this payment.
        $other = User::factory()->role('student')->create();
        $this->actingAs($other)->post(route('payments.transfer', $payment), ['receipt' => UploadedFile::fake()->image('r.jpg')])->assertForbidden();

        $this->actingAs($admin)->get(route('admin.payments.receipt-file', $payment))->assertOk();
        $this->post(route('admin.payments.approve', $payment))->assertRedirect();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertTrue(Enrollment::where('user_id', $this->student->id)->first()->isActive());
        $this->assertGreaterThan(0, $this->student->notifications()->count());
    }

    public function test_affiliate_referral_earns_commission(): void
    {
        $marketer = User::factory()->role('student')->create();
        $affiliate = Affiliate::create(['user_id' => $marketer->id, 'commission_rate' => 20]);

        $this->get('/?ref='.$affiliate->code)->assertCookie('ref');
        $this->assertSame(1, $affiliate->fresh()->clicks);

        $this->withUnencryptedCookie('ref', (string) $affiliate->id)->actingAs($this->student)
            ->post(route('checkout.store', ['course', $this->course->id]), ['method' => 'sandbox', 'terms' => '1']);
        $order = Order::first();
        $this->assertSame($affiliate->id, $order->affiliate_id);

        app(\App\Services\CheckoutService::class)->markPaid($order->payments->first(), 'sandbox');
        $this->assertEquals(20.0, (float) $affiliate->commissions()->sum('amount'));
    }

    public function test_affiliate_cannot_refer_themselves(): void
    {
        $affiliate = Affiliate::create(['user_id' => $this->student->id]);
        $this->withUnencryptedCookie('ref', (string) $affiliate->id)->actingAs($this->student)
            ->post(route('checkout.store', ['course', $this->course->id]), ['method' => 'sandbox', 'terms' => '1']);
        $this->assertNull(Order::first()->affiliate_id);
    }

    public function test_free_course_one_click_enrollment(): void
    {
        $free = Course::create(['title' => 'مجانية', 'status' => 'published', 'price' => 0]);
        $this->actingAs($this->student)->post(route('learn.enroll', $free))->assertRedirect(route('learn.course', $free));
        $this->assertTrue(Enrollment::where('course_id', $free->id)->first()->isActive());
    }

    public function test_subscription_unlocks_whole_catalog_until_it_ends(): void
    {
        $plan = Package::create(['type' => 'subscription', 'title' => 'سنوي', 'price' => 10, 'duration_days' => 30, 'includes_all_courses' => true, 'status' => 'published']);
        $this->actingAs($this->student)->post(route('checkout.store', ['package', $plan->id]), ['method' => 'sandbox', 'terms' => '1']);
        app(\App\Services\CheckoutService::class)->markPaid(Payment::first(), 'sandbox');

        $this->post(route('learn.enroll', $this->course))->assertRedirect(route('learn.course', $this->course));
        $enrollment = Enrollment::where('course_id', $this->course->id)->first();
        $this->assertSame('subscription', $enrollment->source);

        $this->travel(31)->days();
        $this->get(route('learn.course', $this->course))->assertRedirect(route('courses.show', $this->course));
    }

    public function test_bundle_enrolls_in_every_course(): void
    {
        $second = Course::create(['title' => 'ثانية', 'status' => 'published', 'price' => 50]);
        $bundle = Package::create(['type' => 'bundle', 'title' => 'باقة', 'price' => 120, 'status' => 'published']);
        $bundle->courses()->attach([$this->course->id, $second->id]);

        $this->actingAs($this->student)->post(route('checkout.store', ['package', $bundle->id]), ['method' => 'sandbox', 'terms' => '1']);
        app(\App\Services\CheckoutService::class)->markPaid(Payment::first(), 'sandbox');
        $this->assertSame(2, Enrollment::where('user_id', $this->student->id)->where('status', 'active')->count());
    }

    public function test_admin_manual_order_and_cancellation_revokes_access(): void
    {
        $admin = User::factory()->role('admin')->create();
        $this->actingAs($admin)->post(route('admin.orders.store'), [
            'user_id' => $this->student->id, 'item' => 'course:'.$this->course->id, 'installments' => 2, 'mark_paid' => 'first',
        ])->assertRedirect();
        $order = Order::first();
        $this->assertSame('partially_paid', $order->status);
        $this->assertTrue(Enrollment::first()->isActive());

        $this->post(route('admin.orders.cancel', $order), ['revoke' => '1']);
        $this->assertSame('cancelled', Enrollment::first()->status);
    }

    public function test_invalid_coupon_is_rejected(): void
    {
        Coupon::create(['code' => 'OLD', 'type' => 'fixed', 'value' => 10, 'expires_at' => now()->subDay()]);
        $this->actingAs($this->student)->post(route('checkout.store', ['course', $this->course->id]), ['coupon' => 'OLD', 'method' => 'sandbox', 'terms' => '1'])
            ->assertSessionHasErrors('coupon');
        $this->assertDatabaseCount('orders', 0);
    }
}
