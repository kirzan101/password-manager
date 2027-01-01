<?php

namespace App\Services;

use App\Data\StandardResponse;
use App\Data\BaseResponse;
use App\DTOs\ActivityLogDTO;
use Illuminate\Http\Request;
use App\Helpers\Helper;
use App\Interfaces\ActivityLoggerInterface;
use App\Interfaces\ActivityLogInterface;
use App\Traits\HttpErrorCodeTrait;
use App\Traits\ReturnModelCollectionTrait;
use App\Traits\ReturnModelTrait;
use App\Traits\CheckIfColumnExistsTrait;
use App\Traits\DetectsSoftDeletesTrait;
use App\Traits\EnsureDataTrait;
use App\Traits\EnsureSuccessTrait;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;

class ActivityLoggerService implements ActivityLoggerInterface
{
    use HttpErrorCodeTrait,
        ReturnModelCollectionTrait,
        ReturnModelTrait,
        DetectsSoftDeletesTrait,
        CheckIfColumnExistsTrait,
        EnsureSuccessTrait,
        EnsureDataTrait;

    public function __construct(
        private ActivityLogInterface $activityLog
    ) {}

    /**
     * Fields to exclude from logging
     * 
     * Note: removed the older 'old_properties' from the excluded fields as it is now being handled separately
     */
    const EXCLUDED_FIELDS = [
        '_token',
        '_method',
        'password',
        'password_confirmation',
        'forceFormData',
        'old_properties',
        'current_password',
        'new_password',
        'confirm_password',
        'secret',
        'token',
        'api_token',
        'remember_token',
    ];

    private const CREDENTIAL_LOG_FIELDS = [
        'id', 'credential_id', 'credential_access_id', 'profile_id',
        'user_group_id', 'access_level', 'is_favorite',
    ];

    /**
     * Add an activity log entry.
     *
     * @param BaseResponse $result
     * @param Request $request
     * @param string $module
     * @param string $type
     * @param int|null $processedBy
     * @return StandardResponse
     */
    public function addLog(
        BaseResponse $result,
        Request $request,
        string $module,
        string $type = 'store',
        ?int $processedBy = null,
    ): StandardResponse {
        try {
            $status = $result->status;
            $message = $module === 'credentials' && $status === Helper::ERROR
                ? 'Credential action failed.'
                : $result->message;
            $old_properties = $request->input('old_properties');

            if (!is_null($old_properties) && is_array($old_properties)) {
                $old_properties = $module === 'credentials'
                    ? $this->credentialLogFields($old_properties)
                    : $this->removeSensitiveFields($old_properties);
            }

            $properties = $module === 'credentials'
                ? $this->credentialLogFields($request->all())
                : $this->removeSensitiveFields($request->except(self::EXCLUDED_FIELDS));

            $activityLogDTO = ActivityLogDTO::fromArray([
                'module' => $module,
                'description' => $message,
                'status' => $status,
                'type' => $type,
                'properties' => $properties,
                'old_properties' => $old_properties,
                'processed_by' => $processedBy,
            ]);

            if ($processedBy !== null) {
                $activityLogDTO = $activityLogDTO->withProcessedBy($processedBy);
            }

            $activityLogResult = $this->activityLog->storeActivityLog($activityLogDTO);
            $this->ensureSuccess($activityLogResult->toArray(), 'Failed to store activity log.');

            return StandardResponse::success($activityLogResult->code, $activityLogResult->status, $activityLogResult->message);
        } catch (\Throwable $th) {
            $code = $this->httpCode($th);
            return StandardResponse::error($code, Helper::ERROR, $th->getMessage());
        }
    }

    private function credentialLogFields(array $data): array
    {
        return array_filter(
            Arr::only($data, self::CREDENTIAL_LOG_FIELDS),
            fn ($value, $key) => match ($key) {
                'access_level' => in_array($value, Helper::CREDENTIAL_ACCESS_LEVELS, true),
                'is_favorite' => is_bool($value) || in_array($value, [0, 1, '0', '1'], true),
                default => is_int($value) || (is_string($value) && ctype_digit($value)),
            },
            ARRAY_FILTER_USE_BOTH,
        );
    }

    private function removeSensitiveFields(array $data): array
    {
        $data = Arr::except($data, self::EXCLUDED_FIELDS);

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->removeSensitiveFields($value);
            }
        }

        return $data;
    }
}
