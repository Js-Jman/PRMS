<?php

namespace App\Services;

use App\Repositories\ProjectResourcesRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ProjectResourcesService
{
    protected $repository;

    public function __construct(ProjectResourcesRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Validate user role is 0
     */
    public function validateUserRole($userId): array
    {
        $user = $this->repository->getUserById($userId);

        if (!$user) {
            return [
                'valid' => false,
                'message' => 'User not found',
            ];
        }

        if ($user->role !== 0) {
            return [
                'valid' => false,
                'message' => 'User role must be 0 (Employee)',
            ];
        }

        return [
            'valid' => true,
            'message' => 'User role is valid',
        ];
    }

    /**
     * Validate resource dates are within project dates
     */
    public function validateProjectDates($projectId, $startDate, $endDate): array
    {
        $project = $this->repository->getProjectById($projectId);

        if (!$project) {
            return [
                'valid' => false,
                'message' => 'Project not found',
            ];
        }

        $resourceStart = Carbon::parse($startDate);
        $resourceEnd = Carbon::parse($endDate);
        $projectStart = Carbon::parse($project->start_date);
        $projectEnd = Carbon::parse($project->end_date);

        if ($resourceStart < $projectStart || $resourceEnd > $projectEnd) {
            return [
                'valid' => false,
                'message' => "Resource allocation dates must be between {$projectStart->format('M d, Y')} and {$projectEnd->format('M d, Y')}",
                'projectStart' => $projectStart->toDateString(),
                'projectEnd' => $projectEnd->toDateString(),
            ];
        }

        return [
            'valid' => true,
            'message' => 'Dates are within project range',
        ];
    }

    /**
     * Validate user allocation percentage doesn't exceed 100%
     * Includes existing allocations within the same date range
     */
    public function validateUserAllocation($userId, $startDate, $endDate, $allocationPercent, $excludeAllocationId = null): array
    {
        $overlappingAllocations = $this->repository->getOverlappingAllocations(
            $userId,
            $startDate,
            $endDate,
            $excludeAllocationId
        );

        $totalAllocation = $overlappingAllocations->sum('percent') + (int) $allocationPercent;

        if ($totalAllocation > 100) {
            $existingPercent = $overlappingAllocations->sum('percent');

            return [
                'valid' => false,
                'message' => "User already has {$existingPercent}% allocation during this period. Adding {$allocationPercent}% would exceed 100%.",
                'existingPercent' => $existingPercent,
                'requestedPercent' => (int) $allocationPercent,
                'totalPercent' => $totalAllocation,
                'overallocation' => $totalAllocation - 100,
                'overlappingAllocations' => $overlappingAllocations->map(function ($allocation) {
                    return [
                        'id' => $allocation->id,
                        'project' => $allocation->project->name ?? 'Unknown',
                        'percent' => $allocation->percent,
                        'startDate' => $allocation->start_date->format('M d, Y'),
                        'endDate' => $allocation->end_date->format('M d, Y'),
                    ];
                })->toArray(),
            ];
        }

        return [
            'valid' => true,
            'message' => 'Allocation percentage is valid',
            'existingPercent' => $overlappingAllocations->sum('percent'),
            'totalPercent' => $totalAllocation,
        ];
    }

    /**
     * Validate user is not already allocated to the same project
     */
    public function validateUserNotDuplicateInProject($userId, $projectId, $excludeAllocationId = null): array
    {
        $isAllocated = $this->repository->isUserAllocatedToProject($userId, $projectId, $excludeAllocationId);

        if ($isAllocated) {
            return [
                'valid' => false,
                'message' => 'User is already allocated to this project',
            ];
        }

        return [
            'valid' => true,
            'message' => 'User is not duplicated in this project',
        ];
    }

    /**
     * Comprehensive validation for a resource allocation
     * Returns all validation results
     */
    public function validateResourceAllocation($userId, $projectId, $startDate, $endDate, $allocationPercent, $excludeAllocationId = null): array
    {
        $validations = [
            'userRole' => $this->validateUserRole($userId),
            'projectDates' => $this->validateProjectDates($projectId, $startDate, $endDate),
            'userAllocation' => $this->validateUserAllocation($userId, $startDate, $endDate, $allocationPercent, $excludeAllocationId),
            'duplicateUser' => $this->validateUserNotDuplicateInProject($userId, $projectId, $excludeAllocationId),
        ];

        $allValid = collect($validations)->every(fn ($validation) => $validation['valid']);

        return [
            'isValid' => $allValid,
            'validations' => $validations,
            'failedValidations' => collect($validations)
                ->filter(fn ($validation) => !$validation['valid'])
                ->toArray(),
        ];
    }

    /**
     * Get eligible users for a project (role = 0 and not already allocated)
     */
    public function getEligibleUsersForProject($projectId): array
    {
        $eligibleUsers = $this->repository->getEligibleUsers();
        $allocatedUsers = $this->repository->getAllocatedUsersForProject($projectId);

        return $eligibleUsers
            ->whereNotIn('id', $allocatedUsers)
            ->values()
            ->toArray();
    }
}