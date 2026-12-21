<?php

namespace App\Http\Controllers;

use App\Models\Convocatoria;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PublicarConvocatoriaController extends Controller
{
    public function __invoke(int $convocatoria)
    {
        Gate::authorize('privilege', ['Convocatorias', 'Publicar']);

        $registro = DB::transaction(function () use ($convocatoria): Convocatoria {
            $registro = Convocatoria::query()->lockForUpdate()->findOrFail($convocatoria);

            if (strcasecmp(trim((string) $registro->estado), 'Publicada') === 0) {
                abort(409, 'La convocatoria ya fue publicada.');
            }

            if (trim((string) $registro->estado) !== '') {
                abort(409, 'El estado actual no permite publicar la convocatoria.');
            }

            $ofertas = DB::table('Oferta_auxiliatura')
                ->where('id_convocatoria', $convocatoria)
                ->get(['id_oferta', 'cantidad_plazas']);

            if ($ofertas->isEmpty()) {
                throw ValidationException::withMessages([
                    'ofertas' => ['La convocatoria debe tener al menos una oferta antes de publicarse.'],
                ]);
            }

            foreach ($ofertas as $oferta) {
                if ((int) $oferta->cantidad_plazas < 1) {
                    throw ValidationException::withMessages([
                        'ofertas' => ['Cada oferta debe tener al menos una plaza configurada.'],
                    ]);
                }

                $tieneCatedra = DB::table('Oferta_Catedra')->where('id_oferta', $oferta->id_oferta)->exists();
                $tieneSala = DB::table('Oferta_Sala_Computo')->where('id_oferta', $oferta->id_oferta)->exists();

                if ($tieneCatedra === $tieneSala) {
                    throw ValidationException::withMessages([
                        'ofertas' => ['Cada oferta debe pertenecer a exactamente una modalidad válida.'],
                    ]);
                }

                $aplicaciones = $tieneCatedra
                    ? ['General', 'Cátedra']
                    : ['General', 'Sala de Cómputo'];
                $tieneRequisitoAplicable = DB::table('Convocatoria_Requisito')
                    ->where('id_convocatoria', $convocatoria)
                    ->whereIn('tipo_aplicacion', $aplicaciones)
                    ->exists();

                if (! $tieneRequisitoAplicable) {
                    throw ValidationException::withMessages([
                        'requisitos' => [
                            'Cada oferta debe tener al menos un requisito aplicable antes de publicar la convocatoria.',
                        ],
                    ]);
                }

                if ($tieneSala) {
                    $centimos = (int) DB::table('Area_Oferta')
                        ->where('id_oferta', $oferta->id_oferta)
                        ->selectRaw('COALESCE(SUM(ROUND(ponderacion * 100)), 0) as total')
                        ->value('total');

                    if ($centimos !== 10000) {
                        throw ValidationException::withMessages([
                            'ofertas' => ['Las áreas ponderadas de cada oferta de Sala de Cómputo deben sumar 100 %.'],
                        ]);
                    }
                }
            }

            $registro->forceFill(['estado' => 'Publicada'])->save();

            return $registro->refresh();
        });

        return response()->json(['data' => $registro]);
    }
}
