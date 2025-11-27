<?php

namespace App\Http\Controllers;

use App\DTO\Auth\LoginDTO;
use App\DTO\Auth\RegisterDTO;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use App\Traits\ApiResponseTrait;

class AuthController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected AuthService $authService
    ) {}

    /**
     * Register a new user.
     */
    public function register(RegisterRequest $request)
    {
        $dto = RegisterDTO::fromRequest($request->validated());

        $result = $this->authService->register($dto);

        return $this->successResponse([
            'user' => new UserResource($result['user']),
            'token' => $result['token'],
        ], 'User registered successfully', 201);
    }

    /**
     * Login a user.
     */
    public function login(LoginRequest $request)
    {
        $dto = LoginDTO::fromRequest($request->validated());

        $result = $this->authService->login($dto);

        if (!$result) {
            return $this->errorResponse('Invalid credentials', null, 401);
        }

        return $this->successResponse([
            'user' => new UserResource($result['user']),
            'token' => $result['token'],
        ], 'Login successful');
    }

    /**
     * Logout the authenticated user.
     */
    public function logout()
    {
        $this->authService->logout();

        return $this->successResponse(null, 'Logout successful');
    }

    /**
     * Get the authenticated user.
     */
    public function me()
    {
        $user = $this->authService->me();

        if (!$user) {
            return $this->unauthorizedResponse();
        }

        return $this->successResponse(
            new UserResource($user),
            'User retrieved successfully'
        );
    }
}
