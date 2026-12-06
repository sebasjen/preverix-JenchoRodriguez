<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/layout.php';

$pdo = getPDO();

$tipo = $_GET['tipo'] ?? 'cargo';
if (!in_array($tipo, ['cargo', 'persona', 'organizacion'], true)) {
    $tipo = 'cargo';
}
$id = (int)($_GET['id'] ?? 3); // Por defecto abre cargo 3 (título en inglés con traducción para V2)

// Listas para selector rápido en pantalla
$listaCargos   = $pdo->query("SELECT id, codigo_cargo, titulo_original, idioma FROM cargos ORDER BY id ASC")->fetchAll();
$listaPersonas = $pdo->query("SELECT id, codigo_persona, nombre_mostrado FROM personas ORDER BY id ASC")->fetchAll();

$entidad = null;
if ($tipo === 'cargo') {
    $stmt = $pdo->prepare("
        SELECT c.*, p.codigo_persona, p.nombre_mostrado AS titular_nombre
        FROM cargos c
        LEFT JOIN vinculos v ON v.cargo_id = c.id AND v.fecha_fin IS NULL
        LEFT JOIN personas p ON p.id = v.persona_id
        WHERE c.id = :id
    ");
    $stmt->execute([':id' => $id]);
    $entidad = $stmt->fetch();
} elseif ($tipo === 'persona') {
    $stmt = $pdo->prepare("
        SELECT p.*, c.codigo_cargo, c.titulo_original AS cargo_titulo
        FROM personas p
        LEFT JOIN vinculos v ON v.persona_id = p.id AND v.fecha_fin IS NULL
        LEFT JOIN cargos c ON c.id = v.cargo_id
        WHERE p.id = :id
    ");
    $stmt->execute([':id' => $id]);
    $entidad = $stmt->fetch();
} else {
    $stmt = $pdo->prepare("SELECT * FROM organizaciones WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $entidad = $stmt->fetch();
}

// Consultar TODAS las afirmaciones (vigentes e históricas) con datos completos de la fuente
$stmtAf = $pdo->prepare("
    SELECT 
        a.*,
        f.codigo_fuente,
        f.es_simulada AS fuente_simulada,
        f.tipo_fuente,
        f.titulo AS fuente_titulo,
        f.url_o_documento,
        f.fecha_dato,
        f.fecha_consulta
    FROM afirmaciones a
    INNER JOIN fuentes f ON a.fuente_id = f.id
    WHERE a.entidad_tipo = :tipo AND a.entidad_id = :id
    ORDER BY a.atributo ASC, a.version DESC, a.id DESC
");
$stmtAf->execute([':tipo' => $tipo, ':id' => $id]);
$afirmaciones = $stmtAf->fetchAll();

renderHeader('P3. Detalle con Evidencia', 'p3');
?>

<div class="card">
    <h2>P3. Detalle con Evidencia Trazable</h2>
    <form method="GET" action="detalle.php" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: end;">
        <div>
            <label for="tipo">Tipo de entidad</label>
            <select name="tipo" id="tipo" onchange="this.form.submit()">
                <option value="cargo" <?= $tipo === 'cargo' ? 'selected' : '' ?>>Cargo</option>
                <option value="persona" <?= $tipo === 'persona' ? 'selected' : '' ?>>Persona (Simulada)</option>
                <option value="organizacion" <?= $tipo === 'organizacion' ? 'selected' : '' ?>>Organización (Real)</option>
            </select>
        </div>
        <div style="min-width: 340px;">
            <label for="id">Seleccionar registro</label>
            <select name="id" id="id" onchange="this.form.submit()">
                <?php if ($tipo === 'cargo'): ?>
                    <?php foreach ($listaCargos as $item): ?>
                        <option value="<?= (int)$item['id'] ?>" <?= (int)$item['id'] === $id ? 'selected' : '' ?>>
                            <?= e($item['codigo_cargo']) ?> · <?= e($item['titulo_original']) ?> [<?= strtoupper(e($item['idioma'])) ?>]
                        </option>
                    <?php endforeach; ?>
                <?php elseif ($tipo === 'persona'): ?>
                    <?php foreach ($listaPersonas as $item): ?>
                        <option value="<?= (int)$item['id'] ?>" <?= (int)$item['id'] === $id ? 'selected' : '' ?>>
                            <?= e($item['codigo_persona']) ?> · <?= e($item['nombre_mostrado']) ?>
                        </option>
                    <?php endforeach; ?>
                <?php else: ?>
                    <option value="1" selected>Minera Las Bambas S.A. (Real)</option>
                <?php endif; ?>
            </select>
        </div>
        <noscript><button type="submit" class="btn">Consultar</button></noscript>
    </form>
</div>

<?php if ($entidad): ?>
<div class="card">
    <h3>Ficha de la Entidad Seleccionada</h3>
    <?php if ($tipo === 'cargo'): ?>
        <div class="grid-2">
            <div>
                <label>Código y Origen</label>
                <div>
                    <strong><?= e($entidad['codigo_cargo']) ?></strong>
                    <?php if ((int)$entidad['es_simulado'] === 1): ?>
                        <span class="badge badge-sim">Simulado</span>
                    <?php endif; ?>
                </div>
            </div>
            <div>
                <label>Familia Funcional / Nivel Jerárquico</label>
                <div><?= e($entidad['familia_funcional']) ?> · <?= e($entidad['nivel_jerarquico']) ?></div>
            </div>
            <div>
                <label>Título Original (INV-2 — literal de la fuente)</label>
                <div style="background:#f9fafb; padding:8px; border:1px solid #d1d5db; border-radius:6px;">
                    <strong><?= e($entidad['titulo_original']) ?></strong>
                    <span class="badge badge-ok">Idioma: <?= strtoupper(e($entidad['idioma'])) ?></span>
                </div>
            </div>
            <div>
                <label>Traducción al Español (INV-2 — campo separado)</label>
                <div style="background:#f9fafb; padding:8px; border:1px solid #d1d5db; border-radius:6px;">
                    <?php if (!empty($entidad['titulo_traducido'])): ?>
                        <strong><?= e($entidad['titulo_traducido']) ?></strong>
                    <?php else: ?>
                        <span class="muted">No requiere traducción (título ya está en español / NULL)</span>
                    <?php endif; ?>
                </div>
            </div>
            <div>
                <label>Sede</label>
                <div><?= e($entidad['sede'] ?? 'No especificada') ?></div>
            </div>
            <div>
                <label>Titular vinculado (INV-3)</label>
                <div>
                    <?php if (!empty($entidad['titular_nombre'])): ?>
                        <?= e($entidad['titular_nombre']) ?> <span class="badge badge-sim">Simulado</span>
                    <?php else: ?>
                        <span class="badge badge-warn">Cargo sin titular</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php elseif ($tipo === 'persona'): ?>
        <div class="grid-2">
            <div>
                <label>Código de Persona (INV-8)</label>
                <div><strong><?= e($entidad['codigo_persona']) ?></strong> <span class="badge badge-sim">Simulado</span></div>
            </div>
            <div>
                <label>Nombre Mostrado (sin correo ni teléfono)</label>
                <div><strong><?= e($entidad['nombre_mostrado']) ?></strong></div>
            </div>
            <div>
                <label>Cargo vinculado mediante tabla VÍNCULOS (INV-3)</label>
                <div>
                    <?php if (!empty($entidad['cargo_titulo'])): ?>
                        <?= e($entidad['cargo_titulo']) ?> (<?= e($entidad['codigo_cargo']) ?>)
                    <?php else: ?>
                        <span class="badge badge-warn">Persona sin cargo conocido (cargo_id NULL)</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="grid-2">
            <div><label>Razón Social</label><div><strong><?= e($entidad['razon_social']) ?></strong> <span class="badge badge-ok">Real</span></div></div>
            <div><label>Dominio Oficial</label><div><?= e($entidad['dominio_oficial']) ?></div></div>
            <div><label>Alias Español</label><div><?= e($entidad['alias_es']) ?></div></div>
            <div><label>Alias Inglés</label><div><?= e($entidad['alias_en']) ?></div></div>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
        <h3 style="margin:0;">Afirmaciones e Historial de Versiones (<?= count($afirmaciones) ?> registros)</h3>
        <a href="afirmacion_form.php?tipo=<?= e($tipo) ?>&entidad_id=<?= (int)$id ?>" class="btn">+ Registrar nueva afirmación aquí</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>Atributo</th>
                <th>Valor y Texto Literal</th>
                <th>Versión e Historial (INV-6)</th>
                <th>Estado y Vigencia</th>
                <th>Fuente, Enlace y Doble Fecha (INV-1 / INV-4)</th>
                <th>Acción</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($afirmaciones)): ?>
                <tr><td colspan="6" class="muted">No hay afirmaciones registradas para esta entidad.</td></tr>
            <?php else: ?>
                <?php foreach ($afirmaciones as $af): ?>
                    <?php $esHist = ((int)$af['es_historico'] === 1); ?>
                    <tr style="<?= $esHist ? 'opacity: 0.72; background: #f3f4f6;' : ($af['estado_evidencia'] === 'Sugerido por PREVERIX' ? 'background:#f0f9ff;' : '') ?>">
                        <td><strong><?= e($af['atributo']) ?></strong></td>
                        <td>
                            <div><?= e($af['valor']) ?></div>
                            <div class="muted" style="margin-top:4px;"><em>"<?= e($af['texto_literal']) ?>"</em></div>
                        </td>
                        <td>
                            <strong>Versión <?= (int)$af['version'] ?></strong><br>
                            <?php if ($esHist): ?>
                                <span class="badge badge-hist">Histórica (es_historico = 1)</span>
                            <?php else: ?>
                                <span class="badge badge-ok">Vigente (es_historico = 0)</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= $af['estado_evidencia'] === 'Sugerido por PREVERIX' ? 'badge-sug' : 'badge-ok' ?>">
                                <?= e($af['estado_evidencia']) ?>
                            </span><br>
                            <span class="muted"><?= e($af['vigencia']) ?></span>
                        </td>
                        <td>
                            <strong><?= e($af['codigo_fuente']) ?></strong>
                            <?php if ((int)$af['fuente_simulada'] === 1): ?>
                                <span class="badge badge-sim">Simulado</span>
                            <?php else: ?>
                                <span class="badge badge-ok">Oficial Real</span>
                            <?php endif; ?><br>
                            <a href="<?= e($af['url_o_documento']) ?>" target="_blank" rel="noopener"><?= e($af['fuente_titulo']) ?></a><br>
                            <span class="muted">Fecha dato: <strong><?= e($af['fecha_dato'] ?? 'No especificada (NULL)') ?></strong></span><br>
                            <span class="muted">Fecha consulta: <strong><?= e($af['fecha_consulta']) ?></strong></span>
                        </td>
                        <td>
                            <?php if (!$esHist): ?>
                                <a href="afirmacion_form.php?corregir_id=<?= (int)$af['id'] ?>">Corregir (crear v<?= (int)$af['version'] + 1 ?>)</a>
                            <?php else: ?>
                                <span class="muted">Versión archivada</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php renderFooter(); ?>