<?php

namespace App\Http\Controllers;

use App\Http\Services\AuthService;
use GuzzleHttp\Exception\ClientException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string|min:6',
            'scope'    => 'sometimes|string',
        ]);

        try {
            $data = $this->auth->passwordLogin(
                email: $request->string('email'),
                password: $request->string('password'),
                scope: $request->input('scope')
            );

            return response()->json($data);
        } catch (ClientException $e) {
            $body = json_decode($e->getResponse()->getBody()->getContents(), true);
            return response()->json(['message' => 'Credenciales inválidas', 'detail' => $body], 401);
        } catch (\Throwable $e) {
            Log::error('Auth0 login error: '.$e->getMessage());
            return response()->json(['message' => 'Error de autenticación'], 500);
        }
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function clientCredentials(Request $request): JsonResponse
    {
        $request->validate([
            'audience' => 'sometimes|string',
        ]);

        try {
            $data = $this->auth->clientCredentialsToken($request->input('audience'));
            return response()->json($data);
        } catch (\Throwable $e) {
            Log::error('Auth0 client_credentials error: '.$e->getMessage());
            return response()->json(['message' => 'Error obteniendo token'], 500);
        }
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function refresh(Request $request): JsonResponse
    {
        $request->validate([
            'refresh_token' => 'required|string',
            'scope'         => 'sometimes|string',
        ]);

        try {
            $data = $this->auth->refreshToken(
                refreshToken: $request->string('refresh_token'),
                scope: $request->input('scope')
            );
            return response()->json($data);
        } catch (ClientException $e) {
            $body = json_decode($e->getResponse()->getBody()->getContents(), true);
            return response()->json(['message' => 'Refresh token inválido', 'detail' => $body], 401);
        } catch (\Throwable $e) {
            Log::error('Auth0 refresh error: '.$e->getMessage());
            return response()->json(['message' => 'Error refrescando token'], 500);
        }
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function logout(Request $request): JsonResponse
    {
        $request->validate([
            'refresh_token' => 'required|string',
        ]);

        try {
            $this->auth->revokeRefreshToken($request->string('refresh_token'));
            return response()->json(['revoked' => true]);
        } catch (\Throwable $e) {
            Log::error('Auth0 revoke error: '.$e->getMessage());
            return response()->json(['message' => 'Error en logout'], 500);
        }
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->attributes->get('auth0_user');
        $claims = $request->attributes->get('auth0_claims');

        return response()->json([
            'user' => $user,
            'claims' => $claims,
        ]);
    }
}
