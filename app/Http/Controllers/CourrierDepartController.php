<?php

namespace App\Http\Controllers;

use App\Models\CourrierDepart;
use App\Models\PieceJointe;
use App\Models\Tabdepot;
use App\Traits\ExportsCsv;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Registre du courrier départ : tout ce que la commune envoie (au Wali, au
 * Hakem, à un ministère, à un citoyen...), avec sa propre numérotation
 * (D-001...), et, le cas échéant, le courrier arrivée auquel il répond.
 */
class CourrierDepartController extends Controller
{
    use ExportsCsv;

    private function autoriser(): void
    {
        if (! auth()->user()->canAccessDepart()) {
            abort(403, __('Le registre du courrier départ est réservé à l\'Accueil, au Cabinet et aux administrateurs.'));
        }
    }

    private function filtrer(Request $request)
    {
        $search = $request->search;

        return CourrierDepart::query()
            ->when($search, fn ($q) => $q->where(fn ($sub) => $sub
                ->where('reference', 'like', "%{$search}%")
                ->orWhere('objet', 'like', "%{$search}%")
                ->orWhere('destinataire', 'like', "%{$search}%")
                ->orWhere('expediteur', 'like', "%{$search}%")))
            ->when($request->mois, function ($q) use ($request) {
                if (preg_match('/^(\d{4})-(\d{2})$/', $request->mois, $m)) {
                    $q->whereYear('date_envoi', $m[1])->whereMonth('date_envoi', $m[2]);
                }
            });
    }

    public function index(Request $request)
    {
        $this->autoriser();

        $departs = $this->filtrer($request)
            ->with(['courrierArrivee', 'piecesJointes'])
            ->orderByDesc('date_envoi')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $nextReference = CourrierDepart::referencePour((CourrierDepart::withTrashed()->max('id') ?? 0) + 1);

        return view('depart.index', [
            'departs' => $departs,
            'search' => $request->search,
            'mois' => $request->mois,
            'nextReference' => $nextReference,
            'modes' => CourrierDepart::MODES_ENVOI,
        ]);
    }

    private function valider(Request $request): array
    {
        $request->validate([
            'date_envoi' => ['required', 'date', 'before_or_equal:today'],
            'destinataire' => ['required', 'string', 'max:255'],
            'objet' => ['required', 'string', 'max:255'],
            'expediteur' => ['nullable', 'string', 'max:255'],
            'signataire' => ['nullable', 'string', 'max:255'],
            'mode_envoi' => ['nullable', Rule::in(array_keys(CourrierDepart::MODES_ENVOI))],
            'reference_arrivee' => ['nullable', 'string', 'max:50'],
            'observations' => ['nullable', 'string', 'max:2000'],
            'pieces' => ['nullable', 'array', 'max:' . PieceJointe::NOMBRE_MAX],
            'pieces.*' => PieceJointe::REGLE,
        ], [
            'date_envoi.required' => __('La date d\'envoi est obligatoire.'),
            'date_envoi.before_or_equal' => __('La date d\'envoi ne peut pas être dans le futur.'),
            'destinataire.required' => __('Le destinataire est obligatoire.'),
            'objet.required' => __('L\'objet est obligatoire.'),
            'pieces.*.mimes' => __('Les documents doivent être des images (JPG, PNG), des PDF ou des fichiers Word.'),
            'pieces.*.max' => __('Chaque document ne doit pas dépasser 10 Mo.'),
        ]);

        $tabdepotId = null;
        if ($ref = trim((string) $request->reference_arrivee)) {
            $arrivee = Tabdepot::where('reference', $ref)->first();
            if (! $arrivee) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'reference_arrivee' => __('Aucun courrier arrivée n\'a le code « :ref ».', ['ref' => $ref]),
                ]);
            }
            $tabdepotId = $arrivee->id;
        }

        return [
            'date_envoi' => $request->date_envoi,
            'destinataire' => $request->destinataire,
            'objet' => $request->objet,
            'expediteur' => $request->expediteur,
            'signataire' => $request->signataire,
            'mode_envoi' => $request->mode_envoi,
            'tabdepot_id' => $tabdepotId,
            'observations' => $request->observations,
        ];
    }

    public function store(Request $request)
    {
        $this->autoriser();

        $depart = CourrierDepart::create($this->valider($request) + ['user_id' => auth()->id()]);
        $depart->update(['reference' => CourrierDepart::referencePour($depart->id)]);

        PieceJointe::enregistrer($depart, $request->file('pieces'), 'depart');

        return redirect()->route('depart.index')->with('success', __('Courrier départ :reference enregistré.', ['reference' => $depart->reference]));
    }

    public function update(Request $request, CourrierDepart $depart)
    {
        $this->autoriser();

        $depart->update($this->valider($request));
        PieceJointe::enregistrer($depart, $request->file('pieces'), 'depart');

        return redirect()->route('depart.index')->with('success', __('Courrier départ :reference modifié.', ['reference' => $depart->reference]));
    }

    /**
     * Un registre ne se raye pas à la légère : seul un administrateur complet
     * peut retirer une ligne (saisie en double, erreur manifeste).
     */
    public function destroy(CourrierDepart $depart)
    {
        if (! auth()->user()->isFullAdmin()) {
            abort(403, __('Seuls les administrateurs peuvent supprimer un courrier départ.'));
        }

        $depart->piecesJointes->each->supprimer();
        $depart->delete();

        return redirect()->route('depart.index')->with('success', __('Courrier départ :reference supprimé.', ['reference' => $depart->reference]));
    }

    public function exportExcel(Request $request)
    {
        $this->autoriser();

        $departs = $this->filtrer($request)->with('courrierArrivee')->orderBy('date_envoi')->orderBy('id')->get();

        return $this->streamCsv(
            $departs,
            ['N°', 'Code', "Date d'envoi", 'Destinataire', 'Objet', 'Service émetteur', 'Signataire', "Mode d'envoi", 'En réponse au courrier', 'Observations'],
            fn ($d, $i) => [$i + 1, $d->reference, $d->date_envoi->format('d/m/Y'), $d->destinataire, $d->objet, $d->expediteur, $d->signataire, $d->modeEnvoiLabel(), $d->courrierArrivee?->reference, $d->observations],
            'courrier_depart'
        );
    }
}
