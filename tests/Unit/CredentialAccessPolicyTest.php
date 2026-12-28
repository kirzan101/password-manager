<?php

namespace Tests\Unit;

use App\Helpers\Helper;
use App\Models\Credential;
use App\Models\CredentialAccess;
use App\Models\Profile;
use App\Models\ProfileUserGroup;
use App\Models\User;
use App\Policies\CredentialPolicy;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CredentialAccessPolicyTest extends TestCase
{
    #[DataProvider('sharingCases')]
    public function test_sharing_requires_both_management_and_share_permission_for_non_owners(
        bool $canManage,
        bool $hasSharePermission,
        bool $expected,
    ): void
    {
        $profile = (new Profile())->forceFill(['id' => 8]);
        $user = (new User())->forceFill(['id' => 1, 'is_admin' => false]);
        $user->setRelation('profile', $profile);
        $credential = (new Credential())->forceFill(['id' => 42, 'owner_profile_id' => 7]);
        $policy = Mockery::mock(CredentialPolicy::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $policy->shouldReceive('manageAccess')->once()->with($user, $credential)->andReturn($canManage);
        if ($canManage) {
            $policy->shouldReceive('canDo')->once()->with($user, 'share', $credential)->andReturn($hasSharePermission);
        }

        $this->assertSame($expected, $policy->share($user, $credential));
    }

    public static function sharingCases(): array
    {
        return [
            'manager with share permission' => [true, true, true],
            'manager without share permission' => [true, false, false],
            'non-manager with share permission' => [false, true, false],
        ];
    }

    #[DataProvider('managementCases')]
    public function test_management_rules(
        bool $admin,
        ?int $profileId,
        ?int $ownerId,
        bool $hasUpdatePermission,
        bool $hasEditableGrant,
        bool $expected,
    ): void {
        $profile = $profileId === null ? null : (new Profile())->forceFill(['id' => $profileId]);
        $profile?->setRelation('profileUserGroup', (new ProfileUserGroup())->forceFill(['user_group_id' => 22]));
        $user = (new User())->forceFill(['id' => 1, 'is_admin' => $admin]);
        $user->setRelation('profile', $profile);
        $credential = Mockery::mock(Credential::class)->makePartial();
        $credential->forceFill(['id' => 42, 'owner_profile_id' => $ownerId]);
        $policy = Mockery::mock(CredentialPolicy::class)->makePartial()->shouldAllowMockingProtectedMethods();

        $isOwner = $profileId !== null && $profileId === $ownerId;
        if (!$admin && !$isOwner && $profile !== null) {
            $policy->shouldReceive('canDo')->once()
                ->with($user, 'update', $credential)->andReturn($hasUpdatePermission);

            if ($hasUpdatePermission) {
                $accesses = Mockery::mock(HasMany::class);
                $accesses->shouldReceive('whereIn')->once()
                    ->with('access_level', [Helper::CREDENTIAL_ACCESS_LEVEL_EDITOR, Helper::CREDENTIAL_ACCESS_LEVEL_MODERATOR])
                    ->andReturnSelf();
                $accesses->shouldReceive('where')->once()->withArgs(function ($constraint) use ($profileId) {
                    $query = CredentialAccess::query();
                    $constraint($query);
                    $this->assertSame([$profileId, 22], $query->getBindings());

                    return true;
                })->andReturnSelf();
                $accesses->shouldReceive('exists')->once()->andReturn($hasEditableGrant);
                $credential->shouldReceive('credentialAccesses')->once()->andReturn($accesses);
            }
        }

        $this->assertSame($expected, $policy->manageAccess($user, $credential));
    }

    public static function managementCases(): array
    {
        return [
            'admin' => [true, null, 7, false, false, true],
            'owner even with viewer access' => [false, 7, 7, false, false, true],
            'viewer with update permission' => [false, 8, 7, true, false, false],
            'editor or moderator with update permission' => [false, 8, 7, true, true, true],
            'editor or moderator without update permission' => [false, 8, 7, false, true, false],
            'no profile' => [false, null, 7, true, true, false],
        ];
    }
}
