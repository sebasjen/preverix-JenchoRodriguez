<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/auditor.php';

$pdo = getPDO();

$simularTodo = isset($_GET['simular_cubierto']) && $_GET['simular_cubierto'] === '1';
$celdaSeleccionada = trim((string)($_GET['celda'] ?? ''));

$auditoria = ejecutarAuditoriaVacios($pdo, [], $simularTodo);

$familias = [
    'Compras de bienes',
    'Ingeniería y proyectos',
    'Contratos y homologación',
];
$niveles = [
    'Dirección / Gerencia',
    'Jefatura / Superintendencia',
    'Operativo / Técnico',
];

// Indexar celdas por clave
$mapaCeldas = [];
foreach ($auditoria['celdas'] as $c) {
    $mapaCeldas[$c['clave']] = $c;
}

function estiloCeldaMapa(string $estado): array
{
    return match ($estado) {
        'Con evidencia del cliente' => ['bg' => '#dcfce7', 'border' => '#16a34a', 'text' => '#14532d', 'icono' => '✔'],
        'Evidencia parcial'         => ['bg' => '#fef9c3', 'border' => '#ca8a04', 'text' => '#713f12', 'icono' => '◑'],
        'Solo sugerida'             => ['bg' => '#ffedd5', 'border' => '#ea580c', 'text' => '#7c2d12', 'icono' => '🤖'],
        'Sin evidencia'             => ['bg' => '#fee2e2', 'border' => '#dc2626', 'text' => '#7f1d1d', 'icono' => '✖'],
        default                     => ['bg' => '#f1f5f9', 'border' => '#64748b', 'text' => '#334155', 'icono' => '—'],
    };
}

renderHeader('P4. Auditor de Vacíos y Mapa 3×3', 'mapa');
?>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div>
            <h2 style="margin:0;">Auditor de Vacíos y Mapa Familia × Nivel (3 × 3)</h2>
            <p class="muted" style="margin:4px 0 0;">Evaluación determinista (sin IA) de cobertura de evidencia por celda.</p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="mapa.php" class="btn <?= !$simularTodo ? '' : 'btn-sec' ?>">Auditar BD Real (A1 / A2)</a>
            <a href="mapa.php?simular_cubierto=1" class="btn <?= $simularTodo ? '' : 'btn-sec' ?>">Simular Todo Cubierto (Prueba A2)</a>
            <a href="agente.php" class="btn" style="background:#0f766e;">Ir al Agente Estratega R01 →</a>
        </div>
    </div>

    <div style="margin-top:16px; padding:14px 16px; border-radius:8px; border-left:5px solid <?= $auditoria['total_vacios'] === 0 ? '#16a34a' : '#d97706' ?>; background:<?= $auditoria['total_vacios'] === 0 ? '#f0fdf4' : '#fffbeb' ?>; color:#1e293b;">
        <strong>Resultado del Auditor (<?= (int)$auditoria['total_vacios'] ?> vacíos de <?= (int)$auditoria['total_celdas'] ?> celdas):</strong><br>
        <span style="font-size:15px; font-weight:600;"><?= htmlspecialchars($auditoria['mensaje_cierre']) ?></span>
    </div>
</div>

<div class="card">
    <h3>Matriz de Cobertura 3 × 3 (Haz clic en una celda para ver cargos y evidencia P3)</h3>
    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:14px; font-size:12px;">
        <span style="background:#dcfce7;border:1px solid #16a34a;padding:3px 8px;border-radius:4px;">✔ Con evidencia del cliente</span>
        <span style="background:#fef9c3;border:1px solid #ca8a04;padding:3px 8px;border-radius:4px;">◑ Evidencia parcial</span>
        <span style="background:#ffedd5;border:1px solid #ea580c;padding:3px 8px;border-radius:4px;">🤖 Solo sugerida</span>
        <span style="background:#fee2e2;border:1px solid #dc2626;padding:3px 8px;border-radius:4px;">✖ Sin evidencia</span>
        <span style="background:#f1f5f9;border:1px solid #64748b;padding:3px 8px;border-radius:4px;">— No aplica</span>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:22%;">Familia Funcional \ Nivel</th>
                <?php foreach ($niveles as $niv): ?>
                    <th style="width:26%;"><?= htmlspecialchars($niv) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($familias as $fam): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($fam) ?></strong></td>
                    <?php foreach ($niveles as $niv): ?>
                        <?php
                            $clave = "{$fam}|{$niv}";
                            $cel = $mapaCeldas[$clave];
                            $st = estiloCeldaMapa($cel['estado']);
                            $esActiva = ($celdaSeleccionada === $clave);
                        ?>
                        <td style="background:<?= $st['bg'] ?>; border:2px solid <?= $esActiva ? '#0284c7' : $st['border'] ?>; color:<?= $st['text'] ?>; vertical-align:top;">
                            <a href="mapa.php?<?= $simularTodo ? 'simular_cubierto=1&' : '' ?>celda=<?= urlencode($clave) ?>" style="text-decoration:none; color:inherit; display:block;">
                                <div style="font-weight:700; font-size:14px;">
                                    <?= $st['icono'] ?> <?= htmlspecialchars($cel['estado']) ?>
                                </div>
                                <div style="font-size:12px; margin-top:4px;">
                                    Cargos: <strong><?= (int)$cel['total_cargos'] ?></strong> · Afirmaciones: <strong><?= (int)$cel['total_afirmaciones'] ?></strong>
                                </div>
                                <div style="font-size:11px; margin-top:6px; text-decoration:underline;">
                                    Ver detalle de celda →
                                </div>
                            </a>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($celdaSeleccionada !== '' && isset($mapaCeldas[$celdaSeleccionada])): ?>
    <?php $sel = $mapaCeldas[$celdaSeleccionada]; ?>
    <div class="card" style="border:2px solid #0284c7;">
        <h3>Detalle de Celda: <?= htmlspecialchars($sel['familia']) ?> × <?= htmlspecialchars($sel['nivel']) ?></h3>
        <p><strong>Estado:</strong> <?= htmlspecialchars($sel['estado']) ?> — <?= htmlspecialchars($sel['motivo']) ?></p>
        <?php if (!empty($sel['tarea_correctiva'])): ?>
            <p style="background:#fef3c7; padding:10px; border-radius:6px; color:#78350f;">
                <strong>Tarea correctiva sugerida:</strong> <?= htmlspecialchars($sel['tarea_correctiva']) ?>
            </p>
        <?php endif; ?>

        <?php if (empty($sel['cargos'])): ?>
            <p class="muted">No hay cargos registrados todavía en esta celda.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Cargo</th>
                        <th>Origen</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sel['cargos'] as $cg): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars((string)($cg['codigo_cargo'] ?? 'CARGO-' . $cg['id'])) ?></strong></td>
                            <td><?= htmlspecialchars((string)$cg['titulo_original']) ?></td>
                            <td>
                                <?php if ((int)($cg['es_simulado'] ?? 0) === 1): ?>
                                    <span class="badge badge-sim">Simulado</span>
                                <?php else: ?>
                                    <span class="badge badge-ok">Oficial</span>
                                <?php endif; ?>
                            </td>
                            <td><a href="detalle.php?tipo=cargo&id=<?= (int)$cg['id'] ?>">Ver P3 (Evidencia) →</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="card">
    <h3>Lista de Vacíos Detectados (<?= count($auditoria['vacios']) ?>)</h3>
    <?php if (empty($auditoria['vacios'])): ?>
        <p style="color:#15803d; font-weight:600;"><?= htmlspecialchars($auditoria['mensaje_cierre']) ?></p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Celda (Familia × Nivel)</th>
                    <th>Estado</th>
                    <th>Motivo del vacío</th>
                    <th>Tarea correctiva recomendada</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($auditoria['vacios'] as $v): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($v['celda']) ?></strong></td>
                        <td><span class="badge badge-warn"><?= htmlspecialchars($v['estado']) ?></span></td>
                        <td><?= htmlspecialchars($v['motivo']) ?></td>
                        <td><?= htmlspecialchars((string)$v['tarea_correctiva']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php renderFooter(); ?>