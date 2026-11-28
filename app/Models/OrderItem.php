<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'service_id',
        'service_name',
        'price_per_kg',
        'weight_kg',
        'subtotal',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'price_per_kg' => 'decimal:2',
            'weight_kg' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    // ===== Relationships =====
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    // ===== Boot: auto calculate subtotal =====
    protected static function booted(): void
    {
        static::saving(function (OrderItem $item) {
            $item->subtotal = round($item->price_per_kg * $item->weight_kg, 2);
        });

        static::saved(function (OrderItem $item) {
            $item->order->recalculateTotal()->save();
        });

        static::deleted(function (OrderItem $item) {
            $item->order->recalculateTotal()->save();
        });
    }
}
