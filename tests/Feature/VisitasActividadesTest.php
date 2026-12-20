<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VisitasActividadesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('Usuario', function (Blueprint $table): void {
            $table->bigIncrements('id_usuario');
            $table->string('nombre_usuario')->nullable();
        });
        Schema::create('Pagina', function (Blueprint $table): void {
            $table->string('ruta_base', 255)->primary();
            $table->bigInteger('total_visitas')->default(0);
        });
        Schema::create('Log_Actividad', function (Blueprint $table): void {
            $table->bigIncrements('id_actividad');
            $table->unsignedBigInteger('id_usuario')->nullable();
            $table->string('ruta_base', 255)->nullable();
            $table->string('modelo', 120)->nullable();
            $table->string('operacion', 60);
            $table->unsignedBigInteger('id_registro_afectado')->nullable();
            $table->timestamp('fecha_hora');
            $table->string('resultado', 10);
            $table->string('direccion_ip', 45)->nullable();
        });
    }

    public function test_incrementa_una_vez_por_ruta_base_en_la_sesion(): void
    {
        $this->getJson('/api/paginas/visitas?ruta_base=%2Fcuenta')->assertOk()->assertJsonPath('total_visitas', 1);
        $this->getJson('/api/paginas/visitas?ruta_base=%2Fcuenta')->assertOk()->assertJsonPath('total_visitas', 1);
        $this->getJson('/api/paginas/visitas?ruta_base=%2Fusuarios')->assertOk()->assertJsonPath('total_visitas', 1);

        $this->assertDatabaseCount('Pagina', 2);
        $this->assertDatabaseCount('Log_Actividad', 3);
    }

    public function test_rechaza_rutas_dinamicas_y_parametros(): void
    {
        $this->getJson('/api/paginas/visitas?ruta_base=%2Fusuarios%2F12')->assertUnprocessable();
        $this->assertDatabaseCount('Pagina', 0);
    }

    public function test_registra_consultas_de_api_con_modelo_y_resultado(): void
    {
        $this->postJson('/api/forgot-password', ['correo_acceso' => 'noexiste@example.test'])->assertOk();

        $this->assertDatabaseHas('Log_Actividad', [
            'modelo' => 'Usuario',
            'operacion' => 'RecuperacionContrasena',
            'resultado' => 'Exito',
        ]);
    }
}
