<span class="flex min-w-0 items-center gap-2">
    <img src="{{ $photo }}" alt="" loading="lazy" referrerpolicy="no-referrer"
         class="size-6 shrink-0 rounded-md object-cover">
    <span class="shrink-0 text-xs font-medium tabular-nums text-gray-600 dark:text-gray-300">#{{ $registration->id }}</span>
    <span class="min-w-0 break-words">{{ $registration->nome }}</span>
</span>
