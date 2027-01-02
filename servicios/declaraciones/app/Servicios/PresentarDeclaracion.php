<?php

namespace App\Servicios;

use App\Contribuyentes\ConsultaDeContribuyentes;
use App\Enums\EstadoDeclaracion;
use App\Eventos\Outbox;
use App\Models\Declaracion;
use App\Tarifas\ProveedorDeTarifas;
use App\Tarifas\TarifaNoDisponible;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class PresentarDeclaracion
{
    public function __construct(
        private ProveedorDeTarifas $tarifas,
        private ConsultaDeContribuyentes $contribuyentes,
        private Outbox $outbox,
    ) {}

    public function presentar(Declaracion $declaracion): Declaracion
    {
        $this->exigirBorrador($declaracion);

        if (! $this->contribuyentes->estaActivo($declaracion->contribuyente_id)) {
            throw new ConflictHttpException('El contribuyente está inactivo.');
        }

        // Se consulta fuera de la transacción: si tarda, la base no queda bloqueada.
        $impuesto = $this->calcularImpuesto($declaracion);
        // Si no hay tarifa, se deja en borrador y se intenta completar después.
        return DB::transaction(function () use ($declaracion, $impuesto) {
            // Bloquea la fila y vuelve a mirar el estado, 
            // por si llegaron dos solicitudes a la vez.
            $actual = Declaracion::lockForUpdate()->findOrFail($declaracion->id);
            $this->exigirBorrador($actual);

            $actual->estado = EstadoDeclaracion::Presentada;
            $actual->presentada_en = now();
            $actual->impuesto = $impuesto;
            $actual->solicitud_id = Context::get('solicitud_id');
            $actual->save();

            // PENDIENTE: lo escribe Santiago. Guardar aquí el aviso, solo si ya hay impuesto.
            // Reglas, en tests/Feature/OutboxTest.php.

            return $actual;
        });
    }

    // Para las que se presentaron mientras la API de tarifas estaba caída.
    public function completarImpuesto(Declaracion $declaracion): bool
    {
        $impuesto = $this->calcularImpuesto($declaracion);

        if ($impuesto === null) {
            return false;
        }

        DB::transaction(function () use ($declaracion, $impuesto) {
            $actual = Declaracion::lockForUpdate()->findOrFail($declaracion->id);

            // Si otro proceso ya lo calculó, no se toca.
            if ($actual->impuesto === null) {
                $actual->impuesto = $impuesto;
                $actual->save();

                // PENDIENTE: lo escribe Santiago. Ahora sí hay impuesto: guardar el aviso.
            }
        });

        return true;
    }

    // Grado de alcohol x cantidad x valor por grado, en pesos. Nulo si no hay tarifa.
    private function calcularImpuesto(Declaracion $declaracion): ?int
    {
        try {
            $valorPorGrado = $this->tarifas->valorPorGrado($declaracion->unidad);
        } catch (TarifaNoDisponible $e) {
            Log::warning('Impuesto pendiente: no hay tarifa', ['numero' => $declaracion->numero, 'motivo' => $e->getMessage()]);

            return null;
        }

        return (int) round($declaracion->grado_alcohol * $declaracion->cantidad * $valorPorGrado);
    }

    private function exigirBorrador(Declaracion $declaracion): void
    {
        if ($declaracion->estado !== EstadoDeclaracion::Borrador) {
            throw new ConflictHttpException('La declaración ya fue presentada.');
        }
    }
}
