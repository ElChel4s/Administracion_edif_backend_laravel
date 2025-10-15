<?php
// Script temporal para crear usuario admin de prueba

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Modules\Auth\Models\Usuario;
use App\Modules\Auth\Models\Administrador;
use Illuminate\Support\Facades\Hash;

try {
    echo "Creando usuario admin de prueba...\n";
    
    $user = Usuario::firstOrCreate(
        ['email' => 'admin@test.com'],
        [
            'nombre' => 'Admin',
            'apellido' => 'Test',
            'email' => 'admin@test.com',
            'password_hash' => Hash::make('admin123'),
            'tipo_usuario' => 'Administrador',
            'fecha_registro' => now(),
            'activo' => true
        ]
    );
    
    if ($user->wasRecentlyCreated) {
        Administrador::create([
            'id_usuario' => $user->id_usuario,
            'fecha_inicio_rol' => now()
        ]);
        echo "✓ Usuario admin creado: admin@test.com / admin123\n";
    } else {
        echo "✓ Usuario admin ya existe: admin@test.com / admin123\n";
    }
    
    echo "ID Usuario: " . $user->id_usuario . "\n";
    echo "Tipo: " . $user->tipo_usuario . "\n";
    echo "Activo: " . ($user->activo ? 'Sí' : 'No') . "\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}