<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

// Login API Sprint 09 (PPT Task 01).
// POST /api/login {email, password} -> verifikasi user,
// terbitkan JWT, kembalikan sebagai JSON:
// {"access_token": "...", "token_type": "bearer", "user": {...}}.
// Kredensial salah -> 401 {"message": "Email atau password salah."}
//
// Verifikasi memakai Hash::check langsung (stateless) —
// Auth::attempt adalah guard sesi web dan tidak dipakai di API.
class AuthController extends Controller
{
    public function __construct(private JwtService $jwt)
    {
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Email harus berupa alamat email yang valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Email atau password salah.',
            ], 401);
        }

        return response()->json([
            'access_token' => $this->jwt->issue($user),
            'token_type' => 'bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ], 200);
    }
}
