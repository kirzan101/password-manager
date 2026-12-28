<?php

namespace Tests\Feature;

use App\Models\Credential;
use App\Models\Profile;
use App\Models\ProfileUserGroup;
use App\Models\User;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\MySqlConnection;
use Illuminate\Encryption\Encrypter;
use Mockery;
use Tests\TestCase;

class CredentialRevealTest extends TestCase
{
    public function test_guest_cannot_reveal_a_credential(): void
    {
        $this->postJson('/api/credentials/42/reveal')->assertUnauthorized();
    }

    public function test_reveal_uses_profile_and_group_access_and_does_not_cache_secret(): void
    {
        $encrypter = new Encrypter(str_repeat('a', 32), 'AES-256-CBC');
        $this->app->instance('credentials.encrypter', $encrypter);

        $this->withCredentialQuery(
            profileId: 11,
            groupId: 22,
            rows: [(object) ['id' => 42, 'secret' => $encrypter->encryptString('test-secret')]],
            assertion: function () {
                $this->postJson('/api/credentials/42/reveal')
                    ->assertOk()
                    ->assertJson(['secret' => 'test-secret'])
                    ->assertHeader('Cache-Control', 'no-store, private');
            },
        );
    }

    public function test_reveal_without_an_access_grant_returns_not_found(): void
    {
        $this->withCredentialQuery(
            profileId: 11,
            groupId: null,
            rows: [],
            assertion: fn () => $this->postJson('/api/credentials/42/reveal')->assertNotFound(),
        );
    }

    public function test_reveal_with_direct_access_and_no_group(): void
    {
        $this->withCredentialQuery(
            profileId: 11,
            groupId: null,
            rows: [(object) ['id' => 42, 'secret' => null]],
            assertion: fn () => $this->postJson('/api/credentials/42/reveal')
                ->assertOk()->assertJson(['secret' => null]),
        );
    }

    public function test_reveal_without_a_profile_returns_not_found(): void
    {
        $this->withCredentialQuery(
            profileId: null,
            groupId: null,
            rows: [],
            assertion: fn () => $this->postJson('/api/credentials/42/reveal')->assertNotFound(),
        );
    }

    private function withCredentialQuery(?int $profileId, ?int $groupId, array $rows, callable $assertion): void
    {
        $this->withoutMiddleware();
        $profile = null;
        if ($profileId !== null) {
            $profile = (new Profile())->forceFill(['id' => $profileId]);
            $profile->setRelation(
                'profileUserGroup',
                $groupId === null ? null : (new ProfileUserGroup())->forceFill(['user_group_id' => $groupId]),
            );
        }
        $user = (new User())->forceFill(['id' => 1]);
        $user->setRelation('profile', $profile);
        $this->actingAs($user);

        $select = function ($sql, $bindings) use ($profileId, $groupId, $rows) {
            $this->assertStringContainsString($profileId === null ? '1 = 0' : 'exists', $sql);
            $this->assertEqualsCanonicalizing(
                array_values(array_filter([42, $profileId, $groupId], fn ($id) => $id !== null)),
                $bindings,
            );
            if ($groupId === null) {
                $this->assertStringNotContainsString('user_group_id', $sql);
            }

            return $rows;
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
        $originalResolver = Model::getConnectionResolver();
        Model::setConnectionResolver($resolver);

        try {
            $assertion();
        } finally {
            Model::setConnectionResolver($originalResolver);
        }
    }
}
