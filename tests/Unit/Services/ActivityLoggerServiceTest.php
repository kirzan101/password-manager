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
                $dto->old_properties === ['name' => 'Old name'] &&
                $dto->properties === ['name' => 'New name']
            ))
            ->andReturn(ModelResponse::success());

        $request = Request::create('/', 'PUT', [
            'name' => 'New name',
            'secret' => 'new secret',
            'old_properties' => ['name' => 'Old name', 'secret' => 'old secret'],
        ]);
        $result = (new ActivityLoggerService($activityLog))->addLog(
            StandardResponse::success(),
            $request,
            'credentials',
            'update',
        );

        $this->assertSame('success', $result->status);
    }
}
