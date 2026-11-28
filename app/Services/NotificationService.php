<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Order;
use App\Models\User;

class NotificationService
{
    /**
     * Create notification for a user, related to an order.
     */
    public function notifyUser(User $user, Order $order, string $type, string $title, string $message, array $extraData = []): Notification
    {
        return Notification::create([
            'user_id' => $user->id,
            'order_id' => $order->id,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'data' => array_merge([
                'order_code' => $order->order_code,
                'status' => $order->status,
                'total_amount' => (float) $order->total_amount,
            ], $extraData),
        ]);
    }

    public function orderCreated(Order $order): void
    {
        $this->notifyUser(
            $order->user,
            $order,
            'order',
            'Pesanan Dibuat',
            "Pesanan {$order->order_code} berhasil dibuat. Menunggu persetujuan admin."
        );

        // Notify all admins
        User::where('role', 'admin')->each(function ($admin) use ($order) {
            $this->notifyUser(
                $admin,
                $order,
                'order',
                'Pesanan Baru',
                "Pesanan baru {$order->order_code} menunggu persetujuan."
            );
        });
    }

    public function orderAccepted(Order $order): void
    {
        $this->notifyUser(
            $order->user,
            $order,
            'success',
            'Pesanan Diterima',
            "Pesanan {$order->order_code} telah diterima dan akan diproses."
        );
    }

    public function orderRejected(Order $order): void
    {
        $this->notifyUser(
            $order->user,
            $order,
            'warning',
            'Pesanan Ditolak',
            "Maaf, pesanan {$order->order_code} ditolak. {$order->admin_notes}"
        );
    }

    public function orderStatusChanged(Order $order, string $oldStatus): void
    {
        $statusLabels = [
            'in_process' => 'sedang diproses',
            'washing' => 'sedang dicuci',
            'drying' => 'sedang dikeringkan',
            'ironing' => 'sedang disetrika',
            'ready' => 'siap diambil',
            'completed' => 'selesai',
            'cancelled' => 'dibatalkan',
        ];

        $label = $statusLabels[$order->status] ?? $order->status;
        $this->notifyUser(
            $order->user,
            $order,
            'status',
            'Status Pesanan Update',
            "Pesanan {$order->order_code} kini {$label}."
        );
    }

    public function paymentReceived(Order $order): void
    {
        $this->notifyUser(
            $order->user,
            $order,
            'payment',
            'Pembayaran Diterima',
            "Pembayaran untuk pesanan {$order->order_code} telah diterima. Terima kasih!"
        );
    }
}
