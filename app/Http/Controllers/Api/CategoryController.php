<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreCategoryRequest;
use App\Http\Requests\Api\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * API #62: Kategori Layanan Laundry
 */
class CategoryController extends Controller
{
    use ApiResponse;

    /**
     * List kategori (semua user bisa lihat)
     * GET /api/categories
     */
    public function index(Request $request): JsonResponse
    {
        $categories = Category::query()
            ->when($request->boolean('with_services'), fn($q) => $q->with('services'))
            ->when($request->boolean('active_only') || !$request->user()?->isAdmin(), fn($q) => $q->active())
            ->withCount('services')
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return $this->paginated($categories, 'Daftar kategori layanan.');
    }

    /**
     * Detail kategori
     * GET /api/categories/{id_or_slug}
     */
    public function show(Request $request, string $key): JsonResponse
    {
        $category = Category::where('id', $key)
            ->orWhere('slug', $key)
            ->with(['services' => fn($q) => $q->available()])
            ->withCount('services')
            ->firstOrFail();

        return $this->success(new CategoryResource($category), 'Detail kategori.');
    }

    /**
     * Buat kategori baru (Admin only)
     * POST /api/categories
     */
    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        return $this->success(new CategoryResource($category), 'Kategori berhasil dibuat.', 201);
    }

    /**
     * Update kategori (Admin only)
     * PUT /api/categories/{id}
     */
    public function update(UpdateCategoryRequest $request, Category $category): JsonResponse
    {
        $category->update($request->validated());

        return $this->success(new CategoryResource($category), 'Kategori berhasil diperbarui.');
    }

    /**
     * Hapus kategori (soft delete, Admin only)
     * DELETE /api/categories/{id}
     */
    public function destroy(Category $category): JsonResponse
    {
        if ($category->services()->count() > 0) {
            return $this->error('Kategori tidak dapat dihapus karena masih memiliki layanan.', 409);
        }

        $category->delete();

        return $this->success(null, 'Kategori berhasil dihapus.');
    }

    /**
     * Daftar semua layanan dalam kategori
     * GET /api/categories/{id}/services
     */
    public function services(Request $request, Category $category): JsonResponse
    {
        $services = $category->services()
            ->when(!$request->user()?->isAdmin(), fn($q) => $q->available())
            ->paginate($request->integer('per_page', 15));

        return $this->paginated($services, "Daftar layanan dalam kategori: {$category->name}");
    }
}
