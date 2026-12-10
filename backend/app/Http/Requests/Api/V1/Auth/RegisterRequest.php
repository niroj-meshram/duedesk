<?php

namespace App\Http\Requests\Api\V1\Auth;

use App\Domain\Workspaces\Support\TimeZoneName;
use App\Http\Requests\Concerns\NormalizesEmail;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    use NormalizesEmail;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeEmail();

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'company_name' => trim((string) $this->input('company_name')),
        ]);

        if (is_string($this->input('timezone'))) {
            $this->merge(['timezone' => TimeZoneName::current($this->input('timezone'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'company_name' => ['required', 'string', 'min:2', 'max:120'],
            'timezone' => ['nullable', 'timezone:all'],
        ];
    }
}
