<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SessionSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_idle_and_absolute_timeouts_end_authenticated_sessions(): void
    {
        $user = $this->createUser();
        $now = now()->timestamp;

        $this->assertTrue($user->active);
        $this->assertSame(1, (int) $user->session_version);

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->withSession([
            'auth_session_started_at' => $now - (13 * 60 * 60),
            'auth_session_last_activity_at' => $now,
            'auth_session_version' => 1,
        ])
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->actingAs($user)->withSession([
            'auth_session_started_at' => $now,
            'auth_session_last_activity_at' => $now - ((config('auth.session.idle_timeout') + 1) * 60),
            'auth_session_version' => 1,
        ])
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
    }

    public function test_revoking_other_sessions_keeps_current_session_and_rejects_old_versions(): void
    {
        $user = $this->createUser();
        $now = now()->timestamp;

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();

        $this->post(route('profile.sessions.revoke-others'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success')
            ->assertSessionHas('auth_session_version', 2);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'session_version' => 2,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'OTHER_SESSIONS_REVOKED',
            'user_id' => $user->id,
        ]);

        $this->actingAs($user->fresh())
            ->withSession([
                'auth_session_started_at' => $now,
                'auth_session_last_activity_at' => $now,
                'auth_session_version' => 1,
            ])
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_sign_in_invalidates_sessions_from_the_previous_version(): void
    {
        $user = $this->createUser();
        $permission = Permission::query()->create([
            'name' => 'Manage users',
            'slug' => 'user.manage',
        ]);
        $user->role->permissions()->attach($permission);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertRedirect()
            ->assertSessionHas('auth_session_version', 2);

        $this->assertSame(2, (int) $user->fresh()->session_version);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'NEW_DEVICE_LOGIN',
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->id,
            'type' => 'App\\Notifications\\NewDeviceLoginNotification',
        ]);

        $this->actingAs($user->fresh())
            ->withSession([
                'auth_session_started_at' => now()->timestamp,
                'auth_session_last_activity_at' => now()->timestamp,
                'auth_session_version' => 1,
            ])
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_profile_lists_and_revokes_only_the_current_users_selected_session(): void
    {
        $user = $this->createUser();
        $sessionId = 'other-device-session';
        DB::table('sessions')->insert([
            'id' => $sessionId,
            'user_id' => $user->id,
            'ip_address' => '192.0.2.1',
            'user_agent' => 'Test browser',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
        $opaqueId = hash_hmac('sha256', $sessionId, (string) config('app.key'));

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Profile/Edit')
                ->has('sessions', 1)
                ->where('sessions.0.device', 'Test browser')
                ->where('sessions.0.current', false)
            );

        $this->delete(route('profile.sessions.destroy', $opaqueId))
            ->assertRedirect(route('profile.edit'));

        $this->assertDatabaseMissing('sessions', ['id' => $sessionId]);
    }

    public function test_stale_session_is_rejected_on_fortify_two_factor_routes(): void
    {
        $user = $this->createUser();
        $user->increment('session_version');

        $this->actingAs($user)
            ->withSession([
                'auth_session_started_at' => now()->timestamp,
                'auth_session_last_activity_at' => now()->timestamp,
                'auth_session_version' => 1,
            ])
            ->get(route('two-factor.recovery-codes'))
            ->assertRedirect(route('login'));
    }

    private function createUser(): User
    {
        $department = Department::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Session test unit',
            'code' => Str::upper(Str::random(5)),
        ]);

        return User::factory()
            ->forRole('session-security-test')
            ->inDepartment($department)
            ->active()
            ->create();
    }
}
