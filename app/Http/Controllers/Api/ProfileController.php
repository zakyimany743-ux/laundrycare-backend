<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * API #69: Profil Pengguna
 */
class ProfileController extends Controller
{
    use ApiResponse;

    /**
     * Tampilkan profil user yang sedang login
     * GET /api/profile
     */
    public function show(Request $request): JsonResponse
    {
        return $this->success(new UserResource($request->user()), 'Profil pengguna.');
    }

    /**
     * Update profil user
     * PUT /api/profile
     */
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        // Handle avatar upload
        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $file = $request->file('avatar');
            $data['avatar'] = $file->storeAs(
                'avatars/' . now()->format('Y/m'),
                Str::random(20) . '.' . $file->getClientOriginalExtension(),
                'public'
            );
        }

        // Handle password update
        if (!empty($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        } else {
            unset($data['password'], $data['password_confirmation']);
        }

        $user->update($data);

        return $this->success(new UserResource($user->fresh()), 'Profil berhasil diperbarui.');
    }

    /**
     * Update avatar only (mobile-friendly endpoint)
     * POST /api/profile/avatar
     */
    public function updateAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        $file = $request->file('avatar');
        $path = $file->storeAs(
            'avatars/' . now()->format('Y/m'),
            Str::random(20) . '.' . $file->getClientOriginalExtension(),
            'public'
        );

        $user->update(['avatar' => $path]);

        return $this->success([
            'avatar' => $path,
            'avatar_url' => url('storage/' . $path),
        ], 'Avatar berhasil diperbarui.');
    }

    /**
     * Hapus akun sendiri (soft delete)
     * DELETE /api/profile
     */
    public function destroy(Request $request): JsonResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
        ]);

        $user = $request->user();

        if (!hash_equals($user->password, crypt($request->password, $user->password))) {
            return $this->error('Password tidak sesuai.', 422);
        }

        // Revoke all tokens
        $user->tokens()->delete();
        $user->delete();

        return $this->success(null, 'Akun berhasil dihapus.');
    }
}
