<?php

namespace App\Http\Resources\IndexResource;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileIndexResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request)
    {
        return [
            'id' => $this->id,
            'avatar' => $this->avatar ? route('uploads.show', ['path' => $this->avatar]) : null,
            'full_name' => $this->getFullName(),
            'name' => $this->getName(1),
            'first_name' => $this->first_name,
            'middle_name' => $this->middle_name,
            'last_name' => $this->last_name,
            'nickname' => $this->nickname,
            'type' => $this->type,
            'position' => $this->position,
        ];
    }
}
