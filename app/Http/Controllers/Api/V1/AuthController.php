<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\Mobile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mobile' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string'],
        ]);

        $mobile = Mobile::normalize($validated['mobile']);

        if (! Mobile::isValid($mobile)) {
            throw ValidationException::withMessages([
                'mobile' => ['شماره موبایل معتبر نیست.'],
            ]);
        }

        $user = User::query()->where('mobile', $mobile)->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'mobile' => ['شماره موبایل یا رمز عبور اشتباه است.'],
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'mobile' => ['حساب کاربری غیرفعال است.'],
            ]);
        }

        $user->tokens()->where('name', 'auth')->delete();
        $token = $user->createToken('auth')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => new UserResource($user),
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mobile' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:6'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
        ]);

        $mobile = Mobile::normalize($validated['mobile']);

        if (! Mobile::isValid($mobile)) {
            throw ValidationException::withMessages([
                'mobile' => ['شماره موبایل معتبر نیست.'],
            ]);
        }

        if (User::query()->where('mobile', $mobile)->exists()) {
            throw ValidationException::withMessages([
                'mobile' => ['این شماره موبایل قبلاً ثبت شده است.'],
            ]);
        }

        $user = User::query()->create([
            'role' => User::ROLE_HOUSEHOLD,
            'mobile' => $mobile,
            'password' => $validated['password'],
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'is_active' => true,
            'joined_at' => now()->toDateString(),
        ]);

        $token = $user->createToken('auth')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => new UserResource($user),
        ], 201);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'خروج انجام شد.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json((new UserResource($request->user()))->resolve($request));
    }
}
