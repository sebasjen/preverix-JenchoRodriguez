<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido. Use POST.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode((string)$raw, true);

if (!is_array($data)) {
    $data = $_POST;
}

$resumen = trim((string)($data['resumen'] ?? ''));
$totalVacios = (int)($data['total_vacios'] ?? 0);

if ($resumen === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'El campo resumen es obligatorio.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Regla obligatoria Sección 5: máximo 1000 caracteres y guardado estrictamente como dato
if (mb_strlen($resumen, 'UTF-8') > 1000) {
    http_response_code(422);
    echo json_encode([
        'ok'    => false,
        'error' => 'El resumen excede el límite permitido de 1000 caracteres.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = getPDO();
    $stmt = $pdo->prepare("
        INSERT INTO informes_auditoria (resumen, total_vacios, origen)
        VALUES (:resumen, :total_vacios, 'n8n')
    ");
    $stmt->execute([
        ':resumen'      => $resumen,
        ':total_vacios' => $totalVacios,
    ]);

    echo json_encode([
        'ok'           => true,
        'id_informe'   => (int)$pdo->lastInsertId(),
        'total_vacios' => $totalVacios,
        'mensaje'      => 'Informe de auditoría guardado correctamente en informes_auditoria.',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}