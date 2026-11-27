<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FriendController extends Controller
{
    use ApiResponse;

    // صفحه‌ی Friends
    public function index(Request $request): JsonResponse
    {
        $friends = $request->user()
            ->friends()
            ->orderByPivot('created_at', 'desc')
            ->get();

        return $this->success(UserResource::collection($friends)->resolve());
    }

    // Search با public_id (فقط تطابق کامل)
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['required', 'string', 'max:50'],
        ]);

        $me = $request->user();

        $user = User::where('public_id', trim($request->query('q')))
            ->where('id', '!=', $me->id)
            ->first();

        if (! $user) {
            return $this->success([]);
        }

        $data = (new UserResource($user))->resolve();
        $data['is_friend'] = $me->friends()->where('users.id', $user->id)->exists();

        return $this->success([$data]);
    }

    // Add
    public function store(Request $request, User $user): JsonResponse
    {
        $me = $request->user();

        if ($me->id === $user->id) {
            return $this->error('You cannot add yourself.', 422);
        }

        DB::transaction(function () use ($me, $user) {
            $me->friends()->syncWithoutDetaching([$user->id]);
            $user->friends()->syncWithoutDetaching([$me->id]);
        });

        return $this->success(['is_friend' => true], 'Friend added.');
    }

    // Remove
    public function destroy(Request $request, User $user): JsonResponse
    {
        $me = $request->user();

        DB::transaction(function () use ($me, $user) {
            $me->friends()->detach($user->id);
            $user->friends()->detach($me->id);
        });

        return $this->success(['is_friend' => false], 'Friend removed.');
    }
}
