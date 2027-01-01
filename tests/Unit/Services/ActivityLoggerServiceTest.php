<?php

namespace Tests\Unit\Services;

use App\Data\ModelResponse;
use App\Data\StandardResponse;
use App\DTOs\ActivityLogDTO;
use App\Interfaces\ActivityLogInterface;
use App\Services\ActivityLoggerService;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class ActivityLoggerServiceTest extends TestCase
{
    public function test_update_logs_previous_values_without_the_secret(): void
    {
        $activityLog = Mockery::mock(ActivityLogInterface::class);
        $activityLog->shouldReceive('storeActivityLog')->once()
            ->with(Mockery::on(fn (ActivityLogDTO $dto) =>
                $dto->old_properties === ['access_level' => 'viewer'] &&
                $dto->properties === ['credential_id' => 42]
            ))
            ->andReturn(ModelResponse::success());

        $request = Request::create('/', 'PUT', [
            'name' => 'New name',
            'credential_id' => 42,
            'secret' => 'new secret',
            'properties' => ['data' => ['password' => 'nested secret']],
            'old_properties' => [
                'name' => 'Old name',
                'secret' => 'old secret',
                'access_level' => 'viewer',
                'properties' => ['data' => ['password' => 'nested old secret']],
            ],
        ]);
        $result = (new ActivityLoggerService($activityLog))->addLog(
            StandardResponse::success(),
            $request,
            'credentials',
            'update',
        );

        $this->assertSame('success', $result->status);
    }

    public function test_nested_sensitive_fields_are_removed_from_other_modules(): void
    {
        $activityLog = Mockery::mock(ActivityLogInterface::class);
        $activityLog->shouldReceive('storeActivityLog')->once()
            ->with(Mockery::on(fn (ActivityLogDTO $dto) =>
                $dto->properties === ['nested' => ['name' => 'safe']] &&
                $dto->old_properties === ['nested' => ['name' => 'old']]
            ))->andReturn(ModelResponse::success());

        $request = Request::create('/', 'PUT', [
            'nested' => ['name' => 'safe', 'password' => 'hidden', 'token' => 'hidden'],
            'old_properties' => ['nested' => ['name' => 'old', 'secret' => 'hidden']],
        ]);

        $result = (new ActivityLoggerService($activityLog))->addLog(
            StandardResponse::success(), $request, 'users', 'update',
        );

        $this->assertSame('success', $result->status);
    }
}
