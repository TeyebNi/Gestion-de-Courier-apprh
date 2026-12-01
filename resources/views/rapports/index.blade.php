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
            <div class="card-body rapport-ecran">
                @include('rapports._contenu')
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
{{-- À l'écran, le rapport adopte le style des autres pages ; le PDF garde
     ses tableaux encadrés (styles en ligne lus par mPDF). --}}
<style>
.rapport-ecran table { border-collapse: separate !important; border-spacing: 0; }
.rapport-ecran th, .rapport-ecran td {
    border: 0 !important; border-bottom: 1px solid #f1f3f7 !important; padding: 11px 12px !important;
}
.rapport-ecran th {
    background: #fafbfd !important; color: #6b7280; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px;
    border-bottom: 1px solid #e6eaf1 !important;
}
html[dir="rtl"] .rapport-ecran th { text-transform: none; letter-spacing: 0; font-size: 12.5px; }
.rapport-ecran > table:first-of-type { margin-bottom: 26px !important; }
.rapport-ecran > table:first-of-type td { font-size: 1.6rem !important; font-weight: 800; color: #1f2937; padding: 18px 12px !important; border-bottom: 0 !important; }
.rapport-ecran > table:first-of-type td:nth-child(2) { font-size: 1.1rem !important; font-weight: 600; color: #6b7280; }
.rapport-ecran h4 {
    font-size: .8rem !important; font-weight: 700; color: #e8862c; text-transform: uppercase; letter-spacing: .7px; margin: 8px 0 10px !important;
}
html[dir="rtl"] .rapport-ecran h4 { text-transform: none; letter-spacing: 0; font-size: .95rem !important; }
.rapport-ecran table table, .rapport-ecran > table { border: 1px solid #e6eaf1; border-radius: 12px; overflow: hidden; }
.rapport-ecran > table:nth-of-type(2) { border: 0; }
.rapport-ecran > table:nth-of-type(2) > tbody > tr > td, .rapport-ecran > table:nth-of-type(2) > tr > td { border: 0 !important; padding: 0 8px !important; }
</style>
@endsection