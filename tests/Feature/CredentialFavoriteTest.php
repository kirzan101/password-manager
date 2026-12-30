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
        Schema::create('profile_user_groups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('profile_id');
            $table->unsignedBigInteger('user_group_id');
        });
        Schema::create('credentials', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('owner_profile_id');
            $table->string('name')->nullable();
            $table->string('group')->nullable();
            $table->string('category')->nullable();
            $table->string('environment')->nullable();
            $table->text('notes')->nullable();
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

    public function test_accessible_endpoint_filters_personal_favorites_before_pagination(): void
    {
        $this->migration()->up();
        $this->withoutMiddleware();
        $this->signIn(2, 7);
        DB::table('credentials')->insert([
            ['id' => 30, 'owner_profile_id' => 1, 'name' => 'Thirty'],
            ['id' => 40, 'owner_profile_id' => 1, 'name' => 'Forty'],
            ['id' => 50, 'owner_profile_id' => 1, 'name' => 'Fifty'],
            ['id' => 60, 'owner_profile_id' => 1, 'name' => 'Private'],
            ['id' => 70, 'owner_profile_id' => 1, 'name' => 'Direct takes precedence'],
            ['id' => 80, 'owner_profile_id' => 1, 'name' => 'Another user favorite'],
        ]);
        DB::table('credential_accesses')->where('id', 101)->update(['is_favorite' => true]);
        DB::table('credential_accesses')->insert([
            ['id' => 300, 'credential_id' => 30, 'profile_id' => 2, 'user_group_id' => null, 'access_level' => 'viewer', 'is_favorite' => true],
            ['id' => 400, 'credential_id' => 40, 'profile_id' => 2, 'user_group_id' => null, 'access_level' => 'viewer', 'is_favorite' => true],
            ['id' => 500, 'credential_id' => 50, 'profile_id' => 2, 'user_group_id' => null, 'access_level' => 'viewer', 'is_favorite' => true],
            ['id' => 600, 'credential_id' => 60, 'profile_id' => 3, 'user_group_id' => null, 'access_level' => 'viewer', 'is_favorite' => true],
            ['id' => 700, 'credential_id' => 70, 'profile_id' => 2, 'user_group_id' => null, 'access_level' => 'viewer', 'is_favorite' => false],
            ['id' => 701, 'credential_id' => 70, 'profile_id' => null, 'user_group_id' => 7, 'access_level' => 'viewer', 'is_favorite' => false],
            ['id' => 800, 'credential_id' => 80, 'profile_id' => null, 'user_group_id' => 7, 'access_level' => 'viewer', 'is_favorite' => false],
        ]);
        DB::table('credential_access_favorites')->insert([
            ['credential_access_id' => 200, 'profile_id' => 2],
            ['credential_access_id' => 701, 'profile_id' => 2],
            ['credential_access_id' => 800, 'profile_id' => 3],
        ]);

        $firstPage = $this->getJson('/api/credentials/accessible?is_favorite=1&per_page=3&sort_by=id&sort=desc')
            ->assertOk()->assertJsonPath('total', 5)->assertJsonCount(3, 'data');
        $this->assertSame([50, 40, 30], array_column($firstPage->json('data'), 'id'));
        $this->assertSame([true, true, true], array_column($firstPage->json('data'), 'is_favorite'));

        $secondPage = $this->getJson('/api/credentials/accessible?is_favorite=1&per_page=3&page=2')
            ->assertOk()->assertJsonCount(2, 'data');
        $this->assertSame([20, 10], array_column($secondPage->json('data'), 'id'));
        $this->assertSame([true, true], array_column($secondPage->json('data'), 'is_favorite'));
        $search = $this->getJson('/api/credentials/accessible?is_favorite=1&search=Thirty')->assertOk();
        $this->assertSame([30], array_column($search->json('data'), 'id'));
        $this->getJson('/api/credentials/accessible?is_favorite=0')->assertOk()->assertJsonPath('total', 7);
        $this->getJson('/api/credentials/accessible?is_favorite=invalid')->assertUnprocessable()
            ->assertJsonValidationErrors('is_favorite');

        $this->signIn(2);
        $this->getJson('/api/credentials/accessible?is_favorite=1')->assertOk()->assertJsonPath('total', 4);

        $this->actingAs((new User())->forceFill(['id' => 4])->setRelation('profile', null));
        $this->getJson('/api/credentials/accessible?is_favorite=1')->assertOk()->assertJsonPath('total', 0);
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
