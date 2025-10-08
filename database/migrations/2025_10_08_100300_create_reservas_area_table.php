<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservas_area', function (Blueprint $table) {
            $table->id('id_reserva');
            $table->unsignedBigInteger('id_area');
            $table->unsignedBigInteger('id_usuario');
            $table->dateTime('desde');
            $table->dateTime('hasta');
            $table->string('estado', 50)->default('Pendiente');
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->foreign('id_area')->references('id_area')->on('areas_comunes')->onDelete('cascade');
            $table->foreign('id_usuario')->references('id_usuario')->on('usuarios')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservas_area');
    }
};
