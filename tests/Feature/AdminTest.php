<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Course;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_custom_role_permissions_are_enforced(): void
    {
        $admin = User::factory()->role('admin')->create();
        $this->actingAs($admin)->post(route('admin.resources.store', 'roles'), [
            'label' => 'محاسب', 'name' => 'accountant', 'permissions' => ['dashboard.view', 'orders.manage', 'reports.view'],
        ])->assertRedirect();

        $accountant = User::factory()->create(['role_id' => Role::where('name', 'accountant')->value('id')]);
        $this->actingAs($accountant);
        $this->get('/admin/orders')->assertOk();
        $this->get('/admin/reports')->assertOk();
        $this->get(route('admin.resources.index', 'courses'))->assertForbidden();
        $this->get(route('admin.resources.index', 'students'))->assertForbidden();
    }

    public function test_only_admin_can_grant_admin_role(): void
    {
        $role = Role::create(['name' => 'hr', 'label' => 'HR', 'permissions' => ['dashboard.view', 'staff.manage']]);
        $hr = User::factory()->create(['role_id' => $role->id]);
        $this->actingAs($hr)->post(route('admin.resources.store', 'staff'), [
            'name' => 'x', 'email' => 'x@example.com', 'password' => 'password1', 'status' => 'active',
            'role_id' => Role::where('name', 'admin')->value('id'),
        ])->assertForbidden();
    }

    public function test_suspended_account_is_logged_out(): void
    {
        $user = User::factory()->role('student')->create(['status' => 'suspended']);
        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_campaign_reaches_course_learners(): void
    {
        $admin = User::factory()->role('admin')->create();
        $course = Course::create(['title' => 'c', 'status' => 'published']);
        $in = User::factory()->role('student')->create();
        $out = User::factory()->role('student')->create();
        $course->enrollments()->create(['user_id' => $in->id, 'status' => 'active']);

        $campaign = Campaign::create(['title' => 'تنبيه', 'body' => 'نص', 'channels' => ['database'], 'audience' => 'course', 'course_id' => $course->id]);
        $this->actingAs($admin)->post(route('admin.campaigns.send', $campaign))->assertRedirect();

        $this->assertSame(1, $in->notifications()->count());
        $this->assertSame(0, $out->notifications()->count());
        $this->assertSame('sent', $campaign->fresh()->status);
    }

    public function test_backup_command_creates_archive(): void
    {
        config(['database.connections.sqlite.database' => database_path('test-backup.sqlite')]);
        touch(database_path('test-backup.sqlite'));
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->artisan('lms:backup --no-files')->assertSuccessful();
        $this->assertCount(1, \Illuminate\Support\Facades\Storage::disk('local')->files('backups'));
        @unlink(database_path('test-backup.sqlite'));
    }
}
