<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Agregar columna 'ci' a tabla usuarios
        Schema::table('usuarios', function (Blueprint $table) {
            if (!Schema::hasColumn('usuarios', 'ci')) {
                $table->string('ci', 20)->nullable()->after('apellido');
            }
        });

        // Agregar id_departamento a visitantes y hacer id_residente_visita nullable
        Schema::table('visitantes', function (Blueprint $table) {
            if (!Schema::hasColumn('visitantes', 'id_departamento')) {
                $table->unsignedBigInteger('id_departamento')->nullable()->after('id_usuario');
                // FK a departamentos si existe la tabla
                if (Schema::hasTable('departamentos')) {
                    $table->foreign('id_departamento')->references('id_departamento')->on('departamentos')->onDelete('set null');
                }
            }
            
            // Hacer id_residente_visita nullable ya que no siempre lo usaremos
            if (Schema::hasColumn('visitantes', 'id_residente_visita')) {
                $table->unsignedBigInteger('id_residente_visita')->nullable()->change();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Quitar ci de usuarios
        Schema::table('usuarios', function (Blueprint $table) {
            if (Schema::hasColumn('usuarios', 'ci')) {
                $table->dropColumn('ci');
            }
        });

        // Quitar id_departamento de visitantes
        Schema::table('visitantes', function (Blueprint $table) {
            if (Schema::hasColumn('visitantes', 'id_departamento')) {
                $table->dropForeign(['id_departamento']);
                $table->dropColumn('id_departamento');
            }
        });
    }
};
