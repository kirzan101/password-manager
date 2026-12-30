<?php

namespace App\Http\Controllers;

use App\DTOs\CredentialDTO;
use App\DTOs\ManageCredentialDTO;
use App\Http\Requests\CredentialFormRequest;
use App\Http\Requests\CredentialShareRequest;
use App\Interfaces\ActivityLoggerInterface;
use App\Interfaces\CredentialInterface;
use App\Interfaces\CurrentUserInterface;
use App\Interfaces\ManageCredentialInterface;
use App\Models\Credential;
use App\Models\CredentialAccess;
use App\Traits\ReturnMessageTrait;
use App\Traits\ReturnModulePermissionTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CredentialController extends Controller
{
    use ReturnMessageTrait;

    public function __construct(
        // private CredentialInterface $credential,
        private CurrentUserInterface $currentUser,
        private ManageCredentialInterface $credential,
        private ActivityLoggerInterface $activityLogger
    ) {}

    const MODULE_NAME = 'credentials';

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (Gate::denies('view', new Credential())) {
            return Inertia::render('Error', [
                'code' => 403,
                'message' => 'You do not have permission to view this page.'
            ]);
        }

        return Inertia::render('App/Credentials', [
            'categories' => \App\Helpers\Helper::CREDENTIAL_CATEGORIES,
            'environments' => \App\Helpers\Helper::CREDENTIAL_ENVIRONMENTS,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CredentialFormRequest $request)
    {
        // Verify if the current user has permission to create
        if (Gate::denies('create', new Credential())) {
            return Inertia::render('Error', [
                'code' => 403,
                'message' => 'You do not have permission to create this credential.'
            ]);
        }

        // default access for the current user as a moderator
        $access = [[
            'access_level' => \App\Helpers\Helper::CREDENTIAL_ACCESS_LEVEL_MODERATOR,
            'profile_id' => $this->currentUser->getProfileId(),
        ]];

        // $credentialDTO = CredentialDTO::fromRequest($request);
        $manageCredentialDTO = ManageCredentialDTO::fromArray([
            'owner_profile_id' => $this->currentUser->getProfileId(),
            'name' => $request->input('name'),
            'group' => $request->input('group'),
            'username' => $request->input('username') ?? '',
            'secret' => $request->input('secret') ?? '',
            'category' => $request->input('category'),
            'environment' => $request->input('category') === 'network'
                ? null
                : $request->input('environment'),
            'properties' => $request->input('properties'),
            'access' => $access,
        ]);
        $result = $this->credential->storeNewCredential($manageCredentialDTO);

        // Log the activity
        $this->activityLogger->addLog($result, $request, self::MODULE_NAME, 'store');

        return $this->returnMessage($result);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(CredentialFormRequest $request, int $id)
    {
        // Verify if the current user has permission to update
        if (Gate::denies('update', new Credential())) {
            return Inertia::render('Error', [
                'code' => 403,
                'message' => 'You do not have permission to update this credential.'
            ]);
        }

        $existing = Credential::findOrFail($id);

        // A blank secret keeps the stored one
        $manageCredentialDTO = ManageCredentialDTO::fromArray([
            'owner_profile_id' => $existing->owner_profile_id,
            'name' => $request->input('name'),
            'group' => $request->exists('group') ? $request->input('group') : $existing->group,
            'username' => $request->input('username') ?? '',
            'category' => $request->input('category'),
            'environment' => $request->input('category') === 'network'
                ? null
                : ($request->exists('environment') ? $request->input('environment') : $existing->environment),
            'properties' => $request->input('properties'),
        ]);
        $result = $this->credential->updateCredential($manageCredentialDTO, $id);

        // Log the activity
        $this->activityLogger->addLog($result, $request, self::MODULE_NAME, 'update');

        return $this->returnMessage($result);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id)
    {
        // Verify if the current user has permission to delete
        if (Gate::denies('delete', new Credential())) {
            return Inertia::render('Error', [
                'code' => 403,
                'message' => 'You do not have permission to delete this credential.'
            ]);
        }

        $result = $this->credential->deleteCredential($id);

        // Clone the current HTTP request to avoid modifying the original request object,
        // then add (merge) the 'id' parameter into the cloned request.
        $request = clone request();
        $request->merge(['id' => $id]);

        // Log the activity
        $this->activityLogger->addLog($result, $request, self::MODULE_NAME, 'delete');

        return $this->returnMessage($result);
    }

    /**
     * Update the secret for a specific credential.
     */
    public function updateSecret(Request $request, int $credentialId)
    {
        // Verify if the current user has permission to update the secret
        if (Gate::denies('update', new Credential())) {
            return Inertia::render('Error', [
                'code' => 403,
                'message' => 'You do not have permission to update this credential.'
            ]);
        }

        $request->validate([
            'secret' => ['required', 'string'],
        ]);

        $newSecret = $request->input('secret');
        $result = $this->credential->updateCredentialSecret($credentialId, $newSecret);

        // Clone the current HTTP request to avoid modifying the original request object,
        // then add (merge) the 'credential_id' parameter into the cloned request.
        $request = clone $request;
        $request->merge(['credential_id' => $credentialId]);

        // Log the activity
        $this->activityLogger->addLog($result, $request, self::MODULE_NAME, 'updateSecret');

        return $this->returnMessage($result);
    }

    /**
     * Share the specified credential with a profile or user group.
     */
    public function share(CredentialShareRequest $request)
    {
        $credential = Credential::findOrFail($request->validated('credential_id'));
        Gate::authorize('share', $credential);

        // ensure that either profile_id or user_group_id is provided
        if (!$request->input('profile_id') && !$request->input('user_group_id')) {
            return Inertia::render('Error', [
                'code' => 400,
                'message' => 'You must provide either a profile ID or a user group ID to share the credential.'
            ]);
        }

        $credentialAccessDTO = \App\DTOs\CredentialAccessDTO::fromRequest($request);

        $result = $this->credential->addAccessToCredential($credentialAccessDTO);

        // Log the activity
        $this->activityLogger->addLog($result, $request, self::MODULE_NAME, 'share');

        return $this->returnMessage($result);
    }

    /**
     * Revoke access to the specified credential from a profile or user group.
     */
    public function revokeAccess(int $credentialAccessId)
    {
        $access = CredentialAccess::with('credential')->findOrFail($credentialAccessId);
        $credential = $access->credential;
        abort_if(!$credential, 404);
        Gate::authorize('manageAccess', $credential);

        $profileId = Auth::user()?->profile?->id;
        abort_if(
            $profileId !== null &&
                $credential->owner_profile_id !== null &&
                $access->profile_id !== null &&
                (string) $profileId === (string) $credential->owner_profile_id &&
                (string) $profileId === (string) $access->profile_id,
            403,
            'You cannot revoke your own owner access.',
        );

        $result = $this->credential->removeAccessToCredential($credentialAccessId);

        // Clone the request and add the credential access ID for logging purposes
        $request = clone request();
        $request->merge(['credential_access_id' => $credentialAccessId]);

        // Log the activity
        $this->activityLogger->addLog($result, $request, self::MODULE_NAME, 'revokeAccess');

        return $this->returnMessage($result);
    }

    /**
     * Update access level for the specified credential access.
     */
    public function updateAccess(Request $request, int $credentialAccessId)
    {
        $access = CredentialAccess::with('credential')->findOrFail($credentialAccessId);
        abort_if(!$access->credential, 404);
        Gate::authorize('manageAccess', $access->credential);

        $validated = $request->validate([
            'access_level' => ['required', 'string', Rule::in(\App\Helpers\Helper::CREDENTIAL_ACCESS_LEVELS)],
            'old_properties' => ['nullable', 'array'],
        ]);
        $accessLevel = $validated['access_level'];
        $result = $this->credential->updateAccessLevelToCredential($credentialAccessId, $accessLevel);

        // Log the activity
        $request->merge(['credential_access_id' => $credentialAccessId]);
        $this->activityLogger->addLog($result, $request, self::MODULE_NAME, 'updateAccess');

        return $this->returnMessage($result);
    }

    /**
     * Set the favorite status for a specific credential.
     */
    public function setFavorite(Request $request, int $credentialId)
    {
        $request->validate(['is_favorite' => ['required', 'boolean']]);
        Credential::accessibleTo($request->user()?->profile)->findOrFail($credentialId);

        $result = $this->credential->setFavorite($credentialId, $request->boolean('is_favorite'));

        return $this->returnMessage($result);
    }
}
