<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\IndexResource\CredentialIndexResource;
use App\Http\Resources\CredentialResource;
use App\Http\Resources\GroupedCredentialResource;
use App\Services\FetchServices\GroupedCredentialFetchService;
use App\Interfaces\FetchInterfaces\CredentialFetchInterface;
use Illuminate\Http\Request;
use App\Data\ApiResponse;
use App\Helpers\ErrorHelper;
use App\Helpers\Helper;
use App\Models\Credential;
use Illuminate\Pagination\LengthAwarePaginator;

class CredentialApiController extends Controller
{
    public function __construct(
        private CredentialFetchInterface $credentialFetch
    ) {}

    public function grouped(Request $request, GroupedCredentialFetchService $fetch)
    {
        $result = $fetch->accessible($request->toArray());

        if ($result->status !== Helper::SUCCESS) {
            return new ApiResponse(
                data: [
                    'code' => $result->code,
                    'status' => $result->status,
                    'message' => ErrorHelper::productionErrorMessage($result->code, $result->message),
                ],
                code: $result->code,
            );
        }

        return new ApiResponse(data: [
            'data' => new GroupedCredentialResource($result->data),
            'code' => $result->code,
            'status' => $result->status,
            'message' => $result->message,
        ], code: $result->code);
    }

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

        $result = $this->credentialFetch->indexCredentials($request->toArray(), true, CredentialResource::class);

        $data = $result->data;
        $code = $result->code;
        $status = $result->status;
        $message = $result->message;

        return new ApiResponse(
            data: [
                'data' => CredentialResource::collection($data->all()),
                'additional_data' => [],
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
            ],
            code: $code,
        );
    }

    /**
     * Display a listing of the resource.
     */
    public function searchIndex(Request $request)
    {
        // Set default pagination and sorting
        $request->merge([
            'per_page' => $request->input('per_page', 50),
            'sort_by' => $request->input('sort_by', 'name'),
            'sort' => $request->input('sort', 'asc'),
        ]);

        $result = $this->credentialFetch->indexCredentials($request->toArray(), true, CredentialIndexResource::class);

        $data = $result->data;
        $code = $result->code;
        $status = $result->status;
        $message = $result->message;

        return new ApiResponse(
            data: [
                'data' => CredentialIndexResource::collection($data->all()),
                'code' => $code,
                'status' => $status,
                'message' => $message
            ],
            code: $code,
        );
    }

    /**
     * Reveal the secret of a credential by ID.
     */
    public function reveal(Request $request, int $credentialId)
    {
        $credential = Credential::accessibleTo($request->user()?->profile)
            ->findOrFail($credentialId);

        return response()->json([
            'secret' => $credential->secret,
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * Display a listing of accessible credentials for the current profile or user group.
     */
    public function accessible(Request $request)
    {
        $request->validate(['is_favorite' => ['sometimes', 'boolean']]);

        // Set default pagination and sorting
        $request->merge([
            'per_page' => $request->input('per_page', 10),
            'sort_by' => $request->input('sort_by', 'id'),
            'sort' => $request->input('sort', 'desc'),
        ]);

        $result = $this->credentialFetch->accessibleCredentials($request->toArray(), true, CredentialResource::class);

        $data = $result->data;
        $code = $result->code;
        $status = $result->status;
        $message = $result->message;

        if ($status !== Helper::SUCCESS) {
            return new ApiResponse(
                data: [
                    'code' => $code,
                    'status' => $status,
                    'message' => ErrorHelper::productionErrorMessage($code, $message),
                ],
                code: $code,
            );
        }

        if (!$data instanceof LengthAwarePaginator) {
            throw new \UnexpectedValueException('Expected paginated credentials.');
        }

        return new ApiResponse(
            data: [
                'data' => CredentialResource::collection($data->all()),
                'additional_data' => [],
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
            ],
            code: $code,
        );
    }
}
