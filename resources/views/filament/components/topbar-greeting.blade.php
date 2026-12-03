@php
    $user = auth()->user();
    $timezone = config('app.timezone');
    $locale = str_replace('_', '-', app()->getLocale());
    $now = now($timezone);
    $hour = (int) $now->format('G');
    $firstName = trim(str($user?->name ?? __('Usuário'))->before(' ')->value()) ?: __('Usuário');
    $greeting = match (true) {
        $hour >= 5 && $hour < 12 => __('Bom dia, :name!', ['name' => $firstName]),
        $hour >= 12 && $hour < 18 => __('Boa tarde, :name!', ['name' => $firstName]),
        default => __('Boa noite, :name!', ['name' => $firstName]),
    };
    $icon = match (true) {
        $hour >= 5 && $hour < 12 => '☀️',
        $hour >= 12 && $hour < 18 => '🌤️',
        default => '🌙',
    };
    $dateLabel = str($now->translatedFormat('l, j \d\e F \d\e Y'))->ucfirst()->value();
@endphp

<div
    x-data="{
        timer: null,
        init() {
            const {locale, timezone: timeZone, userName} = this.$el.dataset
            const clock = new Intl.DateTimeFormat(locale, {timeZone, hour: '2-digit', hourCycle: 'h23'})
            const calendar = new Intl.DateTimeFormat(locale, {timeZone, dateStyle: 'full'})
            const update = () => {
                const now = new Date()
                const hour = Number(clock.format(now))
                const period = hour < 5 || hour >= 18 ? 'Night' : hour < 12 ? 'Morning' : 'Afternoon'
                this.$el.dataset.period = period
                this.$refs.message.textContent = this.$el.dataset['greeting' + period].replace('__name__', () => userName)
                this.$refs.icon.textContent = {Morning: '☀️', Afternoon: '🌤️', Night: '🌙'}[period]
                this.$refs.date.textContent = calendar.format(now)
            }
            this.$nextTick(update)
            this.timer = setInterval(update, 60000)
        },
        destroy() { clearInterval(this.timer) },
    }"
    class="{{ ($dashboard ?? false) ? 'dashboard-greeting' : 'topbar-greeting' }}"
    data-period="{{ $hour < 5 || $hour >= 18 ? 'Night' : ($hour < 12 ? 'Morning' : 'Afternoon') }}"
    data-topbar-greeting
    data-locale="{{ $locale }}"
    data-timezone="{{ $timezone }}"
    data-user-name="{{ $firstName }}"
    data-greeting-morning="{{ __('Bom dia, :name!', ['name' => '__name__']) }}"
    data-greeting-afternoon="{{ __('Boa tarde, :name!', ['name' => '__name__']) }}"
    data-greeting-night="{{ __('Boa noite, :name!', ['name' => '__name__']) }}"
>
    <div class="topbar-greeting__message" @if ($dashboard ?? false) role="heading" aria-level="1" @endif>
        <span x-ref="message">{{ $greeting }}</span>
        <span class="topbar-greeting__icon" x-ref="icon" aria-hidden="true">{{ $icon }}</span>
    </div>
    <div class="topbar-greeting__date">@if ($dashboard ?? false)<x-heroicon-o-calendar-days aria-hidden="true" />@endif <span x-ref="date">{{ $dateLabel }}</span></div>
</div>
