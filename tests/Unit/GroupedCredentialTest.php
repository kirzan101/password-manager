<?php

namespace Tests\Unit;

use App\Data\CollectionResponse;
use App\DTOs\CredentialDTO;
use App\Http\Controllers\API\CredentialApiController;
use App\Http\Resources\CredentialResource;
use App\Http\Resources\GroupedCredentialResource;
use App\Interfaces\FetchInterfaces\CredentialFetchInterface;
use App\Interfaces\BaseInterface;
use App\Interfaces\CurrentUserInterface;
use App\Models\Credential;
use App\Models\Profile;
use App\Models\ProfileUserGroup;
use App\Models\User;
use App\Services\FetchServices\GroupedCredentialFetchService;
use App\Services\FetchServices\BaseFetchService;
use App\Services\CredentialService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class GroupedCredentialTest extends TestCase
{
    public function test_group_names_are_normalized_and_empty_names_are_ungrouped(): void
    {
        $credential = new Credential();
        $credential->group = '  TÉAM  ';
        $this->assertSame('téam', $credential->group);

        $credential->group = '  ';
        $this->assertNull($credential->group);
    }

    public function test_resource_groups_credentials_without_conflating_ungrouped_with_named_group(): void
    {
        $credentials = new Collection([
            (new Credential())->forceFill(['id' => 1, 'group' => 'Work']),
            (new Credential())->forceFill(['id' => 2, 'group' => 'WORK']),
            (new Credential())->forceFill(['id' => 3, 'group' => null]),
            (new Credential())->forceFill(['id' => 4, 'group' => 'ungrouped']),
        ]);

        $groups = (new GroupedCredentialResource($credentials))->toArray(Request::create('/'));

        $this->assertSame(['work', null, 'ungrouped'], array_column($groups, 'group'));
        $this->assertSame([1, 2], $groups[0]['credentials']->collection->pluck('id')->all());
        $this->assertSame([3], $groups[1]['credentials']->collection->pluck('id')->all());
        $this->assertSame([4], $groups[2]['credentials']->collection->pluck('id')->all());
    }

    public function test_grouped_fetch_reuses_accessible_query_and_filters(): void
    {
        $fetch = Mockery::mock(CredentialFetchInterface::class);
        $result = CollectionResponse::success(data: new Collection());
        $fetch->shouldReceive('accessibleCredentials')->once()
            ->with(['search' => 'work'], false, CredentialResource::class)
            ->andReturn($result);

        $this->assertSame($result, (new GroupedCredentialFetchService($fetch))->accessible(['search' => 'work']));
    }

    public function test_grouped_fetch_only_returns_accessible_matching_credentials(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('credentials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('group')->nullable();
            $table->string('category')->nullable();
            $table->text('secret')->nullable();
            $table->text('notes')->nullable();
            $table->softDeletes();
        });
        Schema::create('credential_accesses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('credential_id');
            $table->unsignedBigInteger('profile_id')->nullable();
            $table->unsignedBigInteger('user_group_id')->nullable();
            $table->string('access_level')->default('viewer');
            $table->boolean('is_favorite')->default(false);
            $table->softDeletes();
        });
        Schema::create('credential_access_favorites', function (Blueprint $table) {
            $table->unsignedBigInteger('credential_access_id');
            $table->unsignedBigInteger('profile_id');
        });
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->softDeletes();
        });
        Schema::create('user_groups', function (Blueprint $table) {
            $table->id();
            $table->softDeletes();
        });
        DB::table('credentials')->insert([
            ['id' => 1, 'name' => 'Work one', 'group' => 'team'],
            ['id' => 2, 'name' => 'Work two', 'group' => 'team'],
            ['id' => 3, 'name' => 'Work private', 'group' => 'team'],
            ['id' => 4, 'name' => 'Personal', 'group' => null],
        ]);
        DB::table('credential_accesses')->insert([
            ['credential_id' => 1, 'profile_id' => 11, 'user_group_id' => null],
            ['credential_id' => 2, 'profile_id' => null, 'user_group_id' => 22],
            ['credential_id' => 3, 'profile_id' => 12, 'user_group_id' => null],
            ['credential_id' => 4, 'profile_id' => 11, 'user_group_id' => null],
        ]);

        $profile = (new Profile())->forceFill(['id' => 11]);
        $profile->setRelation('profileUserGroup', (new ProfileUserGroup())->forceFill(['user_group_id' => 22]));
        $user = (new User())->forceFill(['id' => 1]);
        $user->setRelation('profile', $profile);
        $this->actingAs($user);

        $result = app(GroupedCredentialFetchService::class)->accessible(['search' => 'Work']);

        $this->assertSame('success', $result->status);
        $this->assertSame([1, 2], $result->data->pluck('id')->all());

        $request = Request::create('/api/credentials/grouped?search=Work');
        $response = app(CredentialApiController::class)
            ->grouped($request, app(GroupedCredentialFetchService::class))
            ->toResponse($request);
        $data = $response->getData(true)['data'];
        $this->assertSame('team', $data[0]['group']);
        $this->assertSame([1, 2], array_column($data[0]['credentials'], 'id'));
        $this->assertArrayNotHasKey('secret', $data[0]['credentials'][0]);
    }

    public function test_grouped_endpoint_preserves_fetch_errors(): void
    {
        $fetch = Mockery::mock(CredentialFetchInterface::class);
        $fetch->shouldReceive('accessibleCredentials')->once()
            ->andReturn(CollectionResponse::error(500, 'error', 'Fetch failed.'));
        $controller = new CredentialApiController($fetch);

        $response = $controller->grouped(Request::create('/'), new GroupedCredentialFetchService($fetch));

        $this->assertSame(500, $response->code);
        $this->assertSame('error', $response->data['status']);
    }

    public function test_updating_can_clear_an_existing_group(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('credentials', function (Blueprint $table) {
            $table->id();
            $table->string('group')->nullable();
            $table->softDeletes();
        });
        DB::table('credentials')->insert(['id' => 1, 'group' => 'team']);

        $base = Mockery::mock(BaseInterface::class);
        $base->shouldReceive('update')->once()->withArgs(function ($model, $data) {
            return $model->id === 1 && array_key_exists('group', $data) && $data['group'] === null;
        })->andReturnUsing(fn ($model) => $model);
        $currentUser = Mockery::mock(CurrentUserInterface::class);
        $currentUser->shouldReceive('getProfileId')->andReturn(11);
        $service = new CredentialService($base, new BaseFetchService(), $currentUser);
        $dto = new CredentialDTO(owner_profile_id: 11, name: 'Example', username: '', secret: '', group: null);

        $this->assertSame('success', $service->updateCredential($dto, 1)->status);
    }
}
