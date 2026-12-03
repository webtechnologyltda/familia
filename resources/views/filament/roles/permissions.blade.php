@php
    $groups = \App\Support\Permissions\PermissionCatalog::groups();
    $readOnly = $isDisabled();
    $role = $getRecord();
    $legacy = $role && ! $role->isSuperAdministrator()
        ? $role->permissions->pluck('name')->diff(\App\Support\Permissions\PermissionCatalog::names())->sort()
        : collect();
@endphp
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div class="access-editor" x-data="{
        selected: $wire.entangle(@js($getStatePath())),
        search: '',
        normalize(value) { return value.toLocaleLowerCase('pt-BR').normalize('NFD').replace(/[\u0300-\u036f]/g, '') },
        matches(text) { return this.normalize(text).includes(this.normalize(this.search.trim())) },
        selectGroup(names, add) {
            this.selected = add ? [...new Set([...this.selected, ...names])] : this.selected.filter(name => !names.includes(name))
        }
    }">
        <div class="access-search">
            <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                <x-filament::input type="search" x-model="search" aria-label="Buscar permissões" placeholder="Buscar por área ou permissão" />
            </x-filament::input.wrapper>
            <span aria-live="polite"><b x-text="selected.length"></b> selecionadas</span>
        </div>
        @if ($legacy->isNotEmpty())
            <details class="access-legacy">
                <summary>Permissões anteriores preservadas ({{ $legacy->count() }})</summary>
                <ul>@foreach ($legacy as $permission)<li>{{ $permission }}</li>@endforeach</ul>
            </details>
        @endif
        @foreach ($groups as $area => $options)
            @php($names = array_keys($options))
            <section class="access-group" x-data="{ expanded: false, terms: @js(collect($options)->map(fn ($label, $name) => $area.' '.$label.' '.$name)->values()) }"
                x-show="terms.some(term => matches(term))">
                <button class="access-heading" type="button" @click="expanded = !expanded" :aria-expanded="expanded || !!search.trim()">
                    <strong>{{ $area }}</strong>
                    <span><b x-text="selected.filter(name => @js($names).includes(name)).length"></b> / {{ count($options) }}</span>
                    <x-heroicon-o-chevron-down aria-hidden="true" />
                </button>
                <div x-cloak x-show="expanded || search.trim()" class="access-options">
                    @unless ($readOnly)
                        <div class="access-group-actions">
                            <button type="button" @click="selectGroup(@js($names), true)">Marcar área</button>
                            <button type="button" @click="selectGroup(@js($names), false)">Desmarcar área</button>
                        </div>
                    @endunless
                    @foreach ($options as $name => $label)
                        <label x-show="matches(@js($area.' '.$label.' '.$name))">
                            <input type="checkbox" class="fi-checkbox-input" x-model="selected" value="{{ $name }}" @disabled($readOnly)>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                    @if ($area === 'Relatórios')
                        <small>Enfermagem também requer acesso às informações de saúde. Relatórios financeiros exigem acesso à lista de lançamentos.</small>
                    @endif
                </div>
            </section>
        @endforeach
        <p x-cloak x-show="search.trim() && !@js(collect($groups)->flatMap(fn ($options, $area) => collect($options)->map(fn ($label, $name) => $area.' '.$label.' '.$name)->values())->values()).some(term => matches(term))">Nenhuma permissão encontrada.</p>
    </div>
</x-dynamic-component>
