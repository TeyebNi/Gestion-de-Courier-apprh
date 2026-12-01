@extends('layouts.master')

@section('title')
{{ __('Notifications') }}
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <p class="category">
                    Notifications
                    @if($userService)
                        — <strong>{{ $userService }}</strong>
                    @elseif(auth()->user()->canAccessAllServices())
                        — <strong>{{ __('Tous les services') }}</strong>
                    @else
                        <span class="text-danger">{{ __('(aucun service ne vous est assigné, contactez un administrateur)') }}</span>
                    @endif
                </p>
            </div>
            <div class="card-body">

                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                <div class="table-responsive">
                    <table class="table">
                        <thead class="text-primary">
                            <th>{{ __('Service') }}</th>
                            <th>{{ __('Message') }}</th>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th class="text-right">{{ __('Action') }}</th>
                        </thead>
                        <tbody>
                            @forelse($notifications as $n)
                            <tr style="{{ $n->is_read ? '' : 'font-weight:bold;' }}">
                                <td><span class="badge badge-primary">{{ $n->service }}</span></td>
                                <td>{{ $n->message }}</td>
                                <td>{{ $n->created_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    @if($n->is_read)
                                        <span class="badge badge-secondary">{{ __('Lue') }}</span>
                                    @else
                                        <span class="badge badge-warning">{{ __('Nouvelle') }}</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if($n->iddmd && is_numeric($n->iddmd) && in_array((int) $n->iddmd, $validDemandeIds))
                                    <a href="{{ route('circuit.historique', $n->iddmd) }}" class="btn btn-secondary btn-sm" title="{{ __('Voir le courrier') }}">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @endif
                                    @if(!$n->is_read)
                                    <form method="POST" action="{{ route('notifications.read', $n->id) }}" style="display:inline;">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-info btn-sm" title="{{ __('Marquer lue') }}"><i class="fa fa-check"></i></button>
                                    </form>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-muted">{{ __('Aucune notification pour le moment.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-center mt-3">
                    {{ $notifications->links() }}
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
