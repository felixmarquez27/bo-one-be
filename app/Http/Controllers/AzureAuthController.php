<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use SocialiteProviders\Azure\Provider as AzureProvider;

class AzureAuthController extends Controller
{
    public function redirectToAzure()
    {
        return Socialite::driver('azure')->redirect();
    }

    public function handleAzureCallback()
    {
        try {
            $azureUser = Socialite::driver('azure')->user();

            // Aquí puedes implementar la lógica para:
            // 1. Crear o actualizar el usuario en tu base de datos
            // 2. Generar el token de autenticación
            // 3. Redirigir al usuario a tu frontend con el token

            return response()->json([
                'user' => $azureUser,
                'message' => 'Autenticación exitosa'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error en la autenticación',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function logout(Request $request)
    {
        Auth::guard()->logout();
        $request->session()->flush();
        $azureLogoutUrl = Socialite::driver('azure')->getLogoutUrl(route('auth.azure.login'));
        return redirect($azureLogoutUrl);
    }
}
