<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FolderResource;
use App\Http\Resources\SongResource;
use App\Models\Folder;
use App\Models\Song;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FolderController extends Controller
{
    use ApiResponse;

    // صفحه‌ی Folders
    public function index(Request $request): JsonResponse
    {
        $folders = Folder::where('owner_id', $request->user()->id)
            ->withCount('songs')
            ->orderBy('id')
            ->get();

        return $this->success([
            // All Music فولدر مجازی است و ردیف ندارد
            'all_music' => ['songs_count' => Song::count()],
            'folders'   => FolderResource::collection($folders)->resolve(),
        ]);
    }

    // Add Folder
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'       => ['required', 'string', 'max:100'],
            'icon'       => ['required', 'string', 'max:50'],
            'color'      => ['required', 'string', 'max:20'],
            'is_private' => ['required', 'boolean'],
        ]);

        $folder = Folder::create($data + ['owner_id' => $request->user()->id]);
        $folder->loadCount('songs');

        return $this->success(
            (new FolderResource($folder))->resolve(),
            'Folder created.',
            201
        );
    }

    // Folder View: اطلاعات فولدر + آهنگ‌ها
    public function show(Request $request, Folder $folder): JsonResponse
    {
        $this->ensureOwner($request, $folder);

        $folder->loadCount('songs');

        $songs = $folder->songs()
            ->with('artists')
            ->orderByPivot('created_at', 'desc')
            ->paginate(20);

        return $this->success([
            'folder'     => (new FolderResource($folder))->resolve(),
            'songs'      => SongResource::collection($songs->getCollection())->resolve(),
            'pagination' => [
                'current_page' => $songs->currentPage(),
                'last_page'    => $songs->lastPage(),
                'total'        => $songs->total(),
            ],
        ]);
    }

    // ویرایش فولدر
    public function update(Request $request, Folder $folder): JsonResponse
    {
        $this->ensureOwner($request, $folder);

        if ($folder->system_key) {
            return $this->error('This folder cannot be edited.', 403);
        }

        $data = $request->validate([
            'name'       => ['sometimes', 'string', 'max:100'],
            'icon'       => ['sometimes', 'string', 'max:50'],
            'color'      => ['sometimes', 'string', 'max:20'],
            'is_private' => ['sometimes', 'boolean'],
        ]);

        $folder->update($data);
        $folder->loadCount('songs');

        return $this->success(
            (new FolderResource($folder))->resolve(),
            'Folder updated.'
        );
    }

    // حذف فولدر (رکوردهای folder_songs خودکار پاک می‌شن)
    public function destroy(Request $request, Folder $folder): JsonResponse
    {
        $this->ensureOwner($request, $folder);

        if ($folder->system_key) {
            return $this->error('This folder cannot be deleted.', 403);
        }

        $folder->delete();

        return $this->success(null, 'Folder deleted.');
    }

    // Add Song (از داخل فولدر): چند آهنگ با هم
    public function addSongs(Request $request, Folder $folder): JsonResponse
    {
        $this->ensureOwner($request, $folder);

        $data = $request->validate([
            'song_ids'   => ['required', 'array', 'min:1'],
            'song_ids.*' => ['integer', 'exists:songs,id'],
        ]);

        $folder->songs()->syncWithoutDetaching($data['song_ids']);

        return $this->success(null, 'Songs added.');
    }

    public function removeSong(Request $request, Folder $folder, Song $song): JsonResponse
    {
        $this->ensureOwner($request, $folder);

        $folder->songs()->detach($song->id);
        return $this->success(null, 'Song removed.');
    }

    // Add to Folder (از صفحه‌ی آهنگ): یک آهنگ به چند فولدر
    public function addSongToFolders(Request $request, Song $song): JsonResponse
    {
        $data = $request->validate([
            'folder_ids'   => ['required', 'array', 'min:1'],
            'folder_ids.*' => ['integer'],
        ]);

        // فقط فولدرهای خود کاربر
        $folders = Folder::where('owner_id', $request->user()->id)
            ->whereIn('id', $data['folder_ids'])
            ->get();

        foreach ($folders as $folder) {
            $folder->songs()->syncWithoutDetaching([$song->id]);
        }

        return $this->success(null, 'Song added to folders.');
    }

    private function ensureOwner(Request $request, Folder $folder): void
    {
        abort_unless($folder->owner_id === $request->user()->id, 403);
    }
}
