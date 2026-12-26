<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TmdbSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'media_type' => ['required', Rule::in(['movie', 'tv'])],
            'query' => ['required', 'string', 'min:2', 'max:100'],
        ];
    }
}
