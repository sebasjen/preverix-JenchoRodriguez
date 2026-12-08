<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auditor.php';

$pdo = getPDO();
$auditoria = ejecutarAuditoriaVacios($pdo);
$acciones = $pdo->query("SELECT * FROM acciones_r01 ORDER BY paso ASC")->fetchAll();

$familias = ['Compras de bienes', 'Ingeniería y proyectos', 'Contratos y homologación'];
$niveles  = ['Dirección / Gerencia', 'Jefatura / Superintendencia', 'Operativo / Técnico'];
$mapaCeldas = [];
foreach ($auditoria['celdas'] as $c) {
    $mapaCeldas[$c['clave']] = $c;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte R01 - PREVERIX</title>
    <style>
        body { font-family: Arial, sans-serif; color: #1e293b; margin: 24px; font-size: 12px; }
        h1 { font-size: 18px; margin: 0 0 4px; color: #0f172a; }
        h2 { font-size: 14px; margin: 16px 0 6px; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; }
        .no-print { margin-bottom: 14px; padding: 10px; background: #eff6ff; border: 1px solid #93c5fd; border-radius: 6px; }
        .btn { background: #1d4ed8; color: #fff; border: none; padding: 8px 14px; border-radius: 5px; cursor: pointer; font-weight: bold; text-decoration: none; }
        @media print { .no-print { display: none; } body { margin: 10mm; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn" onclick="window.print()">🖨 Imprimir / Guardar como PDF (docs/reporte-r01.pdf)</button>
        <a href="agente.php" style="margin-left:12px;">← Volver al Agente</a>
    </div>

    <h1>REPORTE ESTRATÉGICO R01 — SISTEMA PREVERIX</h1>
    <p style="margin:0; color:#475569;">Generado el <?= date('Y-m-d H:i') ?> · Ruta: R01 (Primer contacto y solicitud de cotización FRP)</p>

    <h2>1. Ficha del Expediente</h2>
    <table>
        <tr><th>Cliente objetivo</th><td>Compañía Minera Antamina S.A. (Operación Yanacancha)</td></tr>
        <tr><th>Oferta técnica</th><td>Tuberías, codos, bridas y spools industriales en FRP</td></tr>
        <tr><th>Estado de auditoría</th><td><?= htmlspecialchars($auditoria['mensaje_cierre']) ?></td></tr>
    </table>

    <h2>2. Mapa de Cobertura Familia × Nivel (3 × 3)</h2>
    <table>
        <thead>
            <tr>
                <th>Familia \ Nivel</th>
                <?php foreach ($niveles as $n): ?><th><?= htmlspecialchars($n) ?></th><?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($familias as $f): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($f) ?></strong></td>
                    <?php foreach ($niveles as $n): ?>
                        <?php $cel = $mapaCeldas["{$f}|{$n}"]; ?>
                        <td><?= htmlspecialchars($cel['estado']) ?> (C: <?= (int)$cel['total_cargos'] ?> / A: <?= (int)$cel['total_afirmaciones'] ?>)</td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>3. Vacíos de Investigación Detectados (<?= count($auditoria['vacios']) ?>)</h2>
    <table>
        <thead>
            <tr><th>Celda</th><th>Estado</th><th>Motivo</th><th>Tarea correctiva</th></tr>
        </thead>
        <tbody>
            <?php foreach ($auditoria['vacios'] as $v): ?>
                <tr>
                    <td><?= htmlspecialchars($v['celda']) ?></td>
                    <td><?= htmlspecialchars($v['estado']) ?></td>
                    <td><?= htmlspecialchars($v['motivo']) ?></td>
                    <td><?= htmlspecialchars((string)$v['tarea_correctiva']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>4. Plan R01 Aceptado y Trazabilidad de Evidencia (<?= count($acciones) ?> pasos)</h2>
    <?php if (empty($acciones)): ?>
        <p>No hay acciones R01 guardadas todavía.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Paso</th>
                    <th>Acción</th>
                    <th>Cargo / Canal</th>
                    <th>Pertinencia</th>
                    <th>Confianza</th>
                    <th>Citas</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($acciones as $a): ?>
                    <tr>
                        <td><?= (int)$a['paso'] ?></td>
                        <td><?= htmlspecialchars((string)$a['accion']) ?><?= (int)$a['simulado'] === 1 ? ' [Simulado]' : '' ?></td>
                        <td><?= htmlspecialchars((string)$a['cargo_o_canal']) ?></td>
                        <td><?= htmlspecialchars((string)$a['pertinencia']) ?></td>
                        <td><?= htmlspecialchars((string)$a['confianza']) ?></td>
                        <td><?= htmlspecialchars((string)$a['afirmaciones_citadas']) ?></td>
                        <td><?= htmlspecialchars((string)$a['estado']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <p style="margin-top:14px; padding:8px; border:1px solid #f59e0b; background:#fffbeb; font-weight:bold;">
        Advertencia: El plan no garantiza una solicitud de cotización.
    </p>
</body>
</html>