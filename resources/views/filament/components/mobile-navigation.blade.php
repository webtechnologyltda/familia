@php
    use App\Filament\Dashboard;
    use App\Filament\Pages\FamilyReports;
    use App\Filament\Resources\CampistaResource;
    use App\Filament\Resources\LancamentoResource;
    use Filament\Navigation\NavigationGroup;
    use Filament\Navigation\NavigationItem;

    $navigation = collect(filament()->getNavigation())
        ->flatMap(fn (NavigationGroup $group) => $group->getItems())
        ->keyBy(fn (NavigationItem $item) => $item->getKey());
    $shortcuts = [
        Dashboard::class => 'Início',
        CampistaResource::class => 'Famílias',
        LancamentoResource::class => 'Financeiro',
        FamilyReports::class => 'Relatórios',
    ];
@endphp

<nav class="panel-mobile-nav" aria-label="Navegação rápida" x-data x-bind:inert="$store.sidebar.isOpenMobile">
    @foreach ($shortcuts as $key => $label)
        @if ($item = $navigation->get($key))
            <a class="panel-mobile-nav-item" {{ \Filament\Support\generate_href_html($item->getUrl(), $item->shouldOpenUrlInNewTab()) }}
                @if ($item->isActive()) aria-current="page" @endif>
                <span class="panel-mobile-nav-icon">
                    <x-filament::icon :icon="($item->isActive() ? $item->getActiveIcon() : null) ?? $item->getIcon()" />
                </span>
                <span>{{ $label }}</span>
            </a>
        @endif
    @endforeach

    <button type="button" class="panel-mobile-nav-item" aria-controls="fi-main-sidebar"
        x-bind:aria-expanded="$store.sidebar.isOpenMobile.toString()" x-on:click="$store.sidebar.open($event.currentTarget)">
        <span class="panel-mobile-nav-icon"><x-heroicon-o-bars-3 /></span>
        <span>Menu</span>
    </button>
</nav>
