<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\OrderFilterRequest;
use App\Http\Requests\Api\PaymentRequest;
use App\Http\Requests\Api\StoreOrderRequest;
use App\Http\Requests\Api\UpdateOrderItemRequest;
use App\Http\Requests\Api\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Service;
use App\Services\NotificationService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * API #65: Pemesanan Laundry dan Input Berat Cucian
 * API #66: Penerimaan dan Penolakan Pesanan
 * API #67: Status Pencucian dan Pembayaran
 */
class OrderController extends Controller
{
    use ApiResponse;

    public function __construct(private NotificationService $notificationService)
    {
    }

    /**
     * Daftar pesanan user (atau semua pesanan untuk admin)
     * GET /api/orders
     */
    public function index(OrderFilterRequest $request): JsonResponse
    {
        $user = $request->user();
        $query = Order::query()->with(['user:id,name,email,phone', 'orderItems.service']);

        // User hanya lihat pesanannya sendiri
        if (!$user->isAdmin()) {
            $query->where('user_id', $user->id);
        }

        $query->search($request->q);
        $query->status($request->status);
        $query->paymentStatus($request->payment_status);

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->string('start_date'));
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->string('end_date'));
        }

        $sort = $request->input('sort', 'newest');
        $query->when($sort === 'newest', fn($q) => $q->latest())
            ->when($sort === 'oldest', fn($q) => $q->oldest())
            ->when($sort === 'amount_desc', fn($q) => $q->orderBy('total_amount', 'desc'))
            ->when($sort === 'amount_asc', fn($q) => $q->orderBy('total_amount', 'asc'));

        $perPage = $request->integer('per_page', 10);
        $orders = $query->paginate($perPage);

        return $this->paginated($orders, 'Daftar pesanan laundry.');
    }

    /**
     * Detail pesanan
     * GET /api/orders/{order}
     */
    public function show(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();

        // User biasa hanya bisa lihat pesanannya sendiri
        if (!$user->isAdmin() && $order->user_id !== $user->id) {
            return $this->error('Pesanan tidak ditemukan.', 404);
        }

        $order->load(['user', 'admin', 'orderItems.service.category', 'notifications']);

        return $this->success(new OrderResource($order), 'Detail pesanan.');
    }

    /**
     * Buat pesanan laundry baru + input berat cucian per item
     * POST /api/orders
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $user = $request->user();

        // Validasi semua service valid & ambil data
        $serviceIds = collect($request->items)->pluck('service_id')->unique();
        $services = Service::whereIn('id', $serviceIds)->available()->get()->keyBy('id');

        if ($services->count() !== $serviceIds->count()) {
            return $this->error('Salah satu layanan tidak ditemukan atau tidak tersedia.', 422);
        }

        $order = DB::transaction(function () use ($request, $user, $services) {
            $order = Order::create([
                'user_id' => $user->id,
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'pickup_address' => $request->pickup_address,
                'delivery_address' => $request->delivery_address,
                'pickup_at' => $request->pickup_at,
                'user_notes' => $request->user_notes,
                'delivery_fee' => $request->float('delivery_fee', 0),
                'discount' => $request->float('discount', 0),
            ]);

            foreach ($request->items as $itemData) {
                /** @var Service $service */
                $service = $services->get($itemData['service_id']);

                $order->orderItems()->create([
                    'service_id' => $service->id,
                    'service_name' => $service->name,
                    'price_per_kg' => $service->price_per_kg,
                    'weight_kg' => $itemData['weight_kg'],
                    'notes' => $itemData['notes'] ?? null,
                ]);
            }

            // Recalculate total
            $order->recalculateTotal()->save();

            return $order;
        });

        $order->load(['user', 'orderItems.service']);
        $this->notificationService->orderCreated($order);

        return $this->success(new OrderResource($order), 'Pesanan berhasil dibuat. Menunggu persetujuan admin.', 201);
    }

    /**
     * Update berat cucian item pesanan (Admin only, validasi berat aktual)
     * PUT /api/orders/{order}/items/{item}
     */
    public function updateOrderItem(Order $order, int $itemId, UpdateOrderItemRequest $request): JsonResponse
    {
        if (!in_array($order->status, ['accepted', 'in_process'])) {
            return $this->error('Berat cucian hanya bisa diubah saat status pesanan accepted atau in_process.', 422);
        }

        $item = $order->orderItems()->findOrFail($itemId);
        $item->update($request->validated());

        $order->refresh()->load('orderItems.service');

        return $this->success(new OrderResource($order), 'Berat cucian diperbarui. Total dihitung ulang.');
    }

    // ===== API #66: Penerimaan dan Penolakan Pesanan (Admin only) =====

    /**
     * Terima pesanan (status pending -> accepted)
     * POST /api/orders/{order}/accept
     */
    public function accept(Order $order, Request $request): JsonResponse
    {
        if ($order->status !== 'pending') {
            return $this->error("Pesanan tidak dapat diterima. Status saat ini: {$order->status}.", 422);
        }

        $request->validate([
            'admin_notes' => ['sometimes', 'nullable', 'string', 'max:500'],
            'estimated_done_at' => ['sometimes', 'nullable', 'date', 'after:now'],
        ]);

        $order->update([
            'status' => 'accepted',
            'admin_id' => $request->user()->id,
            'admin_notes' => $request->admin_notes,
            'estimated_done_at' => $request->estimated_done_at ?? now()->addHours($this->calculateEstimatedDuration($order)),
        ]);

        $this->notificationService->orderAccepted($order);

        return $this->success(new OrderResource($order->fresh(['user', 'admin', 'orderItems.service'])), 'Pesanan telah diterima dan akan diproses.');
    }

    /**
     * Tolak pesanan (status pending -> rejected)
     * POST /api/orders/{order}/reject
     */
    public function reject(Order $order, Request $request): JsonResponse
    {
        if (!in_array($order->status, ['pending', 'accepted'])) {
            return $this->error("Pesanan tidak dapat ditolak. Status saat ini: {$order->status}.", 422);
        }

        $request->validate([
            'admin_notes' => ['required', 'string', 'max:500'],
        ]);

        $order->update([
            'status' => 'rejected',
            'admin_id' => $request->user()->id,
            'admin_notes' => $request->admin_notes,
        ]);

        $this->notificationService->orderRejected($order);

        return $this->success(new OrderResource($order->fresh(['user', 'admin', 'orderItems.service'])), 'Pesanan telah ditolak.');
    }

    // ===== API #67: Status Pencucian dan Pembayaran =====

    /**
     * Update status pencucian (Admin only)
     * PUT /api/orders/{order}/status
     */
    public function updateStatus(Order $order, UpdateOrderStatusRequest $request): JsonResponse
    {
        $oldStatus = $order->status;
        $newStatus = $request->input('status', $oldStatus);

        // Validasi transisi status
        $allowedTransitions = [
            'accepted' => ['in_process', 'cancelled'],
            'in_process' => ['washing', 'cancelled'],
            'washing' => ['drying', 'cancelled'],
            'drying' => ['ironing', 'cancelled'],
            'ironing' => ['ready', 'cancelled'],
            'ready' => ['completed'],
        ];

        $allowedFrom = $allowedTransitions[$oldStatus] ?? [];
        if ($newStatus !== $oldStatus && !in_array($newStatus, $allowedFrom)) {
            return $this->error("Transisi status dari '{$oldStatus}' ke '{$newStatus}' tidak diizinkan.", 422);
        }

        $updateData = ['status' => $newStatus, 'admin_id' => $request->user()->id];
        if ($request->filled('admin_notes')) {
            $updateData['admin_notes'] = $request->admin_notes;
        }
        if ($newStatus === 'completed') {
            $updateData['completed_at'] = now();
        }

        $order->update($updateData);

        if ($newStatus !== $oldStatus) {
            $this->notificationService->orderStatusChanged($order, $oldStatus);
        }

        return $this->success(new OrderResource($order->fresh(['user', 'admin', 'orderItems.service'])), "Status pesanan diperbarui menjadi '{$newStatus}'.");
    }

    /**
     * Update status pembayaran (Admin only atau User upload bukti)
     * POST /api/orders/{order}/payment
     */
    public function payment(Order $order, PaymentRequest $request): JsonResponse
    {
        $user = $request->user();

        // User biasa hanya bisa konfirmasi pembayaran pesanannya sendiri
        if (!$user->isAdmin() && $order->user_id !== $user->id) {
            return $this->error('Akses ditolak.', 403);
        }

        if ($order->payment_status === 'paid') {
            return $this->error('Pesanan sudah dibayar.', 422);
        }

        $data = [
            'payment_status' => $user->isAdmin() ? 'paid' : 'unpaid', // user upload bukti -> tetap unpaid sampai admin verifikasi
            'payment_method' => $request->payment_method,
        ];

        // Handle upload bukti pembayaran (opsional)
        if ($request->hasFile('payment_proof')) {
            $path = $request->file('payment_proof')->store('payments/' . now()->format('Y/m'), 'public');
            $data['data'] = array_merge($order->notifications()->first()?->data ?? [], [
                'payment_proof' => $path,
                'payment_proof_url' => url('storage/' . $path),
            ]);
        }

        $order->update($data);

        if ($user->isAdmin() && $order->payment_status === 'paid') {
            $this->notificationService->paymentReceived($order);
        }

        return $this->success(new OrderResource($order->fresh(['user', 'admin', 'orderItems.service'])), 'Pembayaran berhasil diperbarui.');
    }

    /**
     * Batalkan pesanan oleh user (hanya jika masih pending)
     * POST /api/orders/{order}/cancel
     */
    public function cancel(Order $order, Request $request): JsonResponse
    {
        $user = $request->user();

        // User hanya bisa batalkan pesanannya sendiri
        if (!$user->isAdmin() && $order->user_id !== $user->id) {
            return $this->error('Akses ditolak.', 403);
        }

        $cancelableStatuses = $user->isAdmin()
            ? ['pending', 'accepted', 'in_process']
            : ['pending'];

        if (!in_array($order->status, $cancelableStatuses)) {
            return $this->error('Pesanan tidak dapat dibatalkan pada status ini.', 422);
        }

        $request->validate([
            'reason' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);

        $oldStatus = $order->status;
        $order->update([
            'status' => 'cancelled',
            'admin_notes' => $request->reason ? "Dibatalkan: {$request->reason}" : null,
            'admin_id' => $user->isAdmin() ? $user->id : $order->admin_id,
        ]);

        if ($oldStatus !== 'cancelled') {
            $this->notificationService->orderStatusChanged($order, $oldStatus);
        }

        return $this->success(new OrderResource($order->fresh(['user', 'admin', 'orderItems.service'])), 'Pesanan berhasil dibatalkan.');
    }

    private function calculateEstimatedDuration(Order $order): int
    {
        return $order->orderItems->max(fn($item) => $item->service->estimated_duration_hours ?? 48);
    }
}
