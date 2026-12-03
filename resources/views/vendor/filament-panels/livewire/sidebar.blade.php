<div>
    @php
        use Filament\Enums\GlobalSearchPosition;

        $navigation = filament()->getNavigation();
        $isRtl = __('filament-panels::layout.direction') === 'rtl';
        $isSidebarCollapsibleOnDesktop = filament()->isSidebarCollapsibleOnDesktop();
        $isSidebarFullyCollapsibleOnDesktop = filament()->isSidebarFullyCollapsibleOnDesktop();
        $hasNavigation = filament()->hasNavigation();
        $hasTopbar = filament()->hasTopbar();
        $hasTenantMenu = filament()->hasTenancy() && filament()->hasTenantMenu();
        $hasGlobalSearchInSidebar = filament()->isGlobalSearchEnabled() && filament()->getGlobalSearchPosition() === GlobalSearchPosition::Sidebar;

        $navigationGroups = collect($navigation);
        $activeNavGroup = $navigationGroups
            ->first(fn (\Filament\Navigation\NavigationGroup $group): bool => filled($group->getLabel()) && $group->isActive());
        $activeGroupLabel = $activeNavGroup?->getLabel();
        $hasUngroupedNavigationItems = $navigationGroups
            ->contains(fn (\Filament\Navigation\NavigationGroup $group): bool => blank($group->getLabel()) && count($group->getItems()) > 0);
        $hasGroupedNavigationItems = $navigationGroups
            ->contains(fn (\Filament\Navigation\NavigationGroup $group): bool => filled($group->getLabel()) && count($group->getItems()) > 0);
    @endphp

    {{-- format-ignore-start --}}
    <div
        x-data="filamentSidebar({
            hasTopNavigation: @js(filament()->hasTopNavigation()),
            isSidebarCollapsibleOnDesktop: @js($isSidebarCollapsibleOnDesktop),
            isSidebarFullyCollapsibleOnDesktop: @js($isSidebarFullyCollapsibleOnDesktop),
        })"
        @if ($isSidebarCollapsibleOnDesktop || $isSidebarFullyCollapsibleOnDesktop)
            x-cloak
        @else
            x-cloak="-lg"
        @endif
        x-bind:class="{ 'fi-sidebar-open': $store.sidebar.isOpen }"
        x-bind:inert="isHidden"
        x-effect="focusInitialNavigation()"
        x-on:keydown.tab="handleTab($event)"
        x-on:keydown.escape.document="handleEscape($event)"
        id="fi-main-sidebar"
        class="fi-sidebar fi-main-sidebar"
    >
        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::SIDEBAR_START) }}

        <div class="fi-sidebar-header-ctn">
            <header
                class="fi-sidebar-header"
            >
                @if ((! $hasTopbar) && $isSidebarCollapsibleOnDesktop)
                    <x-filament::icon-button
                        color="gray"
                        :icon="$isRtl ? \Filament\Support\Icons\Heroicon::OutlinedChevronLeft : \Filament\Support\Icons\Heroicon::OutlinedChevronRight"
                        {{-- @deprecated Use `PanelsIconAlias::SIDEBAR_EXPAND_BUTTON_RTL` instead of `PanelsIconAlias::SIDEBAR_EXPAND_BUTTON` for RTL. --}}
                        :icon-alias="
                            $isRtl
                            ? [
                                \Filament\View\PanelsIconAlias::SIDEBAR_EXPAND_BUTTON_RTL,
                                \Filament\View\PanelsIconAlias::SIDEBAR_EXPAND_BUTTON,
                            ]
                            : \Filament\View\PanelsIconAlias::SIDEBAR_EXPAND_BUTTON
                        "
                        icon-size="lg"
                        :label="__('filament-panels::layout.actions.sidebar.expand.label')"
                        x-cloak
                        x-data="{}"
                        aria-controls="fi-main-sidebar"
                        x-bind:aria-expanded="$store.sidebar.isOpen"
                        x-on:click="$store.sidebar.open()"
                        x-show="! $store.sidebar.isOpen"
                        class="fi-sidebar-open-collapse-sidebar-btn"
                    />
                @endif

                @if ((! $hasTopbar) && ($isSidebarCollapsibleOnDesktop || $isSidebarFullyCollapsibleOnDesktop))
                    <x-filament::icon-button
                        color="gray"
                        :icon="$isRtl ? \Filament\Support\Icons\Heroicon::OutlinedChevronRight : \Filament\Support\Icons\Heroicon::OutlinedChevronLeft"
                        {{-- @deprecated Use `PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON_RTL` instead of `PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON` for RTL. --}}
                        :icon-alias="
                            $isRtl
                            ? [
                                \Filament\View\PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON_RTL,
                                \Filament\View\PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON,
                            ]
                            : \Filament\View\PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON
                        "
                        icon-size="lg"
                        :label="__('filament-panels::layout.actions.sidebar.collapse.label')"
                        x-cloak
                        x-data="{}"
                        aria-controls="fi-main-sidebar"
                        x-bind:aria-expanded="$store.sidebar.isOpen"
                        x-on:click="$store.sidebar.close()"
                        x-show="$store.sidebar.isOpen"
                        class="fi-sidebar-close-collapse-sidebar-btn"
                    />
                @endif

                {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::SIDEBAR_LOGO_BEFORE) }}

                <div
                    @if ($isSidebarCollapsibleOnDesktop || $isSidebarFullyCollapsibleOnDesktop)
                        x-show="$store.sidebar.isOpen"
                    @endif
                    class="fi-sidebar-header-logo-ctn"
                >
                    @if ($homeUrl = filament()->getHomeUrl())
                        <a {{ \Filament\Support\generate_href_html($homeUrl) }}>
                            <x-filament-panels::logo />
                        </a>
                    @else
                        <x-filament-panels::logo />
                    @endif
                </div>

                {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::SIDEBAR_LOGO_AFTER) }}
            </header>
        </div>

        @if ($hasTenantMenu || $hasGlobalSearchInSidebar)
            <div
                @if ((! $hasTenantMenu) && ($isSidebarCollapsibleOnDesktop || $isSidebarFullyCollapsibleOnDesktop))
                    x-show="$store.sidebar.isOpen"
                @endif
                class="fi-sidebar-header-controls"
            >
                @if ($hasTenantMenu)
                    <x-filament-panels::tenant-menu />
                @endif

                @if ($hasGlobalSearchInSidebar)
                    <div
                        @if ($isSidebarCollapsibleOnDesktop || $isSidebarFullyCollapsibleOnDesktop)
                            x-show="$store.sidebar.isOpen"
                        @endif
                    >
                        @livewire(Filament\Livewire\GlobalSearch::class)
                    </div>
                @endif
            </div>
        @endif

        <nav
            x-data="{
                expandedView: @js($activeGroupLabel ? 'detail' : 'main'),
                activeGroup: @js($activeGroupLabel),
                collapsedGroup: null,
                collapsedTrigger: null,
                goToGroup(label) {
                    this.activeGroup = label
                    this.expandedView = 'detail'
                },
                goBack() {
                    this.expandedView = 'main'
                },
                openCollapsedGroup(label, trigger) {
                    if (this.collapsedGroup === label) {
                        this.closeCollapsedGroup()
                        return
                    }
                    this.collapsedTrigger = trigger
                    this.collapsedGroup = label
                    this.$nextTick(() => this.positionCollapsedPanel())
                },
                positionCollapsedPanel() {
                    if (! this.collapsedTrigger) return
                    const panel = document.getElementById(this.collapsedTrigger.getAttribute('aria-controls'))
                    if (! panel?.offsetHeight) return
                    const sidebar = panel.closest('.fi-main-sidebar').getBoundingClientRect()
                    const triggerTop = this.collapsedTrigger.getBoundingClientRect().top - sidebar.top
                    const availableHeight = Math.min(sidebar.bottom, window.innerHeight) - sidebar.top
                    panel.style.insetBlockStart = Math.max(8, Math.min(triggerTop, availableHeight - panel.offsetHeight - 8)) + 'px'
                },
                closeCollapsedGroup() {
                    this.collapsedGroup = null
                    this.collapsedTrigger = null
                },
            }"
            @if ($isSidebarCollapsibleOnDesktop)
                x-on:resize.window="positionCollapsedPanel()"
                x-on:scroll.capture.passive="positionCollapsedPanel()"
                x-effect="if (! $store.sidebar.isMobile && $store.sidebar.isOpen) $store.sidebar.close()"
            @endif
            aria-label="Menu principal"
            class="fi-sidebar-nav"
        >
            {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::SIDEBAR_NAV_START) }}

            @if ($isSidebarCollapsibleOnDesktop)
                <div x-show="! $store.sidebar.isOpen" class="fi-sidebar-collapsed-drilldown">
                    <ul class="fi-sidebar-collapsed-drilldown-rail">
                        @php
                            $collapsedGroupDividerRendered = false;
                        @endphp

                        @foreach ($navigation as $group)
                            @if (blank($group->getLabel()) && count($group->getItems()) > 0)
                                @include('filament.components.sidebar-items', ['collapsible' => $isSidebarCollapsibleOnDesktop])
                            @elseif (filled($group->getLabel()) && count($group->getItems()) > 0)
                                @if (! $collapsedGroupDividerRendered && $hasUngroupedNavigationItems && $hasGroupedNavigationItems)
                                    <li aria-hidden="true" class="fi-sidebar-nav-section-divider fi-sidebar-collapsed-drilldown-divider"></li>

                                    @php
                                        $collapsedGroupDividerRendered = true;
                                    @endphp
                                @endif

                                @php
                                    $groupButtonIcon = $group->getIcon() ?? collect($group->getItems())->first()?->getIcon();
                                @endphp

                                <li
                                    data-group-label="{{ $group->getLabel() }}"
                                    @class([
                                        'fi-sidebar-collapsed-drilldown-group',
                                        'fi-active' => $group->isActive(),
                                    ])
                                >
                                    <button
                                        type="button"
                                        x-data="{ tooltip: false }"
                                        x-effect="
                                            tooltip = $store.sidebar.isOpen || collapsedGroup === @js($group->getLabel())
                                                ? false
                                                : {
                                                      content: @js($group->getLabel()),
                                                      placement: document.dir === 'rtl' ? 'left' : 'right',
                                                      theme: $store.theme,
                                                  }
                                        "
                                        aria-label="{{ $group->getLabel() }}"
                                        aria-controls="sidebar-group-panel-{{ $loop->index }}"
                                        x-tooltip="tooltip"
                                        x-on:click.stop="tooltip = false; openCollapsedGroup(@js($group->getLabel()), $event.currentTarget)"
                                        x-bind:aria-expanded="collapsedGroup === @js($group->getLabel())"
                                        class="fi-sidebar-collapsed-drilldown-group-btn"
                                    >
                                        @if ($groupButtonIcon)
                                            <x-filament::icon
                                                :icon="$groupButtonIcon"
                                                class="fi-sidebar-collapsed-drilldown-group-icon"
                                            />
                                        @endif
                                    </button>
                                </li>
                            @endif
                        @endforeach
                    </ul>

                    @foreach ($navigation as $group)
                        @if (filled($group->getLabel()) && count($group->getItems()) > 0)
                            @php
                                $detailIcon = $group->getIcon() ?? collect($group->getItems())->first()?->getIcon();
                            @endphp

                            <div
                                id="sidebar-group-panel-{{ $loop->index }}"
                                x-show="! $store.sidebar.isOpen && collapsedGroup === @js($group->getLabel())"
                                x-cloak
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 -translate-x-2"
                                x-transition:enter-end="opacity-100 translate-x-0"
                                x-transition:leave="transition ease-in duration-150"
                                x-transition:leave-start="opacity-100 translate-x-0"
                                x-transition:leave-end="opacity-0 -translate-x-2"
                                x-on:click.outside="closeCollapsedGroup()"
                                x-on:keydown.escape.window="closeCollapsedGroup()"
                                class="fi-sidebar-collapsed-drilldown-panel"
                            >
                                <div class="fi-sidebar-collapsed-drilldown-panel-header">
                                    <div class="fi-sidebar-collapsed-drilldown-panel-title-ctn">
                                        @if ($detailIcon)
                                            <x-filament::icon
                                                :icon="$detailIcon"
                                                class="fi-sidebar-collapsed-drilldown-panel-icon"
                                            />
                                        @endif

                                        <h3 class="fi-sidebar-collapsed-drilldown-panel-title">
                                            {{ $group->getLabel() }}
                                        </h3>
                                    </div>
                                </div>

                                <ul class="fi-sidebar-collapsed-drilldown-panel-items">
                                    @include('filament.components.sidebar-items', ['collapsible' => false])
                                </ul>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif

            <div
                @if ($isSidebarCollapsibleOnDesktop)
                    x-show="$store.sidebar.isOpen"
                    x-transition:enter="fi-transition-enter"
                    x-transition:enter-start="fi-transition-enter-start"
                    x-transition:enter-end="fi-transition-enter-end"
                @endif
                class="fi-sidebar-drilldown"
            >
                <div
                    x-show="expandedView === 'main'"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 -translate-x-3"
                    x-transition:enter-end="opacity-100 translate-x-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-x-0"
                    x-transition:leave-end="opacity-0 -translate-x-3"
                >
                    <ul class="fi-sidebar-drilldown-ungrouped">
                        @foreach ($navigation as $group)
                            @if (blank($group->getLabel()) && count($group->getItems()) > 0)
                                @include('filament.components.sidebar-items', ['collapsible' => false])
                            @endif
                        @endforeach
                    </ul>

                    @if ($hasUngroupedNavigationItems && $hasGroupedNavigationItems)
                        <div aria-hidden="true" class="fi-sidebar-nav-section-divider fi-sidebar-drilldown-divider"></div>
                    @endif

                    <ul class="fi-sidebar-drilldown-groups">
                        @foreach ($navigation as $group)
                            @if (filled($group->getLabel()) && count($group->getItems()) > 0)
                                @php
                                    $groupButtonIcon = $group->getIcon() ?? collect($group->getItems())->first()?->getIcon();
                                @endphp

                                <li
                                    data-group-label="{{ $group->getLabel() }}"
                                    @class([
                                        'fi-sidebar-drilldown-group',
                                        'fi-active' => $group->isActive(),
                                    ])
                                >
                                    <button
                                        type="button"
                                        x-on:click="goToGroup(@js($group->getLabel()))"
                                        class="fi-sidebar-drilldown-group-btn"
                                    >
                                        @if ($groupButtonIcon)
                                            <x-filament::icon
                                                :icon="$groupButtonIcon"
                                                class="fi-sidebar-drilldown-group-icon"
                                            />
                                        @endif

                                        <span class="fi-sidebar-drilldown-group-label">
                                            {{ $group->getLabel() }}
                                        </span>

                                        <x-filament::icon
                                            :icon="$isRtl ? 'heroicon-m-chevron-left' : 'heroicon-m-chevron-right'"
                                            class="fi-sidebar-drilldown-chevron"
                                        />
                                    </button>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </div>

                <div
                    x-show="expandedView === 'detail'"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-x-3"
                    x-transition:enter-end="opacity-100 translate-x-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-x-0"
                    x-transition:leave-end="opacity-0 translate-x-3"
                >
                    <button
                        type="button"
                        x-on:click="goBack()"
                        class="fi-sidebar-drilldown-back-btn"
                    >
                        <x-filament::icon
                            :icon="$isRtl ? 'heroicon-m-chevron-right' : 'heroicon-m-chevron-left'"
                            class="fi-sidebar-drilldown-back-icon"
                        />

                        <span>{{ __('Voltar') }}</span>
                    </button>

                    @foreach ($navigation as $group)
                        @if (filled($group->getLabel()) && count($group->getItems()) > 0)
                            <div
                                x-show="activeGroup === @js($group->getLabel())"
                                x-cloak
                                class="fi-sidebar-drilldown-detail-panel"
                            >
                                @php
                                    $detailIcon = $group->getIcon() ?? collect($group->getItems())->first()?->getIcon();
                                @endphp

                                <div class="fi-sidebar-drilldown-detail-header">
                                    @if ($detailIcon)
                                        <x-filament::icon
                                            :icon="$detailIcon"
                                            class="fi-sidebar-drilldown-detail-icon"
                                        />
                                    @endif

                                    <h3 class="fi-sidebar-drilldown-detail-title">
                                        {{ $group->getLabel() }}
                                    </h3>
                                </div>

                                <div class="fi-sidebar-drilldown-detail-divider"></div>

                                <ul class="fi-sidebar-drilldown-detail-items">
                                    @include('filament.components.sidebar-items', ['collapsible' => false])
                                </ul>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>

            {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::SIDEBAR_NAV_END) }}
        </nav>

        @php
            $isAuthenticated = filament()->auth()->check();
            $hasDatabaseNotificationsInSidebar = filament()->hasDatabaseNotifications() && filament()->getDatabaseNotificationsPosition() === \Filament\Enums\DatabaseNotificationsPosition::Sidebar;
            $hasUserMenuInSidebar = filament()->hasUserMenu() && filament()->getUserMenuPosition() === \Filament\Enums\UserMenuPosition::Sidebar;
            $shouldRenderFooter = $isAuthenticated && ($hasDatabaseNotificationsInSidebar || $hasUserMenuInSidebar);
        @endphp

        @if ($shouldRenderFooter)
            <div class="fi-sidebar-footer">
                @if ($hasDatabaseNotificationsInSidebar)
                    @livewire(filament()->getDatabaseNotificationsLivewireComponent(), [
                        'lazy' => filament()->hasLazyLoadedDatabaseNotifications(),
                    ])
                @endif

                @if ($hasUserMenuInSidebar)
                    <x-filament-panels::user-menu />
                @endif
            </div>
        @endif

        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::SIDEBAR_FOOTER) }}
    </div>
    {{-- format-ignore-end --}}

    <x-filament-actions::modals />
</div>
