<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SongResource;
use App\Models\Download;
use App\Models\Folder;
use App\Models\PlayHistory;
use App\Models\Song;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SongController extends Controller
{
    use ApiResponse;

    // لیست همه‌ی آهنگ‌ها با سرچ (Browse و Add Song)
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $songs = Song::with('artists')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhereHas('artists', fn ($a) => $a->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('id')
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

    // صفحه‌ی آهنگ
    public function show(Request $request, Song $song): JsonResponse
    {
        $song->load(['album', 'artists']);

        $data = (new SongResource($song))->resolve();
        $data['is_liked'] = $this->isLiked($request->user()->id, $song->id);

        return $this->success($data);
    }

    // ثبت پخش: فرانت وقتی پخش شروع شد یک بار صدا می‌زنه
    public function play(Request $request, Song $song): JsonResponse
    {
        DB::transaction(function () use ($request, $song) {
            PlayHistory::create([
                'user_id'   => $request->user()->id,
                'song_id'   => $song->id,
                'played_at' => now(),
            ]);

            $song->increment('play_count');
        });

        return $this->success(null, 'Play recorded.');
    }

    // لایک: اولین بار فولدر Like رو می‌سازه
    public function like(Request $request, Song $song): JsonResponse
    {
        $folder = $this->likedFolder($request->user());
        $folder->songs()->syncWithoutDetaching([$song->id]);

        return $this->success(['is_liked' => true]);
    }

    public function unlike(Request $request, Song $song): JsonResponse
    {
        $folder = $request->user()->likedFolder;

        if ($folder) {
            $folder->songs()->detach($song->id);
        }

        return $this->success(['is_liked' => false]);
    }

    // دانلود: آهنگ رو با ربات توی چت کاربر می‌فرسته و ثبت می‌کنه
    public function download(Request $request, Song $song): JsonResponse
    {
        $song->load(['artists', 'audioFile']);
        $token = config('services.telegram.bot_token');

        try {
            $response = Http::timeout(30)->post(
                "https://api.telegram.org/bot{$token}/sendAudio",
                [
                    'chat_id'   => $request->user()->telegram_id,
                    'audio'     => $song->audioFile->telegram_file_id,
                    'title'     => $song->title,
                    'performer' => $song->artists->pluck('name')->join(', '),
                    'duration'  => $song->duration,
                ]
            );
        } catch (ConnectionException $e) {
            return $this->error('Cannot reach Telegram.', 502);
        }

        if (! $response->json('ok')) {
            return $this->error('Could not send the song. Start the bot first and try again.', 422);
        }

        Download::create([
            'user_id' => $request->user()->id,
            'song_id' => $song->id,
        ]);

        return $this->success(null, 'Sent to your chat.');
    }
    private function likedFolder(User $user): Folder
    {
        return Folder::firstOrCreate(
            ['owner_id' => $user->id, 'system_key' => 'liked'],
            ['name' => 'Like', 'icon' => 'heart', 'color' => 'red', 'is_private' => true]
        );
    }

    private function isLiked(int $userId, int $songId): bool
    {
        return DB::table('folder_songs')
            ->join('folders', 'folders.id', '=', 'folder_songs.folder_id')
            ->where('folders.owner_id', $userId)
            ->where('folders.system_key', 'liked')
            ->where('folder_songs.song_id', $songId)
            ->exists();
    }
}
