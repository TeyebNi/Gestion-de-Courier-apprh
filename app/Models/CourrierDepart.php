<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CourrierDepart extends Model
{
    use SoftDeletes;

    protected $table = 'courriers_depart';

    protected $fillable = [
        'reference', 'date_envoi', 'destinataire', 'objet', 'expediteur', 'signataire',
        'mode_envoi', 'tabdepot_id', 'observations', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'date_envoi' => 'date',
        ];
    }

    public const MODES_ENVOI = [
        'main_propre' => 'Remis en main propre',
        'porteur' => 'Par porteur / planton',
        'poste' => 'Par la poste',
        'email' => 'Par e-mail',
        'autre' => 'Autre',
    ];

    /** Numérotation propre au départ, distincte de l'arrivée (001, 002...). */
    public static function referencePour(int $id): string
    {
        return 'D-' . sprintf('%03d', $id);
    }

    public function modeEnvoiLabel(): ?string
    {
        return $this->mode_envoi ? (self::MODES_ENVOI[$this->mode_envoi] ?? $this->mode_envoi) : null;
    }

    public function courrierArrivee()
    {
        return $this->belongsTo(Tabdepot::class, 'tabdepot_id')->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function piecesJointes()
    {
        return $this->morphMany(PieceJointe::class, 'attachable');
    }
}
