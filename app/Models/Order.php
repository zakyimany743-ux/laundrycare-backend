<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'order_code',
        'user_id',
        'admin_id',
        'status',
        'payment_status',
        'payment_method',
        'total_weight_kg',
        'delivery_fee',
        'discount',
        'total_amount',
        'pickup_address',
        'delivery_address',
        'pickup_at',
        'estimated_done_at',
        'completed_at',
        'admin_notes',
        'user_notes',
    ];

    protected function casts(): array
    {
        return [
            'total_weight_kg' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'discount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'pickup_at' => 'datetime',
            'estimated_done_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->order_code = $order->order_code ?? 'ORD-' . now()->format('ymd') . '-' . strtoupper(Str::random(5));
        });
    }

    // ===== Relationships =====
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    // ===== Scopes =====
    public function scopeStatus($query, ?string $status)
    {
        return $query->when($status, fn($q) => $q->where('status', $status));
    }

    public function scopePaymentStatus($query, ?string $status)
    {
        return $query->when($status, fn($q) => $q->where('payment_status', $status));
    }

    public function scopeSearch($query, ?string $keyword)
    {
        return $query->when($keyword, function ($q) use ($keyword) {
            $q->where('order_code', 'like', "%{$keyword}%")
              ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$keyword}%"));
        });
    }

    // ===== Business logic =====
    public function recalculateTotal(): self
    {
        $this->load('orderItems');
        $this->total_weight_kg = $this->orderItems->sum('weight_kg');
        $subtotal = $this->orderItems->sum('subtotal');
        $this->total_amount = $subtotal + $this->delivery_fee - $this->discount;
        return $this;
    }
}
