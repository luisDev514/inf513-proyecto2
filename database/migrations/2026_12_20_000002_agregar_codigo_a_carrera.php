<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('Carrera', function (Blueprint $table): void {
            $table->string('codigo', 30)->nullable()->unique('UQ_Carrera_codigo');
        });
    }

    public function down(): void
    {
        Schema::table('Carrera', function (Blueprint $table): void {
            $table->dropUnique('UQ_Carrera_codigo');
            $table->dropColumn('codigo');
        });
    }
};
