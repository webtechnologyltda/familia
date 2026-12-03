@php
    $audit = $getRecord();
    $actor = \App\Support\Auditing\AuditPresenter::actorName($audit);
@endphp
<div class="audit-actor">
    <x-filament::icon icon="heroicon-o-user-circle" />
    <div>
        <strong>{{ $actor }}</strong>
        @if ($email = \App\Support\Auditing\AuditPresenter::actorEmail($audit))<p>{{ $email }}</p>@endif
        @if ($audit->impersonate_id)
            <p>Acesso em nome desta conta por {{ \App\Support\Auditing\AuditPresenter::impersonatorName($audit) ?? 'usuário indisponível' }}.</p>
        @endif
    </div>
</div>
