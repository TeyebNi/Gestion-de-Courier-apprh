<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceNotification extends Model
{
    protected $fillable = ['service', 'iddmd', 'message', 'is_read'];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
        ];
    }
}
