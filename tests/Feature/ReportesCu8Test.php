<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReportesCu8Test extends ResultadosCu6Test
{
    public function test_cu8_distingue_personas_de_postulaciones_y_aplica_filtros_sin_duplicar(): void
    {
        $this->otorgar($this->admin, 'Reportes', 'Listar');
        [$call, $offerA] = $this->catedra(3);
        $offerB = DB::table('Oferta_auxiliatura')->insertGetId(['id_convocatoria' => $call, 'cantidad_plazas' => 2], 'id_oferta');
        $matterB = DB::table('Materia')->insertGetId(['nombre' => 'Base de Datos'], 'id_materia');
        DB::table('Oferta_Catedra')->insert(['id_oferta' => $offerB, 'id_materia' => $matterB]);
        DB::table('Asignacion_Evaluador')->insert(['id_oferta' => $offerB, 'id_docente_titular' => 99]);
        $career = DB::table('Carrera')->insertGetId(['nombre' => 'Sistemas'], 'id_carrera');
        $matterA = DB::table('Oferta_Catedra')->where('id_oferta', $offerA)->value('id_materia');
        DB::table('Carrera_materia')->insert([['id_carrera' => $career, 'id_materia' => $matterA], ['id_carrera' => $career, 'id_materia' => $matterB]]);
        $person = DB::table('Persona')->insertGetId(['nombres' => 'Persona', 'apellidos' => 'Única'], 'id_persona');
        DB::table('Postulante')->insert(['id_persona' => $person]);
        DB::table('Postulacion')->insert([
            ['id_postulante' => $person, 'id_oferta' => $offerA, 'estado_habilitacion' => 'Habilitado'],
            ['id_postulante' => $person, 'id_oferta' => $offerB, 'estado_habilitacion' => 'Rechazado'],
        ]);

        $response = $this->actingAs($this->admin, 'web')->getJson("/api/reportes?convocatoria={$call}")->assertOk();
        $response->assertJsonPath('data.indicadores.ofertas', 2)
            ->assertJsonPath('data.indicadores.plazas', 5)
            ->assertJsonPath('data.indicadores.postulantes_unicos', 1)
            ->assertJsonPath('data.indicadores.postulaciones', 2)
            ->assertJsonPath('data.indicadores.habilitados', 1)
            ->assertJsonPath('data.indicadores.rechazados', 1)
            ->assertJsonPath('data.indicadores.plazas_cubiertas', 0)
            ->assertJsonPath('data.indicadores.plazas_vacantes', 5)
            ->assertJsonPath('data.evaluaciones.pendientes', 1)
            ->assertJsonPath('data.por_carrera.0.ofertas', 2)
            ->assertJsonPath('data.por_materia.0.postulaciones', 1);
        $this->getJson("/api/reportes?convocatoria={$call}&tipo=Catedra&oferta={$offerA}")
            ->assertOk()->assertJsonPath('data.indicadores.ofertas', 1)
            ->assertJsonPath('data.indicadores.postulaciones', 1);
    }

    public function test_cu8_reportes_sin_datos_regresan_indicadores_en_cero(): void
    {
        $this->otorgar($this->admin, 'Reportes', 'Listar');
        $emptyCall = DB::table('Convocatoria')->insertGetId([], 'id_convocatoria');
        $this->actingAs($this->admin, 'web')->getJson("/api/reportes?convocatoria={$emptyCall}")->assertOk()
            ->assertJsonPath('data.indicadores.ofertas', 0)
            ->assertJsonPath('data.indicadores.postulantes_unicos', 0)
            ->assertJsonPath('data.evaluaciones.promedio_calificaciones_registradas', null);
    }

    public function test_cu8_requiere_privilegio_para_consultar(): void
    {
        $this->actingAs($this->admin, 'web')->getJson('/api/reportes')->assertForbidden();
    }

    private function otorgar(User $user, string $function, string $action): void
    {
        $functionId = DB::table('Funcionalidad')->insertGetId(['nombre' => $function], 'id_funcionalidad');
        $actionId = DB::table('Accion')->insertGetId(['nombre' => $action], 'id_accion');
        $privilegeId = DB::table('Privilegio')->insertGetId([
            'id_funcionalidad' => $functionId, 'id_accion' => $actionId, 'efecto' => 'Allow',
        ], 'id_privilegio');
        DB::table('Rol_Privilegio')->insert(['id_rol' => $user->id_rol, 'id_privilegio' => $privilegeId]);
    }
}
