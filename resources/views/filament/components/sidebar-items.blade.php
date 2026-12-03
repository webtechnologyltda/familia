@foreach ($group->getItems() as $item)
    @php
        $itemIcon = $item->getIcon();
        $itemActiveIcon = $item->getActiveIcon();
    @endphp

    <x-filament-panels::sidebar.item
        :active="$item->isActive()"
        :active-child-items="$item->isChildItemsActive()"
        :active-icon="$itemActiveIcon"
        :badge="$item->getBadge()"
        :badge-color="$item->getBadgeColor()"
        :badge-tooltip="$item->getBadgeTooltip()"
        :child-items="$item->getChildItems()"
        :first="$loop->first"
        :grouped="false"
        :icon="$itemIcon"
        :label="$item->getLabel()"
        :last="$loop->last"
        :should-open-url-in-new-tab="$item->shouldOpenUrlInNewTab()"
        :sidebar-collapsible="$collapsible"
        :url="$item->getUrl()"
        :attributes="\Filament\Support\prepare_inherited_attributes($item->getExtraAttributeBag())"
    >
        {{ $item->getLabel() }}

        @if ($itemIcon instanceof \Illuminate\Contracts\Support\Htmlable)
            <x-slot name="icon">
                {{ $itemIcon }}
            </x-slot>
        @endif

        @if ($itemActiveIcon instanceof \Illuminate\Contracts\Support\Htmlable)
            <x-slot name="activeIcon">
                {{ $itemActiveIcon }}
            </x-slot>
        @endif
    </x-filament-panels::sidebar.item>
@endforeach
