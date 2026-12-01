@extends('layouts.master')

@section('title')
{{ __('Courrier Départ') }}
@endsection

@section('content')

@if(session('success'))
<div class="alert alert-success"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
@endif
@if($errors->any())
<div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h4 class="card-title mb-0" style="font-weight: 700; color: #212529;">
                    {{ __('Registre du Courrier Départ') }}
                    <button class="btn btn-primary btn-sm ml-2" data-toggle="modal" data-target="#departModal" data-mode="create" title="{{ __('Nouveau courrier départ') }}" aria-label="{{ __('Nouveau courrier départ') }}"><i class="fas fa-plus"></i></button>
                </h4>
                <div class="d-flex align-items-center flex-wrap">
                    <form method="GET" action="{{ route('depart.index') }}" class="form-inline mr-2">
                        <input type="month" name="mois" class="form-control form-control-sm mr-2" value="{{ $mois }}" title="{{ __('Filtrer par mois') }}" onchange="this.form.submit()">
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="{{ __('Code, objet, destinataire...') }}" value="{{ $search }}" style="min-width:220px;">
                        <button type="submit" class="btn btn-primary btn-sm ml-2" title="{{ __('Rechercher') }}" aria-label="{{ __('Rechercher') }}"><i class="fas fa-search"></i></button>
                        @if($search || $mois)
                        <a href="{{ route('depart.index') }}" class="btn btn-outline-secondary btn-sm ml-2" title="{{ __('Réinitialiser') }}">&times;</a>
                        @endif
                    </form>
                    <a href="{{ route('depart.export', ['search' => $search, 'mois' => $mois]) }}" class="btn btn-success btn-sm" title="{{ __('Exporter en Excel') }}"><i class="fas fa-file-excel"></i></a>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead class="text-primary">
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Date d\'envoi') }}</th>
                            <th>{{ __('Destinataire') }}</th>
                            <th>{{ __('Objet') }}</th>
                            <th>{{ __('Service émetteur') }}</th>
                            <th>{{ __('Envoi') }}</th>
                            <th>{{ __('En réponse à') }}</th>
                            <th class="text-right">{{ __('Action') }}</th>
                        </thead>
                        <tbody>
                            @forelse($departs as $d)
                            <tr>
                                <td><strong>{{ $d->reference }}</strong></td>
                                <td>{{ $d->date_envoi->format('d/m/Y') }}</td>
                                <td class="text-truncate" style="max-width:180px;" title="{{ $d->destinataire }}">{{ $d->destinataire }}</td>
                                <td class="text-truncate" style="max-width:240px;" title="{{ $d->objet }}">{{ $d->objet }}</td>
                                <td>{{ $d->expediteur ?: '—' }}</td>
                                <td>{{ $d->modeEnvoiLabel() ? __($d->modeEnvoiLabel()) : '—' }}</td>
                                <td>
                                    @if($d->courrierArrivee)
                                        <a href="{{ route('circuit.historique', $d->courrierArrivee) }}" title="{{ __('Voir le courrier arrivée') }}">{{ $d->courrierArrivee->reference }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="text-right" style="white-space:nowrap;">
                                    @foreach($d->piecesJointes as $piece)
                                    <a href="{{ route('pieces-jointes.show', $piece) }}" target="_blank" class="btn btn-secondary btn-sm" title="{{ $piece->nom_original }}"><i class="fas {{ $piece->icone() }}"></i></a>
                                    @endforeach
                                    <button type="button" class="btn btn-info btn-sm" title="{{ __('Modifier') }}" aria-label="{{ __('Modifier') }}"
                                        data-toggle="modal" data-target="#departModal" data-mode="edit"
                                        data-id="{{ $d->id }}" data-reference="{{ $d->reference }}"
                                        data-date="{{ $d->date_envoi->format('Y-m-d') }}" data-destinataire="{{ $d->destinataire }}"
                                        data-objet="{{ $d->objet }}" data-expediteur="{{ $d->expediteur }}" data-signataire="{{ $d->signataire }}"
                                        data-mode-envoi="{{ $d->mode_envoi }}" data-arrivee="{{ $d->courrierArrivee?->reference }}"
                                        data-observations="{{ $d->observations }}"><i class="fas fa-pen"></i></button>
                                    @if(auth()->user()->isFullAdmin())
                                    <form action="{{ route('depart.destroy', $d) }}" method="POST" style="display:inline;" onsubmit="return confirm({{ json_encode(__('Supprimer le courrier départ :ref ?', ['ref' => $d->reference])) }});">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm" title="{{ __('Supprimer') }}" aria-label="{{ __('Supprimer') }}"><i class="fas fa-trash"></i></button>
                                    </form>
                                    @endif
                                </td>
                            </tr>
                            @if($d->observations)
                            <tr class="table-borderless">
                                <td colspan="8" class="pt-0 text-muted small"><i class="fas fa-comment"></i> {{ $d->observations }}</td>
                            </tr>
                            @endif
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">{{ __($search || $mois ? 'Aucun courrier départ ne correspond à cette recherche.' : 'Aucun courrier départ enregistré pour le moment.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-center mt-3">
                    {{ $departs->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Ajouter / Modifier -->
<div class="modal fade" id="departModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form id="departForm" method="POST" action="{{ route('depart.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" id="departMethod" value="POST">
                <input type="hidden" name="depart_id" id="depart_id" value="{{ old('depart_id') }}">
                <div class="modal-header">
                    <h5 class="modal-title" id="departModalTitle">{{ __('Nouveau courrier départ') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>{{ __('Code') }}</label>
                            <input type="text" id="depart_reference" class="form-control" value="{{ $nextReference }}" disabled>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="date_envoi">{{ __('Date d\'envoi') }} <span class="text-danger">*</span></label>
                            <input type="date" name="date_envoi" id="date_envoi" class="form-control" value="{{ old('date_envoi', now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="mode_envoi">{{ __('Mode d\'envoi') }}</label>
                            <select name="mode_envoi" id="mode_envoi" class="form-control">
                                <option value="">—</option>
                                @foreach($modes as $key => $label)
                                <option value="{{ $key }}" @selected(old('mode_envoi') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="destinataire">{{ __('Destinataire') }} <span class="text-danger">*</span></label>
                        <input type="text" name="destinataire" id="destinataire" class="form-control" value="{{ old('destinataire') }}" maxlength="255" required placeholder="{{ __('Ex : Wali du Trarza, Ministère de l\'Intérieur, M. Ahmed O/ Mohamed...') }}">
                    </div>
                    <div class="form-group">
                        <label for="objet">{{ __('Objet') }} <span class="text-danger">*</span></label>
                        <input type="text" name="objet" id="objet" class="form-control" value="{{ old('objet') }}" maxlength="255" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="expediteur">{{ __('Service émetteur') }}</label>
                            <input type="text" name="expediteur" id="expediteur" class="form-control" value="{{ old('expediteur') }}" maxlength="255" placeholder="{{ __('Ex : Cabinet du Maire, Service Etat Civil...') }}">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="signataire">{{ __('Signataire') }}</label>
                            <input type="text" name="signataire" id="signataire" class="form-control" value="{{ old('signataire') }}" maxlength="255" placeholder="{{ __('Ex : Le Maire, le Secrétaire Général...') }}">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="reference_arrivee">{{ __('En réponse au courrier arrivée (code, optionnel)') }}</label>
                        <input type="text" name="reference_arrivee" id="reference_arrivee" class="form-control" value="{{ old('reference_arrivee') }}" maxlength="50" placeholder="{{ __('Ex : 045') }}">
                    </div>
                    <div class="form-group">
                        <label for="observations">{{ __('Observations') }}</label>
                        <textarea name="observations" id="observations" class="form-control" rows="2" maxlength="2000">{{ old('observations') }}</textarea>
                    </div>
                    <div class="form-group">
                        <label for="pieces">{{ __('Copie du courrier envoyé') }} <small class="text-muted">{{ __('(plusieurs fichiers possibles ; à la modification, les nouveaux s\'ajoutent aux anciens)') }}</small></label>
                        <input type="file" name="pieces[]" id="pieces" class="form-control-file" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-warning" data-dismiss="modal" title="{{ __('Annuler') }}" aria-label="{{ __('Annuler') }}"><i class="fas fa-times"></i></button>
                    <button type="submit" class="btn btn-success" title="{{ __('Enregistrer') }}" aria-label="{{ __('Enregistrer') }}"><i class="fas fa-check"></i></button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
var departBaseUrl = '{{ url('/courrier-depart') }}';
var departStoreUrl = '{{ route('depart.store') }}';
var departNextReference = @json($nextReference);

function departSetMode(mode, data) {
    var form = $('#departForm');
    if (mode === 'edit') {
        form.attr('action', departBaseUrl + '/' + data.id);
        $('#departMethod').val('PUT');
        $('#depart_id').val(data.id);
        $('#departModalTitle').text(@json(__('Modifier le courrier départ')) + ' ' + data.reference);
        $('#depart_reference').val(data.reference);
    } else {
        form.attr('action', departStoreUrl);
        $('#departMethod').val('POST');
        $('#depart_id').val('');
        $('#departModalTitle').text(@json(__('Nouveau courrier départ')));
        $('#depart_reference').val(departNextReference);
    }
}

$('#departModal').on('show.bs.modal', function (event) {
    if (!event.relatedTarget) { return; } // réouverture après erreur : garder la saisie
    var b = $(event.relatedTarget);
    var form = document.getElementById('departForm');
    form.reset();
    if (b.data('mode') === 'edit') {
        departSetMode('edit', { id: b.data('id'), reference: b.data('reference') });
        $('#date_envoi').val(b.data('date'));
        $('#destinataire').val(b.data('destinataire'));
        $('#objet').val(b.data('objet'));
        $('#expediteur').val(b.data('expediteur'));
        $('#signataire').val(b.data('signataire'));
        $('#mode_envoi').val(b.data('mode-envoi'));
        $('#reference_arrivee').val(b.data('arrivee'));
        $('#observations').val(b.data('observations'));
    } else {
        departSetMode('create');
        $('#date_envoi').val('{{ now()->format('Y-m-d') }}');
        $('#destinataire, #objet, #expediteur, #signataire, #reference_arrivee, #observations').val('');
        $('#mode_envoi').val('');
    }
});

@if($errors->any())
    @if(old('depart_id'))
        departSetMode('edit', { id: @json(old('depart_id')), reference: '' });
    @endif
    $('#departModal').modal('show');
@endif
</script>
@endsection
