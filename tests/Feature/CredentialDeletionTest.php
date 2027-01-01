<?php

namespace Tests\Feature;

use App\Data\ModelResponse;
use App\Data\StandardResponse;
use App\Interfaces\ActivityLoggerInterface;
use App\Interfaces\ManageCredentialInterface;
use App\Models\User;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\MySqlConnection;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CredentialDeletionTest extends TestCase
{
    private $originalResolver;

    protected function setUp(): void
    {
        parent::setUp();
        $connection = new class extends MySqlConnection {
            public function __construct()
            {
                parent::__construct(null, 'test', '', []);
            }

            public function select($query, $bindings = [], $useReadPdo = true)
            {
                return [(object) ['id' => 42, 'owner_profile_id' => 7]];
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

    #[DataProvider('deletionResults')]
    public function test_deletion_returns_the_service_result(ModelResponse $result): void
    {
        $this->withoutMiddleware();
        $this->actingAs((new User())->forceFill(['id' => 1, 'is_admin' => true]));

        $service = Mockery::mock(ManageCredentialInterface::class);
        $service->shouldReceive('deleteCredential')->once()->with(42)->andReturn($result);
        $this->app->instance(ManageCredentialInterface::class, $service);

        $logger = Mockery::mock(ActivityLoggerInterface::class);
        $logger->shouldReceive('addLog')->once()->andReturn(StandardResponse::success());
        $this->app->instance(ActivityLoggerInterface::class, $logger);

        $this->from('/credentials')->delete('/credentials/42')
            ->assertRedirect('/credentials')
            ->assertSessionHas($result->status, $result->message);
    }

    public static function deletionResults(): array
    {
        return [
            'success' => [ModelResponse::success(200, 'success', 'Credential deleted.')],
            'failure' => [ModelResponse::error(400, 'error', 'Unable to delete credential.')],
        ];
    }
}
