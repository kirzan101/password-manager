<?php

namespace App\Policies;

use App\Helpers\Helper;
use App\Models\User;
use App\Models\Credential;
use Illuminate\Database\Eloquent\Builder;

class CredentialPolicy extends BasePolicy
{
    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Credential $credential): bool
    {
        return $this->canDo($user, Helper::ACTION_TYPE_VIEW, $credential);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $this->canDo($user, Helper::ACTION_TYPE_CREATE, Credential::class);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Credential $credential): bool
    {
        return $this->canDo($user, Helper::ACTION_TYPE_UPDATE, $credential)
            && $this->manageAccess($user, $credential);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Credential $credential): bool
    {
        return $user->is_admin || $this->isOwner($user, $credential) ||
            ($this->canDo($user, Helper::ACTION_TYPE_DELETE, $credential)
                && $this->hasEditableAccess($user, $credential));
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Credential $credential): bool
    {
        return $this->canDo($user, Helper::ACTION_TYPE_RESTORE, $credential);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Credential $credential): bool
    {
        return $this->canDo($user, Helper::ACTION_TYPE_DELETE, $credential);
    }

    /**
     * Determine whether the user can share the model.
     */
    public function share(User $user, Credential $credential): bool
    {
        if (!$this->manageAccess($user, $credential)) {
            return false;
        }

        return $user->is_admin ||
            $this->isOwner($user, $credential) ||
            $this->canDo($user, 'share', $credential);
    }

    public function manageAccess(User $user, Credential $credential): bool
    {
        if ($user->is_admin || $this->isOwner($user, $credential)) {
            return true;
        }

        $profile = $user->profile;
        if (!$profile || !$this->canDo($user, Helper::ACTION_TYPE_UPDATE, $credential)) {
            return false;
        }

        return $this->hasEditableAccess($user, $credential);
    }

    private function hasEditableAccess(User $user, Credential $credential): bool
    {
        $profile = $user->profile;
        if (!$profile) {
            return false;
        }

        $groupId = $profile->profileUserGroup?->user_group_id;

        return $credential->credentialAccesses()
            ->whereIn('access_level', [
                Helper::CREDENTIAL_ACCESS_LEVEL_EDITOR,
                Helper::CREDENTIAL_ACCESS_LEVEL_MODERATOR,
            ])
            ->where(function (Builder $query) use ($profile, $groupId) {
                $query->where('profile_id', $profile->id);

                if ($groupId !== null) {
                    $query->orWhere('user_group_id', $groupId);
                }
            })->exists();
    }

    private function isOwner(User $user, Credential $credential): bool
    {
        $profileId = $user->profile?->id;

        return $profileId !== null &&
            $credential->owner_profile_id !== null &&
            (string) $profileId === (string) $credential->owner_profile_id;
    }
}
