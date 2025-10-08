<?php
$path = __DIR__ . '/../storage/api-docs/modules/finanzas.json';
$j = file_get_contents($path);
$data = json_decode($j, true);
var_dump(json_last_error_msg());
if ($data === null) {
    echo "--- Raw file starts ---\n";
    echo $j . "\n";
    echo "--- Raw file ends ---\n";
} else {
    echo "OK\n";
}
