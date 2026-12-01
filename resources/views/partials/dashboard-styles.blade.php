{{-- Styles du tableau de bord. Couleurs : identité de la commune (bleu
     marine #0c2646, orange #e8862c) ; séries et tuiles tirées de la palette
     validée (bleu #257de0, orange #f47230, aqua #00b894, violet #6a4ce2) ;
     statuts réservés (critique #dc3c3d, bon #0aac23), toujours avec une
     icône et un libellé. Propriétés logiques (inline-start/end) : la mise
     en page s'inverse d'elle-même en arabe. --}}
<style>
.dash {
    --navy: #0c2646;
    --navy-2: #1d3457;
    --accent: #e8862c;
    --ink: #1f2937;
    --ink-2: #6b7280;
    --line: #e9ecf2;
    --surface: #ffffff;
    --blue: #257de0;
    --orange: #f47230;
    --aqua: #00b894;
    --violet: #6a4ce2;
    --critical: #dc3c3d;
    --good: #0aac23;
    color: var(--ink);
}

/* ---------- Bandeau ---------- */
.dash-hero {
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 20px;
    padding: 28px 32px;
    margin-bottom: 22px;
    border-radius: 18px;
    color: #fff;
    background:
        radial-gradient(circle at 90% -20%, rgba(232,134,44,0.35) 0, rgba(232,134,44,0) 45%),
        radial-gradient(circle at 0% 120%, rgba(37,125,224,0.35) 0, rgba(37,125,224,0) 50%),
        linear-gradient(120deg, var(--navy) 0%, #16233d 55%, var(--navy-2) 100%);
    box-shadow: 0 12px 30px rgba(12,38,70,0.25);
}
.dash-hero h3 { margin: 6px 0 4px; font-weight: 700; color: #fff; font-size: 1.6rem; }
.dash-hero p { margin: 0 0 12px; opacity: .8; }
.dash-role {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 4px 12px; border-radius: 999px;
    background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.2);
    font-size: 12px; font-weight: 600; letter-spacing: .3px;
}
.dash-hero-meta { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; font-size: 13px; }
.dash-hero-meta > span:first-child { opacity: .85; }
.dash-alert, .dash-ok {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 5px 12px; border-radius: 999px; font-weight: 600; font-size: 12.5px;
}
.dash-alert { background: var(--critical); color: #fff !important; box-shadow: 0 4px 12px rgba(220,60,61,.4); }
.dash-alert:hover { filter: brightness(1.08); text-decoration: none; }
.dash-ok { background: rgba(10,172,35,0.18); color: #c8f7cf; border: 1px solid rgba(10,172,35,.45); }
.dash-actions { display: flex; flex-wrap: wrap; gap: 10px; }
.dash-action {
    width: 48px; height: 48px; border-radius: 14px;
    display: inline-flex; align-items: center; justify-content: center;
    background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.22);
    color: #fff !important; font-size: 18px;
    transition: transform .15s ease, background .15s ease;
}
.dash-action:hover { background: var(--accent); border-color: var(--accent); transform: translateY(-2px); text-decoration: none; }

/* ---------- Tuiles ---------- */
.dash-tiles {
    display: grid;
    grid-template-columns: repeat(var(--cols, 4), minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 22px;
}
@media (max-width: 1199px) { .dash-tiles { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 767px) { .dash-tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 480px) { .dash-tiles { grid-template-columns: 1fr; } }
.dash-tile {
    position: relative;
    display: flex; align-items: center; gap: 14px;
    padding: 18px;
    background: var(--surface);
    border-radius: 16px;
    border: 1px solid var(--line);
    box-shadow: 0 2px 6px rgba(15,23,42,0.04);
    color: var(--ink) !important;
    transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
    overflow: hidden;
}
.dash-tile::before {
    content: ""; position: absolute; inset-block: 0; inset-inline-start: 0; width: 4px;
    background: var(--tone);
}
a.dash-tile:hover { transform: translateY(-3px); box-shadow: 0 12px 24px rgba(15,23,42,0.10); border-color: transparent; text-decoration: none; }
.dash-tile-icon {
    flex: 0 0 48px; height: 48px; border-radius: 14px;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: 19px; color: var(--tone);
    background: color-mix(in srgb, var(--tone) 12%, #fff);
}
.dash-tile-body { display: flex; flex-direction: column; min-width: 0; }
.dash-tile-label { font-size: 12px; font-weight: 600; color: var(--ink-2); text-transform: uppercase; letter-spacing: .4px; }
html[dir="rtl"] .dash-tile-label { text-transform: none; letter-spacing: 0; font-size: 13px; }
.dash-tile-value { font-size: 1.9rem; font-weight: 800; line-height: 1.15; color: var(--ink); font-variant-numeric: tabular-nums; }
.dash-tile-hint { font-size: 12px; line-height: 1.35; color: var(--ink-2); margin-top: 2px; }
.dash-tile-go { margin-inline-start: auto; color: #c4cad6; font-size: 12px; transition: transform .15s ease, color .15s ease; }
html[dir="rtl"] .dash-tile-go { transform: scaleX(-1); }
a.dash-tile:hover .dash-tile-go { color: var(--tone); }
.tone-blue { --tone: var(--blue); }
.tone-orange { --tone: var(--orange); }
.tone-aqua { --tone: var(--aqua); }
.tone-violet { --tone: var(--violet); }
.tone-navy { --tone: var(--navy); }
.tone-muted { --tone: #9aa3b2; }
.tone-good { --tone: var(--good); }
.tone-critical { --tone: var(--critical); background: linear-gradient(0deg, rgba(220,60,61,0.04), rgba(220,60,61,0.04)), #fff; }
.tone-critical .dash-tile-value { color: var(--critical); }

/* ---------- Cartes ---------- */
.dash-card {
    background: var(--surface);
    border-radius: 16px;
    border: 1px solid var(--line);
    box-shadow: 0 2px 6px rgba(15,23,42,0.04);
    padding: 20px 22px;
    margin-bottom: 22px;
}
.dash-card-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; margin-bottom: 16px; }
.dash-card-head h4 { margin: 2px 0 0; font-size: 1.08rem; font-weight: 700; color: var(--ink); }
.dash-eyebrow { font-size: 11px; font-weight: 700; color: var(--accent); text-transform: uppercase; letter-spacing: .8px; }
html[dir="rtl"] .dash-eyebrow { text-transform: none; letter-spacing: 0; font-size: 12px; }
.dash-link {
    width: 34px; height: 34px; border-radius: 10px; flex: 0 0 34px;
    display: inline-flex; align-items: center; justify-content: center;
    background: #f3f5f9; color: var(--navy) !important;
    transition: background .15s ease, color .15s ease;
}
.dash-link:hover { background: var(--navy); color: #fff !important; text-decoration: none; }
html[dir="rtl"] .dash-link i { transform: scaleX(-1); }
.dash-muted { color: var(--ink-2); font-weight: 400; font-size: .85em; }
.dash-empty { color: var(--ink-2); text-align: center; padding: 18px 0; margin: 0; }
.dash-note { color: var(--ink-2); font-size: 12px; margin: 10px 0 0; }
.dash-chart { position: relative; height: 290px; }

/* ---------- Parcours ---------- */
.dash-pipeline { display: flex; align-items: center; gap: 8px; overflow-x: auto; padding-bottom: 4px; }
.dash-step {
    flex: 1 1 0; min-width: 120px;
    display: flex; flex-direction: column; align-items: center; gap: 4px;
    padding: 16px 10px; border-radius: 14px;
    background: #f5f7fb; border: 1px solid var(--line);
    color: var(--ink) !important; text-align: center;
    transition: transform .15s ease, background .15s ease, border-color .15s ease;
}
a.dash-step:hover { transform: translateY(-2px); background: #fff; border-color: var(--blue); text-decoration: none; }
.dash-step i { font-size: 18px; color: var(--navy-2); }
.dash-step strong { font-size: 1.6rem; font-weight: 800; line-height: 1.1; font-variant-numeric: tabular-nums; }
.dash-step span { font-size: 12px; color: var(--ink-2); }
.dash-step.is-done { background: rgba(10,172,35,0.07); border-color: rgba(10,172,35,0.25); }
.dash-step.is-done i { color: var(--good); }
.dash-pipe-arrow { color: #c4cad6; flex: 0 0 auto; }
html[dir="rtl"] .dash-pipe-arrow { transform: scaleX(-1); }

/* ---------- Barres ---------- */
.dash-bars { list-style: none; margin: 0; padding: 0; }
/* Nom sur sa propre ligne (jamais tronqué), barre pleine largeur dessous. */
.dash-bars li {
    display: grid;
    grid-template-columns: 1fr auto auto;
    grid-template-areas: "label value late" "track track track";
    align-items: center; column-gap: 8px; row-gap: 6px;
    padding: 9px 0;
    border-bottom: 1px dashed var(--line);
}
.dash-bars li:last-child { border-bottom: 0; }
.dash-bar-label { grid-area: label; font-size: 13px; font-weight: 600; color: var(--ink); min-width: 0; overflow-wrap: anywhere; }
.dash-bar-track { grid-area: track; height: 8px; background: #eef1f6; border-radius: 999px; overflow: hidden; }
.dash-bar-fill { display: block; height: 100%; border-radius: 999px; background: linear-gradient(90deg, #5aa0ee, var(--blue)); }
html[dir="rtl"] .dash-bar-fill { background: linear-gradient(270deg, #5aa0ee, var(--blue)); margin-inline-start: 0; }
.dash-bar-value { grid-area: value; font-weight: 700; font-size: 13px; min-width: 22px; text-align: end; font-variant-numeric: tabular-nums; }
.dash-bar-late {
    grid-area: late;
    font-size: 11px; font-weight: 700; color: var(--critical);
    background: rgba(220,60,61,0.09); padding: 2px 8px; border-radius: 999px; white-space: nowrap;
}

.dash-bars li.is-link { cursor: pointer; border-radius: 8px; transition: background .12s ease; }
.dash-bars li.is-link:hover { background: #f6f9ff; }
a.dash-bar-label { color: var(--ink) !important; }
a.dash-bar-label:hover { color: var(--blue) !important; text-decoration: none; }
a.dash-bar-late:hover { background: var(--critical); color: #fff !important; text-decoration: none; }
.dash-clock { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 999px;
    background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.2); font-weight: 700; letter-spacing: .5px; }
.dash-clock time { font-variant-numeric: tabular-nums; font-size: 14px; direction: ltr; }

/* ---------- Tableaux ---------- */
.dash-table { margin: 0; }
.dash .dash-table th, .dash .dash-table td { border: 0 !important; }
.dash .table.dash-table > thead > tr > th {
    font-size: 11px; font-weight: 700; color: var(--ink-2) !important;
    text-transform: uppercase; letter-spacing: .5px;
    border-bottom: 1px solid var(--line) !important; padding: 10px 12px;
}
html[dir="rtl"] .dash .table.dash-table > thead > tr > th { text-transform: none; letter-spacing: 0; font-size: 12px; }
.dash-table tbody td { padding: 12px; vertical-align: middle; border-bottom: 1px solid #f1f3f7 !important; }
.dash-table tbody tr:last-child td { border-bottom: 0 !important; }
.dash-table tr.is-link { cursor: pointer; transition: background .12s ease; }
.dash-table tr.is-link:hover { background: #f6f9ff; }
.dash-code a { font-weight: 700; color: var(--navy) !important; }
.dash-table .badge { font-weight: 600; padding: 5px 9px; border-radius: 999px; white-space: normal; text-align: start; }

@media (max-width: 576px) {
    .dash-hero { padding: 22px; }
    .dash-tile-value { font-size: 1.6rem; }
}
</style>
