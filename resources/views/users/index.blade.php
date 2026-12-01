@extends('layouts.master')

@section('title')
{{ __('Les Utilisateurs') }}
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h4 class="card-title mb-0" style="font-weight: 700; color: #212529;">
                    {{ $cabinetScoped ? "Destinataires" : "Gestion des Comptes Utilisateurs" }}
                    <button class="btn btn-primary btn-sm ml-2" data-toggle="modal" data-target="#createUserModal" title="{{ $cabinetScoped ? 'Nouveau destinataire' : 'Nouvel utilisateur' }}" aria-label="{{ $cabinetScoped ? 'Nouveau destinataire' : 'Nouvel utilisateur' }}"><i class="fas fa-user-plus"></i></button>
                </h4>
                <div class="d-flex align-items-center flex-wrap">
                    @include('partials.search-box', ['route' => 'users.index', 'placeholder' => 'Rechercher par nom ou email...'])
                    @unless($cabinetScoped)
                    <a href="{{ route('users.audit-log') }}" class="btn btn-secondary btn-sm mr-2" title="{{ __('Journal des actions sur les comptes') }}" aria-label="{{ __('Journal des actions sur les comptes') }}"><i class="fas fa-history"></i></a>
                    <a href="{{ route('users.export') }}" class="btn btn-success btn-sm" title="{{ __('Exporter en Excel') }}"><i class="fas fa-file-excel"></i></a>
                    @endunless
                </div>
            </div>
            <div class="card-body">

                @if (session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                <div class="table-responsive">
                    <table class="table">
                        <thead class="text-primary">
                            <th>N°</th>
                            <th>{{ __('Nom') }}</th>
                            <th>{{ __('Email') }}</th>
                            <th>{{ __('Fonction') }}</th>
                            <th>{{ __('Service') }}</th>
                            <th>{{ __('Inscrit le') }}</th>
                            <th class="text-right">{{ __('Action') }}</th>
                        </thead>
                        <tbody>
                            @forelse($users as $key => $u)
                            <tr>
                                <td>{{ $users->firstItem() + $key }}</td>
                                <td>{{ $u->name }}</td>
                                <td>{{ $u->email }}</td>
                                <td>
                                    <span class="badge badge-{{ $u->isAdmin() ? 'danger' : ($u->specialServiceLabel() ? 'warning' : 'info') }}">
                                        {{ $u->isAdmin() ? 'Admin' : ($u->specialServiceLabel() ?: 'User') }}
                                    </span>
                                    @if(in_array($u->specialServiceKind(), \App\Models\User::rolesWithOwnTitle()) && $u->role_title)
                                        <br><small class="text-muted">{{ $u->role_title }}</small>
                                    @endif
                                </td>
                                <td>
                                    @if(in_array($u->specialServiceKind(), \App\Models\User::serviceNestedRoleKinds()))
                                        {{ $u->division_of ?: '—' }}
                                    @elseif($u->specialServiceKind())
                                        {{-- "service" vaut son propre nom, déjà affiché dans Nom. --}}
                                        —
                                    @else
                                        {{ $u->service ?: '—' }}
                                    @endif
                                </td>
                                <td>{{ $u->created_at?->format('d/m/Y') }}</td>
                                <td class="text-right">
                                    <a data-id="{{ $u->id }}"
                                       data-name="{{ $u->name }}"
                                       data-email="{{ $u->email }}"
                                       data-tel="{{ $u->tel }}"
                                       data-role="{{ $u->role->value }}"
                                       data-role-kind="{{ $u->role_kind }}"
                                       data-division-of="{{ $u->division_of }}"
                                       data-role-title="{{ $u->role_title }}"
                                       data-ordre="{{ $u->ordre }}"
                                       data-service="{{ $u->service }}"
                                       data-can-manage-users="{{ $u->can_manage_users !== false ? '1' : '0' }}"
                                       data-can-access-cabinet="{{ $u->can_access_cabinet !== false ? '1' : '0' }}"
                                       data-can-access-all-services="{{ $u->can_access_all_services !== false ? '1' : '0' }}"
                                       data-toggle="modal" data-target="#editUserModal"
                                       type="button" class="btn btn-success btn-sm edit-user-btn" title="{{ __('Modifier') }}"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg></a>

                                    <a data-id="{{ $u->id }}"
                                       data-name="{{ $u->name }}"
                                       data-toggle="modal" data-target="#resetPasswordModal"
                                       type="button" class="btn btn-warning btn-sm" title="{{ __('Réinitialiser le mot de passe') }}"><i class="fas fa-key"></i></a>

                                    @if($u->id !== auth()->id())
                                    <a data-id="{{ $u->id }}"
                                       data-name="{{ $u->name }}"
                                       data-toggle="modal" data-target="#deleteUserModal"
                                       type="button" class="btn btn-danger btn-sm delete-user-btn" title="{{ __('Supprimer') }}"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path></svg></a>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">
                                    @if($search)
                                        {{ __('Aucun utilisateur ne correspond à « :search ».', ['search' => $search]) }}
                                    @else
                                        {{ __('Aucun utilisateur enregistré pour le moment.') }}
                                    @endif
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-center mt-3">
                    {{ $users->links() }}
                </div>

            </div>
        </div>
    </div>
</div>

<!-- Modal Créer -->
<div class="modal fade" id="createUserModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-notify modal-lg modal-right modal-success" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Nouvel utilisateur') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="createUserForm" method="POST" action="{{ route('users.store') }}">
                @csrf
                <input type="hidden" name="role_kind" id="create_role_kind" value="user">
                <div class="modal-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div class="input-group mb-3">
                        <div class="input-group-prepend">
                            <span class="input-group-text">{{ __('Nom') }}</span>
                        </div>
                        <input type="text" class="form-control" name="name" value="{{ old('name') }}" required>
                    </div>
                    <div class="input-group mb-3">
                        <div class="input-group-prepend">
                            <span class="input-group-text">{{ __('Email') }}</span>
                        </div>
                        <input type="email" class="form-control" name="email" value="{{ old('email') }}" required>
                    </div>
                    <div class="input-group mb-3" id="create_tel_group" style="display:none;">
                        <div class="input-group-prepend">
                            <span class="input-group-text">{{ __('Téléphone') }}</span>
                        </div>
                        <input type="text" class="form-control @error('tel') is-invalid @enderror" name="tel" id="create_tel" value="{{ old('tel') }}" placeholder="{{ __('8 chiffres, débutant par 2, 3 ou 4') }}" inputmode="numeric" maxlength="8">
                        @error('tel')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <small class="text-muted d-block mb-3" id="create_tel_note" style="display:none;">{{ __('Sert à identifier ce compte Accueil et à se connecter (à la place de l\'email).') }}</small>
                    <div class="input-group mb-3">
                        <div class="input-group-prepend">
                            <span class="input-group-text">{{ __('Mot de passe') }}</span>
                        </div>
                        <input type="password" class="form-control" name="password" minlength="8" required autocomplete="new-password">
                    </div>
                    <div class="input-group mb-3">
                        <div class="input-group-prepend">
                            <span class="input-group-text">{{ __('Confirmer') }}</span>
                        </div>
                        <input type="password" class="form-control" name="password_confirmation" minlength="8" required autocomplete="new-password">
                    </div>
                    <div class="input-group mb-3">
                        <div class="input-group-prepend">
                            <span class="input-group-text">{{ __('Fonction') }}</span>
                        </div>
                        <select class="form-control" name="role" id="create_role">
                            @unless($cabinetScoped)<option value="user" data-kind="user">{{ __('User') }}</option>@endunless
                            <option value="user" data-kind="maire_adjoint">{{ __('Adjoint au Maire') }}</option>
                            <option value="user" data-kind="chef_service">{{ __('Chef de Service') }}</option>
                            <option value="user" data-kind="conseiller">{{ __('Conseiller') }}</option>
                            @unless($cabinetScoped)
                            <option value="admin" data-kind="admin">{{ __('Admin') }}</option>
                            <option value="fatou" data-kind="fatou">{{ __('Cabinet de Maire') }}</option>
                            @endunless
                        </select>
                    </div>
                    <div class="input-group" id="create_service_group">
                        <div class="input-group-prepend">
                            <span class="input-group-text">{{ __('Service') }}</span>
                        </div>
                        <select class="form-control" name="service" id="create_service">
                            <option value="">{{ __('Aucun') }}</option>
                            @foreach($services as $s)
                                <option value="{{ $s }}">{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p class="text-muted mb-0" id="create_adjoint_note" style="display:none; font-size:0.85em;"></p>
                    <div class="input-group mt-2" id="create_role_title_group" style="display:none;">
                        <div class="input-group-prepend">
                            <span class="input-group-text" id="create_role_title_label">{{ __('Titre du Conseiller') }}</span>
                        </div>
                        <input type="text" class="form-control" name="role_title" id="create_role_title" placeholder="{{ __('Ex : Conseiller chargé de l\'informatique') }}">
                    </div>
                    <div class="input-group mt-2" id="create_division_of_group" style="display:none;">
                        <div class="input-group-prepend">
                            <span class="input-group-text" id="create_division_of_label">{{ __('Chef du service') }}</span>
                        </div>
                        <select class="form-control" name="division_of" id="create_division_of">
                            <option value="">{{ __('Sélectionner un service') }}</option>
                            @foreach($services as $s)
                                <option value="{{ $s }}">{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="input-group mt-2" id="create_ordre_group" style="display:none;">
                        <div class="input-group-prepend">
                            <span class="input-group-text">{{ __('Rang *') }}</span>
                        </div>
                        <input type="number" min="1" class="form-control" name="ordre" id="create_ordre" placeholder="{{ __('Ex : 1 pour le 1er Adjoint, 2 pour le 2e...') }}">
                    </div>
                    <small class="text-muted d-block mt-1" id="create_ordre_note" style="display:none;">{{ __('Le rang identifie le poste (« 1er Adjoint au Maire »...) : il reste le même quand la personne change. Pour remplacer un Adjoint, modifiez simplement le nom, l\'email et le mot de passe de ce compte.') }}</small>
                    <div id="create_admin_permissions_group" style="display:none;">
                        <hr>
                        <p class="text-muted mb-2" style="font-size:0.85em;">{{ __('Droits admin supplémentaires (décochez pour restreindre ce compte, ex: Accueil) :') }}</p>
                        <div class="form-check mt-2">
                            <input type="checkbox" class="form-check-input" name="can_manage_users" id="create_can_manage_users" value="1">
                            <label class="form-check-label" for="create_can_manage_users">{{ __('Peut gérer "Les Utilisateurs" (voir/modifier/supprimer des comptes)') }}</label>
                        </div>
                        <div class="form-check mt-2">
                            <input type="checkbox" class="form-check-input" name="can_access_cabinet" id="create_can_access_cabinet" value="1">
                            <label class="form-check-label" for="create_can_access_cabinet">{{ __('Accès aux pages Cabinet de Maire') }}</label>
                        </div>
                        <div class="form-check mt-2">
                            <input type="checkbox" class="form-check-input" name="can_access_all_services" id="create_can_access_all_services" value="1">
                            <label class="form-check-label" for="create_can_access_all_services">{{ __('Voit les courriers de tous les services (Suivi du Circuit / Notifications)') }}</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-warning" data-dismiss="modal" title="{{ __('Fermer') }}"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
                    <button type="submit" class="btn btn-success" title="{{ __('Créer') }}"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="editUserModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-notify modal-lg modal-right modal-info" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Modifier l\'utilisateur') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editUserForm" method="POST" action="">
                @csrf
                @method('PUT')
                <input type="hidden" name="role_kind" id="edit_role_kind" value="user">
                <input type="hidden" name="user_id" id="edit_user_id" value="{{ old('user_id') }}">
                <div class="modal-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div class="input-group mb-3">
                        <div class="input-group-prepend">
                            <span class="input-group-text">{{ __('Nom') }}</span>
                        </div>
                        <input type="text" class="form-control" name="name" id="edit_name" required>
                    </div>
                    <div class="input-group mb-3">
                        <div class="input-group-prepend">
                            <span class="input-group-text">{{ __('Email') }}</span>
                        </div>
                        <input type="email" class="form-control" name="email" id="edit_email" required>
                    </div>
                    <div class="input-group mb-3" id="edit_tel_group" style="display:none;">
                        <div class="input-group-prepend">
                            <span class="input-group-text">{{ __('Téléphone') }}</span>
                        </div>
                        <input type="text" class="form-control @error('tel') is-invalid @enderror" name="tel" id="edit_tel" placeholder="{{ __('8 chiffres, débutant par 2, 3 ou 4') }}" inputmode="numeric" maxlength="8">
                        @error('tel')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <small class="text-muted d-block mb-3" id="edit_tel_note" style="display:none;">{{ __('Sert à identifier ce compte Accueil et à se connecter (à la place de l\'email).') }}</small>
                    <div class="input-group mb-3">
                        <div class="input-group-prepend">
                            <span class="input-group-text">{{ __('Fonction') }}</span>
                        </div>
                        <select class="form-control" name="role" id="edit_role">
                            @unless($cabinetScoped)<option value="user" data-kind="user">{{ __('User') }}</option>@endunless
                            <option value="user" data-kind="maire_adjoint">{{ __('Adjoint au Maire') }}</option>
                            <option value="user" data-kind="chef_service">{{ __('Chef de Service') }}</option>
                            <option value="user" data-kind="conseiller">{{ __('Conseiller') }}</option>
                            @unless($cabinetScoped)
                            <option value="admin" data-kind="admin">{{ __('Admin') }}</option>
                            <option value="fatou" data-kind="fatou">{{ __('Cabinet de Maire') }}</option>
                            @endunless
                        </select>
                    </div>
                    <div class="input-group" id="edit_service_group">
                        <div class="input-group-prepend">
                            <span class="input-group-text">{{ __('Service') }}</span>
                        </div>
                        <select class="form-control" name="service" id="edit_service">
                            <option value="">{{ __('Aucun') }}</option>
                            @foreach($services as $s)
                                <option value="{{ $s }}">{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p class="text-muted mb-0" id="edit_adjoint_note" style="display:none; font-size:0.85em;"></p>
                    <div class="input-group mt-2" id="edit_role_title_group" style="display:none;">
                        <div class="input-group-prepend">
                            <span class="input-group-text" id="edit_role_title_label">{{ __('Titre du Conseiller') }}</span>
                        </div>
                        <input type="text" class="form-control" name="role_title" id="edit_role_title" placeholder="{{ __('Ex : Conseiller chargé de l\'informatique') }}">
                    </div>
                    <div class="input-group mt-2" id="edit_division_of_group" style="display:none;">
                        <div class="input-group-prepend">
                            <span class="input-group-text" id="edit_division_of_label">{{ __('Chef du service') }}</span>
                        </div>
                        <select class="form-control" name="division_of" id="edit_division_of">
                            <option value="">{{ __('Sélectionner un service') }}</option>
                            @foreach($services as $s)
                                <option value="{{ $s }}">{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="input-group mt-2" id="edit_ordre_group" style="display:none;">
                        <div class="input-group-prepend">
                            <span class="input-group-text">{{ __('Rang *') }}</span>
                        </div>
                        <input type="number" min="1" class="form-control" name="ordre" id="edit_ordre" placeholder="{{ __('Ex : 1 pour le 1er Adjoint, 2 pour le 2e...') }}">
                    </div>
                    <small class="text-muted d-block mt-1" id="edit_ordre_note" style="display:none;">{{ __('Le rang identifie le poste (« 1er Adjoint au Maire »...) : il reste le même quand la personne change. Pour remplacer un Adjoint, modifiez simplement le nom, l\'email et le mot de passe de ce compte.') }}</small>
                    <div id="edit_admin_permissions_group" style="display:none;">
                        <hr>
                        <p class="text-muted mb-2" style="font-size:0.85em;">{{ __('Droits admin supplémentaires (décochez pour restreindre ce compte, ex: Accueil) :') }}</p>
                        <div class="form-check mt-2">
                            <input type="checkbox" class="form-check-input" name="can_manage_users" id="edit_can_manage_users" value="1">
                            <label class="form-check-label" for="edit_can_manage_users">{{ __('Peut gérer "Les Utilisateurs" (voir/modifier/supprimer des comptes)') }}</label>
                        </div>
                        <div class="form-check mt-2">
                            <input type="checkbox" class="form-check-input" name="can_access_cabinet" id="edit_can_access_cabinet" value="1">
                            <label class="form-check-label" for="edit_can_access_cabinet">{{ __('Accès aux pages Cabinet de Maire') }}</label>
                        </div>
                        <div class="form-check mt-2">
                            <input type="checkbox" class="form-check-input" name="can_access_all_services" id="edit_can_access_all_services" value="1">
                            <label class="form-check-label" for="edit_can_access_all_services">{{ __('Voit les courriers de tous les services (Suivi du Circuit / Notifications)') }}</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-warning" data-dismiss="modal" title="{{ __('Fermer') }}"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
                    <button type="submit" class="btn btn-success" title="{{ __('Enregistrer') }}"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Réinitialiser mot de passe -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-notify modal-lg modal-right modal-warning" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Réinitialiser le mot de passe de') }} <span id="reset_password_name"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="resetPasswordForm" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div class="input-group mb-3">
                        <div class="input-group-prepend">
                            <span class="input-group-text">{{ __('Nouveau mot de passe') }}</span>
                        </div>
                        <input type="password" class="form-control" name="password" minlength="8" required autocomplete="new-password">
                    </div>
                    <div class="input-group mb-3">
                        <div class="input-group-prepend">
                            <span class="input-group-text">{{ __('Confirmer') }}</span>
                        </div>
                        <input type="password" class="form-control" name="password_confirmation" minlength="8" required autocomplete="new-password">
                    </div>
                    <small class="text-muted">{{ __('L\'utilisateur devra utiliser ce mot de passe à sa prochaine connexion. Communiquez-le lui directement.') }}</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-warning" data-dismiss="modal" title="{{ __('Fermer') }}"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
                    <button type="submit" class="btn btn-success" title="{{ __('Réinitialiser') }}"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Delete -->
<div class="modal fade" id="deleteUserModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-notify modal-lg modal-right modal-danger" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Supprimer l\'utilisateur') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="deleteUserForm" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="modal-body">
                    <p>{{ __('Voulez-vous vraiment supprimer') }} <strong id="delete_user_name"></strong> ?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-warning" data-dismiss="modal" title="{{ __('Annuler') }}"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
                    <button type="submit" class="btn btn-danger" title="{{ __('Supprimer') }}"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path></svg></button>
                </div>
            </form>
        </div>
    </div>
</div>

@if (session('success'))
<!-- Modale de succès façon confirmation -->
<div id="successOverlay" style="position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:2000; display:flex; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:12px; padding:32px; width:90%; max-width:380px; text-align:center; box-shadow:0 10px 30px rgba(0,0,0,0.2);">
        <div style="margin:0 auto 16px; width:64px; height:64px; border-radius:50%; border:3px solid #28a745; display:flex; align-items:center; justify-content:center;">
            <span style="color:#28a745; font-size:32px;">&#10003;</span>
        </div>
        <p style="color:#333; margin-bottom:20px;">{{ session('success') }}</p>
        <button id="closeSuccessUsers" class="btn btn-info" style="width:100%;" title="{{ __('OK') }}" aria-label="{{ __('OK') }}"><i class="fas fa-check"></i></button>
    </div>
</div>
@endif

@endsection

@section('scripts')
<script>
var SPECIAL_SERVICE_ROLES = @json(\App\Models\User::specialServiceRoles());
var SERVICE_NESTED_KINDS = @json(\App\Models\User::serviceNestedRoleKinds());
var ROLES_WITH_OWN_TITLE = @json(\App\Models\User::rolesWithOwnTitle());
var DEFAULT_CREATE_KIND = @json($cabinetScoped ? 'maire_adjoint' : 'user');
var ROLES_WITH_DISPLAY_ORDER = @json(\App\Models\User::rolesWithDisplayOrder());
var DIVISION_OF_LABELS = { chef_service: @json(__('Chef du service')) };
var ROLE_TITLE_LABELS = { conseiller: @json(__('Titre du Conseiller')) };
var ROLE_TITLE_PLACEHOLDERS = { conseiller: "Ex: Conseiller chargé de l'informatique" };

$('#editUserModal').on('show.bs.modal', function (event) {
    var button = $(event.relatedTarget);
    var id = button.data('id');
    var role = button.data('role');
    var service = button.data('service');
    var roleKind = button.data('role-kind');
    var kind = role === 'user' && roleKind ? roleKind : role;

    $('#editUserForm').attr('action', '{{ url('/utilisateurs') }}/' + id);
    $('#edit_user_id').val(id);
    $('#edit_name').val(button.data('name'));
    $('#edit_email').val(button.data('email'));
    $('#edit_tel').val(button.data('tel'));
    $('#edit_role option[data-kind="' + kind + '"]').prop('selected', true);
    $('#edit_can_manage_users').prop('checked', button.data('can-manage-users') == 1);
    $('#edit_can_access_cabinet').prop('checked', button.data('can-access-cabinet') == 1);
    $('#edit_can_access_all_services').prop('checked', button.data('can-access-all-services') == 1);

    var isLastAdmin = (role === 'admin' && {{ $adminCount }} <= 1);
    $('#edit_role option[value="user"]').prop('disabled', isLastAdmin);

    toggleServiceField(kind, 'edit');
    if (kind === 'user') {
        $('#edit_service').val(service);
    }
    if (SERVICE_NESTED_KINDS.indexOf(kind) !== -1) {
        $('#edit_division_of').val(button.data('division-of'));
    }
    if (ROLES_WITH_OWN_TITLE.indexOf(kind) !== -1) {
        $('#edit_role_title').val(button.data('role-title'));
    }
    if (ROLES_WITH_DISPLAY_ORDER.indexOf(kind) !== -1) {
        $('#edit_ordre').val(button.data('ordre'));
    }
});

$('#edit_role').on('change', function () {
    var kind = this.options[this.selectedIndex].dataset.kind;
    toggleServiceField(kind, 'edit');
});

$('#create_role').on('change', function () {
    var kind = this.options[this.selectedIndex].dataset.kind;
    toggleServiceField(kind, 'create');
});

function toggleServiceField(kind, prefix) {
    var isSpecial = Object.prototype.hasOwnProperty.call(SPECIAL_SERVICE_ROLES, kind);
    document.getElementById(prefix + '_role_kind').value = isSpecial ? kind : 'user';

    // Un rôle "à la carte" (Adjoint au Maire, Chef de Service,
    // Conseiller) a sa propre file individuelle : pas de choix manuel de
    // "Service" (basé sur son propre nom automatiquement).
    $('#' + prefix + '_service_group').toggle(kind === 'user');
    var isNested = SERVICE_NESTED_KINDS.indexOf(kind) !== -1;
    var note = document.getElementById(prefix + '_adjoint_note');
    if (isSpecial) {
        note.textContent = isNested
            ? @json(__('Ce compte aura sa propre file, au sein du service choisi ci-dessous.'))
            : @json(__('Ce compte aura sa propre file individuelle, comme un service.'));
        note.style.display = '';
    } else {
        note.style.display = 'none';
    }
    if (kind !== 'user') {
        $('#' + prefix + '_service').val('');
    }

    $('#' + prefix + '_division_of_group').toggle(isNested);
    document.getElementById(prefix + '_division_of_label').textContent = DIVISION_OF_LABELS[kind] || @json(__('Chef du service'));
    if (!isNested) {
        $('#' + prefix + '_division_of').val('');
    }

    // Un Conseiller a un titre de poste propre (ex:
    // "Conseiller chargé de l'informatique"), distinct du nom de la
    // personne qui l'occupe — pas Adjoint au Maire/Chef de Service, qui
    // n'ont qu'un seul titre possible (leur propre nom, ou celui du service).
    var hasOwnTitle = ROLES_WITH_OWN_TITLE.indexOf(kind) !== -1;
    $('#' + prefix + '_role_title_group').toggle(hasOwnTitle);
    document.getElementById(prefix + '_role_title_label').textContent = ROLE_TITLE_LABELS[kind] || @json(__('Titre du poste'));
    document.getElementById(prefix + '_role_title').placeholder = ROLE_TITLE_PLACEHOLDERS[kind] || '';
    if (!hasOwnTitle) {
        $('#' + prefix + '_role_title').val('');
    }

    // Rang protocolaire (Adjoint au Maire, Conseiller) : détermine l'ordre
    // d'affichage dans les listes de destination du Cabinet de Maire.
    var hasDisplayOrder = ROLES_WITH_DISPLAY_ORDER.indexOf(kind) !== -1;
    $('#' + prefix + '_ordre_group').toggle(hasDisplayOrder);
    $('#' + prefix + '_ordre_note').toggle(hasDisplayOrder);
    document.getElementById(prefix + '_ordre').required = hasDisplayOrder;
    if (!hasDisplayOrder) {
        $('#' + prefix + '_ordre').val('');
    }

    $('#' + prefix + '_admin_permissions_group').toggle(kind === 'admin');
    if (kind !== 'admin') {
        $('#' + prefix + '_can_manage_users').prop('checked', false);
        $('#' + prefix + '_can_access_cabinet').prop('checked', false);
        $('#' + prefix + '_can_access_all_services').prop('checked', false);
    }

    updateTelRequirement(prefix);
}

// Le téléphone n'a de sens (et n'est obligatoire) que pour un compte qui
// accède réellement au Dépôt des Courriers (Accueil) : un compte Admin, ou
// un compte "User" sans rôle à la carte ni service choisi (il a alors, lui
// aussi, accès à l'Accueil — voir User::canAccessDepot()). Il permet de se
// connecter par téléphone à la place de l'email, et d'identifier qui a
// déposé chaque courrier.
function updateTelRequirement(prefix) {
    var kind = document.getElementById(prefix + '_role_kind').value;
    var role = document.getElementById(prefix + '_role').value;
    var service = $('#' + prefix + '_service').val();
    var needsTel = role === 'admin' || (role === 'user' && kind === 'user' && !service);

    $('#' + prefix + '_tel_group').toggle(needsTel);
    $('#' + prefix + '_tel_note').toggle(needsTel);
    document.getElementById(prefix + '_tel').required = needsTel;
    if (!needsTel) {
        $('#' + prefix + '_tel').val('');
    }
}

$('#create_service, #edit_service').on('change', function () {
    updateTelRequirement(this.id.startsWith('create_') ? 'create' : 'edit');
});

$('#createUserModal').on('hidden.bs.modal', function () {
    var form = this.querySelector('form');
    if (form) { form.reset(); }
    toggleServiceField(DEFAULT_CREATE_KIND, 'create');
});

toggleServiceField(DEFAULT_CREATE_KIND, 'create');

$('#resetPasswordModal').on('show.bs.modal', function (event) {
    var button = $(event.relatedTarget);
    var id = button.data('id');
    $('#resetPasswordForm').attr('action', '{{ url('/utilisateurs') }}/' + id + '/mot-de-passe');
    $('#reset_password_name').text(button.data('name'));
    $('#resetPasswordForm')[0].reset();
});

$('#deleteUserModal').on('show.bs.modal', function (event) {
    var button = $(event.relatedTarget);
    var id = button.data('id');
    $('#deleteUserForm').attr('action', '{{ url('/utilisateurs') }}/' + id);
    $('#delete_user_name').text(button.data('name'));
});

var closeBtn = document.getElementById('closeSuccessUsers');
if (closeBtn) {
    closeBtn.addEventListener('click', function () {
        document.getElementById('successOverlay').style.display = 'none';
    });
}

@if ($errors->any() && old('email') !== null && old('_method') === null)
$('#createUserModal').modal('show');
@endif

@if ($errors->any() && old('_method') === 'PUT' && old('user_id'))
(function () {
    var reopenKind = @json(old('role')) === 'user' && @json(old('role_kind')) ? @json(old('role_kind')) : @json(old('role'));
    $('#editUserForm').attr('action', '{{ url('/utilisateurs') }}/' + @json(old('user_id')));
    $('#edit_user_id').val(@json(old('user_id')));
    $('#edit_name').val(@json(old('name')));
    $('#edit_email').val(@json(old('email')));
    $('#edit_tel').val(@json(old('tel')));
    $('#edit_role option[data-kind="' + reopenKind + '"]').prop('selected', true);
    toggleServiceField(reopenKind, 'edit');
    if (reopenKind === 'user') {
        $('#edit_service').val(@json(old('service')));
    }
    if (SERVICE_NESTED_KINDS.indexOf(reopenKind) !== -1) {
        $('#edit_division_of').val(@json(old('division_of')));
    }
    if (ROLES_WITH_OWN_TITLE.indexOf(reopenKind) !== -1) {
        $('#edit_role_title').val(@json(old('role_title')));
    }
    if (ROLES_WITH_DISPLAY_ORDER.indexOf(reopenKind) !== -1) {
        $('#edit_ordre').val(@json(old('ordre')));
    }
    $('#edit_can_manage_users').prop('checked', @json(old('can_manage_users')) == '1');
    $('#edit_can_access_cabinet').prop('checked', @json(old('can_access_cabinet')) == '1');
    $('#edit_can_access_all_services').prop('checked', @json(old('can_access_all_services')) == '1');
    $('#editUserModal').modal('show');
})();
@endif
</script>
@endsection
