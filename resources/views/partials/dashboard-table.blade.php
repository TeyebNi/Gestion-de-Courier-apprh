{{-- Liste de courriers du tableau de bord ; chaque ligne ouvre le courrier.
     $mode : depot (derniers dépôts), file (attente Cabinet), priorite (les
     plus anciens chez un destinataire), activite (dernières mises à jour). --}}
@php $user = auth()->user(); @endphp
<div class="table-responsive">
    <table class="table dash-table">
        <thead>
            <tr>
                <th>{{ __('Code') }}</th>
                <th>{{ __('Objet') }}</th>
                @if(in_array($mode, ['depot', 'file', 'priorite'], true))<th>{{ __('Origine') }}</th>@endif
                @if(in_array($mode, ['depot', 'activite'], true))<th>{{ __('Statut') }}</th>@endif
                @if(in_array($mode, ['file', 'priorite'], true))<th>{{ __('Attente') }}</th>@endif
                <th>{{ $mode === 'activite' ? __('Dernière mise à jour') : __('Enregistrée le') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $d)
            @php $lien = $d->consultablePar($user) ? route('circuit.historique', $d) : null; @endphp
            <tr @if($lien) data-href="{{ $lien }}" class="is-link" @endif>
                <td class="dash-code">
                    @if($lien)<a href="{{ $lien }}">{{ $d->reference ?: '—' }}</a>@else{{ $d->reference ?: '—' }}@endif
                </td>
                <td class="text-truncate" style="max-width:260px;" title="{{ $d->objet }}">{{ $d->objet ?: '—' }}</td>
                @if(in_array($mode, ['depot', 'file', 'priorite'], true))
                <td>@include('partials.origine-badge', ['demande' => $d])</td>
                @endif
                @if(in_array($mode, ['depot', 'activite'], true))
                <td>
                    <span class="badge {{ \App\Models\Tabdepot::circuitStepBadgeClass($d->statut_circuit) }}">{{ $d->statutLabelAffiche() }}</span>
                </td>
                @endif
                @if(in_array($mode, ['file', 'priorite'], true))
                <td>@include('partials.anciennete', ['demande' => $d])</td>
                @endif
                <td class="dash-muted">{{ ($mode === 'activite' ? $d->updated_at : $d->created_at)->format('d/m/Y H:i') }}</td>
            </tr>
            @empty
            <tr><td colspan="6" class="dash-empty">{{ __($vide) }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
