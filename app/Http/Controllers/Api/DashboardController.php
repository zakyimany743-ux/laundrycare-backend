<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * API #61: Dashboard Layanan Laundry
 * Data ringkasan untuk admin dan user.
 */
class DashboardController extends Controller
{
    use ApiResponse;

    /**
     * Dashboard untuk Admin - ringkasan operasional laundry
     * GET /api/dashboard
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return $this->adminDashboard();
        }

        return $this->userDashboard($user);
    }

    private function adminDashboard(): JsonResponse
    {
        $today = Carbon::today();
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        $stats = [
            'total_orders' => Order::count(),
            'orders_today' => Order::whereDate('created_at', $today)->count(),
            'orders_pending' => Order::where('status', 'pending')->count(),
            'orders_in_process' => Order::whereIn('status', ['accepted', 'in_process', 'washing', 'drying', 'ironing'])->count(),
            'orders_ready' => Order::where('status', 'ready')->count(),
            'orders_completed' => Order::where('status', 'completed')->count(),
            'orders_rejected' => Order::where('status', 'rejected')->count(),

            'revenue_this_month' => (float) Order::where('payment_status', 'paid')
                ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                ->sum('total_amount'),
            'revenue_today' => (float) Order::where('payment_status', 'paid')
                ->whereDate('created_at', $today)
                ->sum('total_amount'),
            'outstanding_payments' => (float) Order::where('payment_status', 'unpaid')
                ->whereIn('status', ['completed', 'ready'])
                ->sum('total_amount'),

            'total_users' => User::where('role', 'user')->count(),
            'total_services' => Service::count(),
            'active_services' => Service::available()->count(),
            'total_categories' => Category::count(),
        ];

        // Pesanan terbaru (5 terakhir)
        $recentOrders = Order::with(['user:id,name,email,phone', 'orderItems'])
            ->latest()
            ->limit(5)
            ->get();

        // Status breakdown untuk chart
        $statusBreakdown = Order::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        // Pendapatan 7 hari terakhir untuk chart
        $revenueLast7Days = Order::where('payment_status', 'paid')
            ->where('created_at', '>=', Carbon::now()->subDays(6)->startOfDay())
            ->selectRaw('DATE(created_at) as date, SUM(total_amount) as revenue, COUNT(*) as orders')
            ->groupByRaw('DATE(created_at)')
            ->orderByRaw('DATE(created_at)')
            ->get()
            ->map(fn($row) => [
                'date' => $row->date,
                'revenue' => (float) $row->revenue,
                'orders' => (int) $row->orders,
            ]);

        return $this->success([
            'role' => 'admin',
            'stats' => $stats,
            'status_breakdown' => $statusBreakdown,
            'revenue_last_7_days' => $revenueLast7Days,
            'recent_orders' => $recentOrders,
        ], 'Dashboard Admin.');
    }

    private function userDashboard(User $user): JsonResponse
    {
        $stats = [
            'total_orders' => Order::where('user_id', $user->id)->count(),
            'orders_active' => Order::where('user_id', $user->id)
                ->whereIn('status', ['pending', 'accepted', 'in_process', 'washing', 'drying', 'ironing', 'ready'])
                ->count(),
            'orders_completed' => Order::where('user_id', $user->id)->where('status', 'completed')->count(),
            'orders_rejected' => Order::where('user_id', $user->id)->where('status', 'rejected')->count(),
            'unpaid_orders' => Order::where('user_id', $user->id)->where('payment_status', 'unpaid')->count(),
            'total_spent' => (float) Order::where('user_id', $user->id)
                ->where('payment_status', 'paid')
                ->sum('total_amount'),
        ];

        // Pesanan aktif user
        $activeOrders = Order::with(['orderItems.service'])
            ->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'accepted', 'in_process', 'washing', 'drying', 'ironing', 'ready'])
            ->latest()
            ->limit(5)
            ->get();

        // Layanan populer (yang sering dipesan user)
        $popularServices = Service::available()
            ->with('category')
            ->latest()
            ->limit(6)
            ->get();

        return $this->success([
            'role' => 'user',
            'stats' => $stats,
            'active_orders' => $activeOrders,
            'popular_services' => $popularServices,
        ], 'Dashboard User.');
    }
}
