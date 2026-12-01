@extends('layouts.master')

@section('title')
{{ __('Rapport mensuel') }}
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h4 class="card-title mb-0" style="font-weight: 700; color: #212529;">
                    <i class="fas fa-chart-bar"></i> {{ __('Rapport d\'activité') }} — {{ ucfirst($debut->locale(app()->getLocale())->translatedFormat('F Y')) }}
                </h4>
                <div class="d-flex align-items-center">
                    <form method="GET" action="{{ route('rapports.index') }}" class="form-inline mr-2">
                        <input type="month" name="mois" class="form-control form-control-sm" value="{{ $debut->format('Y-m') }}" max="{{ now()->format('Y-m') }}" onchange="this.form.submit()" title="{{ __('Choisir le mois') }}">
                    </form>
                    <a href="{{ route('rapports.pdf', ['mois' => $debut->format('Y-m')]) }}" class="btn btn-danger btn-sm js-print" title="{{ __('Imprimer le rapport (PDF)') }}"><i class="fas fa-print"></i></a>
                    <a href="{{ route('rapports.pdf', ['mois' => $debut->format('Y-m')]) }}" target="_blank" class="btn btn-secondary btn-sm" title="{{ __('Ouvrir le PDF') }}"><i class="fas fa-file-pdf"></i></a>
                </div>
            </div>
            <div class="card-body">
                @include('rapports._contenu')
            </div>
        </div>
    </div>
</div>
@endsection
