<?php

namespace App\Services\FetchServices;

use App\Data\CollectionResponse;
use App\Http\Resources\CredentialResource;
use App\Interfaces\FetchInterfaces\CredentialFetchInterface;

class GroupedCredentialFetchService
{
    public function __construct(private CredentialFetchInterface $credentials) {}

    public function accessible(array $filters = []): CollectionResponse
    {
        return $this->credentials->accessibleCredentials($filters, false, CredentialResource::class);
    }
}
