@extends('layouts.master')

@section('title')
{{ __('Orientation') }}
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h4 class="card-title mb-0" style="font-weight: 700; color: #212529;">
                    {{ __('Gestion des Orientations') }}
                    <button class="btn btn-primary btn-sm ml-2" data-toggle="modal" data-target="#exampleModal" title="{{ __('Nouveau service') }}" aria-label="{{ __('Nouveau service') }}"><i class="fas fa-plus"></i></button>
                </h4>
                <div class="d-flex align-items-center flex-wrap">
                    @include('partials.search-box', ['route' => 'orientation.index', 'placeholder' => 'Rechercher une orientation...'])
                    <a href="{{ route('orientation.export') }}" class="btn btn-success btn-sm" title="{{ __('Exporter en Excel') }}"><i class="fas fa-file-excel"></i></a>
                </div>
            </div>
            <div class="card-body">

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table">
                        <thead class="text-primary">
                            <th>N°</th>
                            <th>{{ __('Orientation') }}</th>
                            <th class="text-right">{{ __('Action') }}</th>
                        </thead>
                        <tbody>
                            @forelse($orientation as $key => $c)
                            <tr>
                                <td>{{ $orientation->firstItem() + $key }}</td>
                                <td>{{ $c->name }}</td>
                                <td class="text-right">
                                    <a data-id="{{ $c->id }}" data-name="{{ $c->name }}" data-toggle="modal" data-target="#exampleModal-edit" class="btn btn-success btn-sm" title="{{ __('Modifier') }}"><i class="now-ui-icons ui-2_settings-90"></i></a>
                                    <a data-id="{{ $c->id }}" data-toggle="modal" data-target="#exampleModal-delete" class="btn btn-danger btn-sm" title="{{ __('Supprimer') }}"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path></svg></a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted">
                                    @if($search)
                                        {{ __('Aucune orientation ne correspond à « :search ».', ['search' => $search]) }}
                                    @else
                                        {{ __('Aucune orientation enregistrée pour le moment.') }}
                                    @endif
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-center mt-3">
                    {{ $orientation->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@endsection

<!-- Modal -->
<div class="modal fade" id="exampleModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
  <div class="modal-dialog  modal-notify modal-lg modal-right modal-success" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="exampleModalLabel">{{ __('Ajouter Orientation') }}</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">

         <div id="orientation-ajax-errors"></div>
         <form id="orientationForm" action="{{ route('orientation.store') }}" method="post">
        @csrf

        <div class="input-group">
          <div class="input-group-prepend">
            <span class="input-group-text">{{ __('Orientation') }}</span>
          </div>
          <input type="text" class="form-control" id="orientation_name" name="name" placeholder="{{ __('Ex: État Civil, Urbanisme, Finances...') }}" maxlength="255">
          <span class="text-danger" data-error-for="name"></span>
        </div>

      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-warning" data-dismiss="modal" title="{{ __('Fermer') }}"><i class="now-ui-icons ui-1_simple-remove"></i></button>
        <button type="submit" id="orientationBtn" class="btn btn-success" title="{{ __('Ajouter') }}"><i class="now-ui-icons ui-1_check"></i></button>
      </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal edit-->
<div class="modal fade" id="exampleModal-edit" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
  <div class="modal-dialog  modal-notify modal-lg modal-right modal-success" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="exampleModalLabel">{{ __('Modifier l\'Orientation') }}</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form id="editOrientationForm" action="" method="post">
       @csrf
        @method('PUT')
        <div class="modal-body">
          <div class="input-group">
            <div class="input-group-prepend">
              <span class="input-group-text">{{ __('Orientation') }}</span>
            </div>
            <input type="text" class="form-control" id="edit_orientation_name" name="name" placeholder="{{ __('Ex: État Civil, Urbanisme, Finances...') }}" maxlength="255">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-warning" data-dismiss="modal" title="{{ __('Fermer') }}"><i class="now-ui-icons ui-1_simple-remove"></i></button>
          <button type="submit" class="btn btn-success" title="{{ __('Modifier') }}"><i class="now-ui-icons ui-1_check"></i></button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal delete-->
<div class="modal fade left " id="exampleModal-delete" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
  <div class="modal-dialog notifi modal-lg modal-right modal-danger" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="exampleModalLabel">{{ __('Supprimer l\'Orientation') }}</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form id="deleteOrientationForm" action="" method="post">
        @csrf
        @method('DELETE')
        <div class="modal-body">
          <p>{{ __('Voulez-vous vraiment supprimer cette orientation ?') }}</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-warning" data-dismiss="modal" title="{{ __('Annuler') }}"><i class="now-ui-icons ui-1_simple-remove"></i></button>
          <button type="submit" class="btn btn-danger" title="{{ __('Oui, Supprimer') }}" aria-label="{{ __('Oui, Supprimer') }}"><i class="fas fa-trash"></i></button>
        </div>
      </form>
    </div>
  </div>
</div>

@if (session('success'))
<div id="orientationEditSuccessOverlay" style="position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:2000; display:flex; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:12px; padding:32px; width:90%; max-width:380px; text-align:center; box-shadow:0 10px 30px rgba(0,0,0,0.2);">
        <div style="margin:0 auto 16px; width:64px; height:64px; border-radius:50%; border:3px solid #28a745; display:flex; align-items:center; justify-content:center;">
            <span style="color:#28a745; font-size:32px;">&#10003;</span>
        </div>
        <p style="color:#333; margin-bottom:20px;">{{ session('success') }}</p>
        <button id="closeOrientationEditSuccess" class="btn btn-info" style="width:100%;" title="{{ __('OK') }}" aria-label="{{ __('OK') }}"><i class="fas fa-check"></i></button>
    </div>
</div>
@endif

@if (session('error'))
<div id="orientationErrorOverlay" style="position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:2000; display:flex; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:12px; padding:32px; width:90%; max-width:380px; text-align:center; box-shadow:0 10px 30px rgba(0,0,0,0.2);">
        <div style="margin:0 auto 16px; width:64px; height:64px; border-radius:50%; border:3px solid #dc3545; display:flex; align-items:center; justify-content:center;">
            <span style="color:#dc3545; font-size:32px;">&#10007;</span>
        </div>
        <p style="color:#333; margin-bottom:20px;">{{ session('error') }}</p>
        <button id="closeOrientationError" class="btn btn-danger" style="width:100%;" title="{{ __('OK') }}" aria-label="{{ __('OK') }}"><i class="fas fa-check"></i></button>
    </div>
</div>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    $('#exampleModal-edit').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var id = button.data('id');
        $('#editOrientationForm').attr('action', '{{ url('/orientation') }}/' + id);
        $('#edit_orientation_name').val(button.data('name'));
    });

    $('#exampleModal-delete').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var id = button.data('id');
        $('#deleteOrientationForm').attr('action', '{{ url('/orientation') }}/' + id);
    });

    var closeBtnOrientationEdit = document.getElementById('closeOrientationEditSuccess');
    if (closeBtnOrientationEdit) {
        closeBtnOrientationEdit.addEventListener('click', function () {
            document.getElementById('orientationEditSuccessOverlay').style.display = 'none';
        });
    }

    var closeBtnOrientationError = document.getElementById('closeOrientationError');
    if (closeBtnOrientationError) {
        closeBtnOrientationError.addEventListener('click', function () {
            document.getElementById('orientationErrorOverlay').style.display = 'none';
        });
    }
});
</script>

<!-- Modale de succès Orientation -->
<div id="orientationSuccessOverlay" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:2000; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:12px; padding:32px; width:90%; max-width:380px; text-align:center; box-shadow:0 10px 30px rgba(0,0,0,0.2);">
        <div style="margin:0 auto 16px; width:64px; height:64px; border-radius:50%; border:3px solid #28a745; display:flex; align-items:center; justify-content:center;">
            <span style="color:#28a745; font-size:32px;">&#10003;</span>
        </div>
        <h5 style="margin-bottom:8px;">{{ __('Succès !') }}</h5>
        <p id="orientationSuccessDetails" style="color:#666; margin-bottom:20px;"></p>
        <button id="closeOrientationSuccess" class="btn btn-info" style="width:100%;" title="{{ __('OK') }}" aria-label="{{ __('OK') }}"><i class="fas fa-check"></i></button>
    </div>
</div>

<script>
document.getElementById('orientationForm').addEventListener('submit', function (e) {
    e.preventDefault();

    var form = e.target;
    var btn = document.getElementById('orientationBtn');
    var errorsBox = document.getElementById('orientation-ajax-errors');

    errorsBox.innerHTML = '';
    document.querySelectorAll('[data-error-for]').forEach(function (el) { el.textContent = ''; });
    document.querySelectorAll('.form-control').forEach(function (el) { el.classList.remove('is-invalid'); });

    btn.disabled = true;

    fetch(form.action, {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
        },
        body: new FormData(form),
    })
    .then(function (response) {
        return response.json().then(function (data) {
            return { status: response.status, data: data };
        });
    })
    .then(function (result) {
        btn.disabled = false;

        if (result.status === 200 && result.data.success) {
            document.getElementById('orientationSuccessDetails').textContent = result.data.message;
            document.getElementById('orientationSuccessOverlay').style.display = 'flex';
            form.reset();
        } else if (result.status === 422) {
            var errors = result.data.errors || {};
            Object.keys(errors).forEach(function (field) {
                var span = document.querySelector('[data-error-for="' + field + '"]');
                var input = document.getElementById('orientation_' + field);
                if (span) span.textContent = errors[field][0];
                if (input) input.classList.add('is-invalid');
            });
        } else {
            errorsBox.innerHTML = '<div class="alert alert-danger">Une erreur est survenue. Réessayez.</div>';
        }
    })
    .catch(function () {
        btn.disabled = false;
        errorsBox.innerHTML = '<div class="alert alert-danger">Impossible de contacter le serveur.</div>';
    });
});

document.getElementById('closeOrientationSuccess').addEventListener('click', function () {
    document.getElementById('orientationSuccessOverlay').style.display = 'none';
    window.location.reload();
});
</script>
