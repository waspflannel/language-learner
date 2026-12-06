<?php

namespace App\Http\Requests\Api;

use App\Services\Reading\PassageLibrary;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GeneratePassageRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return PassageLibrary::generateRules();
    }
}
