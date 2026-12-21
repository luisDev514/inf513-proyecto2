<?php

use App\Http\Controllers\AdministracionUsuariosController;
use App\Http\Controllers\AuthenticatedUserController;
use App\Http\Controllers\BusquedaGlobalController;
use App\Http\Controllers\CatalogosAdministrativosController;
use App\Http\Controllers\ContadorPaginasController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GestionCarrerasController;
use App\Http\Controllers\GestionCatalogosCu2Controller;
use App\Http\Controllers\GestionConvocatoriasController;
use App\Http\Controllers\GestionEvaluacionesController;
use App\Http\Controllers\GestionOfertasController;
use App\Http\Controllers\GestionPostulacionesController;
use App\Http\Controllers\GestionProcesoController;
use App\Http\Controllers\GestionRequisitosConvocatoriaController;
use App\Http\Controllers\GestionResultadosController;
use App\Http\Controllers\GestionRolesPrivilegiosController;
use App\Http\Controllers\GestionTurnosController;
use App\Http\Controllers\PasswordRecoveryController;
use App\Http\Controllers\PermisosNavegacionController;
use App\Http\Controllers\PublicarConvocatoriaController;
use App\Http\Controllers\RegisterApplicantController;
use App\Http\Controllers\ReportesCu8Controller;
use App\Http\Controllers\RevisionPostulacionesController;
use Illuminate\Support\Facades\Route;

Route::post('/register', RegisterApplicantController::class);
Route::post('/forgot-password', [PasswordRecoveryController::class, 'solicitar']);
Route::post('/reset-password', [PasswordRecoveryController::class, 'restablecer']);
Route::get('/paginas/visitas', [ContadorPaginasController::class, 'mostrar'])->middleware('web');

Route::middleware('auth:sanctum')->get('/user', AuthenticatedUserController::class);
Route::middleware('auth:sanctum')->get('/navegacion/permisos', PermisosNavegacionController::class);
Route::middleware('auth:sanctum')->get('/dashboard', DashboardController::class);
Route::middleware('auth:sanctum')->get('/busqueda-global', [BusquedaGlobalController::class, 'buscar']);

Route::middleware('auth:sanctum')->prefix('roles')->group(function (): void {
    Route::get('/permisos', [GestionRolesPrivilegiosController::class, 'permisos']);
    Route::get('/', [GestionRolesPrivilegiosController::class, 'roles']);
    Route::get('/{rol}/privilegios', [GestionRolesPrivilegiosController::class, 'matriz'])->whereNumber('rol');
    Route::put('/{rol}/privilegios', [GestionRolesPrivilegiosController::class, 'guardar'])->whereNumber('rol');
});

Route::middleware('auth:sanctum')->prefix('catalogos')->group(function (): void {
    Route::get('/permisos', [CatalogosAdministrativosController::class, 'permisos']);
    Route::get('/{catalogo}', [CatalogosAdministrativosController::class, 'listar']);
    Route::post('/{catalogo}', [CatalogosAdministrativosController::class, 'registrar']);
    Route::get('/{catalogo}/{id}', [CatalogosAdministrativosController::class, 'consultar'])->whereNumber('id');
    Route::put('/{catalogo}/{id}', [CatalogosAdministrativosController::class, 'editar'])->whereNumber('id');
});

Route::middleware('auth:sanctum')->prefix('carreras')->group(function (): void {
    Route::get('/permisos', [GestionCarrerasController::class, 'permisos']);
    Route::get('/', [GestionCarrerasController::class, 'listar']);
    Route::post('/', [GestionCarrerasController::class, 'registrar']);
    Route::put('/{carrera}', [GestionCarrerasController::class, 'editar'])->whereNumber('carrera');
    Route::get('/{carrera}/materias', [GestionCatalogosCu2Controller::class, 'materiasCarrera'])->whereNumber('carrera');
    Route::get('/{carrera}/materias-disponibles', [GestionCatalogosCu2Controller::class, 'materiasDisponibles'])->whereNumber('carrera');
    Route::post('/{carrera}/materias', [GestionCatalogosCu2Controller::class, 'asociarMateria'])->whereNumber('carrera');
    Route::delete('/{carrera}/materias', [GestionCatalogosCu2Controller::class, 'desasociarMateria'])->whereNumber('carrera');
});

Route::middleware('auth:sanctum')->prefix('areas-conocimiento')->group(function (): void {
    Route::get('/', [GestionCatalogosCu2Controller::class, 'areas']);
    Route::get('/{area}', [GestionCatalogosCu2Controller::class, 'area'])->whereNumber('area');
    Route::post('/', [GestionCatalogosCu2Controller::class, 'registrarArea']);
    Route::put('/{area}', [GestionCatalogosCu2Controller::class, 'editarArea'])->whereNumber('area');
});

Route::middleware('auth:sanctum')->prefix('turnos')->group(function (): void {
    Route::get('/permisos', [GestionTurnosController::class, 'permisos']);
    Route::get('/aulas', [GestionTurnosController::class, 'aulasDisponibles']);
    Route::get('/', [GestionTurnosController::class, 'listar']);
    Route::post('/', [GestionTurnosController::class, 'registrar']);
    Route::get('/{turno}', [GestionTurnosController::class, 'consultar'])->whereNumber('turno');
    Route::put('/{turno}', [GestionTurnosController::class, 'editar'])->whereNumber('turno');
});

Route::middleware('auth:sanctum')->prefix('convocatorias')->group(function (): void {
    Route::get('/permisos', [GestionConvocatoriasController::class, 'permisos']);
    Route::post('/{convocatoria}/publicar', PublicarConvocatoriaController::class)->whereNumber('convocatoria');
    Route::post('/{convocatoria}/iniciar-evaluacion', [GestionConvocatoriasController::class, 'iniciarEvaluacion'])->whereNumber('convocatoria');
    Route::post('/{convocatoria}/cancelar', [GestionConvocatoriasController::class, 'cancelar'])->whereNumber('convocatoria');
    Route::get('/', [GestionConvocatoriasController::class, 'listar']);
    Route::get('/{id}', [GestionConvocatoriasController::class, 'consultar'])->whereNumber('id');
    Route::post('/', [GestionConvocatoriasController::class, 'registrar']);
    Route::put('/{id}', [GestionConvocatoriasController::class, 'editar'])->whereNumber('id');

    Route::prefix('/{convocatoria}/requisitos')->group(function (): void {
        Route::get('/permisos', [GestionRequisitosConvocatoriaController::class, 'permisos'])->whereNumber('convocatoria');
        Route::get('/', [GestionRequisitosConvocatoriaController::class, 'listar'])->whereNumber('convocatoria');
        Route::post('/', [GestionRequisitosConvocatoriaController::class, 'registrar'])->whereNumber('convocatoria');
        Route::get('/opciones', [GestionRequisitosConvocatoriaController::class, 'opciones'])->whereNumber('convocatoria');
        Route::get('/{requisito}', [GestionRequisitosConvocatoriaController::class, 'consultar'])
            ->whereNumber('convocatoria')->whereNumber('requisito');
        Route::put('/{requisito}', [GestionRequisitosConvocatoriaController::class, 'editar'])
            ->whereNumber('convocatoria')->whereNumber('requisito');
    });

    Route::prefix('/{convocatoria}/ofertas')->group(function (): void {
        Route::get('/permisos', [GestionOfertasController::class, 'permisos'])->whereNumber('convocatoria');
        Route::get('/opciones', [GestionOfertasController::class, 'opciones'])->whereNumber('convocatoria');
        Route::get('/', [GestionOfertasController::class, 'listar'])->whereNumber('convocatoria');
        Route::post('/', [GestionOfertasController::class, 'registrar'])->whereNumber('convocatoria');
        Route::get('/{oferta}', [GestionOfertasController::class, 'consultar'])->whereNumber('convocatoria')->whereNumber('oferta');
        Route::put('/{oferta}', [GestionOfertasController::class, 'editar'])->whereNumber('convocatoria')->whereNumber('oferta');
    });
});

Route::middleware('auth:sanctum')->prefix('usuarios')->group(function (): void {
    Route::get('/permisos', [AdministracionUsuariosController::class, 'permisos']);
    Route::get('/docentes', [AdministracionUsuariosController::class, 'listarDocentes']);
    Route::post('/docentes', [AdministracionUsuariosController::class, 'registrarDocente']);
    Route::get('/docentes/{persona}', [AdministracionUsuariosController::class, 'consultarDocente'])->whereNumber('persona');
    Route::put('/docentes/{persona}', [AdministracionUsuariosController::class, 'editarDocente'])->whereNumber('persona');
    Route::get('/', [AdministracionUsuariosController::class, 'listar']);
    Route::get('/personas-docentes-disponibles', [AdministracionUsuariosController::class, 'personasDocentesDisponibles']);
    Route::get('/roles-disponibles', [AdministracionUsuariosController::class, 'listarRoles']);
    Route::get('/{id}', [AdministracionUsuariosController::class, 'consultar'])->whereNumber('id');
    Route::post('/institucionales', [AdministracionUsuariosController::class, 'registrarInstitucional']);
    Route::patch('/{id}/decision-postulante', [AdministracionUsuariosController::class, 'decidirCuentaPostulante'])->whereNumber('id');
});

Route::middleware('auth:sanctum')->prefix('postulaciones')->group(function (): void {
    Route::get('/permisos', [GestionPostulacionesController::class, 'permisos']);
    Route::get('/ofertas', [GestionPostulacionesController::class, 'ofertas']);
    Route::get('/ofertas/{oferta}', [GestionPostulacionesController::class, 'consultarOferta'])->whereNumber('oferta');
    Route::get('/convocatorias/{convocatoria}/expediente', [GestionPostulacionesController::class, 'expediente'])->whereNumber('convocatoria');
    Route::post('/convocatorias/{convocatoria}/documentos', [GestionPostulacionesController::class, 'cargarDocumento'])->whereNumber('convocatoria');
    Route::get('/documentos/{documento}/archivo', [GestionPostulacionesController::class, 'descargarDocumento'])->whereNumber('documento');
    Route::post('/', [GestionPostulacionesController::class, 'registrar']);
    Route::get('/', [GestionPostulacionesController::class, 'listar']);
    Route::prefix('gestion')->group(function (): void {
        Route::get('/permisos', [RevisionPostulacionesController::class, 'permisos']);
        Route::get('/', [RevisionPostulacionesController::class, 'listar']);
        Route::get('/{postulacion}', [RevisionPostulacionesController::class, 'detalle'])->whereNumber('postulacion');
        Route::patch('/{postulacion}/requisitos/{verificacion}', [RevisionPostulacionesController::class, 'revisar'])
            ->whereNumber('postulacion')->whereNumber('verificacion');
        Route::post('/{postulacion}/decision', [RevisionPostulacionesController::class, 'decision'])->whereNumber('postulacion');
        Route::get('/documentos/{documento}/archivo', [RevisionPostulacionesController::class, 'documento'])->whereNumber('documento');
    });
    Route::post('/mis/{postulacion}/requisitos/{verificacion}/subsanacion', [RevisionPostulacionesController::class, 'subsanar'])
        ->whereNumber('postulacion')->whereNumber('verificacion');
});

Route::middleware('auth:sanctum')->prefix('evaluaciones')->group(function (): void {
    Route::get('/permisos', [GestionEvaluacionesController::class, 'permisos']);
    Route::get('/meritos', [GestionEvaluacionesController::class, 'meritos']);
    Route::get('/meritos/{postulacion}/formulario', [GestionEvaluacionesController::class, 'formularioMeritos'])->whereNumber('postulacion');
    Route::patch('/meritos/{postulacion}', [GestionEvaluacionesController::class, 'registrarMeritos'])->whereNumber('postulacion');
    Route::get('/meritos/{postulacion}', [GestionEvaluacionesController::class, 'consultarMerito'])->whereNumber('postulacion');
    Route::get('/ofertas', [GestionEvaluacionesController::class, 'ofertas']);
    Route::get('/docentes', [GestionEvaluacionesController::class, 'docentes']);
    Route::get('/asignaciones', [GestionEvaluacionesController::class, 'asignaciones']);
    Route::post('/asignaciones', [GestionEvaluacionesController::class, 'asignar']);
    Route::get('/mias', [GestionEvaluacionesController::class, 'mias']);
    Route::post('/postulaciones/{postulacion}/asignaciones/{asignacion}/programacion', [GestionEvaluacionesController::class, 'programar'])
        ->whereNumber('postulacion')->whereNumber('asignacion');
    Route::post('/postulaciones/{postulacion}/asignaciones/{asignacion}/calificacion', [GestionEvaluacionesController::class, 'calificar'])
        ->whereNumber('postulacion')->whereNumber('asignacion');
    Route::get('/{evaluacion}/evidencia', [GestionEvaluacionesController::class, 'evidencia'])->whereNumber('evaluacion');
    Route::get('/avance', [GestionEvaluacionesController::class, 'avance']);
});

Route::middleware('auth:sanctum')->prefix('resultados')->group(function (): void {
    Route::get('/permisos', [GestionResultadosController::class, 'permisos']);
    Route::get('/mios', [GestionResultadosController::class, 'propios']);
    Route::get('/ofertas', [GestionResultadosController::class, 'ofertas']);
    Route::get('/ofertas/{oferta}', [GestionResultadosController::class, 'detalleOferta'])->whereNumber('oferta');
    Route::post('/ofertas/{oferta}/calcular', [GestionResultadosController::class, 'calcular'])->whereNumber('oferta');
    Route::post('/convocatorias/{convocatoria}/publicar', [GestionResultadosController::class, 'publicar'])->whereNumber('convocatoria');
    Route::post('/convocatorias/{convocatoria}/finalizar', [GestionResultadosController::class, 'finalizar'])->whereNumber('convocatoria');
    Route::get('/designaciones', [GestionResultadosController::class, 'designaciones']);
    Route::post('/designaciones', [GestionResultadosController::class, 'asignar']);
    Route::delete('/designaciones/{designacion}', [GestionResultadosController::class, 'eliminarDesignacion'])->whereNumber('designacion');
});

Route::middleware('auth:sanctum')->prefix('proceso')->group(function (): void {
    Route::get('/permisos', [GestionProcesoController::class, 'permisos']);
    Route::get('/convocatorias', [GestionProcesoController::class, 'convocatorias']);
    Route::get('/convocatorias/{convocatoria}', [GestionProcesoController::class, 'detalle'])->whereNumber('convocatoria');
    Route::get('/auditorias', [GestionProcesoController::class, 'auditorias']);
    Route::get('/auditorias/{auditoria}', [GestionProcesoController::class, 'auditoria'])->whereNumber('auditoria');
});

Route::middleware('auth:sanctum')->prefix('reportes')->group(function (): void {
    Route::get('/permisos', [ReportesCu8Controller::class, 'permisos']);
    Route::get('/', [ReportesCu8Controller::class, 'consultar']);
});

Route::middleware('auth:sanctum')->patch('/evaluaciones/{evaluacion}/calificacion', [GestionProcesoController::class, 'modificarCalificacion'])
    ->whereNumber('evaluacion');
Route::middleware('auth:sanctum')->patch('/evaluaciones/{evaluacion}/reprogramacion', [GestionProcesoController::class, 'reprogramarEvaluacion'])
    ->whereNumber('evaluacion');
