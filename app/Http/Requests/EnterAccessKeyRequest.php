<?php

namespace App\Http\Requests;

use App\Services\Auth\AccessKey;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class EnterAccessKeyRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(AccessKey $accessKey): array
    {
        return [
            'key' => ['required', 'string', 'max:255', function (string $attribute, mixed $value, Closure $fail) use ($accessKey) {
                if (! $accessKey->matches($value)) {
                    $fail('That key is not right.');
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['key.required' => 'Enter the access key.'];
    }
}
