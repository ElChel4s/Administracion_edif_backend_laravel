<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MetodoPagoSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            ['nombre' => 'Efectivo', 'descripcion' => 'Pago en efectivo en administración'],
            ['nombre' => 'Tarjeta', 'descripcion' => 'Pago con tarjeta de crédito/débito'],
            ['nombre' => 'Transferencia', 'descripcion' => 'Transferencia bancaria / depósito'],
        ];

        foreach ($methods as $m) {
            DB::table('metodos_pago')->updateOrInsert(['nombre' => $m['nombre']], $m + ['created_at' => now(), 'updated_at' => now()]);
        }
    }
}
