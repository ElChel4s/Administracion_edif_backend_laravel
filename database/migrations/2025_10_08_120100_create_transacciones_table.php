<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transacciones', function (Blueprint $table) {
            $table->id('id_transaccion');
            $table->unsignedBigInteger('id_usuario');
            $table->timestamp('fecha_transaccion')->useCurrent();
            $table->decimal('monto', 10, 2);
            $table->string('concepto', 255);
            $table->unsignedBigInteger('id_metodo_pago');
            $table->string('tipo', 20)->nullable(); // Ingreso / Egreso
            $table->string('estado', 20)->default('Pagado');
            $table->string('referencia_externa', 255)->nullable();
            $table->unsignedBigInteger('id_factura')->nullable();
            $table->timestamps();

            $table->foreign('id_usuario')->references('id_usuario')->on('usuarios')->onDelete('cascade');
            $table->foreign('id_metodo_pago')->references('id_metodo')->on('metodos_pago')->onDelete('restrict');
            $table->foreign('id_factura')->references('id_factura')->on('facturas')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transacciones');
    }
};
