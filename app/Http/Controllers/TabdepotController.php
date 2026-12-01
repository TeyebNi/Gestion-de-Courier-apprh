<?php

namespace App\Http\Controllers;

use App\Models\DemandeHistorique;
use App\Models\PieceJointe;
use App\Models\Tabdepot;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

use App\Traits\ExportsCsv;

class TabdepotController extends Controller
{
    use ExportsCsv;

    /**
     * Filtre commun à la liste et à l'export CSV, pour que l'export ne
     * ramène que ce que l'accueil voit réellement à l'écran (recherche +
     * statut sélectionné), pas systématiquement tout.
     */
    private function applyFilters($query, ?string $search, ?string $statut)
    {
        return $query
            // Groupé : sinon le « OU » de la recherche annulerait le filtre par statut.
            ->when($search, fn ($q) => $q->where(fn ($sub) => $sub
                ->where('reference', 'like', "%{$search}%")
                ->orWhere('objet', 'like', "%{$search}%")
                ->orWhere('tel', 'like', "%{$search}%")))
            ->filterByStatut($statut);
    }

    public function index(Request $request)
    {
        if (! auth()->user()->canAccessDepot()) {
            abort(403, __('Cette page est réservée à l\'accueil et aux administrateurs.'));
        }

        $search = $request->search;
        $statut = $request->statut;

        $tabdepot = $this->applyFilters(Tabdepot::with('dernierHistorique')->withCount('piecesJointes'), $search, $statut)
            ->filtresTableauDeBord($request->only(Tabdepot::FILTRES_TABLEAU_DE_BORD))
            ->orderby('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        // Simple aperçu du prochain code (pas une réservation : le code réel
        // est toujours attribué à l'enregistrement, à partir de l'id auto-
        // incrémenté) — juste pour rassurer l'accueil avant de valider.
        $nextReference = sprintf('%03d', (Tabdepot::withTrashed()->max('id') ?? 0) + 1);

        return view('depot.index', compact('tabdepot', 'search', 'statut', 'nextReference'));
    }

    public function exportExcel(Request $request)
    {
        if (! auth()->user()->canAccessDepot()) {
            abort(403, __('Cette page est réservée à l\'accueil et aux administrateurs.'));
        }

        $tabdepots = $this->applyFilters(Tabdepot::query(), $request->search, $request->statut)
            ->filtresTableauDeBord($request->only(Tabdepot::FILTRES_TABLEAU_DE_BORD))
            ->orderby('id', 'asc')
            ->get();

        return $this->streamCsv(
            $tabdepots,
            ['N°', 'Code', 'Objet', 'Nom', 'Téléphone', 'Origine', 'Détails Origine', 'Date réception', 'Statut'],
            fn ($t, $i) => [$i + 1, $t->reference, $t->objet, $t->nom, $t->tel, $t->origine, $t->origine_detail, $t->daterecp, $t->statutLabel()],
            'depot_courriers'
        );
    }

    public function print_facture($idt)
    {
        // Accueil imprime ce reçu au dépôt ; le Cabinet de Maire réimprime le
        // même document pour le porter physiquement au Maire (voir decide()).
        if (! auth()->user()->canAccessDepot() && ! auth()->user()->canAccessCabinet()) {
            abort(403, __('Cette page est réservée à l\'accueil, au Cabinet de Maire et aux administrateurs.'));
        }

        $detailf = Tabdepot::where('id', $idt)->firstOrFail();

        $html = view('depot.print_reçu', compact('detailf'))->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            // Petit reçu remis au déposant (A6 = 105 × 148 mm, un quart de
            // A4) plutôt qu'une page entière.
            'format' => 'A6',
            'margin_left' => 5,
            'margin_right' => 5,
            'margin_top' => 5,
            'margin_bottom' => 5,
            'default_font' => 'dejavusans',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);
        $mpdf->WriteHTML($html);

        // Affiché dans le navigateur (inline) plutôt que téléchargé : le bouton
        // "Imprimer" le charge dans une iframe cachée et ouvre directement la
        // fenêtre d'impression (choix de l'imprimante), sans passer par un
        // fichier PDF enregistré sur le poste.
        return response($mpdf->Output('recu_depot_' . $detailf->id . '.pdf', \Mpdf\Output\Destination::STRING_RETURN), 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="recu_depot_' . $detailf->id . '.pdf"');
    }

    /**
     * Sert le document original scanné (pièce jointe) — stocké sur le disque
     * privé "local" (jamais exposé en direct par le serveur web, contrairement
     * à l'ancien disque "public") : cette route, avec son propre contrôle
     * d'accès, est désormais l'unique façon d'y accéder.
     */
    public function pieceJointe(Tabdepot $tabdepot)
    {
        if (! $tabdepot->consultablePar(auth()->user())) {
            abort(403, __('Vous n\'avez pas accès à cette pièce jointe.'));
        }

        if (! $tabdepot->piece_jointe || ! Storage::disk('local')->exists($tabdepot->piece_jointe)) {
            abort(404, __('Pièce jointe introuvable.'));
        }

        return Storage::disk('local')->response($tabdepot->piece_jointe);
    }

    /**
     * Vérifie si un numéro de téléphone a déjà été utilisé dans une demande
     * précédente, pour alerter l'accueil avant l'enregistrement (qui, quand)
     * plutôt que de le découvrir après coup.
     */
    public function checkTel(Request $request)
    {
        if (! auth()->user()->canAccessDepot()) {
            abort(403, __('Cette page est réservée à l\'accueil et aux administrateurs.'));
        }

        $tel = $request->query('tel');
        $excludeId = $request->query('exclude_id');

        if (! $tel) {
            return response()->json(['exists' => false]);
        }

        $demande = Tabdepot::where('tel', $tel)
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->orderByDesc('id')
            ->first();

        if (! $demande) {
            return response()->json(['exists' => false]);
        }

        return response()->json([
            'exists' => true,
            'reference' => $demande->reference,
            'date' => $demande->created_at->format('d/m/Y'),
            'heure' => $demande->created_at->format('H:i'),
            'agent' => $demande->agentAccueil() ?? 'un agent introuvable',
        ]);
    }

    public function store(Request $request)
    {
        if (! auth()->user()->canAccessDepot()) {
            abort(403, __('Cette page est réservée à l\'accueil et aux administrateurs.'));
        }

        $request->validate([
            'origine' => ['required', 'in:interne,externe'],
            'objet' => ['nullable', 'string', 'max:255'],
            'nom' => ['nullable', 'string', 'max:255'],
            'tel' => ['nullable', 'regex:/^[234]\d{7}$/'],
            'nni' => ['nullable', 'string', 'max:30'],
            'piece_jointe' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
            'autres_pieces' => ['nullable', 'array', 'max:' . PieceJointe::NOMBRE_MAX],
            'autres_pieces.*' => PieceJointe::REGLE,
        ], [
            'origine.required' => __('L\'origine est obligatoire.'),
            'tel.regex' => __('Le téléphone doit contenir 8 chiffres et commencer par 2, 3 ou 4.'),
            'piece_jointe.mimes' => __('La pièce jointe doit être une image (JPG, PNG) ou un PDF.'),
            'piece_jointe.max' => __('La pièce jointe ne doit pas dépasser 10 Mo.'),
            'autres_pieces.max' => __('Au plus :nombre_max documents supplémentaires.', ['nombre_max' => PieceJointe::NOMBRE_MAX]),
            'autres_pieces.*.mimes' => __('Les documents supplémentaires doivent être des images (JPG, PNG), des PDF ou des fichiers Word.'),
            'autres_pieces.*.max' => __('Chaque document supplémentaire ne doit pas dépasser 10 Mo.'),
        ]);

        $demande = Tabdepot::create([
            'origine' => $request->origine,
            'objet' => $request->objet,
            'nom' => $request->nom,
            'tel' => $request->tel,
            'nni' => $request->nni,
            'daterecp' => now()->format('Y-m-d'),
            'piece_jointe' => $request->hasFile('piece_jointe')
                ? $request->file('piece_jointe')->store('pieces-jointes', 'local')
                : null,
        ]);

        // Le code est généré automatiquement à partir de l'id auto-incrémenté
        // (unique et sans coordination requise, même en cas de saisies
        // simultanées) plutôt que saisi manuellement par l'accueil.
        $demande->update(['reference' => sprintf('%03d', $demande->id)]);

        PieceJointe::enregistrer($demande, $request->file('autres_pieces'), 'original');

        DemandeHistorique::create([
            'tabdepot_id' => $demande->id,
            'vers_statut' => 'accueil',
            'user_id' => auth()->id(),
        ]);

        return redirect()->route('depot.index')->with('success', __('Courrier :reference enregistré avec succès.', ['reference' => $demande->reference]));
    }

    public function update(Request $request, Tabdepot $tabdepot)
    {
        if (! auth()->user()->canAccessDepot()) {
            abort(403, __('Cette page est réservée à l\'accueil et aux administrateurs.'));
        }

        if (($tabdepot->statut_circuit ?? 'accueil') !== 'accueil') {
            abort(403, __('Ce courrier a déjà été envoyé dans le circuit et ne peut plus être modifié depuis l\'accueil.'));
        }

        $request->validate([
            'origine' => ['required', 'in:interne,externe'],
            'objet' => ['nullable', 'string', 'max:255'],
            'nom' => ['nullable', 'string', 'max:255'],
            'tel' => ['nullable', 'regex:/^[234]\d{7}$/'],
            'nni' => ['nullable', 'string', 'max:30'],
            'piece_jointe' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
            'autres_pieces' => ['nullable', 'array', 'max:' . PieceJointe::NOMBRE_MAX],
            'autres_pieces.*' => PieceJointe::REGLE,
        ], [
            'origine.required' => __('L\'origine est obligatoire.'),
            'tel.regex' => __('Le téléphone doit contenir 8 chiffres et commencer par 2, 3 ou 4.'),
            'piece_jointe.mimes' => __('La pièce jointe doit être une image (JPG, PNG) ou un PDF.'),
            'piece_jointe.max' => __('La pièce jointe ne doit pas dépasser 10 Mo.'),
            'autres_pieces.max' => __('Au plus :nombre_max documents supplémentaires.', ['nombre_max' => PieceJointe::NOMBRE_MAX]),
            'autres_pieces.*.mimes' => __('Les documents supplémentaires doivent être des images (JPG, PNG), des PDF ou des fichiers Word.'),
            'autres_pieces.*.max' => __('Chaque document supplémentaire ne doit pas dépasser 10 Mo.'),
        ]);

        $piece_jointe = $tabdepot->piece_jointe;
        if ($request->hasFile('piece_jointe')) {
            if ($piece_jointe) {
                Storage::disk('local')->delete($piece_jointe);
            }
            $piece_jointe = $request->file('piece_jointe')->store('pieces-jointes', 'local');
        }

        // Le code (reference) est généré automatiquement à la création et
        // n'est jamais modifiable depuis l'accueil.
        $tabdepot->update([
            'origine' => $request->origine,
            'objet' => $request->objet,
            'nom' => $request->nom,
            'tel' => $request->tel,
            'nni' => $request->nni,
            'piece_jointe' => $piece_jointe,
        ]);

        PieceJointe::enregistrer($tabdepot, $request->file('autres_pieces'), 'original');

        DemandeHistorique::create([
            'tabdepot_id' => $tabdepot->id,
            // Simple note, pas un changement d'étape (voir Tabdepot::dernierHistorique()).
            'de_statut' => $tabdepot->statut_circuit,
            'vers_statut' => $tabdepot->statut_circuit,
            'user_id' => auth()->id(),
            'commentaire' => 'Informations du courrier modifiées par ' . auth()->user()->name . '.',
        ]);

        return redirect()->route('depot.index')->with('success', __('Courrier :reference modifié avec succès.', ['reference' => $tabdepot->reference]));
    }

    public function destroy(Tabdepot $tabdepot)
    {
        if (! auth()->user()->canAccessDepot()) {
            abort(403, __('Cette page est réservée à l\'accueil et aux administrateurs.'));
        }

        if (($tabdepot->statut_circuit ?? 'accueil') !== 'accueil') {
            abort(403, __('Ce courrier a déjà été envoyé dans le circuit et ne peut plus être supprimé depuis l\'accueil.'));
        }

        $reference = $tabdepot->reference;
        $tabdepot->delete();

        return redirect()->route('depot.index')->with('success', __('Courrier :reference supprimé avec succès.', ['reference' => $reference]));
    }

    public function trashed(Request $request)
    {
        if (! auth()->user()->canAccessDepot()) {
            abort(403, __('Cette page est réservée à l\'accueil et aux administrateurs.'));
        }

        $search = $request->search;

        $tabdepot = Tabdepot::onlyTrashed()
            ->when($search, function ($query) use ($search) {
                $query->where('reference', 'like', "%{$search}%")
                      ->orWhere('objet', 'like', "%{$search}%")
                      ->orWhere('tel', 'like', "%{$search}%");
            })
            ->orderByDesc('deleted_at')
            ->paginate(10)
            ->appends(['search' => $search]);

        return view('depot.corbeille', compact('tabdepot', 'search'));
    }

    public function restore($id)
    {
        if (! auth()->user()->canAccessDepot()) {
            abort(403, __('Cette page est réservée à l\'accueil et aux administrateurs.'));
        }

        $tabdepot = Tabdepot::onlyTrashed()->findOrFail($id);
        $tabdepot->restore();

        return redirect()->route('depot.trashed')->with('success', __('Courrier :reference restauré avec succès.', ['reference' => $tabdepot->reference]));
    }

    public function emptyTrash()
    {
        if (! auth()->user()->isFullAdmin()) {
            abort(403, __('Seuls les administrateurs peuvent vider la corbeille.'));
        }

        $demandes = Tabdepot::onlyTrashed()->get();
        foreach ($demandes as $demande) {
            if ($demande->piece_jointe) {
                Storage::disk('local')->delete($demande->piece_jointe);
            }
            $demande->piecesJointes->each->supprimer();
            $demande->forceDelete();
        }

        return redirect()->route('depot.trashed')->with('success', __(':count courrier(s) supprimé(s) définitivement.', ['count' => $demandes->count()]));
    }

    public function forceDelete($id)
    {
        if (! auth()->user()->isFullAdmin()) {
            abort(403, __('Seuls les administrateurs peuvent supprimer définitivement un courrier.'));
        }

        $tabdepot = Tabdepot::onlyTrashed()->findOrFail($id);
        $reference = $tabdepot->reference;
        if ($tabdepot->piece_jointe) {
            Storage::disk('local')->delete($tabdepot->piece_jointe);
        }
        $tabdepot->piecesJointes->each->supprimer();
        $tabdepot->forceDelete();

        return redirect()->route('depot.trashed')->with('success', __('Courrier :reference supprimé définitivement.', ['reference' => $reference]));
    }
}

