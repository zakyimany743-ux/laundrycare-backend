<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrderItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'weight_kg' => ['sometimes', 'required', 'numeric', 'min:0.1', 'max:100'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
