<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ServiceFilterRequest;
use App\Http\Requests\Api\StoreServiceRequest;
use App\Http\Requests\Api\UpdateServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * API #63: CRUD Layanan dan Harga
 * API #64: Search, Filter, dan Detail Layanan
 */
class ServiceController extends Controller
{
    use ApiResponse;

    /**
     * List layanan dengan search, filter, sort, dan pagination
     * GET /api/services
     */
    public function index(ServiceFilterRequest $request): JsonResponse
    {
        $query = Service::query()->with('category');

        // User biasa hanya lihat layanan available
        if (!$request->user()?->isAdmin()) {
            $query->available();
        }

        // Search keyword
        $query->search($request->q);

        // Filter kategori
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        } elseif ($request->filled('category_slug')) {
            $query->whereHas('category', fn($q) => $q->where('slug', $request->string('category_slug')));
        }

        // Filter harga
        $query->priceRange($request->float('min_price'), $request->float('max_price'));

        // Filter availability
        if ($request->has('available')) {
            $query->where('is_available', $request->boolean('available'));
        }

        // Sort
        $sort = $request->input('sort', 'newest');
        $query->when($sort === 'newest', fn($q) => $q->latest())
            ->when($sort === 'price_asc', fn($q) => $q->orderBy('price_per_kg', 'asc'))
            ->when($sort === 'price_desc', fn($q) => $q->orderBy('price_per_kg', 'desc'))
            ->when($sort === 'name_asc', fn($q) => $q->orderBy('name', 'asc'))
            ->when($sort === 'name_desc', fn($q) => $q->orderBy('name', 'desc'));

        $perPage = $request->integer('per_page', 12);
        $services = $query->paginate($perPage);

        return $this->paginated($services, 'Daftar layanan laundry.');
    }

    /**
     * Detail layanan
     * GET /api/services/{id_or_slug}
     */
    public function show(Request $request, string $key): JsonResponse
    {
        $service = Service::where('id', $key)
            ->orWhere('slug', $key)
            ->with('category')
            ->firstOrFail();

        if (!$service->is_available && !$request->user()?->isAdmin()) {
            return $this->error('Layanan tidak tersedia.', 404);
        }

        return $this->success(new ServiceResource($service), 'Detail layanan.');
    }

    /**
     * Buat layanan baru (Admin only)
     * POST /api/services
     */
    public function store(StoreServiceRequest $request): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $data['image'] = $this->uploadImage($request->file('image'));
        }

        $service = Service::create($data);
        $service->load('category');

        return $this->success(new ServiceResource($service), 'Layanan berhasil dibuat.', 201);
    }

    /**
     * Update layanan (Admin only)
     * PUT /api/services/{id}
     */
    public function update(UpdateServiceRequest $request, Service $service): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            if ($service->image) {
                Storage::disk('public')->delete($service->image);
            }
            $data['image'] = $this->uploadImage($request->file('image'));
        }

        $service->update($data);
        $service->load('category');

        return $this->success(new ServiceResource($service), 'Layanan berhasil diperbarui.');
    }

    /**
     * Hapus layanan (soft delete, Admin only)
     * DELETE /api/services/{id}
     */
    public function destroy(Service $service): JsonResponse
    {
        if ($service->orderItems()->exists()) {
            $service->update(['is_available' => false]);
            return $this->success(null, 'Layanan sedang digunakan dalam transaksi, status diubah menjadi tidak tersedia.');
        }

        if ($service->image) {
            Storage::disk('public')->delete($service->image);
        }

        $service->delete();

        return $this->success(null, 'Layanan berhasil dihapus.');
    }

    /**
     * Search layanan by keyword (endpoint khusus, API #64)
     * GET /api/services/search?q=...
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'q' => 'required|string|min:1|max:100',
            'per_page' => 'sometimes|integer|min:1|max:50',
        ]);

        $query = Service::query()->with('category')->available();
        $query->search($request->q);

        $services = $query->latest()->limit($request->integer('per_page', 20))->get();

        return $this->success(ServiceResource::collection($services), 'Hasil pencarian layanan.');
    }

    private function uploadImage($file): string
    {
        $folder = 'services/' . now()->format('Y/m');
        $filename = Str::random(20) . '.' . $file->getClientOriginalExtension();
        return $file->storeAs($folder, $filename, 'public');
    }
}
