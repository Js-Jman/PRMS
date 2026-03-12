<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Services\ProjectResourcesService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class ProjectsForm
{
    public static function configure(Schema $schema): Schema
    {
        $service = app(ProjectResourcesService::class);

        return $schema
            ->components([
                Tabs::make()
                ->tabs([
                Tab::make('Project Details')
                ->schema([
                    Select::make('company_id')
                        ->native(0)
                        ->relationship('company', 'id')
                        ->getOptionLabelFromRecordUsing(fn (Model $record) => "{$record->client_name} -> ({$record->company_name})")
                        ->required(),
                    TextInput::make('name')
                        ->required(),
                    DatePicker::make('start_date')
                        ->required()
                        ->native(0),
                    DatePicker::make('end_date')
                        ->required()
                        ->native(0),
                ])->columnSpanFull()->columns(2),
                Tab::make('Resource Allocation')
                    ->schema([
                        Repeater::make('resources')
                        ->label('')
                            ->relationship()
                            ->schema([
                                Select::make('user_id')
                                    ->label('Resource')
                                    ->options(function (callable $get) use ($service) {
                                        // Get users with role 0
                                        $allUsers = \App\Models\User::where('role', 0)->pluck('name', 'id');
                                        
                                        // Get the current row ID (for existing records) - default to null for new rows
                                        $currentRowId = $get('id') ?? null;
                                        
                                        // Get the currently selected user in this row
                                        $currentUserSelected = $get('user_id');
                                        
                                        // Get the current row state (for accessing the full row data)
                                        $currentRowState = $get('../');
                                        
                                        // Get all resources in this repeater
                                        $allResources = $get('../../resources') ?? [];
                                        
                                        // Get already selected users in OTHER rows
                                        // We need to track both by ID (for existing records) and by position (for new rows)
                                        $otherSelectedUsers = [];
                                        
                                        if (is_array($allResources)) {
                                            foreach ($allResources as $index => $item) {
                                                if (!isset($item['user_id'])) {
                                                    continue;
                                                }
                                                
                                                $itemId = $item['id'] ?? null;
                                                
                                                // Exclude if:
                                                // 1. It's an existing record (has id) and matches current row ID, OR
                                                // 2. It's a new record (no id) and is the same position
                                                $isCurrentRow = ($itemId && $itemId === $currentRowId) || 
                                                               (!$itemId && !$currentRowId && $item === $currentRowState);
                                                
                                                if (!$isCurrentRow) {
                                                    $otherSelectedUsers[] = $item['user_id'];
                                                }
                                            }
                                        }
                                        
                                        // Always include the currently selected user in the options (for validation)
                                        $filteredUsers = $allUsers->except($otherSelectedUsers);
                                        
                                        if ($currentUserSelected && !isset($filteredUsers[$currentUserSelected])) {
                                            $filteredUsers[$currentUserSelected] = $allUsers[$currentUserSelected];
                                        }
                                        
                                        return $filteredUsers;
                                    })
                                    ->required()
                                    ->searchable()
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, callable $set, callable $get) use ($service) {
                                        if (!$state) {
                                            self::clearFieldErrors($set, ['user_id']);
                                            return;
                                        }

                                        // Check for duplicate users in other rows
                                        $currentRowId = $get('id') ?? null;
                                        $allResources = $get('../') ?? [];
                                        
                                        $isDuplicate = collect($allResources)
                                            ->filter(function ($item) use ($currentRowId, $state) {
                                                $itemId = $item['id'] ?? null;
                                                return isset($item['user_id']) && 
                                                       $item['user_id'] == $state && 
                                                       $itemId !== $currentRowId;
                                            })
                                            ->isNotEmpty();

                                        if ($isDuplicate) {
                                            $set('user_id_error', 'User is already allocated in another row');
                                        } else {
                                            $set('user_id_error', null);
                                        }
                                    }),
                                Select::make('percent')
                                    ->label('Allocation %')
                                    ->options([
                                        25 => '25%',
                                        50 => '50%',
                                        75 => '75%',
                                        100 => '100%',
                                    ])
                                    ->required()
                                    ->native(0)
                                    ->reactive()
                                    ->helperText(fn (callable $get) => self::getPercentHelper($get, $service))
                                    ->afterStateUpdated(function ($state, callable $set, callable $get) use ($service) {
                                        if (!$state) {
                                            self::clearFieldErrors($set, ['percent', 'start_date', 'end_date']);
                                            return;
                                        }

                                        $projectId = $get('../../id');
                                        $userId = $get('user_id');
                                        $startDate = $get('start_date');
                                        $endDate = $get('end_date');
                                        $currentAllocationId = $get('id');

                                        // Only validate when all fields are filled
                                        if ($projectId && $userId && $startDate && $endDate) {
                                            self::validateAndSetFieldErrors($userId, $projectId, $startDate, $endDate, $state, $currentAllocationId, $set, $service);
                                        } else {
                                            self::clearFieldErrors($set, ['percent', 'start_date', 'end_date']);
                                        }
                                    }),
                                DatePicker::make('start_date')
                                    ->required()
                                    ->native(0)
                                    ->reactive()
                                    ->helperText(fn (callable $get) => self::getDateHelper($get, 'start_date', $service)),
                                DatePicker::make('end_date')
                                    ->required()
                                    ->native(0)
                                    ->reactive()
                                    ->helperText(fn (callable $get) => self::getDateHelper($get, 'end_date', $service)),
                                Hidden::make('user_id_error'),
                                Hidden::make('percent_error'),
                                Hidden::make('start_date_error'),
                                Hidden::make('end_date_error'),
                            ])
                            ->columns(2)
                            ->collapsible()
                            ->grid(2)
                            ->defaultItems(0),
                    ])->columnSpanFull()->visibleOn('edit')
                ])->columnSpanFull(),
            ]);
    }

    /**
     * Validate and set field-specific errors
     */
    private static function validateAndSetFieldErrors($userId, $projectId, $startDate, $endDate, $percent, $currentAllocationId, callable $set, ProjectResourcesService $service): void
    {
        $validationResult = $service->validateResourceAllocation(
            $userId,
            $projectId,
            $startDate,
            $endDate,
            $percent,
            $currentAllocationId
        );

        // Clear all field errors first
        self::clearFieldErrors($set, ['user_id', 'percent', 'start_date', 'end_date']);

        if (!$validationResult['isValid']) {
            // Set field-specific errors
            foreach ($validationResult['failedValidations'] as $validationType => $validation) {
                match ($validationType) {
                    'userRole' => $set('user_id_error', $validation['message']),
                    'projectDates' => $set('start_date_error', $validation['message']) ?? $set('end_date_error', $validation['message']),
                    'userAllocation' => $set('percent_error', $validation['message']),
                    'duplicateUser' => $set('user_id_error', $validation['message']),
                    default => null,
                };
            }
        }
    }

    /**
     * Clear field-specific errors
     */
    private static function clearFieldErrors(callable $set, array $fieldNames): void
    {
        foreach ($fieldNames as $field) {
            $errorField = "{$field}_error";
            $set($errorField, null);
        }
    }

    /**
     * Get percent field helper text with remaining allocation
     */
    private static function getPercentHelper(callable $get, ProjectResourcesService $service): ?string
    {
        $error = $get('percent_error');
        
        if ($error) {
            return '⚠️ ' . $error;
        }

        // Show remaining allocation if user and dates are set
        $userId = $get('user_id');
        $startDate = $get('start_date');
        $endDate = $get('end_date');
        $currentAllocationId = $get('id');

        if ($userId && $startDate && $endDate) {
            $validationResult = $service->validateUserAllocation(
                $userId,
                $startDate,
                $endDate,
                0,
                $currentAllocationId
            );

            if ($validationResult['valid'] ?? true) {
                $existingPercent = $validationResult['existingPercent'] ?? 0;
                $remaining = 100 - $existingPercent;
                return "Available: {$remaining}%";
            }
        }

        return null;
    }

    /**
     * Get date field helper text
     */
    private static function getDateHelper(callable $get, string $fieldName, ProjectResourcesService $service): ?string
    {
        $errorField = "{$fieldName}_error";
        $error = $get($errorField);
        
        if ($error) {
            return '⚠️ ' . $error;
        }

        return null;
    }

    /**
     * Validate and set errors in the form (deprecated - kept for backward compatibility)
     */
    private static function validateAndSetErrors($userId, $projectId, $startDate, $endDate, $percent, $currentAllocationId, callable $set, ProjectResourcesService $service): void
    {
        self::validateAndSetFieldErrors($userId, $projectId, $startDate, $endDate, $percent, $currentAllocationId, $set, $service);
    }

    /**
     * Get validation helper text (deprecated - kept for backward compatibility)
     */
    private static function getValidationHelper(callable $get, string $fieldName, ProjectResourcesService $service): ?string
    {
        return null; // Use field-specific helpers instead
    }
}
