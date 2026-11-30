@extends('layouts.master')

@section('title')
Corbeille - Dépôt des Courriers
@endsection

@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h4 class="card-title mb-0" style="font-weight: 700; color: #212529;">
                    Corbeille — Courriers supprimés
                </h4>
                <div class="d-flex align-items-center flex-wrap">
                    @include('partials.search-box', ['route' => 'depot.trashed', 'placeholder' => 'Rechercher par code, objet, téléphone...'])
                    @if(auth()->user()->isFullAdmin() && $tabdepot->total() > 0)
                    <button type="button" class="btn btn-danger btn-sm mr-2" data-toggle="modal" data-target="#emptyTrashModal"><i class="fas fa-trash"></i> Tout supprimer</button>
                    @endif
                    <a href="{{ route('depot.index') }}" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Retour au Dépôt
                    </a>
                </div>
            </div>
            <div class="card-body">
                <p class="text-muted">
                    Les courriers supprimés restent ici et peuvent être restaurés. Seul un courrier encore à l'accueil
                    peut être supprimé depuis "Gestion des Courriers".
                </p>

                <div class="table-responsive">
                    <table class="table">
                        <thead class="text-primary">
                            <th>Code</th>
                            <th>Objet</th>
                            <th>Origine</th>
                            <th>Supprimée le</th>
                            <th class="text-right">Action</th>
                        </thead>
                        <tbody>
                            @forelse($tabdepot as $item)
                            <tr>
                                <td>{{ $item->reference ?: '—' }}</td>
                                <td class="text-truncate" style="max-width:220px;" title="{{ $item->objet }}">{{ $item->objet ?: '—' }}</td>
                                <td>@include('partials.origine-badge', ['demande' => $item])</td>
                                <td>{{ $item->deleted_at->format('d/m/Y H:i') }}</td>
                                <td class="text-right">
                                    <form action="{{ route('depot.restore', $item->id) }}" method="post" style="display:inline;">
                                        @csrf
                                        <button type="submit" class="btn btn-success btn-sm" title="Restaurer">
                                            <i class="fas fa-undo"></i> Restaurer
                                        </button>
                                    </form>
                                    @if(auth()->user()->isFullAdmin())
                                    <button type="button" class="btn btn-danger btn-sm force-delete-btn"
                                        data-id="{{ $item->id }}" data-nom="{{ $item->reference ?: 'ce courrier' }}"
                                        data-toggle="modal" data-target="#forceDeleteModal" title="Supprimer définitivement">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">
                                    @if($search)
                                        Aucun courrier supprimé ne correspond à « {{ $search }} ».
                                    @else
                                        La corbeille est vide.
                                    @endif
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-center mt-3">
                    {{ $tabdepot->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

@if(auth()->user()->isFullAdmin())
<div class="modal fade" id="emptyTrashModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-notify modal-lg modal-right modal-danger" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Vider la corbeille</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <form method="POST" action="{{ route('depot.empty-trash') }}">
                @csrf
                @method('DELETE')
                <div class="modal-body">
                    <p>Supprimer définitivement <strong>tous</strong> les courriers de la corbeille ? Cette action est irréversible.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-warning" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-danger">Tout supprimer</button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="forceDeleteModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-notify modal-lg modal-right modal-danger" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Supprimer définitivement</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="forceDeleteForm" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="modal-body">
                    <p>Voulez-vous vraiment supprimer <strong id="force_delete_nom"></strong> définitivement ? Cette action est irréversible.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-warning" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-danger">Supprimer définitivement</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@endsection

@section('scripts')
@if(auth()->user()->isFullAdmin())
<script>
$('#forceDeleteModal').on('show.bs.modal', function (event) {
    var button = $(event.relatedTarget);
    var id = button.data('id');
    $('#forceDeleteForm').attr('action', '{{ url('/depot-corbeille') }}/' + id);
    $('#force_delete_nom').text(button.data('nom'));
});
</script>
@endif
@endsection
