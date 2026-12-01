<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourrierCopie extends Model
{
    protected $table = 'courrier_copies';

    protected $fillable = ['tabdepot_id', 'destinataire', 'destination_type'];

    public function tabdepot()
    {
        return $this->belongsTo(Tabdepot::class, 'tabdepot_id');
    }
}
