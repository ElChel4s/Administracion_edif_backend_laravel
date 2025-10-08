<?php
// Simple script to merge module OpenAPI fragments into storage/api-docs/api-docs.merged.json
$modulesDir = __DIR__ . '/../storage/api-docs/modules';
$modules = [];
foreach (glob($modulesDir . '/*.json') as $file) {
    $content = json_decode(file_get_contents($file), true);
    if (!$content) {
        // skip invalid JSON
        continue;
    }
    $modules[] = $content;
}
$base = [
    'openapi' => '3.0.0',
    'info' => [
        'title' => 'API de Administración de Edificios',
        'version' => '1.0.0'
    ],
    'servers' => [['url' => 'http://127.0.0.1:8000']],
    'paths' => [],
    'components' => [
        'securitySchemes' => [
            'bearerAuth' => ['type' => 'http', 'scheme' => 'bearer', 'bearerFormat' => 'JWT']
        ]
    ],
    'tags' => []
];
foreach ($modules as $m) {
    if (isset($m['paths'])) {
        $base['paths'] = array_merge($base['paths'], $m['paths']);
    }
    if (isset($m['components'])) {
        $base['components'] = array_merge_recursive($base['components'], $m['components']);
    }
    if (isset($m['tags'])) {
        $base['tags'] = array_merge($base['tags'], $m['tags']);
    }
}
file_put_contents(__DIR__ . '/../storage/api-docs/api-docs.merged.json', json_encode($base, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo "Merged " . count($modules) . " modules into storage/api-docs/api-docs.merged.json\n";
