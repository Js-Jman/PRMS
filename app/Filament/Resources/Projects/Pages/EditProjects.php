<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectsResource;
use App\Services\ProjectResourcesService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditProjects extends EditRecord
{
    protected static string $resource = ProjectsResource::class;
    protected bool $hasOverallocationError = false;
    protected array $overallocationData = [];

    protected function beforeSave(): void
    {
        $this->validateResourceAllocations($this->data);
    }

    protected function getSavedNotificationTitle(): ?string
    {
        // Disable the default save notification - we show our own in afterSave()
        return null;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }


    protected function afterSave(): void
    {
        Notification::make()
            ->success()
            ->title('Project Updated Successfully')
            ->body('Resource allocations have been saved.')
            ->send();
    }

    protected function validateResourceAllocations(array $data): void
    {
        // Skip if we already have overallocation error and are proceeding with confirmation
        if ($this->hasOverallocationError) {
            return;
        }

        $service = app(ProjectResourcesService::class);
        $resources = $data['resources'] ?? [];
        $projectId = $this->record->id;

        if (empty($resources)) {
            return;
        }

        $hasErrors = false;
        $hasOverallocationErrors = false;
        $errorSummary = [];
        $overallocationSummary = [];

        foreach ($resources as $index => $resource) {
            if (!isset($resource['user_id'], $resource['start_date'], $resource['end_date'], $resource['percent'])) {
                continue;
            }

            $excludeAllocationId = $resource['id'] ?? null;

            $validationResult = $service->validateResourceAllocation(
                $resource['user_id'],
                $projectId,
                $resource['start_date'],
                $resource['end_date'],
                $resource['percent'],
                $excludeAllocationId
            );

            if (!$validationResult['isValid']) {
                foreach ($validationResult['failedValidations'] as $validationType => $validation) {
                    // Separate overallocation errors from other errors
                    if ($validationType === 'userAllocation') {
                        $hasOverallocationErrors = true;
                        $overallocationSummary[] = [
                            'row' => (int)$index + 1,
                            'validation' => $validation
                        ];
                    } else {
                        $hasErrors = true;
                        $errorSummary[] = [
                            'row' => (int)$index + 1,
                            'type' => $validationType,
                            'message' => $validation['message'] ?? 'Validation failed'
                        ];
                    }
                }
            }
        }

        // Handle critical errors (block save)
        if ($hasErrors) {
            $errorMessage = $this->formatErrorMessage($errorSummary);
            
            Notification::make()
                ->danger()
                ->title('Resource Allocation Validation Failed')
                ->body($errorMessage)
                ->persistent()
                ->send();

            $this->halt();
        }

        // Handle overallocation errors (ask for confirmation)
        if ($hasOverallocationErrors) {
            $this->overallocationData = $overallocationSummary;
            $this->showOverallocationConfirmation();
        }
    }

    protected function showOverallocationConfirmation(): void
    {
        $confirmationMessage = $this->formatOverallocationMessage($this->overallocationData);
        
        Notification::make()
            ->warning()
            ->title('Over-allocation Warning')
            ->body($confirmationMessage)
            ->persistent()
            ->send();   
    }

    protected function formatErrorMessage(array $errorSummary): string
    {
        $grouped = collect($errorSummary)->groupBy('row');
        
        $message = '';
        foreach ($grouped as $row => $errors) {
            $message .= "Row $row: ";
            $messages = collect($errors)->pluck('message')->toArray();
            $message .= implode('; ', $messages) . "\n";
        }

        return $message;
    }

    protected function formatOverallocationMessage(array $overallocationSummary): string
    {
        $message = "User allocation(s) will exceed 100% during the specified period:\n\n";
        
        foreach ($overallocationSummary as $item) {
            $validation = $item['validation'];
            $message .= "Row {$item['row']}: {$validation['message']}\n";
        }

        $message .= "\nDo you want to continue anyway?";
        return $message;
    }
}
