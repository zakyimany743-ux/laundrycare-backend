<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API #60: Register, Login, dan Logout
 */
class AuthController extends Controller
{
    use ApiResponse;

    /**
     * Register user baru (default role: user)
     * POST /api/register
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => password_hash($request->password, PASSWORD_BCRYPT),
            'phone' => $request->phone,
            'address' => $request->address,
            'role' => 'user',
        ]);

        $deviceName = $request->input('device_name', 'mobile-app');
        $token = $user->createTokenWithRole($deviceName);

        return $this->success(
            [
                'user' => new UserResource($user),
                'token' => $token,
                'token_type' => 'Bearer',
            ],
            'Registrasi berhasil. Selamat datang di LaundryCare!',
            201
        );
    }

    /**
     * Login user dan dapatkan token Sanctum
     * POST /api/login
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (!$user || !hash_equals($user->password, crypt($request->password, $user->password))) {
            return $this->error('Email atau password salah.', 401);
        }

        $deviceName = $request->input('device_name', 'mobile-app');
        $token = $user->createTokenWithRole($deviceName);

        return $this->success(
            [
                'user' => new UserResource($user),
                'token' => $token,
                'token_type' => 'Bearer',
            ],
            'Login berhasil.'
        );
    }

    /**
     * Logout (revoke current token)
     * POST /api/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->tokens()->delete();

        return $this->success(null, 'Logout berhasil. Token telah dicabut.');
    }

    /**
     * Logout dari semua device (revoke all tokens)
     * POST /api/logout-all
     */
    public function logoutAll(Request $request): JsonResponse
    {
        $request->user()->tokens()->delete();

        return $this->success(null, 'Berhasil logout dari semua perangkat.');
    }

    /**
     * Get current authenticated user
     * GET /api/me
     */
    public function me(Request $request): JsonResponse
    {
        return $this->success(new UserResource($request->user()), 'Data user saat ini.');
    }
}
