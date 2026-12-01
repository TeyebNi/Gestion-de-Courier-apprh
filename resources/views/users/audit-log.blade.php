@extends('layouts.master')

@section('title')
{{ __('Journal des comptes') }}
@endsection

@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h4 class="card-title mb-0" style="font-weight: 700; color: #212529;">
                    {{ __('Journal des comptes') }}
                </h4>
                <div class="d-flex align-items-center flex-wrap">
                    @include('partials.search-box', ['route' => 'users.audit-log', 'placeholder' => 'Rechercher par acteur, compte, détails...', 'minWidth' => 300])
                    <a href="{{ route('users.index') }}" class="btn btn-secondary btn-sm" title="{{ __('Retour aux utilisateurs') }}" aria-label="{{ __('Retour aux utilisateurs') }}"><i class="fas fa-arrow-left"></i></a>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead class="text-primary">
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Action') }}</th>
                            <th>{{ __('Compte concerné') }}</th>
                            <th>{{ __('Effectué par') }}</th>
                            <th>{{ __('Détails') }}</th>
                        </thead>
                        <tbody>
                            @forelse($logs as $log)
                            <tr>
                                <td>{{ $log->created_at->format('d/m/Y H:i') }}</td>
                                <td><span class="badge {{ $log->actionBadgeClass() }}">{{ __($log->actionLabel()) }}</span></td>
                                <td>{{ $log->target_name }}</td>
                                <td>{{ $log->actor_name }}</td>
                                <td class="text-truncate" style="max-width:320px;" title="{{ $log->details }}">{{ $log->details ?: '—' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">{{ __('Aucune action enregistrée pour le moment.') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-center mt-3">
                    {{ $logs->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
