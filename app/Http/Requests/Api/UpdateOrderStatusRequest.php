<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'in:pending,accepted,rejected,in_process,washing,drying,ironing,ready,completed,cancelled'],
            'admin_notes' => ['sometimes', 'nullable', 'string', 'max:500'],
            'payment_status' => ['sometimes', 'in:unpaid,paid,refunded'],
            'payment_method' => ['sometimes', 'nullable', 'string', 'max:30'],
        ];
    }
}
