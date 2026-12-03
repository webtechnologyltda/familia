<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div class="profile-sessions">
        <p class="profile-sessions-intro">{{ __('filament-breezy::default.profile.browser_sessions.content') }}</p>
        @if ($data)
            <ul class="profile-sessions-list" aria-label="Sessões ativas">
                @foreach ($data as $session)
                    <li>
                        <div class="profile-session-device">
                            <span class="profile-session-icon" aria-hidden="true">
                                <x-filament::icon :icon="$session->device['desktop'] ? 'heroicon-o-computer-desktop' : 'heroicon-o-device-phone-mobile'" />
                            </span>
                            <div>
                                <strong>{{ $session->device['browser'] ?: 'Navegador desconhecido' }}</strong>
                                <span>{{ $session->device['platform'] ?: 'Sistema desconhecido' }}</span>
                                @if ($session->is_current_device)
                                    <x-filament::badge color="success">{{ __('filament-breezy::default.profile.browser_sessions.device') }}</x-filament::badge>
                                @endif
                            </div>
                        </div>
                        <dl class="profile-session-details">
                            <div><dt>Endereço IP</dt><dd>{{ $session->ip_address ?: 'Não informado' }}</dd></div>
                            <div><dt>{{ __('filament-breezy::default.profile.browser_sessions.last_active') }}</dt><dd>{{ $session->last_active }}</dd></div>
                        </dl>
                    </li>
                @endforeach
            </ul>
        @else
            <p>Nenhuma sessão disponível para exibição.</p>
        @endif
    </div>
</x-dynamic-component>
