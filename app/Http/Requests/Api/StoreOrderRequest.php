<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_id' => ['required', 'exists:services,id'],
            'items.*.weight_kg' => ['required', 'numeric', 'min:0.1', 'max:100'],
            'items.*.notes' => ['sometimes', 'nullable', 'string', 'max:255'],
            'pickup_address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'delivery_address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'pickup_at' => ['sometimes', 'nullable', 'date', 'after:now'],
            'user_notes' => ['sometimes', 'nullable', 'string', 'max:500'],
            'delivery_fee' => ['sometimes', 'numeric', 'min:0'],
            'discount' => ['sometimes', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Item pesanan wajib diisi.',
            'items.min' => 'Minimal satu item pesanan.',
            'items.*.service_id.required' => 'Service ID wajib diisi pada setiap item.',
            'items.*.service_id.exists' => 'Service tidak ditemukan.',
            'items.*.weight_kg.required' => 'Berat cucian wajib diisi.',
            'items.*.weight_kg.min' => 'Berat minimal 0.1 kg.',
        ];
    }
}
