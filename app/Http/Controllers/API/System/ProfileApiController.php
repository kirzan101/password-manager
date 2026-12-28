<?php

namespace App\Http\Controllers\API\System;

use App\Http\Controllers\Controller;
use App\Interfaces\FetchInterfaces\ProfileFetchInterface;
use Illuminate\Http\Request;
use App\Http\Resources\IndexResource\ProfileIndexResource;

class ProfileApiController extends Controller
{
    public function __construct(private ProfileFetchInterface $profileFetch) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Set default pagination and sorting
        $request->merge([
            'per_page' => $request->input('per_page', 10),
            'sort_by' => $request->input('sort_by', 'id'),
            'sort' => $request->input('sort', 'desc'),
        ]);

        $results = $this->profileFetch->indexProfiles($request->toArray(), true, ProfileIndexResource::class);

        $data = $results->data;
        $code = $results->code;
        $status = $results->status;
        $message = $results->message;

        return response()->json([
            'data' => ProfileIndexResource::collection($data->all()),
            'per_page' => $data->perPage(),
            'current_page' => $data->currentPage(),
            'total' => $data->total(),
            'last_page' => $data->lastPage(),
            'search' => $request->input('search'),
            'sort_by' => $request->input('sort_by'),
            'sort' => $request->input('sort'),
            'code' => $code,
            'status' => $status,
            'message' => $message
        ], $code);
    }

    /**
     * Display a listing of the profiles available for sharing for a given credential.
     */
    public function availableForSharing(Request $request, int $credentialId)
    {
        // Set default pagination and sorting
        $request->merge([
            'per_page' => $request->input('per_page', 50),
            'sort_by' => $request->input('sort_by', 'name'),
            'sort' => $request->input('sort', 'asc'),
        ]);

        $results = $this->profileFetch->availableForSharing($credentialId, $request->toArray(), true, ProfileIndexResource::class);

        $data = $results->data;
        $code = $results->code;
        $status = $results->status;
        $message = $results->message;

        return response()->json([
            'data' => ProfileIndexResource::collection($data->all()),
            'code' => $code,
            'status' => $status,
            'message' => $message
        ], $code);
    }
}
