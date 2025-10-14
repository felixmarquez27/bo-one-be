<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Auth0\SDK\Auth0;
use Auth0\SDK\Configuration\SdkConfiguration;
use Auth0\SDK\Exception\InvalidTokenException;
use Throwable;

class Auth0JwtMiddleware
{
    public function handle(Request $request, Closure $next, string ...$requiredScopes): Response
    {
        $authHeader = $request->header('Authorization');
        if (!$authHeader || !preg_match('/^Bearer\s+(.+)$/i', $authHeader, $matches)) {
            return response()->json(['message' => 'Falta el token Bearer'], 401);
        }

        $token = $matches[1];

        try {
            $config = new SdkConfiguration([
                'domain'   => env('AUTH0_DOMAIN'),
                'audience' => env('AUTH0_MGMT_AUDIENCE'),
                'strategy' => 'api',
            ]);
            $sdk = new Auth0($config);
            $decoded = $sdk->decode($token);
            $claims = json_decode(json_encode($decoded), true);

            if (!empty($requiredScopes)) {
                $tokenScopes = array_filter(explode(' ', $claims['scope'] ?? ''));
                foreach ($requiredScopes as $req) {
                    if (!in_array($req, $tokenScopes, true)) {
                        return response()->json([
                            'message' => "Faltan permisos (scope requerido: $req)"
                        ], 403);
                    }
                }
            }

            // Adjunta datos al request
            $request->attributes->set('auth0_claims', $claims);
            $request->attributes->set('auth0_user', [
                'sub'   => $claims['sub'] ?? null,
                'email' => $claims['email'] ?? null,
                'name'  => $claims['name'] ?? null,
                'scope' => $claims['scope'] ?? null,
            ]);

            return $next($request);

        } catch (InvalidTokenException $e) {
            return response()->json(['message' => 'Token inválido o expirado'], 401);
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'Error verificando token',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }
}
