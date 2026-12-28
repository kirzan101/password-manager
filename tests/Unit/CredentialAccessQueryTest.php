<?php

namespace Tests\Unit;

use App\Data\CollectionResponse;
use App\Http\Controllers\API\CredentialApiController;
use App\Interfaces\FetchInterfaces\CredentialFetchInterface;
use App\Models\Credential;
use App\Models\Profile;
use App\Models\ProfileUserGroup;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class CredentialAccessQueryTest extends TestCase
{
    public function test_profile_and_group_access_are_grouped_in_a_single_existence_query(): void
    {
        $profile = (new Profile())->forceFill(['id' => 11]);
        $profile->setRelation('profileUserGroup', (new ProfileUserGroup())->forceFill(['user_group_id' => 22]));

        $query = Credential::accessibleTo($profile);
        $sql = $query->toSql();

        $this->assertStringContainsString('exists', $sql);
        $this->assertStringNotContainsString(' join ', $sql);
        $this->assertStringContainsString('`profile_id` = ? or `user_group_id` = ?', $sql);
        $this->assertSame([11, 22], $query->getBindings());
    }

    public function test_profile_without_group_only_matches_direct_access(): void
    {
        $profile = (new Profile())->forceFill(['id' => 11]);
        $profile->setRelation('profileUserGroup', null);

        $query = Credential::accessibleTo($profile);

        $this->assertStringNotContainsString('user_group_id', $query->toSql());
        $this->assertSame([11], $query->getBindings());
    }

    public function test_missing_profile_cannot_match_any_credential(): void
    {
        $query = Credential::accessibleTo(null);

        $this->assertStringContainsString('1 = 0', $query->toSql());
        $this->assertSame([], $query->getBindings());
    }

    public function test_accessible_endpoint_preserves_fetch_errors(): void
    {
        $fetch = Mockery::mock(CredentialFetchInterface::class);
        $fetch->shouldReceive('accessibleCredentials')->once()
            ->andReturn(CollectionResponse::error(500, 'error', 'Fetch failed.'));

        $response = (new CredentialApiController($fetch))->accessible(Request::create('/'));

        $this->assertSame(500, $response->code);
        $this->assertSame('error', $response->data['status']);
    }
}
