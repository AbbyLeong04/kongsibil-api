<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * POST /api/register
     * 建立帐号，并直接发 token（注册完就是登入状态）
     */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:50'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::min(8)->letters()->numbers()],
            'phone' => ['required', 'regex:/^01\d{8,9}$/'],
            'role' => ['required', 'in:owner,tenant'],
        ], [
            'email.unique' => 'This email is already registered.',
            'phone.regex' => 'Enter a Malaysian mobile number like 0123456789.',
        ]);

        $user = User::create($data);
        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'user' => $this->withHouse($user),
            'token' => $token,
        ], 201);
    }

    /**
     * POST /api/login
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'The email or password is incorrect.',
            ]);
        }

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
        ]);
    }

    /**
     * GET /api/me
     * App 每次打开时呼叫，确认存着的 token 还有效
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->withHouse($request->user())]);
    }

    /**
     * POST /api/logout
     * 只删除这一台手机正在用的 token
     */
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

        /** 在 user 的 JSON 里多加一个 house_id */
    private function withHouse(User $user): User
    {
        $user->setAttribute('house_id', $user->currentHouseId());

        return $user;
    }
}