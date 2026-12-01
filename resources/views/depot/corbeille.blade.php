@extends('layouts.master')

@section('title')
{{ __('Corbeille - Dépôt des Courriers') }}
@endsection

@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h4 class="card-title mb-0" style="font-weight: 700; color: #212529;">
                    {{ __('Corbeille — Courriers supprimés') }}
                </h4>
                <div class="d-flex align-items-center flex-wrap">
                    @include('partials.search-box', ['route' => 'depot.trashed', 'placeholder' => 'Rechercher par code, objet, téléphone...'])
                    @if(auth()->user()->isFullAdmin() && $tabdepot->total() > 0)
                    <button type="button" class="btn btn-danger btn-sm mr-2" data-toggle="modal" data-target="#emptyTrashModal" title="{{ __('Vider la corbeille') }}" aria-label="{{ __('Vider la corbeille') }}"><i class="fas fa-trash"></i></button>
                    @endif
                    <a href="{{ route('depot.index') }}" class="btn btn-secondary btn-sm" title="{{ __('Retour au Dépôt') }}" aria-label="{{ __('Retour au Dépôt') }}"><i class="fas fa-arrow-left"></i></a>
                </div>
            </div>
            <div class="card-body">
                <p class="text-muted">
                    {{ __('Les courriers supprimés restent ici et peuvent être restaurés. Seul un courrier encore à l\'accueil peut être supprimé depuis "Gestion des Courriers".') }}
                </p>

                <div class="table-responsive">
                    <table class="table">
                        <thead class="text-primary">
                            <th>{{ __('Code') }}</th>
                            <th>{{ __('Objet') }}</th>
                            <th>{{ __('Origine') }}</th>
                            <th>{{ __('Supprimée le') }}</th>
                            <th class="text-right">{{ __('Action') }}</th>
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
                                        <button type="submit" class="btn btn-success btn-sm" title="{{ __('Restaurer') }}">
                                            <i class="fas fa-undo"></i>
                                        </button>
                                    </form>
                                    @if(auth()->user()->isFullAdmin())
                                    <button type="button" class="btn btn-danger btn-sm force-delete-btn"
                                        data-id="{{ $item->id }}" data-nom="{{ $item->reference ?: __('ce courrier') }}"
                                        data-toggle="modal" data-target="#forceDeleteModal" title="{{ __('Supprimer définitivement') }}">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">
                                    @if($search)
                                        {{ __('Aucun courrier supprimé ne correspond à « :search ».', ['search' => $search]) }}
                                    @else
                                        {{ __('La corbeille est vide.') }}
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
                <h5 class="modal-title">{{ __('Vider la corbeille') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}"><span aria-hidden="true">&times;</span></button>
            </div>
            <form method="POST" action="{{ route('depot.empty-trash') }}">
                @csrf
                @method('DELETE')
                <div class="modal-body">
                    <p>{{ __('Supprimer définitivement') }} <strong>{{ __('tous') }}</strong> {{ __('les courriers de la corbeille ? Cette action est irréversible.') }}</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-warning" data-dismiss="modal" title="{{ __('Annuler') }}" aria-label="{{ __('Annuler') }}"><i class="fas fa-times"></i></button>
                    <button type="submit" class="btn btn-danger" title="{{ __('Vider la corbeille') }}" aria-label="{{ __('Vider la corbeille') }}"><i class="fas fa-trash"></i></button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="forceDeleteModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-notify modal-lg modal-right modal-danger" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Supprimer définitivement') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="forceDeleteForm" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="modal-body">
                    <p>{{ __('Voulez-vous vraiment supprimer') }} <strong id="force_delete_nom"></strong> {{ __('définitivement ? Cette action est irréversible.') }}</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-warning" data-dismiss="modal" title="{{ __('Annuler') }}" aria-label="{{ __('Annuler') }}"><i class="fas fa-times"></i></button>
                    <button type="submit" class="btn btn-danger" title="{{ __('Supprimer définitivement') }}" aria-label="{{ __('Supprimer définitivement') }}"><i class="fas fa-trash"></i></button>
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
