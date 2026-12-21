<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatosInstitucionalesSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $roles = [];
            foreach ([
                'Administrador' => 'Administración integral del sistema.',
                'Decano' => 'Consulta de seguimiento institucional.',
                'Vicedecano' => 'Gestión administrativa del proceso de auxiliaturas.',
                'Asistente Administrativa' => 'Revisión de requisitos y registro de méritos.',
                'Docente Evaluador' => 'Evaluación de postulantes asignados.',
                'Postulante' => 'Registro y seguimiento de postulaciones propias.',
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
                    DB::table('Rol_Privilegio')->insertOrIgnore(['id_rol' => $roles['Administrador'], 'id_privilegio' => $privilege['id_privilegio']]);
                }
            }
            $this->grant($roles['Decano'], 'Proceso', ['Listar']);
            $this->grant($roles['Decano'], 'Auditoria', ['Listar']);
            $this->grant($roles['Decano'], 'Reportes', ['Listar']);
            $this->grant($roles['Vicedecano'], 'Convocatorias', ['Listar', 'Consultar', 'Registrar', 'Editar', 'Publicar']);
            foreach (['Carreras', 'Materias', 'Aulas', 'TiposLaboratorio', 'Requisitos', 'AreasConocimiento'] as $feature) {
                $this->grant($roles['Vicedecano'], $feature, ['Listar', 'Registrar', 'Editar']);
            }
            $this->grant($roles['Vicedecano'], 'Evaluaciones', ['Listar', 'Asignar']);
            $this->grant($roles['Vicedecano'], 'Postulaciones', ['Listar', 'Validar']);
            $this->grant($roles['Vicedecano'], 'Meritos', ['Listar', 'Registrar']);
            $this->grant($roles['Vicedecano'], 'Resultados', ['Listar', 'Calcular', 'Publicar']);
            $this->grant($roles['Vicedecano'], 'Designaciones', ['Listar', 'Registrar']);
            $this->grant($roles['Asistente Administrativa'], 'Postulaciones', ['Listar', 'Validar']);
            $this->grant($roles['Asistente Administrativa'], 'Meritos', ['Listar', 'Registrar']);
            $this->grant($roles['Docente Evaluador'], 'Evaluaciones', ['Listar', 'Registrar']);
            $this->grant($roles['Postulante'], 'Postulaciones', ['Listar', 'Registrar']);

            $admin = $this->account('admin@uagrm.edu.bo', '100000', 'Administrador', 'Sistema', '100000', $roles['Administrador'], false);
            $dean = $this->account('miguel.peinado@uagrm.edu.bo', '100001', 'Miguel Jesús', 'Peinado Pereira', '100001', $roles['Decano'], false);
            $vice = $this->account('mauricio.caballero@uagrm.edu.bo', '100002', 'Mauricio Christian', 'Caballero Rúa', '100002', $roles['Vicedecano'], false);
            $assistant = $this->account('asistente.administrativa@uagrm.edu.bo', '100003', 'Andrea', 'Asistente Administrativa', '100003', $roles['Asistente Administrativa'], false);
            $teacher = $this->account('mario.lopez@uagrm.edu.bo', '100004', 'Mario', 'Lopez', '100004', $roles['Docente Evaluador'], true);
            $teacher2 = $this->account('jorge.gonzales@uagrm.edu.bo', '100005', 'Jorge', 'Gonzales', '100005', $roles['Docente Evaluador'], true);
            $teacher3 = $this->account('rolando.martinez@uagrm.edu.bo', '100006', 'Rolando', 'Martinez', '100006', $roles['Docente Evaluador'], true);
            $applicant = $this->account('21500001@uagrm.edu.bo', '21500001', 'Pablo', 'Postulante', '21500001', $roles['Postulante'], false);
            $applicant2 = $this->account('21500002@uagrm.edu.bo', '21500002', 'Paula', 'Postulante Dos', '21500002', $roles['Postulante'], false);
            $applicant3 = $this->account('21500003@uagrm.edu.bo', '21500003', 'Pedro', 'Postulante Tres', '21500003', $roles['Postulante'], false);

            $careers = [];
            foreach ([
                ['codigo' => '187-4', 'nombre' => 'Ingeniería de Sistemas'],
                ['codigo' => '187-5', 'nombre' => 'Ingeniería en Redes y Telecomunicaciones'],
                ['codigo' => '187-6', 'nombre' => 'Ingeniería Informática'],
                ['codigo' => '323-0', 'nombre' => 'Ingeniería en Robótica'],
            ] as $careerData) {
                $career = DB::table('Carrera')->where('codigo', $careerData['codigo'])->first()
                    ?? DB::table('Carrera')->where('nombre', $careerData['nombre'])->first();
                if ($career) {
                    DB::table('Carrera')->where('id_carrera', $career->id_carrera)->update($careerData);
                    $career = (array) DB::table('Carrera')->where('id_carrera', $career->id_carrera)->first();
                } else {
                    $career = $this->row('Carrera', ['codigo' => $careerData['codigo']], ['nombre' => $careerData['nombre']]);
                }
                $careers[$careerData['codigo']] = $career;
            }
            $subjects = [];
            foreach ([
                ['codigo' => 'INF110', 'nombre' => 'Introducción a la Informática'],
                ['codigo' => 'INF220', 'nombre' => 'Estructuras de Datos I'],
                ['codigo' => 'INF433', 'nombre' => 'Redes I'],
                ['codigo' => 'INF422', 'nombre' => 'Ing. de Software I'],
            ] as $subjectData) {
                $subjects[$subjectData['codigo']] = $this->row('Materia', ['codigo' => $subjectData['codigo']], ['nombre' => $subjectData['nombre']]);
                DB::table('Materia')->where('id_materia', $subjects[$subjectData['codigo']]['id_materia'])->update(['nombre' => $subjectData['nombre']]);
                foreach (['187-4', '187-5', '187-6'] as $careerCode) {
                    DB::table('Carrera_materia')->insertOrIgnore([
                        'id_carrera' => $careers[$careerCode]['id_carrera'],
                        'id_materia' => $subjects[$subjectData['codigo']]['id_materia'],
                    ]);
                }
            }
            $subject = $subjects['INF110'];
            $classroom = $this->row('Aula', ['nombre' => 'Aula 1'], []);
            $labType = $this->row('Tipo_Laboratorio', ['nombre' => 'Sala de Cómputo'], []);
            $area = $this->row('Area_conocimiento', ['nombre' => 'Computación'], []);
            $documentType = $this->row('Tipo_Documento', ['nombre' => 'Formulario oficial de méritos'], ['descripcion' => 'Formulario oficial emitido por la universidad.']);
            $identityType = $this->row('Tipo_Documento', ['nombre' => 'Documento de identidad'], ['descripcion' => 'Documento de identidad vigente.']);
            $requirement = $this->row('Requisito', ['nombre' => 'Identificación vigente'], ['descripcion' => 'Documento de identidad vigente.', 'tipo_aplicacion' => 'General', 'tipo_acreditacion' => 'Documental']);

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
            $reviewOffer = $this->offer($review['id_convocatoria'], $subjects['INF433']['id_materia'], null, 2);
            $pastOffer = $this->offer($past['id_convocatoria'], $subjects['INF220']['id_materia'], null, 2);
            $pastDesignationOffer = $this->offer($past['id_convocatoria'], $subjects['INF422']['id_materia'], null, 1);
            $areaOffer = $this->row('Area_Oferta', ['id_oferta' => $activeLab['id_oferta'], 'id_area_conocimiento' => $area['id_area_conocimiento']], ['ponderacion' => 100]);
            $schedule = $this->row('Horario', ['hora_inicio' => '08:00:00', 'hora_fin' => '10:00:00'], []);
            $turn = $this->row('Turno', ['id_horario' => $schedule['id_horario'], 'id_aula' => $classroom['id_aula']], []);
            $offerTurn = $this->row('Oferta_Turno', ['id_oferta' => $activeLab['id_oferta'], 'id_turno' => $turn['id_turno']], []);
            $chairAssign = $this->assignment($activeChair['id_oferta'], null, $teacher['persona']);
            $labAssign = $this->assignment($activeLab['id_oferta'], $areaOffer['id_area_oferta'], $teacher2['persona']);
            $reviewAssign = $this->assignment($reviewOffer['id_oferta'], null, $teacher2['persona']);
            $pastAssign = $this->assignment($pastOffer['id_oferta'], null, $teacher['persona']);
            $pastDesignationAssign = $this->assignment($pastDesignationOffer['id_oferta'], null, $teacher3['persona']);

            $this->document($applicant['persona'], $active['id_convocatoria'], $documentType['id_tipo_documento'], 'Expediente de méritos');
            $this->document($applicant['persona'], $review['id_convocatoria'], $documentType['id_tipo_documento'], 'Formulario de méritos revisión');
            $reviewIdentity = $this->document($applicant['persona'], $review['id_convocatoria'], $identityType['id_tipo_documento'], 'Identificación revisión');
            $postObserved = $this->application($applicant['persona'], $reviewOffer['id_oferta'], null, null, null, null);
            $reviewReq = DB::table('Convocatoria_Requisito')->where('id_convocatoria', $review['id_convocatoria'])->first();
            $this->verification($postObserved, $reviewReq, 'Observado', now()->subHours(2), $admin['user'], $reviewIdentity);

            $activeChairApp = $this->application($applicant['persona'], $activeChair['id_oferta'], null, null, 30, null);
            $activeIdentity = $this->document($applicant['persona'], $active['id_convocatoria'], $identityType['id_tipo_documento'], 'Identificación');
            $this->verification($activeChairApp, $req, null, null, null, $activeIdentity);
            $activeLabApp = $this->application($applicant2['persona'], $activeLab['id_oferta'], null, null, 25, null);
            $this->document($applicant2['persona'], $active['id_convocatoria'], $documentType['id_tipo_documento'], 'Expediente de méritos');
            $activeIdentity2 = $this->document($applicant2['persona'], $active['id_convocatoria'], $identityType['id_tipo_documento'], 'Identificación');
            $this->verification($activeLabApp, $req, null, null, null, $activeIdentity2);
            $rejectedApp = $this->application($applicant3['persona'], $activeLab['id_oferta'], 'Rechazado', now(), null, null);
            DB::table('Postulacion')->where('id_postulacion', $rejectedApp['id_postulacion'])->update(['id_usuario_revisor' => $admin['user']]);
            $activeIdentity3 = $this->document($applicant3['persona'], $active['id_convocatoria'], $identityType['id_tipo_documento'], 'Identificación');
            $this->verification($rejectedApp, $req, 'Observado', now()->subDays(3), $admin['user'], $activeIdentity3);

            $pastApps = [];
            foreach ([[$applicant['persona'], 30], [$applicant2['persona'], 30], [$applicant3['persona'], 25]] as [$person, $meritScore]) {
                $post = $this->application($person, $pastOffer['id_oferta'], 'Habilitado', $now->copy()->subYear(), $meritScore, $meritScore + 45);
                $pastApps[] = $post;
                $this->document($person, $past['id_convocatoria'], $documentType['id_tipo_documento'], 'Formulario de méritos histórico');
                $identity = $this->document($person, $past['id_convocatoria'], $identityType['id_tipo_documento'], 'Identificación histórica');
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
                        'valor_anterior' => null, 'valor_nuevo' => 75, 'justificacion' => 'Registro inicial de calificación.',
                        'fecha' => $now->copy()->subYear()->subDays(10), 'id_usuario' => $teacher['user'],
                    ]);
                }
            }
            $this->row('Designacion', ['id_postulacion' => $pastApps[3]['id_postulacion']], [
                'id_oferta_turno' => null, 'fecha_inicio' => $now->copy()->subYear()->toDateString(), 'fecha_fin' => $now->copy()->subYear()->addMonths(6)->toDateString(),
                'eliminado' => false, 'id_usuario_designacion' => $admin['user'],
            ]);
            unset($execution);
            Storage::disk('local')->put('expedientes/institucional/expediente.pdf', $this->pdfInicial());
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
            if ($values !== []) {
                $query->update($values);
                $query = DB::table($table);
                foreach ($key as $column => $value) {
                    $query->where($column, $value);
                }

                return (array) $query->first();
            }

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
        } elseif ($role === DB::table('Rol')->where('nombre', 'Postulante')->value('id_rol')) {
            DB::table('Postulante')->insertOrIgnore(['id_persona' => $person['id_persona']]);
        }
        $user = $this->row('Usuario', ['correo_acceso' => $email], ['id_persona' => $person['id_persona'], 'id_rol' => $role, 'nombre_usuario' => $username, 'password_hash' => Hash::make('Auxiliares2026!'), 'estado' => 'Habilitado']);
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
            'archivo' => 'expedientes/institucional/expediente.pdf', 'fecha_carga' => now(),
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

    private function pdfInicial(): string
    {
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $content = 'BT /F1 12 Tf 50 750 Td (Documento institucional) Tj ET';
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
