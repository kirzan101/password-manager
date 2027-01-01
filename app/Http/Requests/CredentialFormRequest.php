<?php

namespace App\Http\Requests;

use App\Helpers\Helper;
use App\Models\Credential;
use App\Models\User;
use App\Rules\UniqueIgnoringSoftDeletes;
use App\Traits\TrimsInputTrait;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CredentialFormRequest extends FormRequest
{
    use TrimsInputTrait;

    /**
     * Prepare the data for validation.
     *
     * This method is called before validation occurs.
     * It allows us to modify the input data, such as trimming whitespace.
     */
    protected function prepareForValidation()
    {
        $this->merge($this->trimInputs($this->all()));
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $routeParam = $this->route('credential');

        // If the route parameter is numeric, treat it as an existing model (update)
        if (is_numeric($routeParam)) {
            $model = Credential::findOrFail($routeParam);
            return $user->can(Helper::ACTION_TYPE_UPDATE, $model);
        }

        if ($routeParam instanceof Credential) {
            // If the route parameter is an instance of Credential, treat it as an existing model (update)
            return $user->can(Helper::ACTION_TYPE_UPDATE, $routeParam);
        }

        // Otherwise, this is a create request
        return $user->can(Helper::ACTION_TYPE_CREATE, Credential::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            'group' => ['nullable', 'string', 'max:50'],
            'username' => ['nullable', 'string', 'max:50'],
            'secret' => ['nullable', 'string'],
            'category' => ['required', 'string', Rule::in(Helper::CREDENTIAL_CATEGORIES)],
            'environment' => [
                'required_unless:category,network',
                'nullable',
                'string',
                Rule::in(Helper::CREDENTIAL_ENVIRONMENTS),
            ],
            'properties' => ['nullable', 'array'],
            'properties.data' => ['nullable', 'array'],
            'properties.data.*' => ['nullable', 'string', 'max:50'],
            'properties.showed' => ['nullable', 'array'],
            'properties.showed.*' => ['string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:250'],
        ];
    }

    /**
     * Configure the validator instance.
     *
     * @param \Illuminate\Validation\Validator $validator
     * @return void
     */
    public function withValidator(\Illuminate\Validation\Validator $validator): void
    {
        $validator->after(function ($validator) {
            $data = $this->input('properties.data', []);

            if (!is_array($data)) {
                return;
            }

            foreach (array_keys($data) as $key) {
                if (strlen((string) $key) > 50) {
                    $validator->errors()->add(
                        'properties.data',
                        'Detail field names must be 50 characters or less.'
                    );
                    break;
                }
            }
        });
    }
}
