@php
    /** @var \App\Models\Audit $record */
    $device = \App\Support\Auditing\AuditDevicePresenter::present($record->user_agent);
@endphp

<div class="flex min-w-40 items-center gap-2 py-1">
    <x-filament::icon :icon="$device['device']['icon']" class="size-4 shrink-0 text-gray-500 dark:text-gray-400" />
    <div class="min-w-0">
        <p class="truncate text-sm text-gray-950 dark:text-white">{{ $device['device']['label'] }}</p>
        <p class="truncate text-xs text-gray-500 dark:text-gray-400">
            {{ $device['browser']['label'] }} · {{ $device['operating_system']['label'] }}
        </p>
    </div>
</div>
