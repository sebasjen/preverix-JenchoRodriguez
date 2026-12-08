<?php
declare(strict_types=1);

require_once __DIR__ . '/extraer.php';

header('Content-Type: application/json; charset=utf-8');

$fuentesDemo = [
    'DEMO-F-A' => "Comunicado interno: Con fecha 2026-08-12, Carlos Mendoza asume el cargo de Gerente de Cadena de Suministro en Minera Las Bambas S.A., reportando directamente a la Vicepresidencia de Operaciones en Lima.",
    'DEMO-F-B' => "Perfil profesional de Elena Torres: Senior Contracts Specialist en el área de Contratos y Licitaciones de Minera Las Bambas S.A. con experiencia previa en gestión de proveedores mineros.",
    'DEMO-F-C' => "Aviso laboral publicado el 2026-11-03: Se requiere Comprador Sénior de Bienes para la gerencia de Abastecimiento de Minera Las Bambas S.A. en modalidad híbrida."
];

$reporte = [];

foreach ($fuentesDemo as $codigo => $texto) {
    $reporte[$codigo] = procesarFuente($codigo, $texto);
}

echo json_encode($reporte, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);