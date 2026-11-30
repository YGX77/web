<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\TwoFactorService;
use App\Support\Features;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AdminsAndTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->admin = User::factory()->role('admin')->create(['email' => 'boss@example.com']);
    }

    private function otp(User $user, int $offsetSteps = 0): string
    {
        $g = new Google2FA;

        return $g->oathTotp(app(TwoFactorService::class)->secret($user->fresh()), $g->getTimestamp() + $offsetSteps);
    }

    public function test_admin_can_add_another_admin_who_can_log_in(): void
    {
        $this->actingAs($this->admin)->post(route('admin.resources.store', 'admins'), [
            'name' => 'مدير ثانٍ', 'email' => 'second@example.com', 'password' => 'Secret-pass-1', 'status' => 'active',
        ])->assertRedirect();

        $second = User::where('email', 'second@example.com')->first();
        $this->assertTrue($second->isAdmin());
        $this->get(route('admin.resources.index', 'admins'))->assertOk()->assertSee('second@example.com');

        auth()->logout();
        $this->post('/login', ['email' => 'second@example.com', 'password' => 'Secret-pass-1'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($second);
    }

    public function test_admin_can_change_another_admins_email_and_password(): void
    {
        $other = User::factory()->role('admin')->create();
        $this->actingAs($this->admin)->put(route('admin.resources.update', ['admins', $other->id]), [
            'name' => $other->name, 'email' => 'new-mail@example.com', 'password' => 'Another-pass-2', 'status' => 'active',
        ])->assertRedirect();
        $this->assertSame('new-mail@example.com', $other->fresh()->email);
        $this->assertTrue(\Hash::check('Another-pass-2', $other->fresh()->password));
    }

    public function test_only_admins_manage_admins_and_the_last_admin_is_protected(): void
    {
        $manager = User::factory()->create(['role_id' => Role::where('name', 'manager')->value('id')]);
        $this->actingAs($manager)->get(route('admin.resources.index', 'admins'))->assertForbidden();
        $this->post(route('admin.resources.store', 'staff'), [
            'name' => 'x', 'email' => 'x@example.com', 'password' => 'password1', 'status' => 'active',
            'role_id' => Role::where('name', 'admin')->value('id'),
        ])->assertForbidden();

        $this->actingAs($this->admin)->delete(route('admin.resources.destroy', ['admins', $this->admin->id]))->assertSessionHas('error');
        $this->put(route('admin.resources.update', ['admins', $this->admin->id]), [
            'name' => 'x', 'email' => 'boss@example.com', 'status' => 'suspended',
        ])->assertSessionHasErrors('status');
        $this->assertTrue($this->admin->fresh()->isAdmin());
    }

    public function test_full_two_factor_flow(): void
    {
        $user = User::factory()->role('student')->create(['email' => 'learner@example.com']);
        $this->actingAs($user)->get(route('security'))->assertOk();

        $this->post(route('two-factor.enable'), ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->post(route('two-factor.enable'), ['password' => 'password'])->assertRedirect();
        $this->get(route('security'))->assertOk()->assertSee('<svg', false);

        $this->post(route('two-factor.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');
        $response = $this->post(route('two-factor.confirm'), ['code' => $this->otp($user)]);
        $codes = $response->getSession()->get('recovery_codes');
        $this->assertCount(8, $codes);
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());

        // Login now needs the second step.
        auth()->logout();
        $this->post('/login', ['email' => 'learner@example.com', 'password' => 'password'])->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();
        $this->get(route('two-factor.challenge'))->assertOk();
        $this->post(route('two-factor.challenge'), ['code' => '123456'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->post(route('two-factor.challenge'), ['code' => $this->otp($user, 1)])->assertRedirect();
        $this->assertAuthenticatedAs($user->fresh());

        // A used code cannot be replayed; recovery codes work once.
        auth()->logout();
        $this->post('/login', ['email' => 'learner@example.com', 'password' => 'password']);
        $this->post(route('two-factor.challenge'), ['code' => $this->otp($user, 1)])->assertSessionHasErrors('code');
        $this->post(route('two-factor.challenge'), ['recovery_code' => strtolower($codes[0])])->assertRedirect();
        $this->assertAuthenticated();
        auth()->logout();
        $this->post('/login', ['email' => 'learner@example.com', 'password' => 'password']);
        $this->post(route('two-factor.challenge'), ['recovery_code' => $codes[0]])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_two_factor_step_is_rate_limited(): void
    {
        $user = User::factory()->role('student')->create(['email' => 'slow@example.com']);
        app(TwoFactorService::class)->begin($user);
        app(TwoFactorService::class)->confirm($user);
        $this->post('/login', ['email' => 'slow@example.com', 'password' => 'password']);
        foreach (range(1, 5) as $i) {
            $this->post(route('two-factor.challenge'), ['code' => '000000'])->assertSessionHasErrors('code');
        }
        $this->post(route('two-factor.challenge'), ['code' => '000000'])->assertStatus(429);
    }

    public function test_challenge_without_password_step_is_refused(): void
    {
        $this->get(route('two-factor.challenge'))->assertRedirect(route('login'));
        $this->post(route('two-factor.challenge'), ['code' => '123456'])->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_can_reset_a_users_two_factor(): void
    {
        $user = User::factory()->role('student')->create();
        app(TwoFactorService::class)->begin($user);
        app(TwoFactorService::class)->confirm($user);
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());

        $this->actingAs($this->admin)->post(route('admin.users.reset-two-factor', $user))->assertSessionHas('success');
        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
    }

    public function test_staff_can_be_required_to_use_two_factor(): void
    {
        $features = app(Features::class);
        $states = array_fill_keys(array_keys($features->definitions()), true);
        $features->save($states);

        $this->actingAs($this->admin)->get('/admin')->assertRedirect(route('security'));
        $this->get(route('security'))->assertOk();

        $service = app(TwoFactorService::class);
        $service->begin($this->admin);
        $service->confirm($this->admin);
        $this->actingAs($this->admin->fresh())->get('/admin')->assertOk();
        $this->delete(route('two-factor.disable'), ['password' => 'password'])->assertSessionHas('error');
        $this->assertTrue($this->admin->fresh()->hasTwoFactorEnabled());
    }
}
