<?php

namespace Tests\Unit;

use App\Data\ModelResponse;
use App\Data\StandardResponse;
use App\Interfaces\BaseInterface;
use App\Interfaces\CredentialAccessInterface;
use App\Interfaces\CredentialInterface;
use App\Interfaces\CurrentUserInterface;
use App\Interfaces\FetchInterfaces\BaseFetchInterface;
use App\Services\CredentialAccessService;
use App\Services\ManageCredentialService;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\MySqlConnection;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class CredentialDeletionTest extends TestCase
{
    public function test_failed_access_removal_prevents_credential_deletion(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($callback) => $callback());

        $access = Mockery::mock(CredentialAccessInterface::class);
        $access->shouldReceive('deleteAccessByCredentialId')->once()->with(42)
            ->andReturn(StandardResponse::error(500, 'error', 'Access removal failed.'));
        $credential = Mockery::mock(CredentialInterface::class);
        $credential->shouldNotReceive('deleteCredential');

        $service = new ManageCredentialService(
            Mockery::mock(BaseInterface::class),
            Mockery::mock(BaseFetchInterface::class),
            Mockery::mock(CurrentUserInterface::class),
            $credential,
            $access,
        );

        $result = $service->deleteCredential(42);

        $this->assertSame('error', $result->status);
        $this->assertSame('Access removal failed.', $result->message);
    }

    public function test_credential_is_deleted_after_access_removal(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($callback) => $callback());

        $access = Mockery::mock(CredentialAccessInterface::class);
        $access->shouldReceive('deleteAccessByCredentialId')->once()->with(42)
            ->andReturn(StandardResponse::success());
        $credential = Mockery::mock(CredentialInterface::class);
        $credential->shouldReceive('deleteCredential')->once()->with(42)
            ->andReturn(ModelResponse::success());

        $service = new ManageCredentialService(
            Mockery::mock(BaseInterface::class),
            Mockery::mock(BaseFetchInterface::class),
            Mockery::mock(CurrentUserInterface::class),
            $credential,
            $access,
        );

        $this->assertSame('success', $service->deleteCredential(42)->status);
    }

    public function test_removing_access_succeeds_when_no_access_records_exist(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($callback) => $callback());
        $connection = new class extends MySqlConnection {
            public function __construct()
            {
                parent::__construct(null, 'test', '', []);
            }

            public function delete($query, $bindings = [])
            {
                return 0;
            }
        };
        $resolver = Mockery::mock(ConnectionResolverInterface::class);
        $resolver->shouldReceive('connection')->andReturn($connection);
        $originalResolver = Model::getConnectionResolver();
        Model::setConnectionResolver($resolver);

        try {
            $service = new CredentialAccessService(
                Mockery::mock(BaseInterface::class),
                Mockery::mock(BaseFetchInterface::class),
                Mockery::mock(CurrentUserInterface::class),
            );

            $this->assertSame('success', $service->deleteAccessByCredentialId(42)->status);
        } finally {
            Model::setConnectionResolver($originalResolver);
        }
    }
}
