<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFavoriteTitlesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'movies' => ['required', 'array', 'size:5'],
            'movies.*' => ['required', 'integer', 'min:1', 'distinct'],
            'series' => ['required', 'array', 'size:5'],
            'series.*' => ['required', 'integer', 'min:1', 'distinct'],
        ];
    }
}
