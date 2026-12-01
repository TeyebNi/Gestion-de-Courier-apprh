<?php

namespace App\Http\Controllers;

use App\Models\CourrierDepart;
use App\Models\PieceJointe;
use App\Models\Tabdepot;
use Illuminate\Support\Facades\Storage;

/**
 * Documents joints (disque privé) : servis uniquement par cette route, avec
 * le même contrôle d'accès que le courrier auquel ils appartiennent.
 */
class PieceJointeController extends Controller
{
    private function peutConsulter(PieceJointe $piece): bool
    {
        $courrier = $piece->attachable()->withoutGlobalScopes()->first();
        $user = auth()->user();

        return match (true) {
            $courrier instanceof Tabdepot => $courrier->consultablePar($user),
            $courrier instanceof CourrierDepart => $user->canAccessDepart(),
            default => false,
        };
    }

    public function show(PieceJointe $pieceJointe)
    {
        if (! $this->peutConsulter($pieceJointe)) {
            abort(403, __('Vous n\'avez pas accès à ce document.'));
        }

        if (! Storage::disk('local')->exists($pieceJointe->chemin)) {
            abort(404, __('Document introuvable.'));
        }

        return Storage::disk('local')->response($pieceJointe->chemin, $pieceJointe->nom_original);
    }

    /**
     * Retirer un document joint par erreur : tant que le courrier arrivée est
     * encore à l'Accueil (comme sa modification), ou depuis le registre départ.
     */
    public function destroy(PieceJointe $pieceJointe)
    {
        $courrier = $pieceJointe->attachable()->withoutGlobalScopes()->first();
        $user = auth()->user();

        $autorise = match (true) {
            $courrier instanceof Tabdepot => $user->canAccessDepot()
                && ($courrier->statut_circuit ?? 'accueil') === 'accueil'
                && $pieceJointe->categorie === 'original',
            $courrier instanceof CourrierDepart => $user->canAccessDepart(),
            default => false,
        };

        if (! $autorise) {
            abort(403, __('Ce document ne peut plus être retiré.'));
        }

        $nom = $pieceJointe->nom_original;
        $pieceJointe->supprimer();

        return back()->with('success', __('Le document « :nom » a été retiré.', ['nom' => $nom]));
    }
}
