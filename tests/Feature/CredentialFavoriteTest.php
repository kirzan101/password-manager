<?php

namespace Tests\Feature;

use App\Http\Resources\CredentialResource;
use App\Models\Credential;
use App\Models\Profile;
use App\Models\ProfileUserGroup;
use App\Models\User;
use App\Services\ManageCredentialService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CredentialFavoriteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('avatar')->nullable();
            $table->softDeletes();
        });
        Schema::create('user_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->softDeletes();
        });
        Schema::create('credentials', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('owner_profile_id');
            $table->boolean('is_favorite')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('credential_accesses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('credential_id');
            $table->unsignedBigInteger('profile_id')->nullable();
            $table->unsignedBigInteger('user_group_id')->nullable();
            $table->string('access_level');
            $table->timestamps();
        });

        DB::table('profiles')->insert([['id' => 1], ['id' => 2], ['id' => 3]]);
        DB::table('user_groups')->insert(['id' => 7, 'name' => 'Team']);
        DB::table('credentials')->insert([
            ['id' => 10, 'owner_profile_id' => 1, 'is_favorite' => true],
            ['id' => 20, 'owner_profile_id' => 1, 'is_favorite' => false],
        ]);
        DB::table('credential_accesses')->insert([
            ['id' => 100, 'credential_id' => 10, 'profile_id' => 1, 'user_group_id' => null, 'access_level' => 'moderator'],
            ['id' => 101, 'credential_id' => 10, 'profile_id' => 2, 'user_group_id' => null, 'access_level' => 'viewer'],
            ['id' => 200, 'credential_id' => 20, 'profile_id' => null, 'user_group_id' => 7, 'access_level' => 'viewer'],
        ]);
    }

    public function test_migration_preserves_owner_favorites_and_rolls_back(): void
    {
        $migration = $this->migration();
        $migration->up();

        $this->assertFalse(Schema::hasColumn('credentials', 'is_favorite'));
        $this->assertEquals(1, DB::table('credential_accesses')->where('id', 100)->value('is_favorite'));
        $this->assertEquals(0, DB::table('credential_accesses')->where('id', 101)->value('is_favorite'));

        $migration->down();

        $this->assertEquals(1, DB::table('credentials')->where('id', 10)->value('is_favorite'));
        $this->assertFalse(Schema::hasColumn('credential_accesses', 'is_favorite'));
        $this->assertFalse(Schema::hasTable('credential_access_favorites'));
    }

    public function test_direct_favorites_are_personal_and_toggle_in_both_directions(): void
    {
        $this->migration()->up();
        $this->signIn(2);
        $service = app(ManageCredentialService::class);

        $this->assertSame('success', $service->setFavorite(10, true)->status);
        $this->assertEquals(1, DB::table('credential_accesses')->where('id', 101)->value('is_favorite'));
        $this->assertTrue($this->resourceFavorite(10));
        $this->assertSame('success', $service->setFavorite(10, false)->status);
        $this->assertFalse($this->resourceFavorite(10));
        $this->assertEquals(1, DB::table('credential_accesses')->where('id', 100)->value('is_favorite'));
    }

    public function test_group_favorites_are_personal_and_do_not_grant_access(): void
    {
        $this->migration()->up();
        $this->signIn(2, 7);
        $service = app(ManageCredentialService::class);

        $this->assertSame('success', $service->setFavorite(20, true)->status);
        $this->assertSame('success', $service->setFavorite(20, true)->status);
        $this->assertTrue($this->resourceFavorite(20));
        $this->assertSame(1, DB::table('credential_accesses')->where('credential_id', 20)->count());

        $this->signIn(3, 7);
        $this->assertFalse($this->resourceFavorite(20));
        $this->assertSame('success', $service->setFavorite(20, true)->status);

        $this->signIn(2, 7);
        $this->assertSame('success', $service->setFavorite(20, false)->status);
        $this->assertFalse($this->resourceFavorite(20));
        $this->signIn(3, 7);
        $this->assertTrue($this->resourceFavorite(20));

        DB::table('credential_accesses')->where('id', 200)->delete();
        $this->assertSame(0, DB::table('credential_access_favorites')->count());
        $this->assertSame('error', $service->setFavorite(20, true)->status);
    }

    public function test_endpoint_requires_a_boolean_and_an_access_grant(): void
    {
        $this->migration()->up();
        $this->withoutMiddleware();
        $this->signIn(2);

        $this->putJson('/credentials/set-favorite/10', [])->assertUnprocessable()
            ->assertJsonValidationErrors('is_favorite');
        $this->putJson('/credentials/set-favorite/10', ['is_favorite' => 'invalid'])->assertUnprocessable();
        $this->putJson('/credentials/set-favorite/20', ['is_favorite' => true])->assertNotFound();
        $this->from('/')->put('/credentials/set-favorite/10', ['is_favorite' => true])
            ->assertRedirect('/')->assertSessionHas('success');
        $this->assertEquals(1, DB::table('credential_accesses')->where('id', 101)->value('is_favorite'));
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_12_31_000000_move_favorites_to_credential_accesses.php');
    }

    private function signIn(int $profileId, ?int $groupId = null): void
    {
        $profile = (new Profile())->forceFill(['id' => $profileId]);
        $profile->setRelation('profileUserGroup', $groupId === null
            ? null
            : (new ProfileUserGroup())->forceFill(['user_group_id' => $groupId]));
        $user = (new User())->forceFill(['id' => $profileId]);
        $user->setRelation('profile', $profile);
        $this->actingAs($user);
    }

    private function resourceFavorite(int $id): bool
    {
        $credential = Credential::findOrFail($id);
        foreach (['ownerProfile', 'createdBy', 'updatedBy', 'deletedBy'] as $relation) {
            $credential->setRelation($relation, null);
        }

        return (new CredentialResource($credential))->toArray(Request::create('/'))['is_favorite'];
    }
}
