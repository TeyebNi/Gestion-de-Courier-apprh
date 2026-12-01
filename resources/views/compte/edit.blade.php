@extends('layouts.master')

@section('title')
{{ __('Mon compte') }}
@endsection

@section('content')

@if(session('success'))
<div class="alert alert-success"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
@endif

<div class="row">
    <div class="col-md-5">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title mb-0" style="font-weight: 700; color: #212529;"><i class="fas fa-user-circle"></i> {{ __('Mon compte') }}</h4>
            </div>
            <div class="card-body">
                <small class="text-muted d-block">{{ __('Nom') }}</small>
                <p><strong>{{ $user->name }}</strong></p>
                <small class="text-muted d-block">{{ __('Email') }}</small>
                <p><strong>{{ $user->email }}</strong></p>
                @if($user->tel)
                <small class="text-muted d-block">{{ __('Téléphone') }}</small>
                <p><strong>{{ $user->tel }}</strong></p>
                @endif
                <small class="text-muted d-block">{{ __('Poste') }}</small>
                <p><strong>
                    @if($user->isAdmin()) {{ __('Administrateur') }}
                    @elseif($user->isFatou()) {{ __('Cabinet de Maire') }}
                    @elseif($user->specialServiceLabel()) {{ $user->service ?: $user->specialServiceLabel() }}
                    @elseif($user->service) {{ \App\Models\Tabdepot::serviceName($user->service) }}
                    @else {{ __('Accueil') }}
                    @endif
                </strong></p>
                <small class="text-muted">{{ __('Pour modifier ces informations, adressez-vous à l\'administrateur.') }}</small>
            </div>
        </div>
    </div>

    <div class="col-md-7">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title mb-0" style="font-weight: 700; color: #212529;"><i class="fas fa-key"></i> {{ __('Changer mon mot de passe') }}</h4>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('compte.password') }}">
                    @csrf
                    @method('PUT')
                    <div class="form-group">
                        <label for="current_password">{{ __('Mot de passe actuel') }}</label>
                        <input type="password" id="current_password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required autocomplete="current-password">
                        @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label for="password">{{ __('Nouveau mot de passe') }} <small class="text-muted">{{ __('(8 caractères minimum)') }}</small></label>
                        <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required minlength="8" autocomplete="new-password">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label for="password_confirmation">{{ __('Confirmer le nouveau mot de passe') }}</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required minlength="8" autocomplete="new-password">
                    </div>
                    <button type="submit" class="btn btn-primary" title="{{ __('Enregistrer le nouveau mot de passe') }}" aria-label="{{ __('Enregistrer le nouveau mot de passe') }}"><i class="fas fa-save"></i></button>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection
