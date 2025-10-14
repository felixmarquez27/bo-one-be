<?php

namespace App\Http\Services;

use Auth0\SDK\Token\Verifier;
use Auth0\SDK\Token\VerifierConfig;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class AuthService
{
    private Client $http;
    private string $domain;
    private string $audience;
    private string $clientId;
    private string $clientSecret;
    private string $realm;

    public function __construct()
    {
        $this->domain       = env('AUTH0_DOMAIN');
        $this->audience     = env('AUTH0_MGMT_AUDIENCE');
        $this->clientId     = env('AUTH0_MGMT_CLIENT_ID');
        $this->clientSecret = env('AUTH0_MGMT_CLIENT_SECRET');
        $this->realm        = env('AUTH0_DB_CONNECTION', 'Username-Password-Authentication');

        $this->http = new Client([
            'base_uri' => 'https://' . $this->domain . '/',
            'timeout'  => 10,
        ]);
    }

    /**
     * Machine to Machine (client_credentials)
     * @param string|null $audience
     * @return array
     * @throws GuzzleException
     */
    public function clientCredentialsToken(?string $audience = null): array
    {
        $resp = $this->http->post('oauth/token', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'grant_type'    => 'client_credentials',
                'client_id'     => $this->clientId,
                'client_secret' => $this->clientSecret,
                'audience'      => $audience ?? $this->audience,
            ],
        ]);

        return json_decode($resp->getBody()->getContents(), true);
    }

    /**
     * @param string $email
     * @param string $password
     * @param string|null $scope
     * @param string|null $audience
     * @param string|null $realm
     * @return array
     * @throws GuzzleException
     */
    public function passwordLogin(string $email, string $password, ?string $scope = null, ?string $audience = null, ?string $realm = null): array
    {
        $resp = $this->http->post('oauth/token', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'grant_type'    => 'http://auth0.com/oauth/grant-type/password-realm',
                'username'      => $email,
                'password'      => $password,
                'audience'      => $audience ?? $this->audience,
                'client_id'     => $this->clientId,
                'client_secret' => $this->clientSecret,
                'realm'         => $realm ?? $this->realm,
                'scope'         => $scope ?? 'openid profile email',
            ],
        ]);

        return json_decode($resp->getBody()->getContents(), true);
    }

    /**
     * Refresh Token -> Access Token nuevo
     * @throws GuzzleException
     */
    public function refreshToken(string $refreshToken, ?string $scope = null): array
    {
        $resp = $this->http->post('oauth/token', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'grant_type'    => 'refresh_token',
                'client_id'     => $this->clientId,
                'client_secret' => $this->clientSecret,
                'refresh_token' => $refreshToken,
                'scope'         => $scope, // opcional
            ],
        ]);

        return json_decode($resp->getBody()->getContents(), true);
    }

    /**
     * Revocar Refresh Token (logout server-side)
     * @throws GuzzleException
     */
    public function revokeRefreshToken(string $refreshToken): void
    {
        $this->http->post('oauth/revoke', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'client_id'     => $this->clientId,
                'client_secret' => $this->clientSecret,
                'token'         => $refreshToken,
            ],
        ]);
    }
}
