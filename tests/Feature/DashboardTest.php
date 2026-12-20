<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardTest extends ResultadosCu6Test
{
    public function test_dashboard_aplica_filtros_y_separa_personas_de_postulaciones(): void
    {
        Schema::create('Verificacion_Requisito', function (Blueprint $table): void {
            $table->bigIncrements('id_verificacion');
            $table->unsignedBigInteger('id_postulacion');
            $table->string('estado')->nullable();
        });
        $admin = $this->crearUsuario('dashboard@example.test', [
            ['Reportes', 'Listar'],
            ['Proceso', 'Listar'],
        ]);
        [$call, $offer] = $this->catedra(3);
        $this->postulacion($offer, 'Habilitado', null, null);
        $this->postulacion($offer, 'Rechazado', null, null);

        $this->actingAs($admin, 'web')->getJson("/api/dashboard?convocatoria={$call}&tipo=Catedra")
            ->assertOk()
            ->assertJsonPath('data.secciones.resumen', true)
            ->assertJsonPath('data.secciones.proceso', true)
            ->assertJsonPath('data.indicadores.ofertas', 1)
            ->assertJsonPath('data.indicadores.postulantes_unicos', 2)
            ->assertJsonPath('data.indicadores.postulaciones', 2)
            ->assertJsonPath('data.indicadores.habilitados', 1)
            ->assertJsonPath('data.proceso.meritos.pendientes', 1)
            ->assertJsonPath('data.proceso.evaluaciones.pendientes', 1);
    }

    public function test_dashboard_no_expone_indicadores_ni_opciones_sin_privilegios(): void
    {
        $user = $this->crearUsuario('sin-dashboard@example.test', []);
        DB::table('Convocatoria')->insert(['numero' => 8, 'gestion' => 2026]);

        $response = $this->actingAs($user, 'web')->getJson('/api/dashboard')->assertOk();

        $this->assertSame([], $response->json('data.indicadores'));
        $this->assertSame([], $response->json('data.opciones.convocatorias'));
        $this->assertSame([], $response->json('data.ofertas'));
        $this->assertFalse(collect($response->json('data.secciones'))->contains(true));
    }
}
