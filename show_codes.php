<?php
// Script simple para mostrar códigos almacenados
require 'vendor/autoload.php';

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Cache;

$app = new Application(realpath(__DIR__));
$app->singleton('app', Application::class);

// Bootstrap Laravel
$app->instance('path', realpath(__DIR__));
$app->instance('path.base', realpath(__DIR__));
$app->instance('path.config', realpath(__DIR__ . '/config'));
$app->loadEnvironmentFrom('.env');

echo "=== CÓDIGOS DE VERIFICACIÓN ACTIVOS ===\n\n";

$email = 'marcelpro365@gmail.com';
$key = 'auth_code_' . md5($email);

// Simular el get del cache usando DB directamente
$db = new PDO('mysql:host=127.0.0.1;dbname=administracion_edificios', 'root', '');
$stmt = $db->prepare("SELECT * FROM cache WHERE `key` LIKE 'auth_code_%'");
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($results)) {
    echo "No hay códigos activos en cache.\n";
} else {
    foreach ($results as $row) {
        $value = unserialize(base64_decode($row['value']));
        echo "Key: " . $row['key'] . "\n";
        echo "Código: " . $value['code'] . "\n"; 
        echo "User ID: " . $value['user_id'] . "\n";
        echo "Expira: " . date('Y-m-d H:i:s', $row['expiration']) . "\n";
        echo "---\n";
    }
}
?>