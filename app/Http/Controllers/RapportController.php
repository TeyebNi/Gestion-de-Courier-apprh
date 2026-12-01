<?php

namespace App\Http\Controllers;

use App\Models\CourrierDepart;
use App\Models\DemandeHistorique;
use App\Models\Tabdepot;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Rapport mensuel d'activité, pour la direction : volumes reçus et envoyés,
 * clôtures, délai moyen de traitement, et charge par destinataire.
 */
class RapportController extends Controller
{
    private function autoriser(): void
    {
        if (! auth()->user()->canAccessRapports()) {
            abort(403, __('Les rapports sont réservés à l\'Accueil, au Cabinet et aux administrateurs.'));
        }
    }

    private function mois(Request $request): Carbon
    {
        $mois = $request->query('mois');

        return preg_match('/^\d{4}-\d{2}$/', (string) $mois)
            ? Carbon::createFromFormat('Y-m-d', $mois . '-01')->startOfMonth()
            : now()->startOfMonth();
    }

    private function donnees(Carbon $debut): array
    {
        $fin = $debut->copy()->endOfMonth();

        $recus = Tabdepot::whereBetween('created_at', [$debut, $fin]);

        // Clôtures du mois : l'entrée d'historique « → Clôturée » fait foi
        // (elle existe aussi pour les courriers clôturés avant l'ajout de
        // cloture_le). La première suffit : un courrier n'est clôturé qu'une fois.
        $clotures = DemandeHistorique::where('vers_statut', 'cloture')
            ->where(fn ($q) => $q->whereNull('de_statut')->orWhere('de_statut', '!=', 'cloture'))
            ->whereBetween('created_at', [$debut, $fin])
            ->whereHas('tabdepot')
            ->with('tabdepot')
            ->get()
            ->unique('tabdepot_id');

        $delais = $clotures->map(fn ($h) => max(0, $h->tabdepot->created_at->diffInDays($h->created_at)));

        $resolutions = $clotures->groupBy(fn ($h) => $h->tabdepot->resolutionLabel() ?? 'Autre')
            ->map->count()->sortDesc();

        // Charge par destinataire de la commune (hors autorités externes).
        $types = ['service', 'chef_service', 'maire_adjoint', 'conseiller'];
        $parDestinataire = [];

        foreach ($clotures as $h) {
            $t = $h->tabdepot;
            if (! $t->service_assigne || ! in_array($t->destination_type ?? 'service', $types, true)) {
                continue;
            }
            $label = $t->destinataireLabel();
            $parDestinataire[$label]['clotures'] = ($parDestinataire[$label]['clotures'] ?? 0) + 1;
            $parDestinataire[$label]['jours'][] = max(0, $t->created_at->diffInDays($h->created_at));
        }

        // Situation actuelle (au moment du rapport) : en cours et en retard.
        Tabdepot::where('statut_circuit', 'service')->whereNotNull('service_assigne')->get()
            ->each(function ($t) use (&$parDestinataire) {
                $label = $t->destinataireLabel();
                $parDestinataire[$label]['en_cours'] = ($parDestinataire[$label]['en_cours'] ?? 0) + 1;
            });
        Tabdepot::enRetard()->where('statut_circuit', 'service')->whereNotNull('service_assigne')->get()
            ->each(function ($t) use (&$parDestinataire) {
                $label = $t->destinataireLabel();
                $parDestinataire[$label]['en_retard'] = ($parDestinataire[$label]['en_retard'] ?? 0) + 1;
            });

        $parDestinataire = collect($parDestinataire)->map(fn ($l) => [
            'clotures' => $l['clotures'] ?? 0,
            'delai_moyen' => isset($l['jours']) ? round(array_sum($l['jours']) / count($l['jours']), 1) : null,
            'en_cours' => $l['en_cours'] ?? 0,
            'en_retard' => $l['en_retard'] ?? 0,
        ])->sortKeys();

        return [
            'debut' => $debut,
            'fin' => $fin,
            'recus' => (clone $recus)->count(),
            'recusInternes' => (clone $recus)->where('origine', 'interne')->count(),
            'recusExternes' => (clone $recus)->where('origine', 'externe')->count(),
            'departs' => CourrierDepart::whereBetween('date_envoi', [$debut->toDateString(), $fin->toDateString()])->count(),
            'clotures' => $clotures->count(),
            'delaiMoyen' => $delais->isNotEmpty() ? round($delais->avg(), 1) : null,
            'resolutions' => $resolutions,
            'enCours' => Tabdepot::where('statut_circuit', '!=', 'cloture')->count(),
            'enRetard' => Tabdepot::enRetard()->count(),
            'parEtape' => Tabdepot::where('statut_circuit', '!=', 'cloture')
                ->selectRaw('statut_circuit, count(*) as total')->groupBy('statut_circuit')->pluck('total', 'statut_circuit'),
            'parDestinataire' => $parDestinataire,
            'genereLe' => now(),
        ];
    }

    public function index(Request $request)
    {
        $this->autoriser();

        return view('rapports.index', $this->donnees($this->mois($request)));
    }

    public function pdf(Request $request)
    {
        $this->autoriser();

        $data = $this->donnees($this->mois($request));
        $html = view('rapports.pdf', $data)->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 12,
            'margin_bottom' => 12,
            'default_font' => 'dejavusans',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);
        if (app()->getLocale() === 'ar') {
            $mpdf->SetDirectionality('rtl');
        }
        $mpdf->WriteHTML($html);

        $nom = 'rapport_courrier_' . $data['debut']->format('Y-m') . '.pdf';

        return response($mpdf->Output($nom, \Mpdf\Output\Destination::STRING_RETURN), 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $nom . '"');
    }
}
