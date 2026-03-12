<div class="resource-allocation-validator">
    @if ($showConfirmation && !empty($failedValidations))
        <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-xl p-6 max-w-2xl w-full mx-4">
                <div class="flex items-center gap-3 mb-4">
                    <svg class="w-6 h-6 text-yellow-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                    </svg>
                    <h2 class="text-lg font-bold text-gray-900">Resource Allocation Warnings</h2>
                </div>

                <div class="mb-6 max-h-96 overflow-y-auto">
                    @foreach ($failedValidations as $index => $failure)
                        <div class="mb-4 p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                            <div class="font-semibold text-gray-900 mb-2">
                                Row {{ $failure['rowIndex'] }}
                            </div>

                            @foreach ($failure['errors'] as $errorKey => $errorData)
                                <div class="mb-2 text-sm">
                                    <div class="font-medium text-gray-700">
                                        {{ str_replace('_', ' ', ucfirst($errorKey)) }}
                                    </div>
                                    <div class="text-gray-600">
                                        {{ $errorData['message'] ?? 'Validation failed' }}
                                    </div>

                                    @if (!empty($errorData['overlappingAllocations']))
                                        <div class="mt-2 ml-2 border-l-2 border-yellow-300 pl-2">
                                            <div class="text-xs font-semibold text-gray-700 mb-1">
                                                Existing Allocations:
                                            </div>
                                            @foreach ($errorData['overlappingAllocations'] as $allocation)
                                                <div class="text-xs text-gray-600 mb-1">
                                                    • {{ $allocation['project'] }} - {{ $allocation['percent'] }}%
                                                    ({{ $allocation['startDate'] }} to {{ $allocation['endDate'] }})
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if (!empty($errorData['totalPercent']))
                                        <div class="mt-2 text-xs">
                                            <span class="font-medium">Total Allocation:</span>
                                            {{ $errorData['existingPercent'] ?? 0 }}% + {{ $errorData['requestedPercent'] ?? 0 }}% =
                                            <span class="font-bold text-red-600">{{ $errorData['totalPercent'] ?? 0 }}%</span>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>

                <div class="flex gap-3 justify-end">
                    <button
                        wire:click="cancelValidation"
                        class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition"
                    >
                        Cancel
                    </button>
                    <button
                        wire:click="proceedWithWarnings"
                        class="px-4 py-2 text-sm font-medium text-white bg-yellow-500 rounded-lg hover:bg-yellow-600 transition"
                    >
                        Proceed with Warnings
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
