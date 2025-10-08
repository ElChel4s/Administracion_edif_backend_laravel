<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facturas', function (Blueprint $table) {
            $table->id('id_factura');
            $table->unsignedBigInteger('id_usuario');
            // use timestamp to allow CURRENT_TIMESTAMP default in MySQL
            $table->timestamp('fecha_emision')->useCurrent();
            $table->date('fecha_vencimiento')->nullable();
            $table->decimal('monto_total', 10, 2);
            $table->string('estado', 20)->default('Emitida');
            $table->string('numero_factura', 50)->unique();
            $table->timestamps();

            $table->foreign('id_usuario')->references('id_usuario')->on('usuarios')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facturas');
    }
};
