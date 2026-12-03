@php
    $audit = $getRecord();
    $rows = \App\Support\Auditing\AuditValuePresenter::comparison($audit->old_values ?? [], $audit->new_values ?? [], $audit->auditable_type);
@endphp
@forelse (collect($rows)->groupBy('group') as $group => $changes)
    <div class="audit-changes">
        @if ($group !== '')<h3>{{ $group }}</h3>@endif
        <table>
            <thead><tr><th>Campo</th><th>Antes</th><th>Depois</th></tr></thead>
            <tbody>
                @foreach ($changes as $change)
                    <tr>
                        <th scope="row">{{ $change['label'] }}</th>
                        @foreach (['before' => 'Antes', 'after' => 'Depois'] as $side => $label)
                            <td data-label="{{ $label }}">@if (in_array($change['key'], ['cor', 'cor_hex'], true) && preg_match('/^#[a-f0-9]{6}$/i', $change[$side]))<span class="audit-color" aria-hidden="true" style="background-color: {{ $change[$side] }}"></span>@endif{{ $change[$side] }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@empty
    <p>Este evento não tem diferenças de campos disponíveis para consulta.</p>
@endforelse
