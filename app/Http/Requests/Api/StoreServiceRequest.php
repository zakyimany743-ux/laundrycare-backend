<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class StoreServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price_per_kg' => ['required', 'numeric', 'min:0', 'max:9999999.99'],
            'estimated_duration_hours' => ['sometimes', 'integer', 'min:1', 'max:720'],
            'unit' => ['sometimes', 'string', 'max:20'],
            'image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_available' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori wajib dipilih.',
            'category_id.exists' => 'Kategori tidak ditemukan.',
            'name.required' => 'Nama layanan wajib diisi.',
            'price_per_kg.required' => 'Harga per kg wajib diisi.',
            'price_per_kg.numeric' => 'Harga harus berupa angka.',
        ];
    }
}
