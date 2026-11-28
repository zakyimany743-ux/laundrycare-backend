<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use App\Models\Order;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API #68: Notifikasi dan Riwayat Transaksi
 */
class NotificationController extends Controller
{
    use ApiResponse;

    /**
     * Daftar notifikasi user
     * GET /api/notifications
     */
    public function index(Request $request): JsonResponse
    {
        $query = Notification::query()
            ->where('user_id', $request->user()->id)
            ->when($request->boolean('unread_only'), fn($q) => $q->unread())
            ->when($request->filled('type'), fn($q) => $q->where('type', $request->string('type')))
            ->latest();

        $perPage = $request->integer('per_page', 15);
        $notifications = $query->paginate($perPage);

        $unreadCount = Notification::where('user_id', $request->user()->id)
            ->unread()
            ->count();

        return response()->json([
            'success' => true,
            'message' => 'Daftar notifikasi.',
            'status_code' => 200,
            'data' => NotificationResource::collection($notifications->items()),
            'unread_count' => $unreadCount,
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
                'last_page' => $notifications->lastPage(),
            ],
        ]);
    }

    /**
     * Detail notifikasi
     * GET /api/notifications/{id}
     */
    public function show(Request $request, Notification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            return $this->error('Notifikasi tidak ditemukan.', 404);
        }

        // Auto mark as read saat dibuka
        if (!$notification->is_read) {
            $notification->markAsRead();
        }

        $notification->load('order');

        return $this->success(new NotificationResource($notification), 'Detail notifikasi.');
    }

    /**
     * Tandai notifikasi sebagai sudah dibaca
     * POST /api/notifications/{id}/read
     */
    public function markAsRead(Request $request, Notification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            return $this->error('Notifikasi tidak ditemukan.', 404);
        }

        $notification->markAsRead();

        return $this->success(new NotificationResource($notification), 'Notifikasi ditandai sebagai dibaca.');
    }

    /**
     * Tandai semua notifikasi sebagai dibaca
     * POST /api/notifications/read-all
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $count = Notification::where('user_id', $request->user()->id)
            ->unread()
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return $this->success(['updated' => $count], "{$count} notifikasi ditandai sebagai dibaca.");
    }

    /**
     * Hapus notifikasi
     * DELETE /api/notifications/{id}
     */
    public function destroy(Request $request, Notification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            return $this->error('Notifikasi tidak ditemukan.', 404);
        }

        $notification->delete();

        return $this->success(null, 'Notifikasi berhasil dihapus.');
    }

    // ===== Riwayat Transaksi =====

    /**
     * Riwayat transaksi user (hanya yang completed)
     * GET /api/history/transactions
     */
    public function transactionHistory(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Order::query()->with(['orderItems.service'])
            ->where('user_id', $user->id)
            ->when(!$user->isAdmin(), fn($q) => $q->where('user_id', $user->id))
            ->when($user->isAdmin() && $request->filled('user_id'), fn($q) => $q->where('user_id', $request->integer('user_id')))
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('payment_status'), fn($q) => $q->where('payment_status', $request->string('payment_status')))
            ->latest();

        $perPage = $request->integer('per_page', 10);
        $orders = $query->paginate($perPage);

        // Summary
        $summary = [
            'total_orders' => Order::where('user_id', $user->id)->count(),
            'total_spent' => (float) Order::where('user_id', $user->id)
                ->where('payment_status', 'paid')
                ->sum('total_amount'),
            'total_weight_kg' => (float) Order::where('user_id', $user->id)
                ->where('payment_status', 'paid')
                ->sum('total_weight_kg'),
        ];

        return response()->json([
            'success' => true,
            'message' => 'Riwayat transaksi.',
            'status_code' => 200,
            'data' => \App\Http\Resources\OrderResource::collection($orders->items()),
            'summary' => $summary,
            'meta' => [
                'current_page' => $orders->currentPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'last_page' => $orders->lastPage(),
            ],
        ]);
    }
}
