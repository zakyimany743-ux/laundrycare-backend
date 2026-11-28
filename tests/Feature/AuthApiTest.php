<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['user' => ['id', 'name', 'email', 'role'], 'token'],
            ]);

        $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
    }

    public function test_user_can_login_with_correct_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => password_hash('password', PASSWORD_BCRYPT),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'login@example.com',
            'password' => password_hash('password', PASSWORD_BCRYPT),
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'wrong@example.com',
            'password' => 'password',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'wrong@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertUnauthorized()
            ->assertJsonPath('success', false);
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/logout');

        $response->assertOk()
            ->assertJsonPath('success', true);
    }
}

class ServiceApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_anyone_can_list_services(): void
    {
        Service::factory()->count(3)->create(['is_available' => true]);

        $response = $this->getJson('/api/services');

        $response->assertOk()
            ->assertJsonStructure([
                'success', 'message', 'data', 'meta',
            ]);
    }

    public function test_search_returns_matching_services(): void
    {
        Service::factory()->create(['name' => 'Cuci Express']);
        Service::factory()->create(['name' => 'Setrika Reguler']);

        $response = $this->getJson('/api/services?q=express');

        $response->assertOk();
        $this->assertGreaterThanOrEqual(1, count($response->json('data')));
    }

    public function test_admin_can_create_service(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $token = $admin->createToken('admin')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/services', [
                'category_id' => $category->id,
                'name' => 'Cuci Test Baru',
                'price_per_kg' => 8000,
            ]);

        $response->assertCreated()
            ->assertJsonPath('success', true);
    }

    public function test_non_admin_cannot_create_service(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();
        $token = $user->createToken('user', ['user'])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/services', [
                'category_id' => $category->id,
                'name' => 'Cuci Test',
                'price_per_kg' => 8000,
            ]);

        $response->assertForbidden();
    }
}
