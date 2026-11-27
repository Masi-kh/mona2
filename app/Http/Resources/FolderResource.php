<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FolderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'icon'        => $this->icon,
            'color'       => $this->color,
            'is_private'  => $this->is_private,
            'is_system'   => $this->system_key !== null,
            'songs_count' => $this->whenCounted('songs'),
        ];
    }
}
