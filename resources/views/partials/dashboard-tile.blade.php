{{-- Tuile de chiffre clé. $t = [label, valeur, icone, ton, url, aide, aideParams?].
     Une tuile « critical » (retards) à zéro devient verte : rien à signaler. --}}
@php
    $ton = $t['ton'];
    $icone = $t['icone'];
    if ($ton === 'critical' && (int) $t['valeur'] === 0) {
        $ton = 'good';
        $icone = 'fa-check-circle';
    }
    $aide = $t['aide'] ? __($t['aide'], ($t['aideParams'] ?? []) + ['jours' => \App\Models\Tabdepot::JOURS_EN_RETARD]) : null;
@endphp
@if($t['url'])
<a href="{{ $t['url'] }}" class="dash-tile tone-{{ $ton }}">
@else
<div class="dash-tile tone-{{ $ton }}">
@endif
    <span class="dash-tile-icon"><i class="fas {{ $icone }}"></i></span>
    <span class="dash-tile-body">
        <span class="dash-tile-label">{{ __($t['label']) }}</span>
        <span class="dash-tile-value">{{ $t['valeur'] }}</span>
        @if($aide)<span class="dash-tile-hint">{{ $aide }}</span>@endif
    </span>
    @if($t['url'])<i class="fas fa-chevron-right dash-tile-go" aria-hidden="true"></i>@endif
@if($t['url'])
</a>
@else
</div>
@endif
