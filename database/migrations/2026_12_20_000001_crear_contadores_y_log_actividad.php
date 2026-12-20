<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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
            $table->enum('resultado', ['Exito', 'Fallo']);
            $table->string('direccion_ip', 45)->nullable();

            $table->foreign('id_usuario')->references('id_usuario')->on('Usuario')->restrictOnDelete();
            $table->foreign('ruta_base')->references('ruta_base')->on('Pagina')->restrictOnDelete();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "Pagina" ADD CONSTRAINT "CK_Pagina_total_visitas" CHECK ("total_visitas" >= 0)');
            DB::statement('ALTER TABLE "Log_Actividad" ALTER COLUMN "direccion_ip" TYPE INET USING "direccion_ip"::inet');
            DB::statement('ALTER TABLE "Log_Actividad" ADD CONSTRAINT "CK_Log_Actividad_recurso" CHECK ("ruta_base" IS NOT NULL OR "modelo" IS NOT NULL)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('Log_Actividad');
        Schema::dropIfExists('Pagina');
    }
};
