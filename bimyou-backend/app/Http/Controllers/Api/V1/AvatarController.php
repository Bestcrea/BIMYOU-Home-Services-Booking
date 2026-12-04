<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Profile photo of the signed-in account (client or professional). */
class AvatarController extends Controller
{
    public function store(Request $request): UserResource
    {
        $user = $this->user($request);

        $request->validate(['avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);

        $old = $user->avatar_path;
        $path = $request->file('avatar')->store('avatars', Uploads::disk());
        $user->forceFill(['avatar_path' => $path])->save();

        if ($old) {
            Storage::disk(Uploads::disk())->delete($old);
        }

        return new UserResource($user->fresh(['clientProfile', 'tradespersonProfile']));
    }

    public function destroy(Request $request): UserResource
    {
        $user = $this->user($request);

        if ($user->avatar_path) {
            Storage::disk(Uploads::disk())->delete($user->avatar_path);
            $user->forceFill(['avatar_path' => null])->save();
        }

        return new UserResource($user->fresh(['clientProfile', 'tradespersonProfile']));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
