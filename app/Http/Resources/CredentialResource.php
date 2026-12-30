<?php

namespace App\Http\Resources;

use App\Traits\ReturnDatetimeFormat;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CredentialResource extends JsonResource
{
    use ReturnDatetimeFormat;

    public static array $relations = [
        'ownerProfile',
        'createdBy',
        'updatedBy',
        'deletedBy',
        'credentialAccesses',
        'credentialAccesses.profile.profileUserGroup'

    ];

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'group' => $this->group,
            'username' => $this->username,
            'category' => $this->category,
            'environment' => $this->environment,
            'properties' => $this->properties,
            'is_favorite' => $this->currentUserFavorite(),
            'notes' => $this->notes,
            'ownerName' => $this->ownerProfileName(),
            'createdByName' => $this->createdByName(),
            'updatedByName' => $this->updatedByName(),
            'deletedByName' => $this->deletedByName(),
            'created_at' => $this->returnShortDateTime($this->created_at),
            'updated_at' => $this->returnShortDateTime($this->updated_at),
            'deleted_at' => $this->returnShortDateTime($this->deleted_at),
            'current_user_access_level' => $this->currentUserAccessLevel(),
            'shared_profiles' => $this->sharedProfiles(),
            'shared_user_groups' => $this->sharedUserGroups(),
            'owner_profile_id' => $this->owner_profile_id,
        ];
    }

    private function currentUserFavorite(): bool
    {
        $profile = Auth::user()?->profile;
        if (!$profile) {
            return false;
        }

        $access = $this->resource->favoriteAccess($profile);
        if (!$access) {
            return false;
        }

        if ($access->profile_id !== null) {
            return $access->is_favorite;
        }

        return DB::table('credential_access_favorites')
            ->where('credential_access_id', $access->id)
            ->where('profile_id', $profile->id)
            ->exists();
    }

    /**
     * Get the full name of the owner profile.
     *
     * @return string|null
     */
    private function ownerProfileName(): ?string
    {
        return $this->ownerProfile ? $this->ownerProfile->getFullName() : null;
    }

    /**
     * Get the full name of the user who created the credential.
     *
     * @return string|null
     */
    private function createdByName(): ?string
    {
        return $this->createdBy ? $this->createdBy->getFullName() : null;
    }

    /**
     * Get the full name of the user who last updated the credential.
     *
     * @return string|null
     */
    private function updatedByName(): ?string
    {
        return $this->updatedBy ? $this->updatedBy->getFullName() : null;
    }

    /**
     * Get the full name of the user who deleted the credential.
     *
     * @return string|null
     */
    private function deletedByName(): ?string
    {
        return $this->deletedBy ? $this->deletedBy->getFullName() : null;
    }

    /**
     * Get the highest access level of the current user for this credential.
     *
     * @return string|null
     */
    private function currentUserAccessLevel(): ?string
    {
        $profile = \Illuminate\Support\Facades\Auth::user()?->profile;

        if (!$profile) {
            return null;
        }

        $userGroupId = $profile->profileUserGroup?->user_group_id;

        $credentialAccesses = $this->credentialAccesses()
            ->where(function ($query) use ($profile, $userGroupId) {
                $query->where('profile_id', $profile->id);

                if ($userGroupId !== null) {
                    $query->orWhere('user_group_id', $userGroupId);
                }
            })
            ->pluck('access_level');

        if ($credentialAccesses->contains(
            \App\Helpers\Helper::CREDENTIAL_ACCESS_LEVEL_MODERATOR
        )) {
            return \App\Helpers\Helper::CREDENTIAL_ACCESS_LEVEL_MODERATOR;
        }

        if ($credentialAccesses->contains(
            \App\Helpers\Helper::CREDENTIAL_ACCESS_LEVEL_EDITOR
        )) {
            return \App\Helpers\Helper::CREDENTIAL_ACCESS_LEVEL_EDITOR;
        }

        if ($credentialAccesses->contains(
            \App\Helpers\Helper::CREDENTIAL_ACCESS_LEVEL_VIEWER
        )) {
            return \App\Helpers\Helper::CREDENTIAL_ACCESS_LEVEL_VIEWER;
        }

        return null;
    }

    /**
     * Get the profiles of users who have shared access to this credential.
     *
     * @return array
     */
    private function sharedProfiles(): array
    {
        return $this->credentialAccesses()
            ->whereNotNull('profile_id')
            ->with('profile')
            ->get()
            ->map(function ($access) {
                return $access->profile ? [
                    'id' => $access->profile->id,
                    'name' => $access->profile->getFullName(),
                    'avatar' => $access->profile->avatar ? route('uploads.show', ['path' => $access->profile->avatar]) : null,
                    'initials' => $access->profile->getInitials(),
                    'access_id' => $access->id,
                    'access_level' => $access->access_level,
                ] : null;
            })
            ->filter()
            ->values()
            ->toArray();
    }

    /**
     * Get the user groups that have shared access to this credential.
     *
     * @return array
     */
    private function sharedUserGroups(): array
    {
        return $this->credentialAccesses()
            ->whereNotNull('user_group_id')
            ->with('userGroup')
            ->get()
            ->map(function ($access) {
                return $access->userGroup ? [
                    'id' => $access->userGroup->id,
                    'name' => $access->userGroup->name,
                    'access_id' => $access->id,
                    'access_level' => $access->access_level,
                ] : null;
            })
            ->filter()
            ->values()
            ->toArray();
    }
}
