<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DemandeHistorique extends Model
{
    use HasFactory;

    protected $table = 'demande_historiques';

    protected $fillable = [
        'tabdepot_id',
        'de_statut',
        'vers_statut',
        'user_id',
        'commentaire',
    ];

    /**
     * Commentaire sans les annotations du Maire, pour qui n'a pas à les lire
     * (Accueil). Les entrées du Cabinet ont la forme « Annotations du Maire :
     * <texte> — <suite> », où la suite commence toujours par l'un des
     * marqueurs ci-dessous : on ne garde que cette suite (la destination).
     * Le dernier marqueur trouvé est retenu, pour qu'un « — » tapé dans le
     * texte des annotations ne fasse rien fuiter.
     */
    public function commentaireSansAnnotations(): ?string
    {
        $commentaire = $this->commentaire;

        if ($commentaire === null || ! str_starts_with($commentaire, 'Annotations du Maire : ')) {
            return $commentaire;
        }

        if (preg_match('/^Annotations du Maire : .* — ((?:Envoyée vers|Transmise à|Classée sans destination).*)$/su', $commentaire, $m)) {
            return $m[1];
        }

        return 'Annotations du Maire enregistrées.';
    }

    public function tabdepot()
    {
        return $this->belongsTo(Tabdepot::class, 'tabdepot_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
