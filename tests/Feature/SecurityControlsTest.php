<?php

namespace Tests\Feature;

use App\Models\Credential;
use App\Models\Profile;
use App\Models\User;
use App\Models\UserGroup;
use App\Policies\CredentialPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Tests\TestCase;

class SecurityControlsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance('credentials.encrypter', new Encrypter(str_repeat('a', 32), 'AES-256-CBC'));
    }

    public function test_unprivileged_user_cannot_reset_or_change_another_account_or_read_activity_logs(): void
    {
        $user = $this->user();
        $target = $this->user();
        $this->signedInAs($user);

        $this->putJson("/reset-password/{$target->id}")->assertForbidden();
        $this->putJson("/set-user-status/{$target->id}")->assertForbidden();
        $this->getJson('/api/activity-logs')->assertForbidden();
        $this->assertSame('active', $target->fresh()->status);
        $this->assertTrue(Hash::check('password', $target->fresh()->password));
    }

    public function test_first_login_cannot_use_credential_apis_or_account_controls(): void
    {
        $user = $this->user(['is_first_login' => true, 'is_admin' => true]);
        $target = $this->user();
        $this->signedInAs($user);

        $this->getJson('/api/credentials/accessible')->assertForbidden();
        $this->postJson('/api/credentials/123/reveal')->assertForbidden();
        $this->putJson("/reset-password/{$target->id}")->assertForbidden();
        $this->putJson('/change-password', [
            'current_password' => 'password',
            'new_password' => 'new-password',
            'new_password_confirmation' => 'new-password',
        ])->assertForbidden();
        $this->assertTrue((bool) $user->fresh()->is_first_login);
    }

    public function test_admin_sends_single_use_link_and_existing_session_is_invalidated(): void
    {
        Notification::fake();
        $admin = $this->user(['is_admin' => true]);
        $target = $this->user();
        $oldHash = $target->password;
        $oldRememberToken = (string) $target->getRememberToken();
        $this->signedInAs($admin);

        $this->from('/users')->put("/reset-password/{$target->id}")->assertRedirect('/users')
            ->assertSessionHas('success', 'Password setup link sent by email.');

        $target->refresh();
        $this->assertTrue((bool) $target->is_first_login);
        $this->assertFalse(Hash::check('password', $target->password));
        $this->assertNotSame($oldRememberToken, $target->getRememberToken());

        $token = null;
        Notification::assertSentTo($target, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;
            return true;
        });

        $this->actingAs($target)->withSession([
            'password_hash_web' => Auth::guard('web')->hashPasswordForCookie($oldHash),
            'account_session_token' => $oldRememberToken,
        ])->getJson('/api/credentials/accessible')->assertUnauthorized();

        $response = $this->post('/reset-password', [
            'email' => $target->email,
            'token' => $token,
            'password' => 'a-new-password',
            'password_confirmation' => 'a-new-password',
        ]);
        $response->assertRedirect('/login')
            ->assertSessionHas('success', 'Your password has been set. You can now sign in.');
        $this->get('/login')->assertInertia(fn (Assert $page) => $page
            ->component('Login')
            ->where('flash.success', 'Your password has been set. You can now sign in.'));
        $this->assertTrue(Hash::check('a-new-password', $target->fresh()->password));
        $this->assertFalse((bool) $target->fresh()->is_first_login);

        $this->from('/reset-password/invalid')->post('/reset-password', [
            'email' => $target->email,
            'token' => $token,
            'password' => 'another-password',
            'password_confirmation' => 'another-password',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('a-new-password', $target->fresh()->password));

        $this->post('/login', [
            'username' => $target->username,
            'password' => 'a-new-password',
        ])->assertRedirect();
        $this->assertAuthenticatedAs($target);
        $this->assertNotNull(session('password_hash_web'));
        $this->assertSame((string) $target->fresh()->getRememberToken(), session('account_session_token'));
        $this->getJson('/api/activity-logs')->assertForbidden();
    }

    public function test_expired_password_link_cannot_be_used(): void
    {
        Notification::fake();
        $admin = $this->user(['is_admin' => true]);
        $target = $this->user();
        $this->signedInAs($admin);
        $this->from('/users')->put("/reset-password/{$target->id}")->assertRedirect('/users');

        $token = null;
        Notification::assertSentTo($target, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;
            return true;
        });
        DB::table('password_reset_tokens')->where('email', $target->email)
            ->update(['created_at' => now()->subHours(2)]);

        Auth::logout();
        $this->from('/reset-password/expired')->post('/reset-password', [
            'email' => $target->email,
            'token' => $token,
            'password' => 'a-new-password',
            'password_confirmation' => 'a-new-password',
        ])->assertSessionHasErrors('email');
        $this->assertFalse(Hash::check('a-new-password', $target->fresh()->password));
    }

    public function test_password_link_works_when_the_browser_is_already_signed_in(): void
    {
        Notification::fake();
        $admin = $this->user(['is_admin' => true]);
        $target = $this->user();
        $this->signedInAs($admin);
        $this->from('/users')->put("/reset-password/{$target->id}")->assertRedirect('/users');
        $token = null;
        Notification::assertSentTo($target, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;
            return true;
        });
        $this->signedInAs($target->fresh());

        $this->get("/reset-password/{$token}?email=".urlencode($target->email))
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Referrer-Policy', 'no-referrer');
        $this->post('/reset-password', [
            'email' => $target->email,
            'token' => $token,
            'password' => 'a-new-password',
            'password_confirmation' => 'a-new-password',
        ])->assertRedirect('/login')->assertSessionHas('success');
        $this->get('/login')->assertInertia(fn (Assert $page) => $page
            ->component('Login')
            ->where('flash.success', 'Your password has been set. You can now sign in.'));
        $this->assertGuest();
        $this->assertTrue(Hash::check('a-new-password', $target->fresh()->password));
    }

    public function test_new_user_completes_first_login_without_a_setup_email(): void
    {
        Notification::fake();
        $admin = $this->user(['is_admin' => true]);
        $other = $this->user();
        $group = UserGroup::create(['name' => 'Staff', 'code' => 'STAFF']);
        $this->signedInAs($admin);

        $this->from('/users')->post('/users', [
            'username' => 'new-user',
            'first_name' => 'New',
            'last_name' => 'User',
            'type' => 'USER',
            'user_group_id' => $group->id,
            'is_admin' => true,
        ])->assertRedirect('/users')->assertSessionHas('success', 'User created. The initial password is the username.');

        $created = User::where('username', 'new-user')->firstOrFail();
        $this->assertNull($created->email);
        $this->assertTrue(Hash::check('new-user', $created->password));
        $this->assertFalse((bool) $created->is_admin);
        $this->assertTrue((bool) $created->is_first_login);
        Notification::assertNothingSent();

        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', ['username' => 'new-user', 'password' => 'new-user'])->assertRedirect();
        $this->get('/dashboard')->assertRedirect('/first-login');
        $this->get('/first-login')->assertOk()->assertInertia(fn (Assert $page) => $page->component('FirstLogin'));

        $this->from('/first-login')->post('/first-login-change-password', [
            'email' => '',
            'password' => 'new-user',
            'password_confirmation' => 'new-user',
        ])->assertSessionHasErrors(['email', 'password']);
        $this->from('/first-login')->post('/first-login-change-password', [
            'email' => $other->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasErrors('email');
        $this->assertNull($created->fresh()->email);
        $this->assertTrue((bool) $created->fresh()->is_first_login);

        $this->post('/first-login-change-password', [
            'email' => 'new-user@example.test',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect('/dashboard');
        $created->refresh();
        $this->assertSame('new-user@example.test', $created->email);
        $this->assertTrue(Hash::check('new-password', $created->password));
        $this->assertFalse((bool) $created->is_first_login);
        $this->get('/dashboard')->assertOk();
        $this->assertAuthenticatedAs($created);
    }

    public function test_email_shaped_username_can_sign_in_before_and_after_first_login(): void
    {
        $user = $this->user([
            'username' => 'account@example.test',
            'email' => null,
            'password' => bcrypt('account@example.test'),
            'is_first_login' => true,
        ]);

        $this->post('/login', ['username' => $user->username, 'password' => $user->username])->assertRedirect();
        $this->get('/dashboard')->assertRedirect('/first-login');
        $this->post('/first-login-change-password', [
            'email' => 'contact@example.test',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect('/dashboard');
        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', ['username' => $user->username, 'password' => 'new-password'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_changing_email_during_first_login_clears_previous_verification(): void
    {
        $user = $this->user(['is_first_login' => true, 'email_verified_at' => now()]);
        $this->signedInAs($user);

        $this->post('/first-login-change-password', [
            'email' => 'different@example.test',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect('/dashboard');

        $this->assertSame('different@example.test', $user->fresh()->email);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_failed_reset_delivery_preserves_the_existing_password(): void
    {
        $admin = $this->user(['is_admin' => true]);
        $target = $this->user();
        Password::shouldReceive('sendResetLink')->once()->andReturn(Password::RESET_THROTTLED);
        $this->signedInAs($admin);

        $this->from('/users')->put("/reset-password/{$target->id}")
            ->assertRedirect('/users')->assertSessionHas('error');
        $this->assertTrue(Hash::check('password', $target->fresh()->password));
        $this->assertFalse((bool) $target->fresh()->is_first_login);
    }

    public function test_account_without_email_cannot_receive_a_reset_link(): void
    {
        $admin = $this->user(['is_admin' => true]);
        $target = $this->user(['email' => null, 'is_first_login' => true]);
        Password::shouldReceive('sendResetLink')->never();
        $this->signedInAs($admin);

        $this->from('/users')->put("/reset-password/{$target->id}")
            ->assertRedirect('/users')
            ->assertSessionHas('error', 'This account has no email address. Add one before sending a password reset link.');
        $this->assertTrue(Hash::check('password', $target->fresh()->password));
    }

    public function test_inactive_role_does_not_authorize_account_reset(): void
    {
        $user = $this->user();
        $target = $this->user();
        $roleId = DB::table('roles')->insertGetId(['name' => 'Disabled role', 'is_active' => false]);
        $permissionId = DB::table('permissions')->insertGetId([
            'module' => 'users',
            'type' => 'reset',
            'is_active' => true,
        ]);
        DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permissionId]);
        DB::table('profile_roles')->insert(['role_id' => $roleId, 'profile_id' => $user->profile->id]);
        $this->signedInAs($user);

        $this->putJson("/reset-password/{$target->id}")->assertForbidden();
    }

    public function test_only_admins_can_assign_roles_and_groups(): void
    {
        Notification::fake();
        $user = $this->user();
        $roleId = $this->grantUserPermissions($user, ['create', 'update']);
        $otherRoleId = DB::table('roles')->insertGetId(['name' => 'Other role', 'is_active' => true]);
        $group = UserGroup::create(['name' => 'Staff', 'code' => 'STAFF']);
        $otherGroup = UserGroup::create(['name' => 'Other', 'code' => 'OTHER']);
        DB::table('profile_user_groups')->insert(['profile_id' => $user->profile->id, 'user_group_id' => $group->id]);
        $this->signedInAs($user);

        $payload = [
            'profile_id' => $user->profile->id,
            'user_id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'first_name' => 'Test',
            'last_name' => 'User',
            'type' => 'USER',
        ];
        $this->putJson("/users/{$user->id}", [
            ...$payload, 'user_group_id' => $otherGroup->id, 'role_ids' => [$roleId],
        ])->assertForbidden();
        $this->putJson("/users/{$user->id}", [
            ...$payload, 'user_group_id' => $group->id, 'role_ids' => [$roleId, $otherRoleId],
        ])->assertForbidden();
        $this->from('/users')->put("/users/{$user->id}", [
            ...$payload, 'email' => 'updated-self@example.test',
        ])
            ->assertRedirect('/users')->assertSessionHas('success');
        $this->assertSame('updated-self@example.test', $user->fresh()->email);
        $this->assertSame($group->id, DB::table('profile_user_groups')->where('profile_id', $user->profile->id)->value('user_group_id'));
        $this->assertEquals([$roleId], DB::table('profile_roles')->where('profile_id', $user->profile->id)->pluck('role_id')->all());

        $newUser = [
            'username' => 'unassigned',
            'email' => 'unassigned@example.test',
            'first_name' => 'Unassigned',
            'last_name' => 'User',
            'type' => 'USER',
        ];
        $this->postJson('/users', [...$newUser, 'user_group_id' => $otherGroup->id])->assertForbidden();
        $this->postJson('/users', [...$newUser, 'role_ids' => [$otherRoleId]])->assertForbidden();
        $this->from('/users')->post('/users', $newUser)->assertRedirect('/users')->assertSessionHas('success');
        $created = User::where('username', 'unassigned')->firstOrFail()->load('profile');
        $this->assertDatabaseMissing('profile_user_groups', ['profile_id' => $created->profile->id]);

        $admin = $this->user(['is_admin' => true]);
        $this->signedInAs($admin);
        $createdPayload = [
            ...$newUser,
            'profile_id' => $created->profile->id,
            'user_id' => $created->id,
            'user_group_id' => $otherGroup->id,
            'role_ids' => [$otherRoleId],
        ];
        $this->from('/users')->put("/users/{$created->id}", $createdPayload)
            ->assertRedirect('/users')->assertSessionHas('success');
        $this->assertDatabaseHas('profile_user_groups', ['profile_id' => $created->profile->id, 'user_group_id' => $otherGroup->id]);
        $this->assertDatabaseHas('profile_roles', ['profile_id' => $created->profile->id, 'role_id' => $otherRoleId]);

        $this->from('/users')->put("/users/{$created->id}", [
            ...$createdPayload, 'user_group_id' => null, 'role_ids' => [],
        ])->assertRedirect('/users')->assertSessionHas('success');
        $this->assertDatabaseMissing('profile_user_groups', ['profile_id' => $created->profile->id]);
        $this->assertDatabaseMissing('profile_roles', ['profile_id' => $created->profile->id]);
    }

    public function test_disabling_and_reenabling_an_account_invalidates_its_previous_session(): void
    {
        $admin = $this->user(['is_admin' => true]);
        $target = $this->user();
        $oldToken = (string) $target->getRememberToken();
        $oldHash = $target->getAuthPassword();
        $this->signedInAs($admin);

        $this->from('/users')->put("/set-user-status/{$target->id}")->assertRedirect('/users');
        $this->assertSame('inactive', $target->fresh()->status);
        $this->from('/users')->put("/set-user-status/{$target->id}")->assertRedirect('/users');
        $this->assertSame('active', $target->fresh()->status);

        $this->actingAs($target->fresh())->withSession([
            'password_hash_web' => Auth::guard('web')->hashPasswordForCookie($oldHash),
            'account_session_token' => $oldToken,
        ])->getJson('/api/credentials/accessible')->assertUnauthorized();
    }

    public function test_profile_edit_cannot_change_another_users_email(): void
    {
        $user = $this->user();
        $target = $this->user();
        $this->signedInAs($user);

        $this->putJson("/update-basic-profile/{$target->profile->id}", [
            'email' => 'attacker@example.test',
            'user_id' => $target->id,
        ])->assertForbidden();

        $this->from('/profile')->put('/update-basic-profile', [
            'email' => 'new-own-email@example.test',
            'user_id' => $target->id,
        ])->assertRedirect('/profile');
        $this->assertSame('new-own-email@example.test', $user->fresh()->email);
        $this->assertSame($target->email, $target->fresh()->email);
    }

    public function test_credential_mutations_require_an_editable_grant(): void
    {
        $owner = $this->user();
        $editor = $this->user();
        $credential = Credential::create([
            'owner_profile_id' => $owner->profile->id,
            'name' => 'Example',
            'username' => 'example',
            'secret' => 'original',
            'category' => 'server',
        ]);

        $policy = Mockery::mock(CredentialPolicy::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $policy->shouldReceive('canDo')->zeroOrMoreTimes()->andReturn(true);
        $this->app->instance(CredentialPolicy::class, $policy);
        $this->signedInAs($editor);

        $this->putJson("/credentials/update-secret/{$credential->id}", ['secret' => 'changed'])->assertForbidden();
        $this->deleteJson("/credentials/{$credential->id}")->assertForbidden();
        $payload = ['name' => 'Updated', 'username' => 'example', 'category' => 'server', 'environment' => 'LIVE'];
        $this->putJson("/credentials/{$credential->id}", $payload)->assertForbidden();

        DB::table('credential_accesses')->insert([
            'credential_id' => $credential->id,
            'profile_id' => $editor->profile->id,
            'access_level' => 'viewer',
            'created_by' => $owner->profile->id,
            'updated_by' => $owner->profile->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->putJson("/credentials/update-secret/{$credential->id}", ['secret' => 'changed'])->assertForbidden();
        $this->putJson("/credentials/{$credential->id}", $payload)->assertForbidden();

        DB::table('credential_accesses')->where('credential_id', $credential->id)->update(['access_level' => 'editor']);
        $this->from('/credentials')->put("/credentials/update-secret/{$credential->id}", ['secret' => 'changed'])
            ->assertRedirect('/credentials')->assertSessionHas('success');
        $this->assertSame('changed', $credential->fresh()->secret);
        $this->from('/credentials')->put("/credentials/{$credential->id}", $payload)
            ->assertRedirect('/credentials')->assertSessionHas('success');
        $this->assertSame('Updated', $credential->fresh()->name);
    }

    public function test_editable_group_grant_allows_a_credential_update(): void
    {
        $owner = $this->user();
        $editor = $this->user();
        $group = UserGroup::create(['name' => 'Editors', 'code' => 'EDITORS']);
        DB::table('profile_user_groups')->insert(['profile_id' => $editor->profile->id, 'user_group_id' => $group->id]);
        $credential = Credential::create([
            'owner_profile_id' => $owner->profile->id,
            'name' => 'Example',
            'username' => 'example',
            'secret' => 'original',
            'category' => 'server',
        ]);
        DB::table('credential_accesses')->insert([
            'credential_id' => $credential->id,
            'user_group_id' => $group->id,
            'access_level' => 'editor',
            'created_by' => $owner->profile->id,
            'updated_by' => $owner->profile->id,
        ]);
        $policy = Mockery::mock(CredentialPolicy::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $policy->shouldReceive('canDo')->zeroOrMoreTimes()->andReturn(true);
        $this->app->instance(CredentialPolicy::class, $policy);
        $this->signedInAs($editor);

        $this->from('/credentials')->put("/credentials/update-secret/{$credential->id}", ['secret' => 'changed'])
            ->assertRedirect('/credentials')->assertSessionHas('success');
        $this->assertSame('changed', $credential->fresh()->secret);
    }

    private function user(array $attributes = []): User
    {
        $user = User::factory()->create(['is_first_login' => false, ...$attributes]);
        Profile::create([
            'user_id' => $user->id,
            'first_name' => 'Test',
            'last_name' => 'User',
        ]);

        return $user->load('profile');
    }

    private function signedInAs(User $user): void
    {
        $this->actingAs($user)->withSession([
            'password_hash_web' => Auth::guard('web')->hashPasswordForCookie($user->getAuthPassword()),
            'account_session_token' => (string) $user->getRememberToken(),
        ]);
    }

    private function grantUserPermissions(User $user, array $types): int
    {
        $roleId = DB::table('roles')->insertGetId(['name' => 'User manager', 'is_active' => true]);
        DB::table('profile_roles')->insert(['role_id' => $roleId, 'profile_id' => $user->profile->id]);
        foreach ($types as $type) {
            $permissionId = DB::table('permissions')->insertGetId([
                'module' => 'users', 'type' => $type, 'is_active' => true,
            ]);
            DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permissionId]);
        }

        return $roleId;
    }
}
