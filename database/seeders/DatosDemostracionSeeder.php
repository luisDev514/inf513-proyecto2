<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatosDemostracionSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Los datos de demostración solo se preparan en local o testing.');
        }

        DB::transaction(function (): void {
            $roles = [];
            foreach ([
                'Administrador de demostración' => 'Cuenta exclusiva para demostración local.',
                'Decano de demostración' => 'Cuenta exclusiva de demostración con consulta de seguimiento.',
                'Vicedecano de demostración' => 'Cuenta exclusiva de demostración para gestión administrativa.',
                'Asistente Administrativa de demostración' => 'Cuenta de demostración para revisión de requisitos y registro de méritos.',
                'Evaluador de demostración' => 'Cuenta exclusiva de docente evaluador de demostración.',
                'Postulante de demostración' => 'Cuenta exclusiva de postulante de demostración.',
            ] as $name => $description) {
                $roles[$name] = $this->row('Rol', ['nombre' => $name], ['descripcion' => $description])['id_rol'];
            }

            $permissions = [
                'Usuarios' => ['Listar', 'Consultar', 'Registrar', 'Validar'],
                'Convocatorias' => ['Listar', 'Consultar', 'Registrar', 'Editar', 'Publicar'],
                'Carreras' => ['Listar', 'Registrar', 'Editar'], 'Roles' => ['Listar', 'Editar'],
                'Materias' => ['Listar', 'Registrar', 'Editar'], 'Aulas' => ['Listar', 'Registrar', 'Editar'],
                'TiposLaboratorio' => ['Listar', 'Registrar', 'Editar'], 'TiposDocumentales' => ['Listar', 'Registrar', 'Editar'],
                'Requisitos' => ['Listar', 'Registrar', 'Editar'], 'AreasConocimiento' => ['Listar', 'Registrar', 'Editar'],
                'Postulaciones' => ['Listar', 'Registrar', 'Validar'], 'Meritos' => ['Listar', 'Registrar'],
                'Evaluaciones' => ['Listar', 'Asignar', 'Registrar', 'Modificar', 'Reprogramar'],
                'Resultados' => ['Listar', 'Calcular', 'Publicar'], 'Designaciones' => ['Listar', 'Registrar'],
                'Proceso' => ['Listar'], 'Auditoria' => ['Listar'], 'Reportes' => ['Listar'],
            ];
            foreach ($permissions as $featureName => $actions) {
                $feature = $this->row('Funcionalidad', ['nombre' => $featureName], ['descripcion' => "Funcionalidad {$featureName}."]);
                foreach ($actions as $actionName) {
                    $action = $this->row('Accion', ['nombre' => $actionName], ['descripcion' => "{$actionName} para {$featureName}."]);
                    $privilege = $this->row('Privilegio', [
                        'id_funcionalidad' => $feature['id_funcionalidad'], 'id_accion' => $action['id_accion'], 'efecto' => 'Allow',
                    ], []);
                    DB::table('Rol_Privilegio')->insertOrIgnore(['id_rol' => $roles['Administrador de demostración'], 'id_privilegio' => $privilege['id_privilegio']]);
                }
            }
            $this->grant($roles['Decano de demostración'], 'Proceso', ['Listar']);
            $this->grant($roles['Decano de demostración'], 'Auditoria', ['Listar']);
            $this->grant($roles['Decano de demostración'], 'Reportes', ['Listar']);
            $this->grant($roles['Vicedecano de demostración'], 'Convocatorias', ['Listar', 'Consultar', 'Registrar', 'Editar', 'Publicar']);
            foreach (['Carreras', 'Materias', 'Aulas', 'TiposLaboratorio', 'Requisitos', 'AreasConocimiento'] as $feature) {
                $this->grant($roles['Vicedecano de demostración'], $feature, ['Listar', 'Registrar', 'Editar']);
            }
            $this->grant($roles['Vicedecano de demostración'], 'Evaluaciones', ['Listar', 'Asignar']);
            $this->grant($roles['Vicedecano de demostración'], 'Postulaciones', ['Listar', 'Validar']);
            $this->grant($roles['Vicedecano de demostración'], 'Meritos', ['Listar', 'Registrar']);
            $this->grant($roles['Vicedecano de demostración'], 'Resultados', ['Listar', 'Calcular', 'Publicar']);
            $this->grant($roles['Vicedecano de demostración'], 'Designaciones', ['Listar', 'Registrar']);
            $this->grant($roles['Asistente Administrativa de demostración'], 'Postulaciones', ['Listar', 'Validar']);
            $this->grant($roles['Asistente Administrativa de demostración'], 'Meritos', ['Listar', 'Registrar']);
            $this->grant($roles['Evaluador de demostración'], 'Evaluaciones', ['Listar', 'Registrar']);
            $this->grant($roles['Postulante de demostración'], 'Postulaciones', ['Listar', 'Registrar']);

            $admin = $this->account('admin.demo@example.test', 'demo-admin', 'Administrador', 'Demostración', 'DEMO-ADMIN', $roles['Administrador de demostración'], false);
            $dean = $this->account('decano.demo@example.test', 'demo-decano', 'Daniel', 'Decano', 'DEMO-DECANO', $roles['Decano de demostración'], false);
            $vice = $this->account('vicedecano.demo@example.test', 'demo-vicedecano', 'Violeta', 'Vicedecana', 'DEMO-VICE', $roles['Vicedecano de demostración'], false);
            $assistant = $this->account('asistente.demo@example.test', 'demo-asistente', 'Andrea', 'Asistente Administrativa', 'DEMO-ASIST', $roles['Asistente Administrativa de demostración'], false);
            $teacher = $this->account('evaluador.demo@example.test', 'demo-evaluador', 'Eva', 'Evaluadora', 'DEMO-EVAL', $roles['Evaluador de demostración'], true);
            $applicant = $this->account('postulante.demo@example.test', 'demo-postulante', 'Pablo', 'Postulante', 'DEMO-POST', $roles['Postulante de demostración'], false);
            $applicant2 = $this->account('postulante2.demo@example.test', 'demo-postulante2', 'Paula', 'Postulante Dos', 'DEMO-POST2', $roles['Postulante de demostración'], false);
            $applicant3 = $this->account('postulante3.demo@example.test', 'demo-postulante3', 'Pedro', 'Postulante Tres', 'DEMO-POST3', $roles['Postulante de demostración'], false);

            $career = $this->row('Carrera', ['nombre' => 'Ingeniería de Sistemas (demo)'], []);
            DB::table('Carrera')->where('id_carrera', $career['id_carrera'])
                ->whereNull('codigo')->update(['codigo' => 'DEMO-SIS']);
            $subject = $this->row('Materia', ['codigo' => 'DEMO101'], ['nombre' => 'Programación I (demo)']);
            DB::table('Carrera_materia')->insertOrIgnore(['id_carrera' => $career['id_carrera'], 'id_materia' => $subject['id_materia']]);
            $classroom = $this->row('Aula', ['nombre' => 'Aula demostración'], []);
            $labType = $this->row('Tipo_Laboratorio', ['nombre' => 'Sala de Cómputo (demo)'], []);
            $area = $this->row('Area_conocimiento', ['nombre' => 'Computación (demo)'], []);
            $documentType = $this->row('Tipo_Documento', ['nombre' => 'Formulario oficial de méritos'], ['descripcion' => 'Formulario ficticio para demostración.']);
            $identityType = $this->row('Tipo_Documento', ['nombre' => 'Documento de identidad (demo)'], ['descripcion' => 'Documento ficticio para demostración.']);
            $requirement = $this->row('Requisito', ['nombre' => 'Identificación vigente (demo)'], ['descripcion' => 'Documento ficticio de demostración.', 'tipo_aplicacion' => 'General', 'tipo_acreditacion' => 'Documental']);

            $now = now();
            $active = $this->row('Convocatoria', ['numero' => 901, 'gestion' => (int) $now->year], [
                'estado' => 'Publicada', 'fecha_apertura' => $now->copy()->subDays(2), 'fecha_cierre' => $now->copy()->addDays(10),
                'fecha_inicio_evaluacion' => $now->copy()->addDays(12), 'fecha_publicacion_resultados' => null, 'fecha_finalizacion' => null, 'max_postulaciones' => 3,
            ]);
            $review = $this->row('Convocatoria', ['numero' => 902, 'gestion' => (int) $now->year], [
                'estado' => 'En evaluación', 'fecha_apertura' => $now->copy()->subDays(20), 'fecha_cierre' => $now->copy()->subDays(5),
                'fecha_inicio_evaluacion' => $now->copy()->subDays(2), 'fecha_publicacion_resultados' => null, 'fecha_finalizacion' => null, 'max_postulaciones' => 3,
            ]);
            $past = $this->row('Convocatoria', ['numero' => 903, 'gestion' => (int) $now->year - 1], [
                'estado' => 'Finalizada', 'fecha_apertura' => $now->copy()->subYear()->subDays(30), 'fecha_cierre' => $now->copy()->subYear()->subDays(15),
                'fecha_inicio_evaluacion' => $now->copy()->subYear()->subDays(10), 'fecha_publicacion_resultados' => $now->copy()->subYear()->subDays(2),
                'fecha_finalizacion' => $now->copy()->subYear(), 'max_postulaciones' => 3,
            ]);
            $req = $this->row('Convocatoria_Requisito', ['id_convocatoria' => $active['id_convocatoria'], 'id_requisito' => $requirement['id_requisito']], [
                'nombre' => $requirement['nombre'], 'descripcion' => $requirement['descripcion'], 'tipo_aplicacion' => $requirement['tipo_aplicacion'], 'tipo_acreditacion' => $requirement['tipo_acreditacion'],
            ]);
            $this->row('Convocatoria_Requisito', ['id_convocatoria' => $review['id_convocatoria'], 'id_requisito' => $requirement['id_requisito']], [
                'nombre' => $requirement['nombre'], 'descripcion' => $requirement['descripcion'], 'tipo_aplicacion' => $requirement['tipo_aplicacion'], 'tipo_acreditacion' => $requirement['tipo_acreditacion'],
            ]);
            $pastRequirement = $this->row('Convocatoria_Requisito', ['id_convocatoria' => $past['id_convocatoria'], 'id_requisito' => $requirement['id_requisito']], [
                'nombre' => $requirement['nombre'], 'descripcion' => $requirement['descripcion'], 'tipo_aplicacion' => $requirement['tipo_aplicacion'], 'tipo_acreditacion' => $requirement['tipo_acreditacion'],
            ]);

            $activeChair = $this->offer($active['id_convocatoria'], $subject['id_materia'], null, 2);
            $activeLab = $this->offer($active['id_convocatoria'], null, $labType['id_tipo_laboratorio'], 1);
            $reviewOffer = $this->offer($review['id_convocatoria'], $subject['id_materia'], null, 2);
            $pastOffer = $this->offer($past['id_convocatoria'], $subject['id_materia'], null, 2);
            $pastDesignationOffer = $this->offer($past['id_convocatoria'], $subject['id_materia'], null, 1);
            $areaOffer = $this->row('Area_Oferta', ['id_oferta' => $activeLab['id_oferta'], 'id_area_conocimiento' => $area['id_area_conocimiento']], ['ponderacion' => 100]);
            $schedule = $this->row('Horario', ['hora_inicio' => '08:00:00', 'hora_fin' => '10:00:00'], []);
            $turn = $this->row('Turno', ['id_horario' => $schedule['id_horario'], 'id_aula' => $classroom['id_aula']], []);
            $offerTurn = $this->row('Oferta_Turno', ['id_oferta' => $activeLab['id_oferta'], 'id_turno' => $turn['id_turno']], []);
            $chairAssign = $this->assignment($activeChair['id_oferta'], null, $teacher['persona']);
            $labAssign = $this->assignment($activeLab['id_oferta'], $areaOffer['id_area_oferta'], $teacher['persona']);
            $reviewAssign = $this->assignment($reviewOffer['id_oferta'], null, $teacher['persona']);
            $pastAssign = $this->assignment($pastOffer['id_oferta'], null, $teacher['persona']);
            $pastDesignationAssign = $this->assignment($pastDesignationOffer['id_oferta'], null, $teacher['persona']);

            $this->document($applicant['persona'], $active['id_convocatoria'], $documentType['id_tipo_documento'], 'Expediente de méritos ficticio');
            $this->document($applicant['persona'], $review['id_convocatoria'], $documentType['id_tipo_documento'], 'Formulario de méritos revisión');
            $reviewIdentity = $this->document($applicant['persona'], $review['id_convocatoria'], $identityType['id_tipo_documento'], 'Identificación revisión');
            $postObserved = $this->application($applicant['persona'], $reviewOffer['id_oferta'], null, null, null, null);
            $reviewReq = DB::table('Convocatoria_Requisito')->where('id_convocatoria', $review['id_convocatoria'])->first();
            $this->verification($postObserved, $reviewReq, 'Observado', now()->subHours(2), $admin['user'], $reviewIdentity);

            $activeChairApp = $this->application($applicant['persona'], $activeChair['id_oferta'], null, null, 30, null);
            $activeIdentity = $this->document($applicant['persona'], $active['id_convocatoria'], $identityType['id_tipo_documento'], 'Identificación ficticia');
            $this->verification($activeChairApp, $req, null, null, null, $activeIdentity);
            $activeLabApp = $this->application($applicant2['persona'], $activeLab['id_oferta'], null, null, 25, null);
            $this->document($applicant2['persona'], $active['id_convocatoria'], $documentType['id_tipo_documento'], 'Expediente de méritos ficticio 2');
            $activeIdentity2 = $this->document($applicant2['persona'], $active['id_convocatoria'], $identityType['id_tipo_documento'], 'Identificación ficticia 2');
            $this->verification($activeLabApp, $req, null, null, null, $activeIdentity2);
            $rejectedApp = $this->application($applicant3['persona'], $activeLab['id_oferta'], 'Rechazado', now(), null, null);
            DB::table('Postulacion')->where('id_postulacion', $rejectedApp['id_postulacion'])->update(['id_usuario_revisor' => $admin['user']]);
            $activeIdentity3 = $this->document($applicant3['persona'], $active['id_convocatoria'], $identityType['id_tipo_documento'], 'Identificación ficticia 3');
            $this->verification($rejectedApp, $req, 'Observado', now()->subDays(3), $admin['user'], $activeIdentity3);

            $pastApps = [];
            foreach ([[$applicant['persona'], 30], [$applicant2['persona'], 30], [$applicant3['persona'], 25]] as [$person, $meritScore]) {
                $post = $this->application($person, $pastOffer['id_oferta'], 'Habilitado', $now->copy()->subYear(), $meritScore, $meritScore + 45);
                $pastApps[] = $post;
                $this->document($person, $past['id_convocatoria'], $documentType['id_tipo_documento'], 'Formulario de méritos histórico ficticio');
                $identity = $this->document($person, $past['id_convocatoria'], $identityType['id_tipo_documento'], 'Identificación histórica ficticia');
                $this->verification($post, $pastRequirement, 'Cumplido', $now->copy()->subYear()->subDays(12), $admin['user'], $identity);
                $this->evaluation($post, $pastAssign['id_asignacion_evaluador'], $teacher['persona'], $teacher['user'], 75);
            }
            $designatedPost = $this->application($applicant3['persona'], $pastDesignationOffer['id_oferta'], 'Habilitado', $now->copy()->subYear(), 25, 73);
            $pastApps[] = $designatedPost;
            $this->verification($designatedPost, $pastRequirement, 'Cumplido', $now->copy()->subYear()->subDays(12), $admin['user'], null);
            $this->evaluation($designatedPost, $pastDesignationAssign['id_asignacion_evaluador'], $teacher['persona'], $teacher['user'], 80);
            $this->evaluation($activeChairApp, $chairAssign['id_asignacion_evaluador'], $teacher['persona'], $teacher['user'], 80);
            // Sala de Cómputo has an assigned evaluator but its applicant's exam remains pending.
            DB::table('Postulacion')->where('id_postulacion', $activeChairApp['id_postulacion'])->update(['puntaje_examen' => 48, 'puntaje_final' => 78]);
            DB::table('Postulacion')->where('id_postulacion', $pastApps[0]['id_postulacion'])->update(['puntaje_examen' => 45, 'puntaje_final' => 75]);
            DB::table('Postulacion')->where('id_postulacion', $pastApps[1]['id_postulacion'])->update(['puntaje_examen' => 45, 'puntaje_final' => 75]);
            DB::table('Postulacion')->where('id_postulacion', $pastApps[2]['id_postulacion'])->update(['puntaje_examen' => 45, 'puntaje_final' => 70]);
            DB::table('Postulacion')->where('id_postulacion', $pastApps[3]['id_postulacion'])->update(['puntaje_examen' => 48, 'puntaje_final' => 73]);
            $execution = $this->row('Ejecucion_Calculo_Resultados', ['id_convocatoria' => $past['id_convocatoria'], 'id_usuario' => $admin['user'], 'estado' => 'Completado'], ['fecha_ejecucion' => $past['fecha_publicacion_resultados']]);
            foreach ($pastApps as $post) {
                $evaluation = DB::table('Evaluacion')->where('id_postulacion', $post['id_postulacion'])->first();
                if ($evaluation) {
                    $this->row('Auditoria_Calificacion', ['id_evaluacion' => $evaluation->id_evaluacion], [
                        'valor_anterior' => null, 'valor_nuevo' => 75, 'justificacion' => 'Registro inicial de calificación para demostración.',
                        'fecha' => $now->copy()->subYear()->subDays(10), 'id_usuario' => $teacher['user'],
                    ]);
                }
            }
            $this->row('Designacion', ['id_postulacion' => $pastApps[3]['id_postulacion']], [
                'id_oferta_turno' => null, 'fecha_inicio' => $now->copy()->subYear()->toDateString(), 'fecha_fin' => $now->copy()->subYear()->addMonths(6)->toDateString(),
                'eliminado' => false, 'id_usuario_designacion' => $admin['user'],
            ]);
            unset($execution);
            Storage::disk('local')->put('demo/expediente.pdf', $this->pdfDemo());
        });
    }

    private function row(string $table, array $key, array $values): array
    {
        $query = DB::table($table);
        foreach ($key as $column => $value) {
            $query->where($column, $value);
        }
        $existing = $query->first();
        if ($existing) {
            return (array) $existing;
        }
        DB::table($table)->insert($key + $values);
        $query = DB::table($table);
        foreach ($key as $column => $value) {
            $query->where($column, $value);
        }

        return (array) $query->first();
    }

    private function grant(int $role, string $feature, array $actions): void
    {
        $idFeature = DB::table('Funcionalidad')->where('nombre', $feature)->value('id_funcionalidad');
        foreach ($actions as $action) {
            $idAction = DB::table('Accion')->where('nombre', $action)->value('id_accion');
            $idPrivilege = DB::table('Privilegio')->where(['id_funcionalidad' => $idFeature, 'id_accion' => $idAction, 'efecto' => 'Allow'])->value('id_privilegio');
            DB::table('Rol_Privilegio')->insertOrIgnore(['id_rol' => $role, 'id_privilegio' => $idPrivilege]);
        }
    }

    private function account(string $email, string $username, string $first, string $last, string $document, int $role, bool $teacher): array
    {
        $person = $this->row('Persona', ['numero_documento' => $document], ['nombres' => $first, 'apellidos' => $last, 'correo' => $email, 'telefono' => '70000000']);
        if ($teacher) {
            DB::table('Docente')->insertOrIgnore(['id_persona' => $person['id_persona']]);
        } elseif ($role === DB::table('Rol')->where('nombre', 'Postulante de demostración')->value('id_rol')) {
            DB::table('Postulante')->insertOrIgnore(['id_persona' => $person['id_persona']]);
        }
        $user = $this->row('Usuario', ['correo_acceso' => $email], ['id_persona' => $person['id_persona'], 'id_rol' => $role, 'nombre_usuario' => $username, 'password_hash' => Hash::make('DemoLocal2026!'), 'estado' => 'Habilitado']);
        if ((int) $user['id_rol'] !== $role) {
            DB::table('Usuario')->where('id_usuario', $user['id_usuario'])->update(['id_rol' => $role]);
        }

        return ['persona' => (int) $person['id_persona'], 'user' => (int) $user['id_usuario']];
    }

    private function offer(int $call, ?int $subject, ?int $labType, int $places): array
    {
        $offer = $this->row('Oferta_auxiliatura', ['id_convocatoria' => $call, 'cantidad_plazas' => $places], []);
        if ($subject) {
            DB::table('Oferta_Catedra')->insertOrIgnore(['id_oferta' => $offer['id_oferta'], 'id_materia' => $subject]);
        } else {
            DB::table('Oferta_Sala_Computo')->insertOrIgnore(['id_oferta' => $offer['id_oferta'], 'id_tipo_laboratorio' => $labType]);
        }

        return $offer;
    }

    private function assignment(int $offer, ?int $area, int $teacher): array
    {
        return $this->row('Asignacion_Evaluador', ['id_oferta' => $offer, 'id_area_oferta' => $area], ['id_docente_titular' => $teacher]);
    }

    private function document(int $person, int $call, int $type, string $name): int
    {
        $document = $this->row('Documento_Postulacion', ['id_postulante' => $person, 'id_convocatoria' => $call, 'id_tipo_documento' => $type], [
            'archivo' => 'demo/expediente.pdf', 'fecha_carga' => now(),
        ]);

        return (int) $document['id_documento'];
    }

    private function application(int $person, int $offer, ?string $status, mixed $date, ?float $merits, ?float $final): array
    {
        return $this->row('Postulacion', ['id_postulante' => $person, 'id_oferta' => $offer], [
            'id_usuario_revisor' => null, 'estado_habilitacion' => $status, 'fecha_habilitacion' => $date,
            'puntaje_meritos' => $merits, 'puntaje_examen' => null, 'puntaje_final' => $final, 'observacion_habilitacion' => null,
        ]);
    }

    private function verification(array $application, object|array $requirement, ?string $status, mixed $date, ?int $reviewer, ?int $document): void
    {
        $r = (array) $requirement;
        $row = $this->row('Verificacion_Requisito', ['id_postulacion' => $application['id_postulacion'], 'id_convocatoria_requisito' => $r['id_convocatoria_requisito']], [
            'estado' => $status, 'fecha_verificacion' => $date, 'id_usuario_responsable' => $reviewer,
            'observaciones' => $status === 'Observado' ? 'Adjuntar una imagen más legible.' : null,
        ]);
        if ($document) {
            DB::table('Verificacion_documento')->insertOrIgnore(['id_verificacion' => $row['id_verificacion'], 'id_documento' => $document]);
        }
    }

    private function evaluation(array $application, int $assignment, int $teacher, int $user, float $score): void
    {
        $this->row('Evaluacion', ['id_postulacion' => $application['id_postulacion'], 'id_asignacion_evaluador' => $assignment], [
            'fecha_programada' => now()->subYear(), 'fecha_realizacion' => now()->subYear(), 'calificacion' => $score,
            'evidencia_examen' => null, 'estado' => 'Completada', 'id_docente_calificador' => $teacher, 'id_usuario_registro' => $user,
        ]);
    }

    private function pdfDemo(): string
    {
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $content = 'BT /F1 12 Tf 50 750 Td (Documento ficticio de demostracion) Tj ET';
        $objects[] = '<< /Length '.strlen($content)." >>\nstream\n{$content}\nendstream";
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $number = $index + 1;
            $offsets[] = strlen($pdf);
            $pdf .= "{$number} 0 obj\n{$object}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }
}
