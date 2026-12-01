@extends('layouts.master')

@section('title')
{{ __('Historique du Courrier') }}
@endsection

@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h4 class="card-title mb-0" style="font-weight: 700; color: #212529;">
                    {{ __('Courrier') }} {{ $tabdepot->reference ?: '#' . $tabdepot->id }}
                    <span class="badge {{ \App\Models\Tabdepot::circuitStepBadgeClass($tabdepot->statut_circuit) }} ml-2">{{ $tabdepot->statutLabelAffiche() }}</span>
                </h4>
                @if(auth()->user()->canAccessSuivi())
                <a href="{{ route('circuit.suivi') }}" class="btn btn-secondary btn-sm" title="{{ __('Retour au suivi') }}" aria-label="{{ __('Retour au suivi') }}"><i class="fas fa-arrow-left"></i></a>
                @elseif(auth()->user()->canAccessCabinet())
                <a href="{{ route('circuit.fatou.index') }}" class="btn btn-secondary btn-sm" title="{{ __('Retour au Cabinet') }}" aria-label="{{ __('Retour au Cabinet') }}"><i class="fas fa-arrow-left"></i></a>
                @else
                <a href="{{ route('circuit.service.index') }}" class="btn btn-secondary btn-sm" title="{{ __('Retour à vos courriers') }}" aria-label="{{ __('Retour à vos courriers') }}"><i class="fas fa-arrow-left"></i></a>
                @endif
            </div>
            <div class="card-body">

                <h5 class="mb-3">{{ __('Détails du courrier') }}</h5>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">{{ __('Objet') }}</small>
                        <strong>{{ $tabdepot->objet ?: '—' }}</strong>
                    </div>
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">{{ __('Origine') }}</small>
                        <strong>
                            @if($tabdepot->origine === 'interne')
                                {{ __('Interne') }} @if($tabdepot->origine_detail) — {{ $tabdepot->origine_detail }} @endif
                            @elseif($tabdepot->origine === 'externe')
                                {{ __('Externe') }}
                            @else
                                —
                            @endif
                        </strong>
                    </div>
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">{{ __('Date de réception') }}</small>
                        <strong>{{ $tabdepot->daterecpFormatted() }}</strong>
                    </div>
                    @php
                        // Accueil : où se trouve le courrier, pas ce qu'a annoté le Maire.
                        $voirAnnotations = $tabdepot->annotationsVisiblesPar(auth()->user());
                    @endphp
                    @if($voirAnnotations && $tabdepot->remarque_maire)
                    <div class="col-md-8 mb-3">
                        <small class="text-muted d-block">{{ __('Annotations du Maire') }}</small>
                        <strong>{{ $tabdepot->remarque_maire }}</strong>
                    </div>
                    @endif
                    @if($tabdepot->service_assigne)
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">{{ __('Destinataire') }}</small>
                        <strong>{{ $tabdepot->destinataireLabelAffiche() }}</strong>
                    </div>
                    @endif
                </div>

                @if($tabdepot->statut_circuit === 'cloture' && ($tabdepot->note_service || $tabdepot->cloture_le))
                <div class="alert alert-light border mb-3">
                    <i class="fas fa-flag-checkered text-success"></i>
                    <strong>{{ __('Suite donnée') }}</strong>
                    @if($tabdepot->cloture_le)<small class="text-muted">— le {{ $tabdepot->cloture_le->format('d/m/Y H:i') }}</small>@endif
                    <div class="mt-1">{{ $tabdepot->note_service ?: 'Aucune note saisie.' }}</div>
                </div>
                @endif

                @if($tabdepot->copies->isNotEmpty())
                <p class="mb-3">
                    <small class="text-muted d-block">{{ __('En copie pour information') }}</small>
                    @foreach($tabdepot->copies as $copie)
                        <span class="badge badge-light border"><i class="fas fa-share"></i> {{ \App\Models\Tabdepot::traduireDestinataire($filesDeCopie[$copie->destinataire]['label'] ?? $copie->destinataire) }}</span>
                    @endforeach
                </p>
                @endif

                @php
                    $peutRetirer = auth()->user()->canAccessDepot() && ($tabdepot->statut_circuit ?? 'accueil') === 'accueil';
                @endphp
                <div id="documents">
                    @if($tabdepot->piece_jointe || $tabdepot->piecesJointes->isNotEmpty())
                    <small class="text-muted d-block mb-1">{{ __('Documents') }}</small>
                    <ul class="list-unstyled mb-3">
                        @if($tabdepot->piece_jointe)
                        <li class="mb-1">
                            <a href="{{ route('depot.piece-jointe', $tabdepot) }}" target="_blank" class="btn btn-info btn-sm" title="{{ __('Voir le document original (scan)') }}" aria-label="{{ __('Voir le document original (scan)') }}"><i class="fas fa-paperclip"></i></a>
                            {{ __('Document original (scan)') }}
                        </li>
                        @endif
                        @foreach($tabdepot->piecesJointes as $piece)
                        <li class="mb-1">
                            <a href="{{ route('pieces-jointes.show', $piece) }}" target="_blank" class="btn btn-{{ $piece->categorie === 'reponse' ? 'success' : 'info' }} btn-sm" title="Ouvrir {{ $piece->nom_original }}" aria-label="Ouvrir {{ $piece->nom_original }}"><i class="fas {{ $piece->icone() }}"></i></a>
                            <span class="badge {{ $piece->categorie === 'reponse' ? 'badge-success' : 'badge-secondary' }}">{{ __($piece->categorieLabel()) }}</span>
                            {{ $piece->nom_original }}
                            @if($peutRetirer && $piece->categorie === 'original')
                            <form action="{{ route('pieces-jointes.destroy', $piece) }}" method="POST" style="display:inline;" onsubmit="return confirm({{ json_encode(__('Retirer ce document ?')) }});">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm" title="{{ __('Retirer ce document') }}" aria-label="{{ __('Retirer ce document') }}"><i class="fas fa-times"></i></button>
                            </form>
                            @endif
                        </li>
                        @endforeach
                    </ul>
                    @endif
                </div>

                @if($tabdepot->reponsesDepart->isNotEmpty())
                <small class="text-muted d-block mb-1">{{ __('Courriers départ envoyés en réponse') }}</small>
                <ul class="list-unstyled mb-3">
                    @foreach($tabdepot->reponsesDepart as $depart)
                    <li><i class="fas fa-paper-plane text-primary"></i> <strong>{{ $depart->reference }}</strong> — {{ $depart->date_envoi->format('d/m/Y') }} — à {{ $depart->destinataire }} : {{ $depart->objet }}</li>
                    @endforeach
                </ul>
                @endif

                <hr>

                <h5 class="mt-4 mb-3">{{ __('Historique des transferts') }}</h5>
                <ul class="list-group timeline-list">
                    @forelse($historiques as $h)
                    <li class="list-group-item d-flex align-items-start">
                        <span class="badge {{ \App\Models\Tabdepot::circuitStepBadgeClass($h->vers_statut) }} timeline-dot" title="{{ __(\App\Models\Tabdepot::circuitStepLabel($h->vers_statut)) }}">
                            <i class="fas fa-circle"></i>
                        </span>
                        <span>
                            <strong>{{ $h->created_at->format('d/m/Y H:i') }}</strong>
                            — {{ $h->de_statut && $h->de_statut !== $h->vers_statut ? __(\App\Models\Tabdepot::circuitStepLabel($h->de_statut)) . ' → ' : '' }}{{ __(\App\Models\Tabdepot::circuitStepLabel($h->vers_statut)) }}
                            @if($h->user)
                                <span class="text-muted">({{ __('par :name', ['name' => $h->user->name]) }})</span>
                            @endif
                            @php
                                $commentaire = $voirAnnotations ? $h->commentaire : $h->commentaireSansAnnotations();
                            @endphp
                            @if($commentaire)
                                <br><small class="text-muted">{{ $commentaire }}</small>
                            @endif
                        </span>
                    </li>
                    @empty
                    <li class="list-group-item text-muted">{{ __('Aucun historique pour le moment.') }}</li>
                    @endforelse
                </ul>
                <div class="d-flex justify-content-center mt-3">
                    {{ $historiques->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .timeline-dot {
        border-radius: 50%;
        width: 12px;
        height: 12px;
        min-width: 12px;
        padding: 0;
        margin-top: 5px;
        margin-right: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .timeline-dot i { font-size: 8px; }
</style>

@endsection
