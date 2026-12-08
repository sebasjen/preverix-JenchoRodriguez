<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auditor.php';

try {
    $pdo = getPDO();
    $auditoria = ejecutarAuditoriaVacios($pdo);
    echo json_encode([
        'ok'              => true,
        'fecha_auditoria' => $auditoria['fecha_auditoria'],
        'total_vacios'    => $auditoria['total_vacios'],
        'mensaje_cierre'  => $auditoria['mensaje_cierre'],
        'vacios'          => $auditoria['vacios'],
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}