<?php

namespace Tests\Feature;

use App\Data\ModelResponse;
use App\Data\StandardResponse;
use App\Interfaces\ActivityLoggerInterface;
use App\Interfaces\ManageCredentialInterface;
use App\Models\User;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CredentialDeletionTest extends TestCase
{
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
