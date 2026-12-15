<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category' => ['nullable', 'string', 'max:100'],
            'q' => ['nullable', 'string', 'max:150'],
            'sort' => ['nullable', 'in:featured,best,newest,price-asc,price-desc,name-asc'],
            'colors' => ['nullable'],
            'sizes' => ['nullable'],
            'maxPrice' => ['nullable', 'numeric', 'min:0'],
            'fabric' => ['nullable', 'string', 'max:100'],
            'ids' => ['nullable'],
            'page' => ['nullable', 'integer', 'min:1'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
