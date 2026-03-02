<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;

/**
 * @OA\Tag(name="Authentication", description="Auth endpoints")
 */
class AuthController extends Controller
{
    public function __construct(private AuthService $authService)
    {
    }

    /**
     * @OA\Post(path="/api/v1/auth/register", summary="Register a new store", tags={"Authentication"},
     *   @OA\RequestBody(required=true, @OA\JsonContent(
     *     required={"name","email","password","password_confirmation","store_name"},
     *     @OA\Property(property="name", type="string"),
     *     @OA\Property(property="email", type="string", format="email"),
     *     @OA\Property(property="password", type="string"),
     *     @OA\Property(property="password_confirmation", type="string"),
     *     @OA\Property(property="store_name", type="string"),
     *     @OA\Property(property="plan", type="string", enum={"free","starter","professional","enterprise"})
     *   )),
     *   @OA\Response(response=201, description="Registration successful")
     * )
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register($request->validated());
        return ResponseHelper::created($result, 'Registration successful');
    }

    /**
     * @OA\Post(path="/api/v1/auth/login", summary="Login", tags={"Authentication"},
     *   @OA\RequestBody(required=true, @OA\JsonContent(
     *     required={"email","password"},
     *     @OA\Property(property="email", type="string", format="email"),
     *     @OA\Property(property="password", type="string")
     *   )),
     *   @OA\Response(response=200, description="Login successful"),
     *   @OA\Response(response=401, description="Invalid credentials")
     * )
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->validated());

        if (!$result) {
            return ResponseHelper::unauthorized('Invalid credentials or account inactive');
        }

        return ResponseHelper::success($result, 'Login successful');
    }

    public function me(): JsonResponse
    {
        return ResponseHelper::success($this->authService->me());
    }

    public function refresh(): JsonResponse
    {
        return ResponseHelper::success($this->authService->refresh());
    }

    public function logout(): JsonResponse
    {
        $this->authService->logout();
        return ResponseHelper::success(null, 'Logged out successfully');
    }
}
