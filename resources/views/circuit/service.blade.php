@extends('layouts.master')

@section('title')
{{ __(auth()->user()->specialServiceLabel() ? 'Mes Courriers' : 'Courriers du Service') }}
@endsection

@section('content')

@if(session('success'))
<div id="successOverlay" style="position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:2000; display:flex; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:12px; padding:32px; width:90%; max-width:380px; text-align:center; box-shadow:0 10px 30px rgba(0,0,0,0.2);">
        <div style="margin:0 auto 16px; width:64px; height:64px; border-radius:50%; border:3px solid #28a745; display:flex; align-items:center; justify-content:center;">
            <span style="color:#28a745; font-size:32px;">&#10003;</span>
        </div>
        <p style="color:#333; margin-bottom:20px;">{{ session('success') }}</p>
        <button id="closeSuccessService" class="btn btn-info" style="width:100%;" title="{{ __('OK') }}" aria-label="{{ __('OK') }}"><i class="fas fa-check"></i></button>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var closeBtn = document.getElementById('closeSuccessService');
    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            document.getElementById('successOverlay').style.display = 'none';
        });
    }
});
</script>
@endif

@if($errors->any())
<div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

@include('partials.filtres-actifs', ['route' => 'circuit.service.index'])

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h4 class="card-title mb-0" style="font-weight: 700; color: #212529;">
                    {{ __(auth()->user()->specialServiceLabel() ? 'Mes Courriers' : 'Courriers du Service') }}
                </h4>
                <form method="GET" action="{{ route('circuit.service.index') }}" class="form-inline">
                        @foreach(request()->only(\App\Models\Tabdepot::FILTRES_TABLEAU_DE_BORD) as $cle => $valeur)<input type="hidden" name="{{ $cle }}" value="{{ $valeur }}">@endforeach

                    <select name="statut" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                        <option value="">{{ __('Tous les statuts') }}</option>
                        <option value="traiter" @selected($statut === 'traiter')>{{ __('Traitées') }}</option>
                        <option value="classer" @selected($statut === 'classer')>{{ __('Classées') }}</option>
                        <option value="convoquer" @selected($statut === 'convoquer')>{{ __('Convoquées') }}</option>
                    </select>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="{{ __('Rechercher par code, objet, téléphone...') }}" value="{{ $search }}" style="min-width:220px;">
                    <button type="submit" class="btn btn-primary btn-sm ml-2" title="{{ __('Rechercher') }}" aria-label="{{ __('Rechercher') }}"><i class="fas fa-search"></i></button>
                    @if($search || $statut)
                    <a href="{{ route('circuit.service.index') }}" class="btn btn-outline-secondary btn-sm ml-2" title="{{ __('Réinitialiser') }}">&times;</a>
                    @endif
                </form>
                <a href="{{ route('circuit.service.export', request()->query()) }}" class="btn btn-success btn-sm ml-2" title="{{ __('Exporter en Excel') }}"><i class="fas fa-file-excel"></i></a>
            </div>
        </div>
    </div>
</div>

{{-- Une résolution (Traitée/Classée/Convoquée) ne concerne que les courriers
     déjà traités ; les courriers en cours n'en ont pas encore et n'y
     répondent jamais. On ne montre donc ce tableau que quand aucune
     résolution n'est choisie (la recherche texte, elle, s'y applique et
     reste visible). --}}
@if(! $statut && ! request()->filled('cloture'))
<div class="row" id="en-cours">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title mb-0" style="font-weight: 700; color: #212529;">
                    {{ __(auth()->user()->specialServiceLabel() ? 'Courriers qui vous sont orientés' : 'Courriers orientés vers votre service') }}
                </h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead class="text-primary">
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Origine') }}</th>
                            <th>{{ __('Objet') }}</th>
                            <th>{{ __('Nom') }}</th>
                            <th>{{ __('Téléphone') }}</th>
                            <th>{{ __('Annotations du Maire') }}</th>
                            <th>{{ __('Reçue le') }}</th>
                            <th>{{ __('Action') }}</th>
                        </thead>
                        <tbody>
                            @forelse($demandes as $d)
                            <tr>
                                <td>{{ $d->reference ?: '—' }}</td>
                                <td>@include('partials.origine-badge', ['demande' => $d])</td>
                                <td class="text-truncate" style="max-width:220px;" title="{{ $d->objet }}">{{ $d->objet ?: '—' }}</td>
                                <td class="text-truncate" style="max-width:160px;" title="{{ $d->nom }}">{{ $d->nom ?: '—' }}</td>
                                <td>{{ $d->tel ?: '—' }}</td>
                                <td class="text-truncate" style="max-width:220px;" title="{{ $d->remarque_maire }}">{{ $d->remarque_maire ?: '—' }}</td>
                                <td>{{ $d->updated_at->format('d/m/Y H:i') }}<br>@include('partials.anciennete', ['demande' => $d])</td>
                                <td>
                                    @if($d->piece_jointe)
                                    <a href="{{ route('depot.piece-jointe', $d) }}" target="_blank" class="btn btn-secondary btn-sm" title="{{ __('Voir la pièce jointe') }}"><i class="fas fa-paperclip"></i></a>
                                    @endif
                                    @if($d->pieces_jointes_count)
                                    <a href="{{ route('circuit.historique', $d) }}#documents" class="btn btn-outline-secondary btn-sm" title="{{ $d->pieces_jointes_count }} autre(s) document(s)"><i class="fas fa-copy"></i> {{ $d->pieces_jointes_count }}</a>
                                    @endif
                                    <a href="{{ route('circuit.historique', $d) }}" class="btn btn-info btn-sm" title="{{ __('Voir le détail et l\'historique') }}"><i class="fas fa-history"></i></a>
                                    <button type="button" class="btn btn-success btn-sm" title="{{ __('Traiter') }}" data-toggle="modal" data-target="#resolutionModal"
                                        data-id="{{ $d->id }}" data-resolution="traiter" data-btn-class="btn-success"
                                        data-title="{{ __('Traiter le courrier') }}" data-body="{{ __('Voulez-vous vraiment marquer le courrier :ref comme traité ?', ['ref' => $d->reference ?: '#' . $d->id]) }}" data-confirm-label="{{ __('Oui, traiter') }}">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button type="button" class="btn btn-secondary btn-sm" title="{{ __('Classer') }}" data-toggle="modal" data-target="#resolutionModal"
                                        data-id="{{ $d->id }}" data-resolution="classer" data-btn-class="btn-secondary"
                                        data-title="{{ __('Classer le courrier') }}" data-body="{{ __('Voulez-vous vraiment classer le courrier :ref sans traitement particulier ?', ['ref' => $d->reference ?: '#' . $d->id]) }}" data-confirm-label="{{ __('Oui, classer') }}">
                                        <i class="fas fa-folder"></i>
                                    </button>
                                    <button type="button" class="btn btn-warning btn-sm" title="{{ __('Convoquer') }}" data-toggle="modal" data-target="#resolutionModal"
                                        data-id="{{ $d->id }}" data-resolution="convoquer" data-btn-class="btn-warning"
                                        data-title="{{ __('Convoquer le demandeur') }}" data-body="{{ __('Convoquer le demandeur pour le courrier :ref ?', ['ref' => $d->reference ?: '#' . $d->id]) }}" data-confirm-label="{{ __('Oui, convoquer') }}">
                                        <i class="fas fa-phone"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger btn-sm" title="{{ __('Renvoyer au Cabinet (ne concerne pas votre service)') }}" data-toggle="modal" data-target="#renvoiModal"
                                        data-id="{{ $d->id }}" data-reference="{{ $d->reference ?: '#' . $d->id }}">
                                        <i class="fas fa-undo"></i>
                                    </button>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">{{ __('Aucun courrier pour votre service.') }}</td>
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
@endif

@if(! request()->boolean('retard'))
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title mb-0" style="font-weight: 700; color: #212529;">
                    {{ __('Courriers traités') }}
                </h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead class="text-primary">
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Origine') }}</th>
                            <th>{{ __('Objet') }}</th>
                            <th>{{ __('Nom') }}</th>
                            <th>{{ __('Téléphone') }}</th>
                            <th>{{ __('Résolution') }}</th>
                            <th>{{ __('Traitée le') }}</th>
                            <th>{{ __('Action') }}</th>
                        </thead>
                        <tbody>
                            @forelse($demandesTraitees as $d)
                            <tr>
                                <td>{{ $d->reference ?: '—' }}</td>
                                <td>@include('partials.origine-badge', ['demande' => $d])</td>
                                <td class="text-truncate" style="max-width:220px;" title="{{ $d->objet }}">{{ $d->objet ?: '—' }}</td>
                                <td class="text-truncate" style="max-width:160px;" title="{{ $d->nom }}">{{ $d->nom ?: '—' }}</td>
                                <td>{{ $d->tel ?: '—' }}</td>
                                <td>
                                    @if($d->note_service)
                                        <i class="fas fa-comment-dots text-info" title="{{ $d->note_service }}"></i>
                                    @endif
                                    @if($d->resolution_service === 'traiter')
                                        <span class="badge badge-success">{{ __('Traitée') }}</span>
                                    @elseif($d->resolution_service === 'classer')
                                        <span class="badge badge-secondary">{{ __('Classée') }}</span>
                                    @elseif($d->resolution_service === 'convoquer')
                                        <span class="badge badge-warning">{{ __('Convoquée') }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>{{ $d->updated_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    @if($d->piece_jointe)
                                    <a href="{{ route('depot.piece-jointe', $d) }}" target="_blank" class="btn btn-secondary btn-sm" title="{{ __('Voir la pièce jointe') }}"><i class="fas fa-paperclip"></i></a>
                                    @endif
                                    <a href="{{ route('circuit.historique', $d) }}" class="btn btn-info btn-sm" title="{{ __('Voir l\'historique complet') }}">
                                        <i class="fas fa-history"></i>
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">{{ __('Aucun courrier traité pour le moment.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-center mt-3">
                    {{ $demandesTraitees->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

@endif

@if($enCopie && $enCopie->total() > 0 && ! request()->hasAny(\App\Models\Tabdepot::FILTRES_TABLEAU_DE_BORD))
<div class="row" id="copies">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title mb-0" style="font-weight: 700; color: #212529;">
                    <i class="fas fa-share"></i> {{ __('Reçus en copie, pour information') }}
                </h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead class="text-primary">
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Origine') }}</th>
                            <th>{{ __('Objet') }}</th>
                            <th>{{ __('Où se trouve le courrier') }}</th>
                            <th>{{ __('Reçu le') }}</th>
                            <th>{{ __('Action') }}</th>
                        </thead>
                        <tbody>
                            @foreach($enCopie as $d)
                            <tr>
                                <td>{{ $d->reference ?: '—' }}</td>
                                <td>@include('partials.origine-badge', ['demande' => $d])</td>
                                <td class="text-truncate" style="max-width:260px;" title="{{ $d->objet }}">{{ $d->objet ?: '—' }}</td>
                                <td><span class="badge {{ \App\Models\Tabdepot::circuitStepBadgeClass($d->statut_circuit) }}">{{ $d->statutLabelAffiche() }}</span></td>
                                <td>{{ $d->created_at->format('d/m/Y') }}</td>
                                <td>
                                    <a href="{{ route('circuit.historique', $d) }}" class="btn btn-info btn-sm" title="{{ __('Consulter le courrier') }}"><i class="fas fa-eye"></i></a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-center mt-3">
                    {{ $enCopie->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endif

<!-- Modal Traiter/Classer/Convoquer -->
<div class="modal fade" id="resolutionModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-notify modal-lg modal-right modal-success" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="resolutionModalTitle">{{ __('Confirmer') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="resolutionForm" method="POST" action="" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="resolution" id="resolutionValue" value="">
                <div class="modal-body">
                    <p id="resolutionModalBody"></p>
                    <div class="form-group">
                        <label for="note_service">{{ __('Suite donnée') }} <small class="text-muted">{{ __('(ce qui a été fait, réponse apportée... — conseillé)') }}</small></label>
                        <textarea name="note_service" id="note_service" class="form-control" rows="3" maxlength="2000" placeholder="{{ __('Ex : attestation délivrée au demandeur le 02/12 ; dossier transmis au service technique...') }}">{{ old('note_service') }}</textarea>
                    </div>
                    <div class="form-group">
                        <label for="reponses">{{ __('Réponse / documents joints') }} <small class="text-muted">{{ __('(optionnel, plusieurs possibles)') }}</small></label>
                        <input type="file" name="reponses[]" id="reponses" class="form-control-file" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
                        <small class="text-muted">{{ __('JPG, PNG, PDF ou Word — 10 Mo maximum par fichier.') }}</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-warning" data-dismiss="modal" title="{{ __('Annuler') }}"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
                    <button type="submit" class="btn btn-success" id="resolutionModalConfirm" title="{{ __('Confirmer') }}"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Renvoyer au Cabinet (erreur d'orientation) -->
<div class="modal fade" id="renvoiModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Renvoyer le courrier') }} <span id="renvoiReference"></span> {{ __('au Cabinet') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="renvoiForm" method="POST" action="">
                @csrf
                <div class="modal-body">
                    <p class="text-muted">{{ __('À utiliser quand ce courrier ne concerne pas votre service : le Cabinet le réorientera.') }}</p>
                    <div class="form-group">
                        <label for="renvoiMotif">{{ __('Motif') }} <span class="text-danger">*</span></label>
                        <textarea name="motif" id="renvoiMotif" class="form-control" rows="3" maxlength="1000" required placeholder="{{ __('Ex : concerne le Service Foncier, pas notre service.') }}">{{ old('motif') }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal" title="{{ __('Annuler') }}" aria-label="{{ __('Annuler') }}"><i class="fas fa-times"></i></button>
                    <button type="submit" class="btn btn-danger" title="{{ __('Renvoyer au Cabinet') }}" aria-label="{{ __('Renvoyer au Cabinet') }}"><i class="fas fa-undo"></i></button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
$('#renvoiModal').on('show.bs.modal', function (event) {
    var button = $(event.relatedTarget);
    $('#renvoiForm').attr('action', '{{ url('/circuit') }}/' + button.data('id') + '/renvoyer-cabinet');
    $('#renvoiReference').text(button.data('reference'));
});

$('#resolutionModal').on('show.bs.modal', function (event) {
    var button = $(event.relatedTarget);
    var id = button.data('id');
    $('#resolutionForm').attr('action', '{{ url('/circuit') }}/' + id + '/cloturer');
    $('#resolutionValue').val(button.data('resolution'));
    $('#resolutionModalTitle').text(button.data('title'));
    $('#resolutionModalBody').text(button.data('body'));
    var confirmBtn = document.getElementById('resolutionModalConfirm');
    confirmBtn.title = button.data('confirm-label');
    confirmBtn.setAttribute('aria-label', button.data('confirm-label'));
    confirmBtn.className = 'btn ' + button.data('btn-class');
    $('#note_service').val('');
    $('#reponses').val('');
});
</script>
@endsection
