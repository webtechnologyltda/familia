@php
    $pollingInterval = $this->getPollingInterval();
    $accentClasses = [
        'success' => 'text-success-600 dark:text-success-400',
        'danger' => 'text-danger-600 dark:text-danger-400',
        'info' => 'text-info-600 dark:text-info-400',
        'warning' => 'text-warning-600 dark:text-warning-400',
    ];
    $paymentMethodAccentClasses = [
        'teal' => 'hover:text-[#32bcad] focus-visible:text-[#32bcad]',
        'success' => 'hover:text-success-600 focus-visible:text-success-600 dark:hover:text-success-400 dark:focus-visible:text-success-400',
        'orange' => 'hover:text-orange-500 focus-visible:text-orange-500 dark:hover:text-orange-400 dark:focus-visible:text-orange-400',
    ];
@endphp

<x-filament-widgets::widget
    :attributes="
        (new \Filament\Support\View\ComponentAttributeBag)
            ->merge([
                'wire:poll.' . $pollingInterval => $pollingInterval ? true : null,
            ], escape: false)
            ->class(['fi-wi-financial-launch-summary'])
    "
>
    <section class="grid gap-3 min-[1000px]:grid-cols-4">
        @foreach ($summary['main'] as $card)
            <article class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-950 dark:text-white">{{ $card['label'] }}</p>
                        <p class="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400">
                            {{ $card['description'] }}
                        </p>
                    </div>

                    <span class="shrink-0 {{ $accentClasses[$card['color']] }}">
                        @svg($card['icon'], 'size-4', ['aria-hidden' => 'true'])
                    </span>
                </div>

                <p
                    data-value-color="{{ $card['value_color'] }}"
                    @class([
                        'mt-2 text-2xl font-semibold tracking-tight',
                        'text-black dark:text-white' => $card['value_color'] === 'neutral',
                    ])
                >
                    {{ $card['value'] }}
                </p>

                <div class="mt-3 flex flex-wrap justify-center gap-x-2 gap-y-1 border-t border-gray-100 pt-2 text-[0.7rem] text-gray-500 dark:border-white/10 dark:text-gray-400">
                    @foreach ($card['payment_methods'] as $paymentMethod)
                        <span
                            x-tooltip="{ content: @js($paymentMethod['label']), theme: $store.theme }"
                            tabindex="0"
                            aria-label="{{ $paymentMethod['label'] }}: {{ $paymentMethod['value'] }}"
                            @class([
                                'focus-visible:ring-primary-500 inline-flex cursor-pointer items-center gap-1 rounded p-0.5 text-gray-500 transition-colors outline-none hover:bg-gray-100 focus-visible:ring-2 dark:text-gray-400 dark:hover:bg-white/10',
                                $paymentMethodAccentClasses[$paymentMethod['color']] ?? '',
                            ])
                        >
                            @svg($paymentMethod['icon'], 'size-3.5 shrink-0 text-current', ['aria-hidden' => 'true'])
                            <span class="font-medium text-current">{{ $paymentMethod['value'] }}</span>
                        </span>
                    @endforeach
                </div>
            </article>
        @endforeach
    </section>

    <section class="mt-3 flex flex-col divide-y divide-gray-200 overflow-hidden rounded-xl border border-gray-200 bg-white text-sm shadow-sm sm:flex-row sm:divide-x sm:divide-y-0 dark:divide-white/10 dark:border-white/10 dark:bg-gray-900">
        @foreach ($summary['card_receivables'] as $card)
            <div class="flex flex-1 items-center justify-between gap-3 px-4 py-3">
                <div class="flex min-w-0 items-center gap-2">
                    <span class="shrink-0 {{ $accentClasses[$card['color']] }}">
                        @svg($card['icon'], 'size-4', ['aria-hidden' => 'true'])
                    </span>
                    <span class="truncate font-medium text-gray-600 dark:text-gray-300">{{ $card['label'] }}</span>
                </div>

                <span class="shrink-0 font-semibold text-gray-950 dark:text-white">{{ $card['value'] }}</span>
            </div>
        @endforeach
    </section>
</x-filament-widgets::widget>
