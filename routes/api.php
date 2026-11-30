<?php

use App\Http\Controllers\AdministracionUsuariosController;
use App\Http\Controllers\AuthenticatedUserController;
use App\Http\Controllers\GestionCarrerasController;
use App\Http\Controllers\GestionConvocatoriasController;
use App\Http\Controllers\GestionOfertasController;
use App\Http\Controllers\GestionRequisitosConvocatoriaController;
use App\Http\Controllers\GestionTurnosController;
use App\Http\Controllers\PublicarConvocatoriaController;
use App\Http\Controllers\RegisterApplicantController;
use Illuminate\Support\Facades\Route;

Route::post('/register', RegisterApplicantController::class)->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->get('/user', AuthenticatedUserController::class);

Route::middleware('auth:sanctum')->prefix('carreras')->group(function (): void {
    Route::get('/permisos', [GestionCarrerasController::class, 'permisos']);
    Route::get('/', [GestionCarrerasController::class, 'listar']);
    Route::post('/', [GestionCarrerasController::class, 'registrar']);
    Route::put('/{carrera}', [GestionCarrerasController::class, 'editar'])->whereNumber('carrera');
});

Route::middleware('auth:sanctum')->prefix('turnos')->group(function (): void {
    Route::get('/permisos', [GestionTurnosController::class, 'permisos']);
    Route::get('/', [GestionTurnosController::class, 'listar']);
    Route::post('/', [GestionTurnosController::class, 'registrar']);
    Route::get('/{turno}', [GestionTurnosController::class, 'consultar'])->whereNumber('turno');
    Route::put('/{turno}', [GestionTurnosController::class, 'editar'])->whereNumber('turno');
});

Route::middleware('auth:sanctum')->prefix('convocatorias')->group(function (): void {
    Route::get('/permisos', [GestionConvocatoriasController::class, 'permisos']);
    Route::post('/{convocatoria}/publicar', PublicarConvocatoriaController::class)->whereNumber('convocatoria');
    Route::get('/', [GestionConvocatoriasController::class, 'listar']);
    Route::get('/{id}', [GestionConvocatoriasController::class, 'consultar'])->whereNumber('id');
    Route::post('/', [GestionConvocatoriasController::class, 'registrar']);

    Route::prefix('/{convocatoria}/requisitos')->group(function (): void {
        Route::get('/permisos', [GestionRequisitosConvocatoriaController::class, 'permisos'])->whereNumber('convocatoria');
        Route::get('/', [GestionRequisitosConvocatoriaController::class, 'listar'])->whereNumber('convocatoria');
        Route::post('/', [GestionRequisitosConvocatoriaController::class, 'registrar'])->whereNumber('convocatoria');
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
    Route::get('/', [AdministracionUsuariosController::class, 'listar']);
    Route::get('/personas-docentes-disponibles', [AdministracionUsuariosController::class, 'personasDocentesDisponibles']);
    Route::get('/roles-disponibles', [AdministracionUsuariosController::class, 'listarRoles']);
    Route::get('/{id}', [AdministracionUsuariosController::class, 'consultar'])->whereNumber('id');
    Route::post('/institucionales', [AdministracionUsuariosController::class, 'registrarInstitucional']);
    Route::patch('/{id}/decision-postulante', [AdministracionUsuariosController::class, 'decidirCuentaPostulante'])->whereNumber('id');
});
