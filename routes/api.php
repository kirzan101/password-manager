<?php

use Illuminate\Support\Facades\Route;

// Route::get('/user-groups', [UserGroupController::class, 'index']);

Route::middleware(['web', 'auth', 'active.account', 'auth.session', 'first.login'])->group(function () {
    Route::get('/user-groups', [\App\Http\Controllers\API\System\UserGroupApiController::class, 'index']);
    Route::get('/roles', [\App\Http\Controllers\API\System\RoleApiController::class, 'index']);
    Route::get('/users', [\App\Http\Controllers\API\System\UserApiController::class, 'index']);
    Route::get('/activity-logs', [\App\Http\Controllers\API\System\ActivityLogApiController::class, 'index']);
    Route::get('/permissions', [\App\Http\Controllers\API\System\PermissionApiController::class, 'index']);
    Route::get('/profiles', [\App\Http\Controllers\API\System\ProfileApiController::class, 'index']);

    // app
    // Disabled /credentials endpoint, use /credentials/accessible instead
    // Route::get('/credentials', [\App\Http\Controllers\API\CredentialApiController::class, 'index']);
    Route::get('/credentials/accessible', [\App\Http\Controllers\API\CredentialApiController::class, 'accessible']);
    Route::get('/credentials/grouped', [\App\Http\Controllers\API\CredentialApiController::class, 'grouped']);

    // search
    Route::get('/user-groups/search', [\App\Http\Controllers\API\System\UserGroupApiController::class, 'searchIndex']);
    Route::get('/roles/search', [\App\Http\Controllers\API\System\RoleApiController::class, 'searchIndex']);

    // share
    Route::get('/user-groups/{credentialId}/available-for-sharing', [\App\Http\Controllers\API\System\UserGroupApiController::class, 'availableForSharing']);
    Route::get('/profiles/{credentialId}/available-for-sharing', [\App\Http\Controllers\API\System\ProfileApiController::class, 'availableForSharing']);

    Route::post('/credentials/{credentialId}/reveal', [\App\Http\Controllers\API\CredentialApiController::class, 'reveal']);
});
