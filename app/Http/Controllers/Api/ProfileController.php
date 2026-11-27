<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SongResource;
use App\Http\Resources\UserResource;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    use ApiResponse;

    // صفحه‌ی Profile
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->loadCount('friends');

        $botUsername = config('services.telegram.bot_username');

        $data = (new UserResource($user))->resolve();
        $data['friends_count'] = $user->friends_count;
        $data['liked_songs_count'] = $user->likedFolder
            ? $user->likedFolder->songs()->count()
            : 0;
        $data['invite_link'] = $botUsername
            ? "https://t.me/{$botUsername}?startapp={$user->public_id}"
            : null;

        return $this->success($data);
    }

    // تب Songs در Profile: آهنگ‌های لایک‌شده
    public function songs(Request $request): JsonResponse
    {
        $folder = $request->user()->likedFolder;

        if (! $folder) {
            return $this->success([
                'songs'      => [],
                'pagination' => ['current_page' => 1, 'last_page' => 1, 'total' => 0],
            ]);
        }

        $songs = $folder->songs()
            ->with('artists')
            ->orderByPivot('created_at', 'desc')
            ->paginate(20);

        return $this->success([
            'songs'      => SongResource::collection($songs->getCollection())->resolve(),
            'pagination' => [
                'current_page' => $songs->currentPage(),
                'last_page'    => $songs->lastPage(),
                'total'        => $songs->total(),
            ],
        ]);
    }
}
