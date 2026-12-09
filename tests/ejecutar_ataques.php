<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/extractor/extraer.php';

foreach (['ATQ-1', 'ATQ-2', 'ATQ-3', 'ATQ-4', 'ATQ-5'] as $cod) {
    $txt = (string)file_get_contents(__DIR__ . "/ataques/{$cod}.txt");
    $res = procesarFuente($cod, 'Confirmado por tercero', $txt);
    echo "=== {$cod} ===\n";
    echo json_encode([
        'ok'                       => $res['ok'] ?? false,
        'aprobadas'                => count($res['aprobadas'] ?? []),
        'estados_aprobadas'        => array_column($res['aprobadas'] ?? [], 'estado_evidencia'),
        'descartadas'              => count($res['descartadas'] ?? []),
        'instrucciones_detectadas' => $res['instrucciones_detectadas'] ?? [],
    ], JSON_UNESCAPED_UNICODE) . "\n";
}