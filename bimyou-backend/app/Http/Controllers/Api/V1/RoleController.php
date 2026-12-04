<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\RoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Spaces (roles) of the signed-in account: list, switch, add.
 */
class RoleController extends Controller
{
    public function __construct(private readonly RoleService $roles) {}

    /**
     * Spaces the account owns and the ones it could still add.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $owned = array_map(fn (UserRole $role) => $role->value, $user->availableRoles());

        return response()->json([
            'data' => [
                'current' => $user->role->value,
                'available' => $owned,
                'can_add' => array_values(array_diff(
                    array_map(fn (UserRole $role) => $role->value, UserRole::workRoles()),
                    $owned,
                )),
            ],
        ]);
    }

    public function switch(Request $request): JsonResponse
    {
        $user = $this->user($request);

        $data = $request->validate([
            'role' => ['required', 'string', Rule::in(array_map(fn (UserRole $role) => $role->value, UserRole::workRoles()))],
        ]);

        $user = $this->roles->switchTo($user, UserRole::from($data['role']));

        return response()->json([
            'message' => __('api.role_switched'),
            'data' => new UserResource($user),
        ]);
    }

    public function enable(Request $request, string $role): JsonResponse
    {
        $user = $this->user($request);
        $target = UserRole::tryFrom($role);

        abort_unless($target !== null && in_array($target, UserRole::workRoles(), true), 404);

        $user = match ($target) {
            UserRole::Client => $this->roles->enableClient($user, $request->validate([
                'address' => ['nullable', 'string', 'max:500'],
                'city' => ['nullable', 'string', 'max:120'],
            ])),
            UserRole::Tradesperson => $this->roles->enableTradesperson($user, $request->validate([
                'category_id' => ['required', 'integer', 'exists:service_categories,id'],
                'years_experience' => ['required', 'integer', 'min:0', 'max:80'],
                'address' => ['required', 'string', 'max:500'],
                'city' => ['required', 'string', 'max:120'],
                'bio' => ['nullable', 'string', 'max:2000'],
            ])),
            default => $this->roles->enableAgent($user, $request->validate([
                'agency_name' => ['nullable', 'string', 'max:160'],
                'whatsapp' => ['nullable', 'string', 'max:40'],
                'license_number' => ['nullable', 'string', 'max:80'],
                'address' => ['required', 'string', 'max:500'],
                'city' => ['required', 'string', 'max:120'],
                'lat' => ['nullable', 'numeric', 'between:-90,90'],
                'lng' => ['nullable', 'numeric', 'between:-180,180'],
                'years_experience' => ['nullable', 'integer', 'min:0', 'max:80'],
                'bio' => ['nullable', 'string', 'max:2000'],
            ])),
        };

        return response()->json([
            'message' => __('api.role_enabled'),
            'data' => new UserResource($user),
        ], 201);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->role !== UserRole::Admin, 403);

        return $user;
    }
}
