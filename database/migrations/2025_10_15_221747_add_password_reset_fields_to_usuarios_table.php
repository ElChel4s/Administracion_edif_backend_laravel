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
        Schema::table('usuarios', function (Blueprint $table) {
            $table->string('codigo_recuperacion', 6)->nullable()->after('codigo_expira_en');
            $table->timestamp('codigo_recuperacion_expira_en')->nullable()->after('codigo_recuperacion');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropColumn(['codigo_recuperacion', 'codigo_recuperacion_expira_en']);
        });
    }
};
