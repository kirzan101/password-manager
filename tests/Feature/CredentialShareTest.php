<?php

namespace Tests\Feature;

use App\Data\StandardResponse;
use App\DTOs\CredentialAccessDTO;
use App\Interfaces\ActivityLoggerInterface;
use App\Interfaces\ManageCredentialInterface;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\MySqlConnection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\PresenceVerifierInterface;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CredentialShareTest extends TestCase
{
    private $originalResolver;
    private array $credentialRow = ['id' => 42, 'owner_profile_id' => 77];
    private array $accessRow = ['id' => 12, 'credential_id' => 42, 'profile_id' => 8, 'user_group_id' => null];

    protected function setUp(): void
    {
        parent::setUp();

        $presence = Mockery::mock(PresenceVerifierInterface::class);
        $presence->shouldReceive('getCount')->zeroOrMoreTimes()
            ->andReturnUsing(fn ($table) => $table === 'credential_accesses' ? 0 : 1);
        Validator::setPresenceVerifier($presence);

        $select = function ($sql) {
            if (str_contains($sql, 'from `credential_accesses`')) {
                return [(object) $this->accessRow];
            }
            if (str_contains($sql, 'from `credentials`')) {
                return [(object) $this->credentialRow];
            }

            return [];
        };
        $connection = new class($select) extends MySqlConnection {
            public function __construct(private $selectCallback)
            {
                parent::__construct(null, 'test', '', []);
            }

            public function select($query, $bindings = [], $useReadPdo = true)
            {
                return ($this->selectCallback)($query, $bindings);
            }
        };
        $resolver = Mockery::mock(ConnectionResolverInterface::class);
        $resolver->shouldReceive('connection')->andReturn($connection);
        $this->originalResolver = Model::getConnectionResolver();
        Model::setConnectionResolver($resolver);
    }

    protected function tearDown(): void
    {
        Model::setConnectionResolver($this->originalResolver);
        parent::tearDown();
    }

    public function test_owner_cannot_revoke_their_own_access(): void
    {
        $this->withoutMiddleware();
        $this->credentialRow['owner_profile_id'] = 7;
        $this->accessRow['profile_id'] = 7;
        $profile = (new Profile())->forceFill(['id' => 7]);
        $user = (new User())->forceFill(['id' => 1, 'is_admin' => false]);
        $user->setRelation('profile', $profile);
        $this->actingAs($user);

        $service = Mockery::mock(ManageCredentialInterface::class);
        $service->shouldNotReceive('removeAccessToCredential');
        $this->app->instance(ManageCredentialInterface::class, $service);

        $this->deleteJson('/credentials/revoke-access/12')->assertForbidden();
    }

    public function test_owner_can_revoke_another_person_without_module_permission(): void
    {
        $this->withoutMiddleware();
        $this->credentialRow['owner_profile_id'] = 7;
        $profile = (new Profile())->forceFill(['id' => 7]);
        $user = (new User())->forceFill(['id' => 1, 'is_admin' => false]);
        $user->setRelation('profile', $profile);
        $this->actingAs($user);

        $service = Mockery::mock(ManageCredentialInterface::class);
        $service->shouldReceive('removeAccessToCredential')->once()->with(12)
            ->andReturn(StandardResponse::success(200, 'success', 'Access removed.'));
        $this->app->instance(ManageCredentialInterface::class, $service);

        $logger = Mockery::mock(ActivityLoggerInterface::class);
        $logger->shouldReceive('addLog')->once()->andReturn(StandardResponse::success());
        $this->app->instance(ActivityLoggerInterface::class, $logger);

        $this->from('/credentials')->delete('/credentials/revoke-access/12')
            ->assertRedirect('/credentials')->assertSessionHas('success', 'Access removed.');
    }

    public function test_update_access_logs_previous_level(): void
    {
        $this->withoutMiddleware();
        $this->actingAs((new User())->forceFill(['id' => 1, 'is_admin' => true]));

        $service = Mockery::mock(ManageCredentialInterface::class);
        $service->shouldReceive('updateAccessLevelToCredential')->once()
            ->with(12, 'editor')
            ->andReturn(StandardResponse::success(200, 'success', 'Access updated.'));
        $this->app->instance(ManageCredentialInterface::class, $service);

        $logger = Mockery::mock(ActivityLoggerInterface::class);
        $logger->shouldReceive('addLog')->once()
            ->with(
                Mockery::type(StandardResponse::class),
                Mockery::on(fn (Request $request) =>
                    $request->input('old_properties') === ['access_level' => 'viewer'] &&
                    $request->input('credential_access_id') === 12
                ),
                'credentials',
                'updateAccess',
            )->andReturn(StandardResponse::success());
        $this->app->instance(ActivityLoggerInterface::class, $logger);

        $this->from('/credentials')->put('/credentials/update-access/12', [
            'access_level' => 'editor',
            'old_properties' => ['access_level' => 'viewer'],
        ])->assertRedirect('/credentials')->assertSessionHas('success', 'Access updated.');
    }

    public function test_update_access_rejects_invalid_level(): void
    {
        $this->withoutMiddleware();
        $this->actingAs((new User())->forceFill(['id' => 1, 'is_admin' => true]));

        $service = Mockery::mock(ManageCredentialInterface::class);
        $service->shouldNotReceive('updateAccessLevelToCredential');
        $this->app->instance(ManageCredentialInterface::class, $service);

        $this->putJson('/credentials/update-access/12', [
            'access_level' => 'owner',
        ])->assertUnprocessable()->assertJsonValidationErrors('access_level');
    }

    public function test_revoke_access_calls_service_and_logs_access_id(): void
    {
        $this->withoutMiddleware();
        $this->actingAs((new User())->forceFill(['id' => 1, 'is_admin' => true]));

        $service = Mockery::mock(ManageCredentialInterface::class);
        $service->shouldReceive('removeAccessToCredential')->once()->with(12)
            ->andReturn(StandardResponse::success(200, 'success', 'Access removed.'));
        $this->app->instance(ManageCredentialInterface::class, $service);

        $logger = Mockery::mock(ActivityLoggerInterface::class);
        $logger->shouldReceive('addLog')->once()
            ->with(
                Mockery::type(StandardResponse::class),
                Mockery::on(fn (Request $request) => $request->input('credential_access_id') === 12),
                'credentials',
                'revokeAccess',
            )->andReturn(StandardResponse::success());
        $this->app->instance(ActivityLoggerInterface::class, $logger);

        $this->from('/credentials')->delete('/credentials/revoke-access/12')
            ->assertRedirect('/credentials')->assertSessionHas('success', 'Access removed.');
    }

    public function test_user_without_share_permission_cannot_share(): void
    {
        $this->withoutMiddleware();
        $user = (new User())->forceFill(['id' => 1, 'is_admin' => false]);
        $user->setRelation('profile', null);
        $this->actingAs($user);

        $service = Mockery::mock(ManageCredentialInterface::class);
        $service->shouldNotReceive('addAccessToCredential');
        $this->app->instance(ManageCredentialInterface::class, $service);

        $this->post('/credentials/share', [
            'credential_id' => 42,
            'profile_id' => 7,
            'access_level' => 'editor',
        ])->assertForbidden();
    }

    #[DataProvider('targets')]
    public function test_share_submits_the_selected_target(?int $profileId, ?int $groupId): void
    {
        $this->withoutMiddleware();
        $user = (new User())->forceFill(['id' => 1, 'is_admin' => true]);
        $this->actingAs($user);

        $presence = Mockery::mock(PresenceVerifierInterface::class);
        $presence->shouldReceive('getCount')->zeroOrMoreTimes()
            ->andReturnUsing(fn ($table) => $table === 'credential_accesses' ? 0 : 1);
        Validator::setPresenceVerifier($presence);

        $service = Mockery::mock(ManageCredentialInterface::class);
        $service->shouldReceive('addAccessToCredential')->once()
            ->with(Mockery::on(fn (CredentialAccessDTO $access) =>
                $access->credential_id === 42 &&
                $access->profile_id === $profileId &&
                $access->user_group_id === $groupId &&
                $access->access_level === 'editor'
            ))
            ->andReturn(StandardResponse::success(200, 'success', 'Access added.'));
        $this->app->instance(ManageCredentialInterface::class, $service);

        $logger = Mockery::mock(ActivityLoggerInterface::class);
        $logger->shouldReceive('addLog')->once()->andReturn(StandardResponse::success());
        $this->app->instance(ActivityLoggerInterface::class, $logger);

        $this->from('/credentials')->post('/credentials/share', [
            'credential_id' => 42,
            'profile_id' => $profileId,
            'user_group_id' => $groupId,
            'access_level' => 'editor',
        ])->assertRedirect('/credentials')->assertSessionHas('success', 'Access added.');
    }

    public static function targets(): array
    {
        return [
            'profile' => [7, null],
            'group' => [null, 8],
        ];
    }
}
