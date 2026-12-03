<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro de errores de la aplicación. Ojo: dentro de App\Models, "Exception"
 * se refiere a este modelo y no a la clase \Exception de PHP.
 */
#[Fillable(['class', 'message', 'code', 'file', 'line', 'trace', 'method', 'url', 'user_id', 'resolved_at'])]
class Exception extends Model
{
    protected function casts(): array
    {
        return [
            'line' => 'integer',
            'resolved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
