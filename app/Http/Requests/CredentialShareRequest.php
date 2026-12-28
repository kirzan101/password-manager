<?php

namespace App\Http\Requests;

use App\Helpers\Helper;
use App\Models\Credential;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CredentialShareRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user?->can('share', new Credential()) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'credential_id' => ['required', 'integer', Rule::exists('credentials', 'id')->whereNull('deleted_at')],
            'access_level' => ['required', 'string', Rule::in(Helper::CREDENTIAL_ACCESS_LEVELS)],
            'profile_id' => [
                'nullable', 'required_without:user_group_id', 'prohibits:user_group_id', 'integer',
                Rule::exists('profiles', 'id')->whereNull('deleted_at'),
                Rule::unique('credential_accesses', 'profile_id')->where('credential_id', $this->input('credential_id')),
            ],
            'user_group_id' => [
                'nullable', 'required_without:profile_id', 'prohibits:profile_id', 'integer',
                Rule::exists('user_groups', 'id')->whereNull('deleted_at'),
                Rule::unique('credential_accesses', 'user_group_id')->where('credential_id', $this->input('credential_id')),
            ],
        ];
    }
}
