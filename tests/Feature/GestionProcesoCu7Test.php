<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;

class GestionProcesoCu7Test extends EvaluacionesCu5Test
{
    public function test_cu7_registra_modificacion_con_responsable_y_limita_a_una(): void
    {
        [$teacher, $offer] = $this->docenteConOferta('Catedra');
        $postulacion = $this->postulacion($offer, 'Habilitado');
        $assignment = $this->asignacion($offer, $teacher);
        $this->actingAs($teacher, 'web')->postJson("/api/evaluaciones/postulaciones/{$postulacion}/asignaciones/{$assignment}/calificacion", ['calificacion' => 70])->assertCreated();
        $evaluation = (int) DB::table('Evaluacion')->value('id_evaluacion');
        $this->otorgar($teacher, 'Evaluaciones', 'Modificar');
        $this->otorgar($teacher, 'Auditoria', 'Listar');

        $this->patchJson("/api/evaluaciones/{$evaluation}/calificacion", [
            'calificacion' => 85,
            'justificacion' => 'Corrección del acta oficial de examen.',
        ])->assertCreated()->assertJsonPath('data.valor_anterior', 70)->assertJsonPath('data.valor_nuevo', 85);
        $this->assertDatabaseHas('Auditoria_Calificacion', [
            'id_evaluacion' => $evaluation,
            'valor_anterior' => 70,
            'valor_nuevo' => 85,
            'id_usuario' => $teacher->id_usuario,
        ]);
        $this->getJson('/api/proceso/auditorias')->assertOk()->assertJsonPath('data.0.usuario', $teacher->nombre_usuario);
        $this->patchJson("/api/evaluaciones/{$evaluation}/calificacion", [
            'calificacion' => 90,
            'justificacion' => 'Segundo cambio que debe rechazarse.',
        ])->assertStatus(409);
    }

    public function test_cu7_restringe_consulta_y_muestra_avance_actual_de_convocatoria(): void
    {
        [$teacher, $offer] = $this->docenteConOferta('Catedra');
        $this->postulacion($offer, 'Pendiente');
        $this->otorgar($teacher, 'Proceso', 'Listar');
        $this->actingAs($teacher, 'web')->getJson('/api/proceso/convocatorias')->assertOk()
            ->assertJsonPath('data.0.postulaciones', 1)
            ->assertJsonPath('data.0.postulaciones_por_estado.Pendiente', 1);

    }

    public function test_cu7_consultas_estan_protegidas_por_privilegio(): void
    {
        $user = $this->crearDocente('sin-permiso@example.test');
        $this->actingAs($user, 'web')->getJson('/api/proceso/convocatorias')->assertForbidden();
        $this->getJson('/api/proceso/auditorias')->assertForbidden();
    }

    public function test_cu7_reprograma_evaluacion_y_conserva_fecha_motivo_y_responsable(): void
    {
        [$teacher, $offer] = $this->docenteConOferta('Catedra');
        $postulacion = $this->postulacion($offer, 'Habilitado');
        $assignment = $this->asignacion($offer, $teacher);
        $this->actingAs($teacher, 'web')->postJson("/api/evaluaciones/postulaciones/{$postulacion}/asignaciones/{$assignment}/calificacion", ['calificacion' => 70])->assertCreated();
        $evaluation = (int) DB::table('Evaluacion')->value('id_evaluacion');
        $before = now()->addDay()->startOfSecond();
        DB::table('Evaluacion')->where('id_evaluacion', $evaluation)->update(['fecha_programada' => $before]);
        $this->otorgar($teacher, 'Evaluaciones', 'Reprogramar');
        $after = now()->addDays(3)->startOfSecond();

        $this->patchJson("/api/evaluaciones/{$evaluation}/reprogramacion", [
            'fecha_nueva' => $after->toDateTimeString(),
            'motivo' => 'Reprogramación por indisponibilidad de aula.',
        ])->assertCreated()->assertJsonPath('data.id_usuario', $teacher->id_usuario);
        $this->assertDatabaseHas('Reprogramacion_Evaluacion', [
            'id_evaluacion' => $evaluation,
            'fecha_anterior' => $before->toDateTimeString(),
            'fecha_nueva' => $after->toDateTimeString(),
            'id_usuario' => $teacher->id_usuario,
        ]);
    }
}
