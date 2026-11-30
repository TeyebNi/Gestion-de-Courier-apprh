@extends('layouts.master')

@section('title')
Cabinet de Maire - Circuit des Courriers
@endsection

@section('content')

@if(session('success'))
<div id="successOverlay" style="position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:2000; display:flex; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:12px; padding:32px; width:90%; max-width:380px; text-align:center; box-shadow:0 10px 30px rgba(0,0,0,0.2);">
        <div style="margin:0 auto 16px; width:64px; height:64px; border-radius:50%; border:3px solid #28a745; display:flex; align-items:center; justify-content:center;">
            <span style="color:#28a745; font-size:32px;">&#10003;</span>
        </div>
        <p style="color:#333; margin-bottom:20px;">{{ session('success') }}</p>
        <button id="closeSuccessCircuit" class="btn btn-info" style="width:100%;">OK</button>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var closeBtn = document.getElementById('closeSuccessCircuit');
    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            document.getElementById('successOverlay').style.display = 'none';
        });
    }
});
</script>
@endif

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h4 class="card-title mb-0" style="font-weight: 700; color: #212529;">
                    Cabinet de Maire
                </h4>
                <form method="GET" action="{{ route('circuit.fatou.index') }}" class="form-inline">
                    <select name="statut" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                        <option value="">Tous les statuts</option>
                        <option value="service" @selected($statut === 'service')>Chez un service</option>
                        <option value="maire_adjoint" @selected($statut === 'maire_adjoint')>Chez l'Adjoint au Maire</option>
                        <option value="conseiller" @selected($statut === 'conseiller')>Chez le Conseiller</option>
                        <option value="externe" @selected($statut === 'externe')>Transmise (autorité externe ou autre)</option>
                        <option value="cloture" @selected($statut === 'cloture')>Clôturée</option>
                    </select>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Rechercher par code, objet, téléphone..." value="{{ $search }}" style="min-width:220px;">
                    <button type="submit" class="btn btn-primary btn-sm ml-2">Rechercher</button>
                    @if($search || $statut)
                    <a href="{{ route('circuit.fatou.index') }}" class="btn btn-outline-secondary btn-sm ml-2" title="Réinitialiser">&times;</a>
                    @endif
                </form>
                <a href="{{ route('circuit.fatou.export', ['search' => $search, 'statut' => $statut]) }}" class="btn btn-success btn-sm ml-2" title="Exporter en Excel"><i class="fas fa-file-excel"></i></a>
            </div>
        </div>
    </div>
</div>

{{-- Le statut (service/Adjoint/Conseiller/Clôturée) ne concerne que les
     courriers déjà annotés ; la file d'attente n'a qu'un seul statut
     possible ("fatou") et n'y répond jamais — l'afficher quand même à côté
     d'un résultat filtré ne ferait que masquer ce résultat. On ne la montre
     donc que quand aucun statut n'est choisi (la recherche texte, elle,
     s'y applique et reste visible). --}}
@if(! $statut)
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title mb-0" style="font-weight: 700; color: #212529;">
                    Courriers en attente d'annotations
                </h4>
                <p class="text-muted mb-0" style="font-size: 0.9em;">
                    Portez le dossier au Maire, recueillez ses annotations, puis saisissez-les ici.
                </p>
            </div>
            <div class="card-body">
                @forelse($aEnvoyer as $d)
                <div class="card" style="border: 1px solid #eee; margin-bottom: 15px;">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <p><strong>Code :</strong> {{ $d->reference ?: '—' }}</p>
                                <p><strong>Objet :</strong> {{ $d->objet ?: '—' }}</p>
                                <p><strong>Origine :</strong> @include('partials.origine-badge', ['demande' => $d])</p>
                                <p><strong>Date de réception :</strong> {{ $d->daterecpFormatted() }}</p>
                            </div>
                            <div class="col-md-4">
                                <form action="{{ route('circuit.decider', $d) }}" method="post">
                                    @csrf
                                    <div class="form-group">
                                        <label>Annotations du Maire <span class="text-danger">*</span></label>
                                        <textarea name="remarque_maire" class="form-control" rows="4" placeholder="Ce que le Maire a annoté sur le dossier..." required></textarea>
                                    </div>
                                    @php
                                        $preselected = $d->origine === 'interne' ? $orientations->firstWhere('name', $d->origine_detail) : null;
                                    @endphp
                                    <div class="form-group">
                                        <label>Destination (optionnel)</label>
                                        <select class="form-control top-category" data-card="{{ $d->id }}" data-preselected="{{ $preselected?->name }}">
                                            <option value="">Aucun (classer directement)</option>
                                            {{-- Courrier externe : uniquement une autorité externe.
                                                 Courrier interne : service, Adjoint, Conseiller ou autre. --}}
                                            @if($d->origine === 'externe')
                                            <option value="externe">Autorité externe (Hakem, Wali...)</option>
                                            @else
                                            <option value="service" {{ $preselected ? 'selected' : '' }}>Service</option>
                                            <option value="maire_adjoint">Adjoint au Maire</option>
                                            <option value="conseiller">Conseiller</option>
                                            <option value="autre">Autre (préciser le nom)</option>
                                            @endif
                                        </select>
                                    </div>
                                    <div class="form-group" id="autre_pick_wrap_{{ $d->id }}" style="display:none;">
                                        <label>Nom du destinataire</label>
                                        <input type="text" class="form-control autre-nom" data-card="{{ $d->id }}" maxlength="255" placeholder="Ex : Secrétaire Général...">
                                        <small class="form-text text-muted">Le courrier sera clôturé comme « Transmis » à ce destinataire.</small>
                                    </div>
                                    <div class="form-group" id="externe_pick_wrap_{{ $d->id }}" style="display:none;">
                                        <label>Quelle autorité ?</label>
                                        <select class="form-control externe-pick" data-card="{{ $d->id }}">
                                            <option value="">Sélectionner...</option>
                                            @foreach(\App\Models\Tabdepot::AUTORITES_EXTERNES as $autorite)
                                            <option value="{{ $autorite }}">{{ $autorite }}</option>
                                            @endforeach
                                            <option value="__autre__">Autre (préciser)</option>
                                        </select>
                                        <input type="text" class="form-control mt-2 externe-autre" data-card="{{ $d->id }}" maxlength="255" placeholder="Ex : Ministère de l'Intérieur..." style="display:none;">
                                        <small class="form-text text-muted">Le courrier sortira du circuit de la commune et sera clôturé comme « Transmis ».</small>
                                    </div>
                                    <div class="form-group" id="service_pick_wrap_{{ $d->id }}" style="display:none;">
                                        <label>Quel service ?</label>
                                        <select class="form-control service-pick" data-card="{{ $d->id }}"></select>
                                    </div>
                                    <div class="form-group" id="chef_pick_wrap_{{ $d->id }}" style="display:none;">
                                        <label>Précisez</label>
                                        <select class="form-control chef-pick" data-card="{{ $d->id }}"></select>
                                    </div>
                                    <div class="form-group" id="person_pick_wrap_{{ $d->id }}" style="display:none;">
                                        <label id="person_pick_label_{{ $d->id }}"></label>
                                        <select class="form-control person-pick" data-card="{{ $d->id }}"></select>
                                    </div>
                                    <input type="hidden" name="destination_category" id="final_category_{{ $d->id }}" value="">
                                    <input type="hidden" name="destination_value" id="final_value_{{ $d->id }}" value="">
                                    <button type="submit" class="btn btn-primary btn-block">Enregistrer les annotations</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                @empty
                <p class="text-center text-muted">Aucun courrier en attente.</p>
                @endforelse
                <div class="d-flex justify-content-center mt-3">
                    {{ $aEnvoyer->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endif

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title mb-0" style="font-weight: 700; color: #212529;">
                    Courriers déjà annotés
                </h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead class="text-primary">
                            <th>Code</th>
                            <th>Objet</th>
                            <th>Annotations du Maire</th>
                            <th>Où se trouve le courrier ?</th>
                            <th>Dernière mise à jour</th>
                        </thead>
                        <tbody>
                            @forelse($dejaAnnotees as $d)
                            <tr>
                                <td>{{ $d->reference ?: '—' }}</td>
                                <td class="text-truncate" style="max-width:220px;" title="{{ $d->objet }}">{{ $d->objet ?: '—' }}</td>
                                <td class="text-truncate" style="max-width:260px;" title="{{ $d->remarque_maire }}">{{ $d->remarque_maire }}</td>
                                <td>
                                    <span class="badge {{ \App\Models\Tabdepot::circuitStepBadgeClass($d->statut_circuit) }}">{{ $d->statutLabel() }}</span>
                                </td>
                                <td>{{ $d->updated_at->format('d/m/Y H:i') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">Aucun courrier annoté pour le moment.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-center mt-3">
                    {{ $dejaAnnotees->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var ORIENTATIONS = @json($orientations->pluck('name'));
    var CHEF_SERVICE_BY_SERVICE = @json($chefServiceByService);
    var PEOPLE_BY_KIND = {
        maire_adjoint: @json($peopleByKind['maire_adjoint']),
        conseiller: @json($peopleByKind['conseiller']),
    };
    var PERSON_LABELS = {
        maire_adjoint: 'Quel Adjoint au Maire ?',
        conseiller: 'Quel Conseiller ?',
    };
    function populateSelect(select, options, placeholder) {
        select.innerHTML = '';
        var placeholderOpt = document.createElement('option');
        placeholderOpt.value = '';
        placeholderOpt.textContent = placeholder;
        select.appendChild(placeholderOpt);
        options.forEach(function (name) {
            var opt = document.createElement('option');
            opt.value = name;
            opt.textContent = name;
            select.appendChild(opt);
        });
    }

    // Adjoints au Maire et Conseillers : chaque option est {value, label} —
    // value = identifiant de file, label = rang ou titre du poste, jamais le
    // nom de la personne.
    function populateLabeledSelect(select, items, placeholder) {
        select.innerHTML = '';
        var placeholderOpt = document.createElement('option');
        placeholderOpt.value = '';
        placeholderOpt.textContent = placeholder;
        select.appendChild(placeholderOpt);
        items.forEach(function (item) {
            var opt = document.createElement('option');
            opt.value = item.value;
            opt.textContent = item.label;
            select.appendChild(opt);
        });
    }

    function setFinal(cardId, category, value) {
        document.getElementById('final_category_' + cardId).value = category || '';
        document.getElementById('final_value_' + cardId).value = value || '';
    }

    function onTopCategoryChange(select, preselectedService) {
        var cardId = select.dataset.card;
        var category = select.value;
        var serviceWrap = document.getElementById('service_pick_wrap_' + cardId);
        var chefWrap = document.getElementById('chef_pick_wrap_' + cardId);
        var personWrap = document.getElementById('person_pick_wrap_' + cardId);
        var externeWrap = document.getElementById('externe_pick_wrap_' + cardId);

        serviceWrap.style.display = 'none';
        chefWrap.style.display = 'none';
        personWrap.style.display = 'none';
        externeWrap.style.display = 'none';
        // Un champ caché resté "required" bloquerait l'envoi du formulaire.
        externeWrap.querySelectorAll('select, input').forEach(function (el) { el.required = false; });
        var autreWrap = document.getElementById('autre_pick_wrap_' + cardId);
        var autreNom = autreWrap.querySelector('input');
        autreWrap.style.display = 'none';
        autreNom.required = false;
        setFinal(cardId, null, null);

        if (category === 'autre') {
            autreWrap.style.display = '';
            autreNom.required = true;
            setFinal(cardId, 'autre', autreNom.value.trim());
        } else if (category === 'externe') {
            externeWrap.style.display = '';
            updateExterne(cardId);
        } else if (category === 'service') {
            var servicePick = serviceWrap.querySelector('select');
            populateSelect(servicePick, ORIENTATIONS, 'Sélectionner un service');
            if (preselectedService) { servicePick.value = preselectedService; }
            serviceWrap.style.display = '';
            onServicePickChange(servicePick);
        } else if (category === 'maire_adjoint' || category === 'conseiller') {
            var personPick = personWrap.querySelector('select');
            document.getElementById('person_pick_label_' + cardId).textContent = PERSON_LABELS[category];
            populateLabeledSelect(personPick, PEOPLE_BY_KIND[category] || [], 'Sélectionner...');
            personWrap.style.display = '';
            setFinal(cardId, category, personPick.value);
        }
    }

    // Autorité externe : une autorité de la liste, ou "Autre" avec saisie
    // libre (le champ texte n'apparaît et n'est obligatoire que dans ce cas).
    function updateExterne(cardId) {
        var pick = document.querySelector('.externe-pick[data-card="' + cardId + '"]');
        var autre = document.querySelector('.externe-autre[data-card="' + cardId + '"]');
        var isAutre = pick.value === '__autre__';
        autre.style.display = isAutre ? '' : 'none';
        autre.required = isAutre;
        pick.required = true;
        setFinal(cardId, 'externe', isAutre ? autre.value.trim() : pick.value);
    }

    document.querySelectorAll('.externe-pick, .externe-autre').forEach(function (el) {
        el.addEventListener(el.tagName === 'SELECT' ? 'change' : 'input', function () { updateExterne(this.dataset.card); });
    });

    document.querySelectorAll('.autre-nom').forEach(function (input) {
        input.addEventListener('input', function () { setFinal(this.dataset.card, 'autre', this.value.trim()); });
    });

    function onServicePickChange(select) {
        var cardId = select.dataset.card;
        var chefWrap = document.getElementById('chef_pick_wrap_' + cardId);

        if (!select.value) {
            chefWrap.style.display = 'none';
            setFinal(cardId, 'service', '');
            return;
        }

        // Le service lui-même (choix par défaut), ou son Chef de Service s'il
        // en a un — sans nom de personne.
        var chefPick = chefWrap.querySelector('select');
        chefPick.innerHTML = '';
        var serviceOpt = document.createElement('option');
        serviceOpt.value = '__service__';
        serviceOpt.dataset.category = 'service';
        // Le nom enregistré porte déjà "Service" (ex: "Service Informatique").
        serviceOpt.textContent = select.value;
        chefPick.appendChild(serviceOpt);
        var chef = CHEF_SERVICE_BY_SERVICE[select.value];
        if (chef) {
            var opt = document.createElement('option');
            opt.value = chef;
            opt.dataset.category = 'chef_service';
            opt.textContent = 'Chef de Service — ' + select.value;
            chefPick.appendChild(opt);
        }
        // Rien à préciser si le service n'a pas de Chef de Service.
        chefWrap.style.display = chef ? '' : 'none';
        onChefPickChange(chefPick);
    }

    function onChefPickChange(select) {
        var cardId = select.dataset.card;
        var servicePick = document.getElementById('service_pick_wrap_' + cardId).querySelector('select');
        var category = select.options[select.selectedIndex] ? select.options[select.selectedIndex].dataset.category : 'service';

        if (!category || category === 'service') {
            setFinal(cardId, 'service', servicePick.value);
        } else {
            setFinal(cardId, category, select.value);
        }
    }

    document.querySelectorAll('.top-category').forEach(function (select) {
        select.addEventListener('change', function () { onTopCategoryChange(this, null); });

        // Un courrier interne dont le service correspond déjà à une Orientation
        // pré-sélectionne "Service" : révéler tout de suite le bon service choisi.
        if (select.value === 'service' && select.dataset.preselected) {
            onTopCategoryChange(select, select.dataset.preselected);
        }
    });

    document.querySelectorAll('.service-pick').forEach(function (select) {
        select.addEventListener('change', function () { onServicePickChange(this); });
    });

    document.querySelectorAll('.chef-pick').forEach(function (select) {
        select.addEventListener('change', function () { onChefPickChange(this); });
    });

    document.querySelectorAll('.person-pick').forEach(function (select) {
        select.addEventListener('change', function () {
            var cardId = this.dataset.card;
            var category = document.querySelector('.top-category[data-card="' + cardId + '"]').value;
            setFinal(cardId, category, this.value);
        });
    });
});
</script>
@endsection
