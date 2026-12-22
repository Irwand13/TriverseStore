<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtException;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// Middleware JWT Sprint 09 (PPT: "JWT CHECK").
// Request tanpa token -> 401 {"message": "Unauthorized"}.
// Token invalid/kedaluwarsa -> 401 {"message": "Token invalid"}.
// Token valid -> user dimuat dari klaim sub dan request diteruskan.
class JwtAuth
{
    public function __construct(private JwtService $jwt)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $this->bearerToken($request);

        if ($token === null) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        try {
            $payload = $this->jwt->decode($token);
        } catch (JwtException) {
            return response()->json(['message' => 'Token invalid'], 401);
        }

        $user = User::find($payload['sub']);

        if ($user === null) {
            return response()->json(['message' => 'Token invalid'], 401);
        }

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }

    // Ambil token dari header "Authorization: Bearer <token>".
    private function bearerToken(Request $request): ?string
    {
        $header = $request->header('Authorization', '');

        if (! str_starts_with($header, 'Bearer ')) {
            return null;
        }

        $token = trim(substr($header, 7));

        return $token === '' ? null : $token;
    }
}
