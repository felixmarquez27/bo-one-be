<?php

namespace App\Http\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Cache;

/**
 * class Auth0ManagementService
 */
class Auth0ManagementService
{
    private Client $http;
    private string $domain;
    private string $audience;
    private string $clientId;
    private string $clientSecret;

    /**
     * Construct Auth0ManagementService
     */
    public function __construct()
    {
        $this->domain       = env('AUTH0_DOMAIN');
        $this->audience     = env('AUTH0_MGMT_AUDIENCE', "https://{$this->domain}/api/v2/");
        $this->clientId     = env('AUTH0_MGMT_CLIENT_ID');
        $this->clientSecret = env('AUTH0_MGMT_CLIENT_SECRET');
        $this->http = new Client([
            'base_uri' => "https://{$this->domain}/",
            'timeout'  => 15,
        ]);
    }

    /**
     * @return string
     * @throws GuzzleException
     */
    public function token(): string
    {
        $cached = Cache::get('auth0_mgmt_token_data');
        if ($cached && isset($cached['access_token'], $cached['expires_at'])) {
            if (time() < $cached['expires_at']) {
                return $cached['access_token'];
            }
        }
        $resp = $this->http->post('oauth/token', [
            'headers' => ['Content-Type' => 'application/json'],
            'json' => [
                'grant_type'    => 'client_credentials',
                'client_id'     => $this->clientId,
                'client_secret' => $this->clientSecret,
                'audience'      => $this->audience,
            ],
        ]);
        $data = json_decode($resp->getBody()->getContents(), true);
        $expiresIn = $data['expires_in'] ?? 3600;
        $expiresAt = time() + $expiresIn - 60;
        $cacheData = [
            'access_token' => $data['access_token'],
            'expires_at'   => $expiresAt,
        ];
        Cache::put('auth0_mgmt_token_data', $cacheData, $expiresIn - 30);

        return $data['access_token'];
    }

    /**
     * @param string $method
     * @param string $path
     * @param array $options
     * @return mixed|null
     * @throws GuzzleException
     */
    private function request(string $method, string $path, array $options = []): mixed
    {
        $options['headers']['Authorization'] = 'Bearer '.$this->token();
        $options['headers']['Content-Type']  = $options['headers']['Content-Type'] ?? 'application/json';
        $resp = $this->http->request($method, "api/v2/{$path}", $options);
        if ($resp->getStatusCode() === 204) return null;

        return json_decode($resp->getBody()->getContents(), true);
    }

    /**
     * @param array $payload
     * @return mixed|null
     * @throws GuzzleException
     */
    public function createUser(array $payload): mixed
    {
        $payload['connection'] = $payload['connection'] ?? env('AUTH0_DB_CONNECTION');
        return $this->request('POST', 'users', ['json' => $payload]);
    }

    /**
     * @param string $userId
     * @return mixed|null
     * @throws GuzzleException
     */
    public function getUser(string $userId): mixed
    {
        return $this->request('GET', "users/{$userId}");
    }

    /**
     * @param array $query
     * @return mixed|null
     * @throws GuzzleException
     */
    public function listUsers(array $query = []): mixed
    {
        return $this->request('GET', 'users', ['query' => $query]);
    }

    /**
     * @param string $userId
     * @param array $payload
     * @return mixed|null
     * @throws GuzzleException
     */
    public function updateUser(string $userId, array $payload): mixed
    {
        return $this->request('PATCH', "users/{$userId}", ['json' => $payload]);
    }

    /**
     * @param string $userId
     * @return void
     * @throws GuzzleException
     */
    public function deleteUser(string $userId): void
    {
        $this->request('DELETE', "users/{$userId}");
    }

    /**
     * @param string $userId
     * @param bool $blocked
     * @return mixed|null
     * @throws GuzzleException
     */
    public function blockUser(string $userId, bool $blocked = true): mixed
    {
        return $this->updateUser($userId, ['blocked' => $blocked]);
    }

    /**
     * @param string $userId
     * @param array $roleIds
     * @return mixed|null
     * @throws GuzzleException
     */
    public function assignRoles(string $userId, array $roleIds): mixed
    {
        return $this->request('POST', "users/{$userId}/roles", ['json' => ['roles' => $roleIds]]);
    }

    /**
     * @param string $userId
     * @param array $roleIds
     * @return mixed|null
     * @throws GuzzleException
     */
    public function removeRoles(string $userId, array $roleIds): mixed
    {
        return $this->request('DELETE', "users/{$userId}/roles", ['json' => ['roles' => $roleIds]]);
    }
}
