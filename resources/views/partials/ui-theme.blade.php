{{-- Charte graphique commune à toutes les pages (chargée après le thème
     Now UI) : mêmes cartes, titres, tableaux, boutons, badges, formulaires,
     fenêtres et pagination que le tableau de bord.
     Couleurs : identité de la commune (bleu marine #0c2646, orange #e8862c)
     et palette validée (bleu #257de0 ; statuts : vert #12a150, ambre
     #f59e0b, rouge #dc3c3d). Propriétés logiques : s'inverse en arabe. --}}
<style>
:root {
    --ui-navy: #0c2646;
    --ui-navy-2: #1d3457;
    --ui-accent: #e8862c;
    --ui-accent-dark: #c96f1c;
    --ui-blue: #257de0;
    --ui-green: #12a150;
    --ui-amber: #f59e0b;
    --ui-red: #dc3c3d;
    --ui-gray: #64748b;
    --ui-ink: #1f2937;
    --ui-ink-2: #6b7280;
    --ui-line: #e6eaf1;
    --ui-line-2: #f1f3f7;
    --ui-bg: #eef1f6;
}

/* ---------- Fond et en-tête ---------- */
body, .main-panel { background: var(--ui-bg) !important; color: var(--ui-ink); }
.panel-header.panel-header-sm { background: var(--ui-bg) !important; height: 90px; }
.main-panel > .content { padding-top: 0; }
.navbar.bg-white { box-shadow: 0 1px 0 var(--ui-line) !important; }
.navbar .input-group.no-border .form-control {
    background: #f3f5f9 !important; color: var(--ui-ink) !important; border-radius: 999px !important; padding-inline: 16px;
}
.navbar .input-group.no-border .form-control::placeholder { color: #9aa3b2; }
.navbar .nav-link { color: var(--ui-navy) !important; }
.navbar .lang-switch {
    min-width: 34px; height: 34px; border-radius: 10px; display: inline-flex !important; align-items: center; justify-content: center;
    background: #f3f5f9; margin-top: 6px; font-size: 15px;
}
.navbar .lang-switch:hover { background: var(--ui-navy); color: #fff !important; }
.footer { color: var(--ui-ink-2); }

/* ---------- Cartes et titres de page ---------- */
.content .card {
    border-radius: 16px; border: 1px solid var(--ui-line); box-shadow: 0 2px 6px rgba(15,23,42,0.04);
    margin-bottom: 22px; overflow: visible;
}
.content .card > .card-header {
    background: transparent; border: 0; padding: 20px 22px 6px;
    gap: 12px;
}
.content .card > .card-header .card-title,
.content .card-title { font-size: 1.15rem !important; font-weight: 700 !important; color: var(--ui-ink) !important; margin: 0; }
.content .card > .card-header .card-title small,
.content .card > .card-header .text-muted { font-weight: 400; }
.content .card > .card-body { padding: 14px 22px 20px; }
.content .card > .card-header + .card-body { padding-top: 10px; }
.content .card-header .card-category { color: var(--ui-ink-2); }

/* ---------- Tableaux ---------- */
.content .table { margin-bottom: 0; color: var(--ui-ink); }
.content .table th,
.content .table td,
.content .table thead th,
.content .table > thead > tr > th {
    border-top: 0 !important;
    border-right: 0 !important;
    border-left: 0 !important;
}
.content .table > thead > tr > th,
.content .table > thead > th,
.content .table thead.text-primary th,
.content .table thead th {
    font-size: 11px !important; font-weight: 700 !important; color: var(--ui-ink-2) !important;
    text-transform: uppercase; letter-spacing: .5px;
    border-bottom: 1px solid var(--ui-line) !important;
    padding: 12px !important; white-space: nowrap; background: #fafbfd;
}
html[dir="rtl"] .content .table thead th { text-transform: none; letter-spacing: 0; font-size: 12.5px !important; }
.content .table thead th:first-child { border-start-start-radius: 10px; }
.content .table thead th:last-child { border-start-end-radius: 10px; }
.content .table > tbody > tr > td {
    padding: 12px !important; vertical-align: middle;
    border-bottom: 1px solid var(--ui-line-2) !important;
}
.content .table > tbody > tr:last-child > td { border-bottom: 0 !important; }
.content .table > tbody > tr { transition: background .12s ease; }
.content .table > tbody > tr:hover { background: #f7f9fd; }
/* Colonne d'actions : boutons alignés sur une ligne, jamais empilés. */
.content .table td:has(> .btn),
.content .table td:has(> form .btn),
.content .table td:has(> a.btn) { white-space: nowrap; }
.content .table td form { display: inline; }
.content .table-responsive { border-radius: 12px; }

/* Quadrillage fin : cadre arrondi, lignes entre colonnes et entre lignes,
   discrets (1px gris clair) pour guider l'œil sans alourdir. */
.content .table {
    border: 1px solid #e1e6ee !important; border-collapse: separate !important; border-spacing: 0; border-radius: 12px;
}
.content .table > thead > tr > th,
.content .table > tbody > tr > td { border-inline-end: 1px solid #e9edf3 !important; }
.content .table > thead > tr > th:last-child,
.content .table > tbody > tr > td:last-child { border-inline-end: 0 !important; }
.content .table > tbody > tr > td { border-bottom: 1px solid #edf0f5 !important; }
.content .table > tbody > tr:last-child > td { border-bottom: 0 !important; }
.content .table > tbody > tr:last-child > td:first-child { border-end-start-radius: 12px; }
.content .table > tbody > tr:last-child > td:last-child { border-end-end-radius: 12px; }
.content .table > tbody > tr:nth-child(even) { background: #fcfdfe; }
.content .table > tbody > tr:hover { background: #f4f8fe; }

/* Lisibilité renforcée : lignes un peu plus marquées, texte plus grand et
   plus appuyé (après retour des utilisateurs : trop fin). */
.content .table { border: 2px solid #cfd7e3 !important; }
.content .table > thead > tr > th,
.content .table > tbody > tr > td { border-inline-end: 1.5px solid #d9e0ea !important; }
.content .table > thead > tr > th:last-child,
.content .table > tbody > tr > td:last-child { border-inline-end: 0 !important; }
.content .table > thead > tr > th,
.content .table thead th { border-bottom: 2px solid #cfd7e3 !important; font-size: 12px !important; font-weight: 800 !important; color: #475569 !important; }
html[dir="rtl"] .content .table thead th { font-size: 13.5px !important; }
.content .table > tbody > tr > td { border-bottom: 1.5px solid #e1e6ee !important; font-size: 14.5px; font-weight: 500; color: #1f2937; }
.content .table > tbody > tr:last-child > td { border-bottom: 0 !important; }
html[dir="rtl"] .content .table > tbody > tr > td { font-size: 15px; }
.content .table .badge { font-size: 12.5px; }

/* ---------- Boutons ---------- */
.btn {
    border-radius: 10px !important; font-weight: 600; text-transform: none; letter-spacing: 0;
    box-shadow: none !important; transition: transform .12s ease, filter .12s ease, background .12s ease;
}
.btn:hover { transform: translateY(-1px); }
.btn:active { transform: none; }
.btn-primary, .btn-primary:focus { background: var(--ui-accent) !important; border-color: var(--ui-accent) !important; color: #fff !important; }
.btn-primary:hover { background: var(--ui-accent-dark) !important; }
.btn-info, .btn-info:focus { background: var(--ui-blue) !important; border-color: var(--ui-blue) !important; color: #fff !important; }
.btn-success, .btn-success:focus { background: var(--ui-green) !important; border-color: var(--ui-green) !important; color: #fff !important; }
.btn-warning, .btn-warning:focus { background: var(--ui-amber) !important; border-color: var(--ui-amber) !important; color: #fff !important; }
.btn-danger, .btn-danger:focus { background: var(--ui-red) !important; border-color: var(--ui-red) !important; color: #fff !important; }
.btn-secondary, .btn-secondary:focus { background: var(--ui-gray) !important; border-color: var(--ui-gray) !important; color: #fff !important; }
.btn-info:hover, .btn-success:hover, .btn-warning:hover, .btn-danger:hover, .btn-secondary:hover { filter: brightness(0.93); }
.btn-outline-secondary { border: 1px solid var(--ui-line) !important; color: var(--ui-ink-2) !important; background: #fff !important; }
.btn-outline-secondary:hover { background: #f3f5f9 !important; color: var(--ui-ink) !important; }
.btn-outline-danger { border: 1px solid rgba(220,60,61,.35) !important; color: var(--ui-red) !important; background: #fff !important; }
.btn-outline-danger:hover { background: var(--ui-red) !important; color: #fff !important; }

/* Boutons d'action des tableaux : carrés, teinte douce + icône colorée. */
.content .table .btn-sm {
    width: 34px; height: 34px; padding: 0 !important; margin: 0 2px !important;
    display: inline-flex; align-items: center; justify-content: center; font-size: 13px; vertical-align: middle;
}
.content .table .btn-sm.btn-info    { background: rgba(37,125,224,.12) !important; color: var(--ui-blue) !important; border-color: transparent !important; }
.content .table .btn-sm.btn-success { background: rgba(18,161,80,.12) !important; color: var(--ui-green) !important; border-color: transparent !important; }
.content .table .btn-sm.btn-warning { background: rgba(245,158,11,.15) !important; color: #b76e00 !important; border-color: transparent !important; }
.content .table .btn-sm.btn-danger  { background: rgba(220,60,61,.11) !important; color: var(--ui-red) !important; border-color: transparent !important; }
.content .table .btn-sm.btn-secondary { background: rgba(100,116,139,.13) !important; color: #475569 !important; border-color: transparent !important; }
.content .table .btn-sm.btn-primary { background: rgba(232,134,44,.14) !important; color: var(--ui-accent-dark) !important; border-color: transparent !important; }
.content .table .btn-sm.btn-outline-secondary,
.content .table .btn-sm.btn-outline-danger { width: auto; min-width: 34px; padding: 0 8px !important; }
.content .table .btn-sm:hover { filter: none; transform: translateY(-1px); }
.content .table .btn-sm.btn-info:hover    { background: var(--ui-blue) !important; color: #fff !important; }
.content .table .btn-sm.btn-success:hover { background: var(--ui-green) !important; color: #fff !important; }
.content .table .btn-sm.btn-warning:hover { background: var(--ui-amber) !important; color: #fff !important; }
.content .table .btn-sm.btn-danger:hover  { background: var(--ui-red) !important; color: #fff !important; }
.content .table .btn-sm.btn-secondary:hover { background: var(--ui-gray) !important; color: #fff !important; }
.content .table .btn-sm.btn-primary:hover { background: var(--ui-accent) !important; color: #fff !important; }

/* Boutons des barres d'outils (recherche, export, retour...) : même hauteur que les champs. */
.content .card-header .btn-sm, .content .card-header .btn {
    height: 36px; min-width: 38px; padding: 0 12px !important; display: inline-flex; align-items: center; justify-content: center; margin-top: 0; margin-bottom: 0;
}

/* ---------- Badges ---------- */
.content .badge {
    border-radius: 999px; padding: 5px 10px; font-size: 11.5px; font-weight: 600; letter-spacing: 0;
    text-transform: none; white-space: normal; line-height: 1.35; border: 0;
}
.content .badge-primary   { background: rgba(37,125,224,.12); color: #1b5fae; }
.content .badge-info      { background: rgba(14,165,183,.13); color: #0b7685; }
.content .badge-success   { background: rgba(18,161,80,.13); color: #0d7a3c; }
.content .badge-warning   { background: rgba(245,158,11,.17); color: #925600; }
.content .badge-danger    { background: rgba(220,60,61,.12); color: #b42a2b; }
.content .badge-secondary { background: rgba(100,116,139,.14); color: #475569; }
.content .badge-light     { background: #f1f3f7; color: var(--ui-ink-2); }
.content .badge-dark      { background: var(--ui-navy); color: #fff; }

/* ---------- Formulaires ---------- */
.form-control, .custom-select, .custom-file-label {
    border-radius: 10px !important; border: 1px solid #dfe4ec !important; color: var(--ui-ink) !important;
    background-color: #fff; transition: border-color .12s ease, box-shadow .12s ease;
}
.form-control:focus, .custom-select:focus { border-color: var(--ui-blue) !important; box-shadow: 0 0 0 3px rgba(37,125,224,.15) !important; }
.content .card-header .form-control, .content .card-header .form-control-sm { height: 36px; font-size: 13px; }
.input-group-text { border-radius: 10px; border: 1px solid #dfe4ec; background: #f6f8fb; color: var(--ui-ink-2); font-size: 13px; }
.input-group > .input-group-prepend > .input-group-text { border-start-end-radius: 0; border-end-end-radius: 0; }
.input-group > .input-group-prepend + .form-control { border-start-start-radius: 0 !important; border-end-start-radius: 0 !important; }
.modal label, .content label { color: var(--ui-ink); font-weight: 600; font-size: 13px; }
.invalid-feedback, .text-danger.small { font-weight: 500; }

/* ---------- Fenêtres (modals) ---------- */
.modal-content { border-radius: 18px !important; border: 0; box-shadow: 0 24px 60px rgba(12,38,70,.25); overflow: hidden; }
.modal-header { border-bottom: 1px solid var(--ui-line) !important; padding: 18px 22px !important; background: #fafbfd; }
.modal-title { font-weight: 700; color: var(--ui-ink); font-size: 1.1rem; }
.modal-body { padding: 20px 22px !important; }
.modal-footer { border-top: 1px solid var(--ui-line) !important; padding: 14px 22px !important; gap: 8px; }
.modal-footer .btn { min-width: 46px; height: 40px; }
.modal-backdrop.show { opacity: .45; background: #0c2646; }

/* Formulaires des fenêtres : même présentation que « Nouveau courrier
   départ » — libellé au-dessus du champ, champs pleine largeur. Les
   anciens libellés collés à gauche (input-group-prepend) passent au-dessus. */
.modal .modal-body .input-group:not(.input-group-sm) { flex-direction: column; align-items: stretch; flex-wrap: nowrap; margin-bottom: 4px; }
.modal .modal-body .input-group:not(.input-group-sm) > .input-group-prepend { margin: 0 0 7px; display: block; }
.modal .modal-body .input-group:not(.input-group-sm) > .input-group-prepend > .input-group-text {
    background: transparent !important; border: 0 !important; padding: 0 !important; height: auto;
    font-weight: 600; font-size: 13px; color: var(--ui-ink); white-space: normal; text-align: start;
}
.modal .modal-body .input-group:not(.input-group-sm) > .form-control,
.modal .modal-body .input-group:not(.input-group-sm) > .custom-select,
.modal .modal-body .input-group:not(.input-group-sm) > select {
    width: 100% !important; flex: none; border-radius: 10px !important; height: 42px;
}
.modal .modal-body .input-group:not(.input-group-sm) > .input-group-prepend + .form-control { border-radius: 10px !important; }
.modal .modal-body > br, .modal .modal-body form > br { display: block; content: ""; margin-top: 10px; }
.modal .modal-body .form-control { height: 42px; }
.modal .modal-body textarea.form-control { height: auto; }
.modal .modal-body .form-group { margin-bottom: 16px; }
.modal .modal-body small.text-muted, .modal .modal-body .form-text { font-size: 12px; color: var(--ui-ink-2) !important; }
.form-control:disabled, .form-control[readonly] { background: #f3f5f9 !important; color: var(--ui-ink-2) !important; }
.modal .modal-body .text-danger { font-weight: 600; }

/* Fichiers : zone de dépôt en pointillés, avec icône. */
.custom-file { position: relative; height: 70px; width: 100%; }
.custom-file .custom-file-input { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; z-index: 2; margin: 0; }
.custom-file .custom-file-label {
    position: absolute; inset: 0; height: 100%; margin: 0; z-index: 1;
    display: flex; align-items: center; justify-content: center; gap: 10px;
    border: 1.5px dashed #c9d2e0 !important; background: #f8fafd !important; border-radius: 12px !important;
    color: var(--ui-ink-2) !important; font-weight: 500; font-size: 13px; padding: 0 14px; overflow: hidden; white-space: nowrap; text-overflow: ellipsis;
    transition: border-color .12s ease, background .12s ease;
}
.custom-file .custom-file-label::before {
    content: "\f0ee"; font-family: "Font Awesome 7 Free", "Font Awesome 6 Free", "Font Awesome 5 Free"; font-weight: 900; font-size: 18px; color: var(--ui-blue);
}
.custom-file .custom-file-label::after { display: none !important; }
.custom-file:hover .custom-file-label { border-color: var(--ui-blue) !important; background: #f2f7fe !important; }
.custom-file .custom-file-input.is-invalid ~ .custom-file-label { border-color: var(--ui-red) !important; }
/* Le thème cache les input[type=file] des .form-group (opacity 0, absolu) : on les rend visibles. */
.form-group input.form-control-file, .form-control-file {
    position: static !important; opacity: 1 !important; display: block; height: auto !important; z-index: auto !important;
    width: 100%; padding: 16px 14px; border: 1.5px dashed #c9d2e0; border-radius: 12px; background: #f8fafd;
    color: var(--ui-ink-2); font-size: 13px; cursor: pointer;
}
.form-control-file:hover { border-color: var(--ui-blue); background: #f2f7fe; }
.form-control-file::file-selector-button {
    border: 0; border-radius: 8px; padding: 7px 12px; margin-inline-end: 12px; background: var(--ui-blue); color: #fff; font-weight: 600; cursor: pointer;
}

/* ---------- Pagination ---------- */
.pagination { gap: 4px; flex-wrap: wrap; }
.pagination .page-link {
    border-radius: 10px !important; border: 1px solid var(--ui-line) !important; color: var(--ui-navy) !important;
    min-width: 36px; height: 36px; display: inline-flex; align-items: center; justify-content: center; font-weight: 600;
}
.pagination .page-item.active .page-link { background: var(--ui-navy) !important; border-color: var(--ui-navy) !important; color: #fff !important; }
.pagination .page-item.disabled .page-link { color: #c4cad6 !important; }
nav[role="navigation"] p.small, nav[role="navigation"] .text-muted { color: var(--ui-ink-2) !important; }

/* ---------- Alertes ---------- */
.content .alert { border-radius: 12px; border: 0; font-weight: 500; }
.content .alert-success { background: rgba(18,161,80,.1); color: #0d6e36; }
.content .alert-danger  { background: rgba(220,60,61,.1); color: #a32526; }
.content .alert-warning { background: rgba(245,158,11,.14); color: #8a5200; }
.content .alert-info    { background: rgba(37,125,224,.1); color: #1b5fae; }
.content .alert-light   { background: #fff; }

.content .table td.text-right, .content .table th.text-right { white-space: nowrap; }
.content .table .badge { text-align: start; }

/* ---------- Barre latérale ---------- */
.sidebar .nav li > a { border-radius: 12px !important; margin: 4px 12px 0 !important; padding-inline: 12px !important; }
.sidebar .nav li.active > a,
.sidebar[data-color="blue"] .nav li.active > a {
    background: rgba(232,134,44,0.24) !important; box-shadow: inset 3px 0 0 var(--ui-accent) !important; color: #fff !important;
}
html[dir="rtl"] .sidebar .nav li.active > a { box-shadow: inset -3px 0 0 var(--ui-accent) !important; }
.sidebar .nav li.active > a i, .sidebar[data-color="blue"] .nav li.active > a i { color: var(--ui-accent) !important; }
.sidebar .nav li.active > a p { color: #fff !important; font-weight: 700; }
.sidebar .nav li:not(.active) > a:hover { background: rgba(255,255,255,0.07) !important; }
.sidebar .nav p .badge { border-radius: 999px; padding: 3px 7px; margin-inline-start: 4px; background: var(--ui-accent); color: #fff; }

/* Titres de section à l'intérieur des cartes (« Détails du courrier »...). */
.content .card-body > h5, .content .card-body > .row h5, .content .card-body h5.mb-3, .content .card-body h5.mt-4 {
    font-size: .8rem; font-weight: 700; color: var(--ui-accent); text-transform: uppercase; letter-spacing: .7px; margin-top: 6px;
}
html[dir="rtl"] .content .card-body > h5, html[dir="rtl"] .content .card-body h5.mb-3, html[dir="rtl"] .content .card-body h5.mt-4 { text-transform: none; letter-spacing: 0; font-size: .9rem; }
.content .card-body small.text-muted.d-block { font-size: 11.5px; text-transform: uppercase; letter-spacing: .4px; margin-bottom: 2px; }
html[dir="rtl"] .content .card-body small.text-muted.d-block { text-transform: none; letter-spacing: 0; }
.content .timeline-list .list-group-item { border-radius: 0; padding: 14px 16px; }
.content .timeline-list { border-radius: 12px; overflow: hidden; }

/* ---------- Divers ---------- */
.content .list-group-item { border-color: var(--ui-line-2); }
.content hr { border-top-color: var(--ui-line); }
.content .text-muted { color: var(--ui-ink-2) !important; }
.content a:not(.btn):not(.page-link):not(.dash-tile):not(.dash-step):not(.dash-action):not(.dash-link):not(.dash-alert) { color: var(--ui-blue); }
.dropdown-menu { border-radius: 14px; border: 1px solid var(--ui-line); box-shadow: 0 16px 40px rgba(15,23,42,.14); }
.tooltip-inner { border-radius: 8px; background: var(--ui-navy); font-size: 12px; padding: 6px 10px; }
</style>
