<?php

namespace Tests\Unit;

use App\Http\Resources\CredentialResource;
use App\Models\Credential;
use App\Models\CredentialAccess;
use App\Models\Profile;
use App\Models\UserGroup;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class CredentialResourceTest extends TestCase
{
    public function test_direct_access_level_is_returned_without_a_group(): void
    {
        $profile = (new Profile())->forceFill(['id' => 11]);
        $profile->setRelation('profileUserGroup', null);
        $user = (new User())->forceFill(['id' => 1]);
        $user->setRelation('profile', $profile);
        $this->actingAs($user);

        $levels = Mockery::mock(HasMany::class);
        $levels->shouldReceive('where')->once()->withArgs(function ($constraint) {
            $query = CredentialAccess::query();
            $constraint($query);
            $this->assertSame([11], $query->getBindings());
            $this->assertStringNotContainsString('user_group_id', $query->toSql());

            return true;
        })->andReturnSelf();
        $levels->shouldReceive('pluck')->once()->with('access_level')->andReturn(collect(['editor']));

        $profilesQuery = Mockery::mock(HasMany::class);
        $profilesQuery->shouldReceive('whereNotNull')->once()->with('profile_id')->andReturnSelf();
        $profilesQuery->shouldReceive('with')->once()->with('profile')->andReturnSelf();
        $profilesQuery->shouldReceive('get')->once()->andReturn(collect());
        $groupsQuery = Mockery::mock(HasMany::class);
        $groupsQuery->shouldReceive('whereNotNull')->once()->with('user_group_id')->andReturnSelf();
        $groupsQuery->shouldReceive('with')->once()->with('userGroup')->andReturnSelf();
        $groupsQuery->shouldReceive('get')->once()->andReturn(collect());

        $credential = Mockery::mock(Credential::class)->makePartial();
        $credential->shouldReceive('credentialAccesses')->times(3)->andReturn($levels, $profilesQuery, $groupsQuery);
        $credential->setRelation('credentialAccesses', collect([
            (new CredentialAccess())->forceFill(['profile_id' => 11, 'is_favorite' => true]),
        ]));
        foreach (['ownerProfile', 'createdBy', 'updatedBy', 'deletedBy'] as $relation) {
            $credential->setRelation($relation, null);
        }

        $data = (new CredentialResource($credential))->toArray(Request::create('/'));

        $this->assertSame('editor', $data['current_user_access_level']);
        $this->assertTrue($data['is_favorite']);
    }

    public function test_shared_targets_include_access_details_and_remain_lists(): void
    {
        $profile = (new Profile())->forceFill([
            'id' => 11,
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'avatar' => 'avatars/jane.jpg',
        ]);
        $profileWithoutAvatar = (new Profile())->forceFill([
            'id' => 12,
            'first_name' => 'Alex',
            'last_name' => 'Smith',
        ]);
        $group = (new UserGroup())->forceFill(['id' => 22, 'name' => 'Team']);
        $profileAccess = (new CredentialAccess())->forceFill([
            'id' => 101,
            'access_level' => 'editor',
        ])->setRelation('profile', $profile);
        $secondProfileAccess = (new CredentialAccess())->forceFill([
            'id' => 103,
            'access_level' => 'viewer',
        ])->setRelation('profile', $profileWithoutAvatar);
        $missingProfile = (new CredentialAccess())->setRelation('profile', null);
        $groupAccess = (new CredentialAccess())->forceFill([
            'id' => 102,
            'access_level' => 'viewer',
        ])->setRelation('userGroup', $group);
        $missingGroup = (new CredentialAccess())->setRelation('userGroup', null);

        $profilesQuery = Mockery::mock(HasMany::class);
        $profilesQuery->shouldReceive('whereNotNull')->once()->with('profile_id')->andReturnSelf();
        $profilesQuery->shouldReceive('with')->once()->with('profile')->andReturnSelf();
        $profilesQuery->shouldReceive('get')->once()->andReturn(collect([$missingProfile, $profileAccess, $secondProfileAccess]));

        $groupsQuery = Mockery::mock(HasMany::class);
        $groupsQuery->shouldReceive('whereNotNull')->once()->with('user_group_id')->andReturnSelf();
        $groupsQuery->shouldReceive('with')->once()->with('userGroup')->andReturnSelf();
        $groupsQuery->shouldReceive('get')->once()->andReturn(collect([$missingGroup, $groupAccess]));

        $credential = Mockery::mock(Credential::class)->makePartial();
        $credential->shouldReceive('credentialAccesses')->twice()->andReturn($profilesQuery, $groupsQuery);
        foreach (['ownerProfile', 'createdBy', 'updatedBy', 'deletedBy'] as $relation) {
            $credential->setRelation($relation, null);
        }

        $data = (new CredentialResource($credential))->toArray(Request::create('/'));

        $this->assertSame([
            [
                'id' => 11,
                'name' => 'Jane Doe',
                'avatar' => route('uploads.show', ['path' => 'avatars/jane.jpg']),
                'initials' => 'JD',
                'access_id' => 101,
                'access_level' => 'editor',
            ],
            [
                'id' => 12,
                'name' => 'Alex Smith',
                'avatar' => null,
                'initials' => 'AS',
                'access_id' => 103,
                'access_level' => 'viewer',
            ],
        ], $data['shared_profiles']);
        $this->assertSame([
            ['id' => 22, 'name' => 'Team', 'access_id' => 102, 'access_level' => 'viewer'],
        ], $data['shared_user_groups']);
    }
}
