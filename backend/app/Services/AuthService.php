<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthService
{
    public function register(array $data): array
    {
        $tenant = Tenant::create([
            'name' => $data['store_name'],
            'subscription_plan' => $data['plan'] ?? 'free',
            'subscription_status' => 'trial',
            'trial_ends_at' => now()->addDays(14),
            'is_active' => true,
        ]);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => UserRole::StoreOwner,
            'is_active' => true,
        ]);

        $token = JWTAuth::fromUser($user);

        return [
            'user' => $user->load('tenant'),
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
        ];
    }

    public function login(array $credentials): ?array
    {
        if (!$token = JWTAuth::attempt($credentials)) {
            return null;
        }

        $user = auth()->user();

        if (!$user->is_active) {
            JWTAuth::invalidate($token);
            return null;
        }

        $user->update(['last_login_at' => now()]);

        return [
            'user' => $user->load('tenant'),
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
        ];
    }

    public function refresh(): array
    {
        $token = JWTAuth::refresh();
        return [
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
        ];
    }

    public function logout(): void
    {
        JWTAuth::invalidate(JWTAuth::getToken());
    }

    public function me(): User
    {
        return auth()->user()->load('tenant');
    }
}
