<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Push notifications: the phone registers its FCM token, the user switches
 * push ON/OFF from the menu. Switching OFF keeps the in-app inbox working.
 */
class PushController extends Controller
{
    public function preferences(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->state($request)]);
    }

    public function updatePreferences(Request $request): JsonResponse
    {
        $data = $request->validate(['push_enabled' => ['required', 'boolean']]);

        $request->user()->forceFill(['push_enabled' => (bool) $data['push_enabled']])->save();

        return response()->json(['data' => $this->state($request)]);
    }

    public function registerDevice(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'min:20', 'max:512'],
            'platform' => ['nullable', 'in:android,ios,web'],
        ]);

        // A token belongs to one phone: if another account used it before (shared phone), it moves.
        DeviceToken::query()->updateOrCreate(
            ['token' => $data['token']],
            ['user_id' => $request->user()->id, 'platform' => $data['platform'] ?? 'android', 'last_used_at' => now()],
        );

        return response()->json(['data' => $this->state($request)], 201);
    }

    public function unregisterDevice(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:512']]);

        DeviceToken::query()->where('user_id', $request->user()->id)->where('token', $data['token'])->delete();

        return response()->json(['data' => $this->state($request)]);
    }

    /**
     * @return array{push_enabled: bool, devices: int}
     */
    private function state(Request $request): array
    {
        $user = $request->user()->fresh();

        return [
            'push_enabled' => (bool) $user->push_enabled,
            'devices' => $user->deviceTokens()->count(),
        ];
    }
}
