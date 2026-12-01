<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PieceJointe extends Model
{
    protected $table = 'pieces_jointes';

    protected $fillable = ['attachable_type', 'attachable_id', 'categorie', 'chemin', 'nom_original', 'taille', 'user_id'];

    /** Règle de validation commune à tout fichier joint. */
    public const REGLE = ['file', 'mimes:jpg,jpeg,png,pdf,doc,docx', 'max:10240'];

    public const NOMBRE_MAX = 10;

    public function attachable()
    {
        return $this->morphTo();
    }

    /**
     * Enregistre les fichiers envoyés sur le disque privé et les rattache au
     * courrier donné (arrivée ou départ).
     *
     * @param  UploadedFile[]|null  $fichiers
     */
    public static function enregistrer(Model $courrier, ?array $fichiers, string $categorie): void
    {
        foreach ($fichiers ?? [] as $fichier) {
            if (! $fichier instanceof UploadedFile) {
                continue;
            }

            $courrier->piecesJointes()->create([
                'categorie' => $categorie,
                'chemin' => $fichier->store('pieces-jointes', 'local'),
                'nom_original' => mb_substr($fichier->getClientOriginalName(), 0, 255),
                'taille' => $fichier->getSize(),
                'user_id' => auth()->id(),
            ]);
        }
    }

    /** Supprime le fichier puis la ligne. */
    public function supprimer(): void
    {
        Storage::disk('local')->delete($this->chemin);
        $this->delete();
    }

    public function categorieLabel(): string
    {
        return match ($this->categorie) {
            'reponse' => 'Réponse',
            'depart' => 'Courrier départ',
            default => 'Document',
        };
    }

    public function icone(): string
    {
        return match (strtolower(pathinfo($this->nom_original, PATHINFO_EXTENSION))) {
            'pdf' => 'fa-file-pdf',
            'doc', 'docx' => 'fa-file-word',
            'jpg', 'jpeg', 'png' => 'fa-file-image',
            default => 'fa-file',
        };
    }
}
