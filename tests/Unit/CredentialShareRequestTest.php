<?php

namespace Tests\Unit;

use App\Http\Requests\CredentialShareRequest;
use App\Models\Credential;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\PresenceVerifierInterface;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CredentialShareRequestTest extends TestCase
{
    public function test_authorization_passes_a_credential_to_the_policy(): void
    {
        $user = Mockery::mock(User::class);
        $user->shouldReceive('can')->once()
            ->with('share', Mockery::type(Credential::class))
            ->andReturnTrue();
        $request = new CredentialShareRequest();
        $request->setUserResolver(fn () => $user);

        $this->assertTrue($request->authorize());
    }

    #[DataProvider('shareInputs')]
    public function test_share_validation(array $input, array $expectedErrors): void
    {
        $request = CredentialShareRequest::create('/', 'POST', $input);
        $validator = Validator::make($input, $request->rules());
        $presence = Mockery::mock(PresenceVerifierInterface::class);
        $presence->shouldReceive('getCount')->zeroOrMoreTimes()
            ->andReturnUsing(function ($table, $column, $value) {
                if ($table === 'credential_accesses') {
                    return (int) ($value == 99);
                }

                return (int) ($value != 999);
            });
        $validator->setPresenceVerifier($presence);

        $errors = $validator->errors();
        $this->assertEqualsCanonicalizing($expectedErrors, array_keys($errors->messages()));
    }

    public static function shareInputs(): array
    {
        $base = ['credential_id' => 1, 'access_level' => 'editor'];

        return [
            'profile' => [$base + ['profile_id' => 2, 'user_group_id' => null], []],
            'group' => [$base + ['profile_id' => null, 'user_group_id' => 3], []],
            'no target' => [$base, ['profile_id', 'user_group_id']],
            'both targets' => [$base + ['profile_id' => 2, 'user_group_id' => 3], ['profile_id', 'user_group_id']],
            'invalid access level' => [array_merge($base, ['access_level' => 'owner', 'profile_id' => 2]), ['access_level']],
            'unknown credential' => [array_merge($base, ['credential_id' => 999, 'profile_id' => 2]), ['credential_id']],
            'unknown profile' => [$base + ['profile_id' => 999], ['profile_id']],
            'unknown group' => [$base + ['user_group_id' => 999], ['user_group_id']],
            'duplicate profile' => [$base + ['profile_id' => 99], ['profile_id']],
            'duplicate group' => [$base + ['user_group_id' => 99], ['user_group_id']],
        ];
    }
}
