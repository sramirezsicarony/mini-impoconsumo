<?php

namespace App\Eventos;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

// Un aviso guardado en la base, a la espera de ser publicado en RabbitMQ.
class EventoSaliente extends Model
{
    // El ID único del evento. Con él se reconoce un aviso repetido.
    use HasUuids;

    protected $table = 'outbox';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['datos' => 'array', 'publicado_en' => 'datetime'];
    }
}
