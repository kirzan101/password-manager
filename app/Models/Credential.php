<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

    class Credential extends Model
    {
        use SoftDeletes;

        /**
         * The attributes that are mass assignable.
         *
         * @var array<int, string>
         */
        protected $fillable = [
            'owner_profile_id',
            'name',
            'group',
            'username',
            'secret',
            'category',
            'environment',
            'properties',
            'notes',
            'created_by',
            'updated_by',
            'deleted_by'
        ];

        /**
         * The attributes that should be cast.
         *
         * @var array<string, string>
         */
        protected function casts(): array
        {
            return [
                'secret' => \App\Casts\EncryptedCredentialSecret::class,
                'properties' => 'array',
            ];
        }

    public function setGroupAttribute(?string $value): void
    {
        $value = trim($value ?? '');
        $this->attributes['group'] = $value === '' ? null : mb_strtolower($value);
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'secret',
    ];

    /**
     * Get the owner profile that owns the credential.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function ownerProfile(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'owner_profile_id');
    }

    /**
     * Get the profile who created the credential.
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'created_by');
    }

    /**
     * Get the profile who last updated the credential.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'updated_by');
    }

    /**
     * Get the profile who deleted the credential.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'deleted_by');
    }

    /**
     * Get the credential accesses for the credential.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function credentialAccesses(): HasMany
    {
        return $this->hasMany(CredentialAccess::class, 'credential_id');
    }

    public function favoriteAccess(Profile $profile): ?CredentialAccess
    {
        $accesses = $this->credentialAccesses;
        $direct = $accesses->first(fn ($access) => $access->profile_id !== null
            && (string) $access->profile_id === (string) $profile->getKey());

        if ($direct) {
            return $direct;
        }

        $groupId = $profile->profileUserGroup?->user_group_id;

        return $groupId === null ? null : $accesses->first(fn ($access) => $access->user_group_id !== null
            && (string) $access->user_group_id === (string) $groupId);
    }

    public function scopeAccessibleTo(Builder $query, ?Profile $profile): Builder
    {
        if (!$profile || $profile->getKey() === null) {
            return $query->whereRaw('1 = 0');
        }

        $profileId = $profile->getKey();
        $groupId = $profile->profileUserGroup?->user_group_id;

        return $query->whereHas('credentialAccesses', function (Builder $accesses) use ($profileId, $groupId) {
            $accesses->where(function (Builder $targets) use ($profileId, $groupId) {
                $targets->where('profile_id', $profileId);

                if ($groupId !== null) {
                    $targets->orWhere('user_group_id', $groupId);
                }
            });
        });
    }

    public function scopeFavoritedBy(Builder $query, ?Profile $profile): Builder
    {
        if (!$profile || $profile->getKey() === null) {
            return $query->whereRaw('1 = 0');
        }

        $profileId = $profile->getKey();
        $groupId = $profile->profileUserGroup?->user_group_id;

        return $query->where(function (Builder $favorites) use ($profileId, $groupId) {
            $favorites->whereHas('credentialAccesses', function (Builder $accesses) use ($profileId) {
                $accesses->where('profile_id', $profileId)->where('is_favorite', true);
            });

            if ($groupId !== null) {
                $favorites->orWhere(function (Builder $groupFavorite) use ($profileId, $groupId) {
                    $groupFavorite
                        ->whereDoesntHave('credentialAccesses', fn (Builder $accesses) => $accesses->where('profile_id', $profileId))
                        ->whereHas('credentialAccesses', function (Builder $accesses) use ($profileId, $groupId) {
                            $accesses->where('user_group_id', $groupId)
                                ->whereExists(function ($query) use ($profileId) {
                                    $query->selectRaw('1')->from('credential_access_favorites')
                                        ->whereColumn('credential_access_favorites.credential_access_id', 'credential_accesses.id')
                                        ->where('credential_access_favorites.profile_id', $profileId);
                                });
                        });
                });
            }
        });
    }
}
