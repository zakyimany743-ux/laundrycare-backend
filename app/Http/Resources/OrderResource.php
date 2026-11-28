<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_code' => $this->order_code,
            'user_id' => $this->user_id,
            'user' => new UserResource($this->whenLoaded('user')),
            'admin_id' => $this->admin_id,
            'admin' => new UserResource($this->whenLoaded('admin')),
            'status' => $this->status,
            'status_label' => $this->getStatusLabel($this->status),
            'payment_status' => $this->payment_status,
            'payment_method' => $this->payment_method,
            'total_weight_kg' => (float) $this->total_weight_kg,
            'delivery_fee' => (float) $this->delivery_fee,
            'discount' => (float) $this->discount,
            'total_amount' => (float) $this->total_amount,
            'pickup_address' => $this->pickup_address,
            'delivery_address' => $this->delivery_address,
            'pickup_at' => $this->pickup_at?->toISOString(),
            'estimated_done_at' => $this->estimated_done_at?->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),
            'admin_notes' => $this->admin_notes,
            'user_notes' => $this->user_notes,
            'order_items' => OrderItemResource::collection($this->whenLoaded('orderItems')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    private function getStatusLabel(string $status): string
    {
        return match ($status) {
            'pending' => 'Menunggu Persetujuan',
            'accepted' => 'Pesanan Diterima',
            'rejected' => 'Pesanan Ditolak',
            'in_process' => 'Sedang Diproses',
            'washing' => 'Sedang Dicuci',
            'drying' => 'Sedang Dikeringkan',
            'ironing' => 'Sedang Disetrika',
            'ready' => 'Siap Diambil',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => ucfirst($status),
        };
    }
}
