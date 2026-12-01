@extends('layouts.master')

@section('title')
{{ __('Suivi des Courriers') }}
@endsection

@section('content')

@include('partials.filtres-actifs', ['route' => 'circuit.suivi'])

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h4 class="card-title mb-0" style="font-weight: 700; color: #212529;">
                    {{ __('Suivi des Courriers') }}
                </h4>
                <form method="GET" action="{{ route('circuit.suivi') }}" class="form-inline">
                        @foreach(request()->only(\App\Models\Tabdepot::FILTRES_TABLEAU_DE_BORD) as $cle => $valeur)<input type="hidden" name="{{ $cle }}" value="{{ $valeur }}">@endforeach

                    <select name="statut" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        <option value="fatou" @selected($statut === 'fatou')>{{ __(\App\Models\Tabdepot::circuitStepLabel('fatou')) }}</option>
                        <option value="service" @selected($statut === 'service')>{{ __('Chez un service') }}</option>
                        <option value="maire_adjoint" @selected($statut === 'maire_adjoint')>{{ __('Chez l\'Adjoint au Maire') }}</option>
                        <option value="conseiller" @selected($statut === 'conseiller')>{{ __('Chez le Conseiller') }}</option>
                        <option value="externe" @selected($statut === 'externe')>{{ __('Transmise (autorité externe ou autre)') }}</option>
                        <option value="en_cours" @selected($statut === 'en_cours')>{{ __('En cours (non clôturés)') }}</option>
                        <option value="cloture" @selected($statut === 'cloture')>{{ __('Clôturée') }}</option>
                    </select>
                    <div class="input-group input-group-sm">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="fas fa-barcode"></i></span>
                        </div>
                        <input type="text" name="search" id="scan_search" class="form-control" placeholder="{{ __('Scannez le code-barres, ou tapez le code, l\'objet, le téléphone...') }}" value="{{ $search }}" autofocus autocomplete="off">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm ml-2" title="{{ __('Rechercher') }}" aria-label="{{ __('Rechercher') }}"><i class="fas fa-search"></i></button>
                </form>
                <a href="{{ route('circuit.suivi.export', request()->query()) }}" class="btn btn-success btn-sm ml-2" title="{{ __('Exporter en Excel') }}"><i class="fas fa-file-excel"></i></a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead class="text-primary">
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Origine') }}</th>
                            <th>{{ __('Objet') }}</th>
                            <th>{{ __('Où se trouve le courrier ?') }}</th>
                            {{-- Réservées au Cabinet / admin complet : l'Accueil n'a besoin
                                 que de savoir où se trouve le courrier. --}}
                            @if($voirAnnotations)
                            <th>{{ __('Annotations du Maire') }}</th>
                            @endif
                            <th>{{ __('Enregistré par') }}</th>
                            <th>{{ __('Dernière mise à jour') }}</th>
                            <th>{{ __('Action') }}</th>
                        </thead>
                        <tbody>
                            @forelse($demandes as $d)
                            <tr>
                                <td>{{ $d->reference ?: '—' }}</td>
                                <td>@include('partials.origine-badge', ['demande' => $d])</td>
                                <td class="text-truncate" style="max-width:220px;" title="{{ $d->objet }}">{{ $d->objet ?: '—' }}</td>
                                <td>
                                    <span class="badge {{ \App\Models\Tabdepot::circuitStepBadgeClass($d->statut_circuit) }}">{{ $d->statutLabelAffiche() }}</span>
                                    <br>@include('partials.anciennete', ['demande' => $d])
                                </td>
                                @if($voirAnnotations)
                                <td class="text-truncate" style="max-width:220px;" title="{{ $d->remarque_maire }}">{{ $d->remarque_maire ?: '—' }}</td>
                                @endif
                                <td>{{ $d->agentAccueil() ?: '—' }}</td>
                                <td>{{ $d->updated_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    <a href="{{ route('circuit.historique', $d) }}" class="btn btn-info btn-sm" title="{{ __('Voir l\'historique complet') }}">
                                        <i class="fas fa-history"></i>
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="{{ $voirAnnotations ? 8 : 7 }}" class="text-center text-muted">{{ __('Aucun courrier engagé dans le circuit pour le moment.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-center mt-3">
                    {{ $demandes->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var input = document.getElementById('scan_search');
    if (input) {
        input.focus();
        input.select();
    }
});
</script>

@endsection
