<?php

namespace App\Traits;

use App\Services\ProjectResourcesService;
use Illuminate\Support\Collection;

trait ValidatesResourceAllocation
{
    /**
     * Validate a single resource allocation
     * Returns validation result with detailed information
     */
    public function validateSingleAllocation(array $resource, int $projectId, $excludeAllocationId = null): array
    {
        $service = app(ProjectResourcesService::class);

        if (!isset($resource['user_id'], $resource['start_date'], $resource['end_date'], $resource['percent'])) {
            return [
                'isValid' => false,
                'message' => 'Missing required fields',
                'fields' => [],
            ];
        }

        $validationResult = $service->validateResourceAllocation(
            $resource['user_id'],
            $projectId,
            $resource['start_date'],
            $resource['end_date'],
            $resource['percent'],
            $excludeAllocationId
        );

        return [
            'isValid' => $validationResult['isValid'],
            'allocationId' => $resource['id'] ?? null,
            'userId' => $resource['user_id'],
            'errors' => $validationResult['failedValidations'] ?? [],
            'validations' => $validationResult['validations'] ?? [],
        ];
    }

    /**
     * Validate all resource allocations in a batch
     * Returns grouped validation results by allocation
     */
    public function validateAllAllocations(array $resources, int $projectId, array $excludeIds = []): array
    {
        $results = [];
        $hasErrors = false;

        foreach ($resources as $index => $resource) {
            $excludeId = $excludeIds[$index] ?? null;
            $result = $this->validateSingleAllocation($resource, $projectId, $excludeId);

            if (!$result['isValid']) {
                $hasErrors = true;
            }

            $results[$index] = $result;
        }

        return [
            'isValid' => !$hasErrors,
            'allocations' => $results,
            'summary' => $this->generateValidationSummary($results),
        ];
    }

    /**
     * Generate a human-readable summary of validation errors
     */
    protected function generateValidationSummary(array $results): array
    {
        $summary = [];

        foreach ($results as $index => $result) {
            if (!$result['isValid'] && !empty($result['errors'])) {
                $errorMessages = collect($result['errors'])
                    ->map(function ($validation) {
                        return [
                            'field' => key($validation),
                            'message' => $validation['message'] ?? 'Validation failed',
                        ];
                    })
                    ->toArray();

                $summary[] = [
                    'rowIndex' => $index + 1,
                    'userId' => $result['userId'],
                    'errors' => $errorMessages,
                ];
            }
        }

        return $summary;
    }

    /**
     * Check if validation has critical errors that need confirmation
     */
    public function hasCriticalValidationErrors(array $validationResult): bool
    {
        if ($validationResult['isValid']) {
            return false;
        }

        foreach ($validationResult['allocations'] as $result) {
            foreach ($result['errors'] as $error) {
                // Critical errors that require confirmation
                if (isset($error['userAllocation'])) {
                    return true;
                }
            }
        }

        return false;
    }
}
