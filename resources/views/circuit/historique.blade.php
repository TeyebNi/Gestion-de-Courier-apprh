@extends('layouts.master')

@section('title')
Historique du Courrier
@endsection

@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h4 class="card-title mb-0" style="font-weight: 700; color: #212529;">
                    Courrier {{ $tabdepot->reference ?: '#' . $tabdepot->id }}
                    <span class="badge {{ \App\Models\Tabdepot::circuitStepBadgeClass($tabdepot->statut_circuit) }} ml-2">{{ $tabdepot->statutLabel() }}</span>
                </h4>
                @if(auth()->user()->canAccessSuivi())
                <a href="{{ route('circuit.suivi') }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> Retour au suivi
                </a>
                @elseif(auth()->user()->canAccessCabinet())
                <a href="{{ route('circuit.fatou.index') }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> Retour au Cabinet
                </a>
                @else
                <a href="{{ route('circuit.service.index') }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> Retour à vos courriers
                </a>
                @endif
            </div>
            <div class="card-body">

                <h5 class="mb-3">Détails du courrier</h5>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">Objet</small>
                        <strong>{{ $tabdepot->objet ?: '—' }}</strong>
                    </div>
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">Origine</small>
                        <strong>
                            @if($tabdepot->origine === 'interne')
                                Interne @if($tabdepot->origine_detail) — {{ $tabdepot->origine_detail }} @endif
                            @elseif($tabdepot->origine === 'externe')
                                Externe
                            @else
                                —
                            @endif
                        </strong>
                    </div>
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">Date de réception</small>
                        <strong>{{ $tabdepot->daterecpFormatted() }}</strong>
                    </div>
                    @php
                        // Accueil : où se trouve le courrier, pas ce qu'a annoté le Maire.
                        $voirAnnotations = $tabdepot->annotationsVisiblesPar(auth()->user());
                    @endphp
                    @if($voirAnnotations && $tabdepot->remarque_maire)
                    <div class="col-md-8 mb-3">
                        <small class="text-muted d-block">Annotations du Maire</small>
                        <strong>{{ $tabdepot->remarque_maire }}</strong>
                    </div>
                    @endif
                    @if($tabdepot->service_assigne)
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">Destinataire</small>
                        <strong>{{ $tabdepot->destinataireLabel() }}</strong>
                    </div>
                    @endif
                </div>

                @if($tabdepot->piece_jointe)
                <p>
                    <a href="{{ route('depot.piece-jointe', $tabdepot) }}" target="_blank" class="btn btn-info btn-sm">
                        <i class="fas fa-paperclip"></i> Voir le document original (scan)
                    </a>
                </p>
                @endif

                <hr>

                <h5 class="mt-4 mb-3">Historique des transferts</h5>
                <ul class="list-group timeline-list">
                    @forelse($historiques as $h)
                    <li class="list-group-item d-flex align-items-start">
                        <span class="badge {{ \App\Models\Tabdepot::circuitStepBadgeClass($h->vers_statut) }} timeline-dot" title="{{ \App\Models\Tabdepot::circuitStepLabel($h->vers_statut) }}">
                            <i class="fas fa-circle"></i>
                        </span>
                        <span>
                            <strong>{{ $h->created_at->format('d/m/Y H:i') }}</strong>
                            — {{ $h->de_statut && $h->de_statut !== $h->vers_statut ? \App\Models\Tabdepot::circuitStepLabel($h->de_statut) . ' → ' : '' }}{{ \App\Models\Tabdepot::circuitStepLabel($h->vers_statut) }}
                            @if($h->user)
                                <span class="text-muted">(par {{ $h->user->name }})</span>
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
                    <li class="list-group-item text-muted">Aucun historique pour le moment.</li>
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
