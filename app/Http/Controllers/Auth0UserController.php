<?php

namespace App\Http\Controllers;

use App\Http\Services\Auth0ManagementService;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class Auth0UserController extends Controller
{
    private Auth0ManagementService $auth0;

    public function __construct(Auth0ManagementService $auth0) {
        $this->auth0 = $auth0;
    }

    // POST /auth0/users

    /**
     * @param Request $request
     * @return JsonResponse
     * @throws GuzzleException
     * @throws ValidationException
     */
    public function store(Request $request): JsonResponse
    {
        $v = Validator::make($request->all(), [
            'email'         => 'required|email',
            'password'      => 'required|string|min:6',
            'name'          => 'sometimes|string',
            'user_metadata' => 'sometimes|array',
            'app_metadata'  => 'sometimes|array',
            'connection'    => 'sometimes|string', // default: env AUTH0_DB_CONNECTION
        ]);
        if ($v->fails()) return response()->json(['errors'=>$v->errors()], 422);
        $payload = $v->validated();

        return response()->json($this->auth0->createUser($payload), 201);
    }

    // GET /auth0/users

    /**
     * @param Request $request
     * @return JsonResponse
     * @throws GuzzleException
     */
    public function index(Request $request): JsonResponse
    {
        $query = $request->only(['q','page','per_page','include_totals','search_engine']);
        $query['search_engine'] = $query['search_engine'] ?? 'v3';
        return response()->json($this->auth0->listUsers($query));
    }

    /**
     * @param string $id
     * @return JsonResponse
     * @throws GuzzleException
     */
    public function show(string $id): JsonResponse
    {
        return response()->json($this->auth0->getUser($id));
    }

    /**
     * @param Request $request
     * @return JsonResponse
     * @throws GuzzleException
     */
    public function update(Request $request): JsonResponse
    {
        $id = $request->input('user_id');
        $data = $request->only(['name','email','password']);
        return response()->json($this->auth0->updateUser($id, $data));
    }

    /**
     * @param string $id
     * @return JsonResponse
     */
    public function destroy(string $id): JsonResponse
    {
        $this->auth0->deleteUser($id);
        return response()->json([], 204);
    }

    /**
     * @param string $id
     * @return JsonResponse
     */
    public function block(string $id): JsonResponse
    {
        return response()->json($this->auth0->blockUser($id, true));
    }

    /**
     * @param string $id
     * @return JsonResponse
     */
    public function unblock(string $id): JsonResponse
    {
        return response()->json($this->auth0->blockUser($id, false));
    }

    /**
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function assignRoles(Request $request, string $id): JsonResponse
    {
        $roles = $request->input('roles', []);
        return response()->json($this->auth0->assignRoles($id, $roles));
    }

    /**
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function removeRoles(Request $request, string $id): JsonResponse
    {
        $roles = $request->input('roles', []);
        return response()->json($this->auth0->removeRoles($id, $roles));
    }
}
