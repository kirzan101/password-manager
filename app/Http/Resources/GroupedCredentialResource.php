<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GroupedCredentialResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource
            ->groupBy(fn ($credential) => $credential->group ?? '')
            ->map(fn ($credentials, $group) => [
                'group' => $group === '' ? null : (string) $group,
                'credentials' => CredentialResource::collection($credentials->values()),
            ])->values()->all();
    }
}
