<?php

namespace App\Repositories;

use App\Models\Projects;
use App\Models\ProjectResources;
use App\Models\User;
use Carbon\Carbon;

class ProjectResourcesRepository
{
    /**
     * Get user by ID
     */
    public function getUserById($userId)
    {
        return User::find($userId);
    }

    /**
     * Get project by ID
     */
    public function getProjectById($projectId)
    {
        return Projects::find($projectId);
    }

    /**
     * Get all allocations for a user within a date range
     * Excludes a specific allocation ID if provided (useful for edit operations)
     */
    public function getUserAllocations($userId, $startDate, $endDate, $excludeAllocationId = null)
    {
        $startDate = Carbon::parse($startDate);
        $endDate = Carbon::parse($endDate);

        $query = ProjectResources::where('user_id', $userId)
            ->where(function ($query) use ($startDate, $endDate) {
                $query->whereDate('start_date', '<=', $endDate)
                      ->whereDate('end_date', '>=', $startDate);
            });

        if ($excludeAllocationId) {
            $query->where('id', '!=', $excludeAllocationId);
        }

        return $query->get();
    }

    /**
     * Get overlapping allocations for a user during a specific period
     * Returns allocations with project details
     */
    public function getOverlappingAllocations($userId, $startDate, $endDate, $excludeAllocationId = null)
    {
        $startDate = Carbon::parse($startDate);
        $endDate = Carbon::parse($endDate);

        $query = ProjectResources::with('project')
            ->where('user_id', $userId)
            ->where(function ($query) use ($startDate, $endDate) {
                $query->whereDate('start_date', '<=', $endDate)
                      ->whereDate('end_date', '>=', $startDate);
            });

        if ($excludeAllocationId) {
            $query->where('id', '!=', $excludeAllocationId);
        }

        return $query->get();
    }

    /**
     * Check if a user is already allocated to a specific project
     */
    public function isUserAllocatedToProject($userId, $projectId, $excludeAllocationId = null)
    {
        $query = ProjectResources::where('user_id', $userId)
            ->where('project_id', $projectId);

        if ($excludeAllocationId) {
            $query->where('id', '!=', $excludeAllocationId);
        }

        return $query->exists();
    }

    /**
     * Get all users already allocated to a project
     */
    public function getAllocatedUsersForProject($projectId)
    {
        return ProjectResources::where('project_id', $projectId)
            ->distinct()
            ->pluck('user_id')
            ->toArray();
    }

    /**
     * Get eligible users (role = 0) for project allocation
     */
    public function getEligibleUsers()
    {
        return User::where('role', 0)->get();
    }

    /**
     * Get resource allocation by ID
     */
    public function getResourceAllocationById($allocationId)
    {
        return ProjectResources::find($allocationId);
    }
}