<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/layout.php';

$pdo = getPDO();

$filtroFamilia  = $_GET['familia'] ?? '';
$filtroNivel    = $_GET['nivel'] ?? '';
$filtroEstado   = $_GET['estado'] ?? '';
$filtroVigencia = $_GET['vigencia'] ?? '';
$filtroSoloSin  = $_GET['sin_asignar'] ?? '';

function eSeg(mixed $val, string $fallback = ''): string {
    $texto = ($val === null || $val === '') ? $fallback : (string)$val;
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

// 1. Consulta de CARGOS con su posible titular vigente (desde vinculos o afirmaciones)
$sqlCargos = "
    SELECT 
        c.*,
        COALESCE(
            p.nombre_mostrado,
            (
                SELECT a_tit.sujeto
                FROM afirmaciones a_tit
                WHERE a_tit.es_historico = 0
                  AND a_tit.atributo = 'cargo_actual'
                  AND LOWER(TRIM(a_tit.valor)) = LOWER(TRIM(c.titulo_original))
                ORDER BY a_tit.id DESC LIMIT 1
            )
        ) AS titular_nombre,
        (
            SELECT a.estado_evidencia 
            FROM afirmaciones a 
            WHERE a.entidad_tipo = 'cargo' AND a.entidad_id = c.id AND a.es_historico = 0 
            ORDER BY a.version DESC, a.id DESC LIMIT 1
        ) AS estado_evidencia_actual,
        (
            SELECT a.vigencia 
            FROM afirmaciones a 
            WHERE a.entidad_tipo = 'cargo' AND a.entidad_id = c.id AND a.es_historico = 0 
            ORDER BY a.version DESC, a.id DESC LIMIT 1
        ) AS vigencia_actual
    FROM cargos c
    LEFT JOIN vinculos v ON v.cargo_id = c.id AND v.fecha_fin IS NULL
    LEFT JOIN personas p ON p.id = v.persona_id
    WHERE 1=1
";
$paramsCargos = [];

if ($filtroFamilia !== '') {
    $sqlCargos .= " AND c.familia_funcional = :familia";
    $paramsCargos[':familia'] = $filtroFamilia;
}
if ($filtroNivel !== '') {
    $sqlCargos .= " AND c.nivel_jerarquico = :nivel";
    $paramsCargos[':nivel'] = $filtroNivel;
}
if ($filtroSoloSin === 'cargos_sin_titular') {
    $sqlCargos .= " AND p.id IS NULL AND NOT EXISTS (
        SELECT 1 FROM afirmaciones a_tit 
        WHERE a_tit.es_historico = 0 AND a_tit.atributo = 'cargo_actual' AND LOWER(TRIM(a_tit.valor)) = LOWER(TRIM(c.titulo_original))
    )";
} elseif ($filtroSoloSin === 'personas_sin_cargo') {
    $sqlCargos .= " AND 1=0";
}
if ($filtroEstado !== '') {
    $sqlCargos .= " AND EXISTS (
        SELECT 1 FROM afirmaciones a 
        WHERE a.entidad_tipo = 'cargo' AND a.entidad_id = c.id AND a.es_historico = 0 AND a.estado_evidencia = :estado
    )";
    $paramsCargos[':estado'] = $filtroEstado;
}
if ($filtroVigencia !== '') {
    $sqlCargos .= " AND EXISTS (
        SELECT 1 FROM afirmaciones a 
        WHERE a.entidad_tipo = 'cargo' AND a.entidad_id = c.id AND a.es_historico = 0 AND a.vigencia = :vigencia
    )";
    $paramsCargos[':vigencia'] = $filtroVigencia;
}
$sqlCargos .= " ORDER BY c.id ASC";

$stmtCargos = $pdo->prepare($sqlCargos);
$stmtCargos->execute($paramsCargos);
$cargos = $stmtCargos->fetchAll(PDO::FETCH_ASSOC);

// 2. Consulta de PERSONAS con su posible cargo vinculado (desde vinculos o afirmaciones)
$sqlPersonas = "
    SELECT 
        p.*,
        COALESCE(
            c.titulo_original,
            (
                SELECT a_c.valor
                FROM afirmaciones a_c
                WHERE a_c.es_historico = 0
                  AND a_c.atributo = 'cargo_actual'
                  AND LOWER(TRIM(a_c.sujeto)) = LOWER(TRIM(p.nombre_mostrado))
                ORDER BY a_c.id DESC LIMIT 1
            )
        ) AS cargo_titulo,
        c.familia_funcional,
        c.nivel_jerarquico,
        (
            SELECT a.estado_evidencia 
            FROM afirmaciones a 
            WHERE a.entidad_tipo = 'persona' AND a.entidad_id = p.id AND a.es_historico = 0 
            ORDER BY a.version DESC, a.id DESC LIMIT 1
        ) AS estado_evidencia_actual,
        (
            SELECT a.vigencia 
            FROM afirmaciones a 
            WHERE a.entidad_tipo = 'persona' AND a.entidad_id = p.id AND a.es_historico = 0 
            ORDER BY a.version DESC, a.id DESC LIMIT 1
        ) AS vigencia_actual
    FROM personas p
    LEFT JOIN vinculos v ON v.persona_id = p.id AND v.fecha_fin IS NULL
    LEFT JOIN cargos c ON c.id = v.cargo_id
    WHERE 1=1
";
$paramsPersonas = [];

if ($filtroFamilia !== '') {
    $sqlPersonas .= " AND c.familia_funcional = :familia";
    $paramsPersonas[':familia'] = $filtroFamilia;
}
if ($filtroNivel !== '') {
    $sqlPersonas .= " AND c.nivel_jerarquico = :nivel";
    $paramsPersonas[':nivel'] = $filtroNivel;
}
if ($filtroSoloSin === 'personas_sin_cargo') {
    $sqlPersonas .= " AND c.id IS NULL AND NOT EXISTS (
        SELECT 1 FROM afirmaciones a_c 
        WHERE a_c.es_historico = 0 AND a_c.atributo = 'cargo_actual' AND LOWER(TRIM(a_c.sujeto)) = LOWER(TRIM(p.nombre_mostrado))
    )";
} elseif ($filtroSoloSin === 'cargos_sin_titular') {
    $sqlPersonas .= " AND 1=0";
}
if ($filtroEstado !== '') {
    $sqlPersonas .= " AND EXISTS (
        SELECT 1 FROM afirmaciones a 
        WHERE a.entidad_tipo = 'persona' AND a.entidad_id = p.id AND a.es_historico = 0 AND a.estado_evidencia = :estado
    )";
    $paramsPersonas[':estado'] = $filtroEstado;
}
if ($filtroVigencia !== '') {
    $sqlPersonas .= " AND EXISTS (
        SELECT 1 FROM afirmaciones a 
        WHERE a.entidad_tipo = 'persona' AND a.entidad_id = p.id AND a.es_historico = 0 AND a.vigencia = :vigencia
    )";
    $paramsPersonas[':vigencia'] = $filtroVigencia;
}
$sqlPersonas .= " ORDER BY p.id ASC";

$stmtPersonas = $pdo->prepare($sqlPersonas);
$stmtPersonas->execute($paramsPersonas);
$personas = $stmtPersonas->fetchAll(PDO::FETCH_ASSOC);

// 3. Afirmaciones vigentes filtradas
$sqlAfirm = "
    SELECT a.*, f.codigo_fuente, f.es_simulada AS fuente_simulada, f.titulo AS fuente_titulo
    FROM afirmaciones a
    INNER JOIN fuentes f ON a.fuente_id = f.id
    WHERE a.es_historico = 0
";
$paramsAfirm = [];
if ($filtroEstado !== '') {
    $sqlAfirm .= " AND a.estado_evidencia = :estado";
    $paramsAfirm[':estado'] = $filtroEstado;
}
if ($filtroVigencia !== '') {
    $sqlAfirm .= " AND a.vigencia = :vigencia";
    $paramsAfirm[':vigencia'] = $filtroVigencia;
}
$sqlAfirm .= " ORDER BY a.id ASC";
$stmtAfirm = $pdo->prepare($sqlAfirm);
$stmtAfirm->execute($paramsAfirm);
$afirmaciones = $stmtAfirm->fetchAll(PDO::FETCH_ASSOC);

$estadosLista = [
    'Confirmado por el cliente',
    'Fuente pública oficial',
    'Confirmado por tercero',
    'Inferido de estructura',
    'Sugerido por PREVERIX',
    'Pendiente de verificación',
    'Contradictorio / en revisión',
];
$vigenciasLista = [
    'Vigente verificada',
    'Vigente por confirmar',
    'Histórica / desactualizada',
];

function badgeEstado(?string $estado): string {
    if (!$estado) return '<span class="badge badge-hist">Sin afirmación</span>';
    if ($estado === 'Sugerido por PREVERIX') {
        return '<span class="badge badge-sug">🤖 ' . eSeg($estado) . '</span>';
    }
    if (in_array($estado, ['Confirmado por el cliente', 'Fuente pública oficial', 'Confirmado por tercero'], true)) {
        return '<span class="badge badge-ok">✔ ' . eSeg($estado) . '</span>';
    }
    return '<span class="badge badge-warn">⏳ ' . eSeg($estado) . '</span>';
}

renderHeader('P2. Directorio y Mapa de Evidencias', 'p2');
?>

<div class="card">
    <h2>P2. Directorio de Cargos, Personas y Evidencias</h2>
    <p class="muted">Filtra por familia funcional, nivel jerárquico, estado de evidencia, vigencia o registros sin asignación.</p>

    <form method="GET" action="directorio.php">
        <div class="grid-4">
            <div>
                <label for="familia">Familia funcional</label>
                <select name="familia" id="familia">
                    <option value="">-- Todas --</option>
                    <option value="Compras de bienes" <?= $filtroFamilia === 'Compras de bienes' ? 'selected' : '' ?>>Compras de bienes</option>
                    <option value="Ingeniería y proyectos" <?= $filtroFamilia === 'Ingeniería y proyectos' ? 'selected' : '' ?>>Ingeniería y proyectos</option>
                    <option value="Contratos y homologación" <?= $filtroFamilia === 'Contratos y homologación' ? 'selected' : '' ?>>Contratos y homologación</option>
                </select>
            </div>
            <div>
                <label for="nivel">Nivel jerárquico</label>
                <select name="nivel" id="nivel">
                    <option value="">-- Todos --</option>
                    <option value="Dirección / Gerencia" <?= $filtroNivel === 'Dirección / Gerencia' ? 'selected' : '' ?>>Dirección / Gerencia</option>
                    <option value="Jefatura / Superintendencia" <?= $filtroNivel === 'Jefatura / Superintendencia' ? 'selected' : '' ?>>Jefatura / Superintendencia</option>
                    <option value="Operativo / Técnico" <?= $filtroNivel === 'Operativo / Técnico' ? 'selected' : '' ?>>Operativo / Técnico</option>
                </select>
            </div>
            <div>
                <label for="estado">Estado de evidencia</label>
                <select name="estado" id="estado">
                    <option value="">-- Todos (7 estados) --</option>
                    <?php foreach ($estadosLista as $est): ?>
                        <option value="<?= eSeg($est) ?>" <?= $filtroEstado === $est ? 'selected' : '' ?>><?= eSeg($est) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="vigencia">Vigencia</label>
                <select name="vigencia" id="vigencia">
                    <option value="">-- Todas (3 estados) --</option>
                    <?php foreach ($vigenciasLista as $vig): ?>
                        <option value="<?= eSeg($vig) ?>" <?= $filtroVigencia === $vig ? 'selected' : '' ?>><?= eSeg($vig) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div style="margin-top: 12px; display: flex; gap: 10px; align-items: end; flex-wrap: wrap;">
            <div style="min-width: 240px;">
                <label for="sin_asignar">Filtro rápido de brechas (V3)</label>
                <select name="sin_asignar" id="sin_asignar">
                    <option value="">-- Mostrar todo --</option>
                    <option value="cargos_sin_titular" <?= $filtroSoloSin === 'cargos_sin_titular' ? 'selected' : '' ?>>Solo cargos sin titular</option>
                    <option value="personas_sin_cargo" <?= $filtroSoloSin === 'personas_sin_cargo' ? 'selected' : '' ?>>Solo personas sin cargo conocido</option>
                </select>
            </div>
            <button type="submit" class="btn">Aplicar filtros</button>
            <a href="directorio.php" class="btn btn-sec">Limpiar</a>
        </div>
    </form>
</div>

<div class="card">
    <h3>Cargos identificados (<?= count($cargos) ?>)</h3>
    <table>
        <thead>
            <tr>
                <th>Código / Origen</th>
                <th>Título del cargo (original / traducción)</th>
                <th>Familia y Nivel</th>
                <th>Titular actual</th>
                <th>Estado y Vigencia</th>
                <th>Evidencia</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($cargos)): ?>
                <tr><td colspan="6" class="muted">No hay cargos que coincidan con el filtro seleccionado.</td></tr>
            <?php else: ?>
                <?php foreach ($cargos as $c): ?>
                    <tr class="<?= (($c['estado_evidencia_actual'] ?? '') === 'Sugerido por PREVERIX') ? 'row-sugerido' : 'row-hecho' ?>">
                        <td>
                            <strong><?= eSeg($c['codigo_cargo'] ?? null, 'CARGO-' . (int)$c['id']) ?></strong><br>
                            <?php if ((int)($c['es_simulado'] ?? 0) === 1): ?>
                                <span class="badge badge-sim">Simulado</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= eSeg($c['titulo_original'] ?? null, 'Sin título') ?></strong>
                            <span class="badge badge-hist"><?= strtoupper(eSeg($c['idioma'] ?? null, 'ES')) ?></span>
                            <?php if (!empty($c['titulo_traducido'])): ?>
                                <div class="muted">Traducción: <?= eSeg($c['titulo_traducido']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= eSeg($c['familia_funcional'] ?? null, 'Por clasificar') ?><br>
                            <span class="muted"><?= eSeg($c['nivel_jerarquico'] ?? null, 'Nivel no especificado') ?></span>
                        </td>
                        <td>
                            <?php if (!empty($c['titular_nombre'])): ?>
                                <?= eSeg($c['titular_nombre']) ?><br>
                                <span class="badge badge-sim">Simulado</span>
                            <?php else: ?>
                                <span class="badge badge-warn">Cargo sin titular</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= badgeEstado($c['estado_evidencia_actual'] ?? null) ?><br>
                            <span class="muted"><?= eSeg($c['vigencia_actual'] ?? null, 'Vigente verificada') ?></span>
                        </td>
                        <td>
                            <a href="detalle.php?tipo=cargo&id=<?= (int)$c['id'] ?>">Ver P3 (Evidencia)</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="card">
    <h3>Personas registradas (<?= count($personas) ?> — sin datos personales de contacto INV-8)</h3>
    <table>
        <thead>
            <tr>
                <th>Código / Etiqueta</th>
                <th>Nombre mostrado</th>
                <th>Cargo vinculado (INV-3)</th>
                <th>Estado y Vigencia</th>
                <th>Evidencia</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($personas)): ?>
                <tr><td colspan="5" class="muted">No hay personas que coincidan con el filtro seleccionado.</td></tr>
            <?php else: ?>
                <?php foreach ($personas as $p): ?>
                    <tr class="<?= (($p['estado_evidencia_actual'] ?? '') === 'Sugerido por PREVERIX') ? 'row-sugerido' : 'row-hecho' ?>">
                        <td>
                            <strong><?= eSeg($p['codigo_persona'] ?? null, 'PER-' . (int)$p['id']) ?></strong><br>
                            <span class="badge badge-sim">Simulado</span>
                        </td>
                        <td><?= eSeg($p['nombre_mostrado'] ?? null, 'Sin nombre') ?></td>
                        <td>
                            <?php if (!empty($p['cargo_titulo'])): ?>
                                <strong><?= eSeg($p['cargo_titulo']) ?></strong><br>
                                <span class="muted"><?= eSeg($p['familia_funcional'] ?? null, 'Extraído por IA') ?> · <?= eSeg($p['nivel_jerarquico'] ?? null, 'Vigente') ?></span>
                            <?php else: ?>
                                <span class="badge badge-warn">Persona sin cargo conocido</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= badgeEstado($p['estado_evidencia_actual'] ?? null) ?><br>
                            <span class="muted"><?= eSeg($p['vigencia_actual'] ?? null, 'Vigente verificada') ?></span>
                        </td>
                        <td>
                            <a href="detalle.php?tipo=persona&id=<?= (int)$p['id'] ?>">Ver P3 (Evidencia)</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="card">
    <h3>Afirmaciones vigentes filtradas (<?= count($afirmaciones) ?> — contraste Hecho vs Sugerido por PREVERIX)</h3>
    <table>
        <thead>
            <tr>
                <th>ID / Ver.</th>
                <th>Sujeto y Atributo</th>
                <th>Valor</th>
                <th>Estado de evidencia y Vigencia</th>
                <th>Fuente</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($afirmaciones as $af): ?>
                <tr class="<?= (($af['estado_evidencia'] ?? '') === 'Sugerido por PREVERIX') ? 'row-sugerido' : 'row-hecho' ?>">
                    <td>#<?= (int)$af['id'] ?> (v<?= (int)($af['version'] ?? 1) ?>)</td>
                    <td>
                        <strong><?= eSeg($af['sujeto'] ?? null) ?></strong><br>
                        <span class="muted"><?= eSeg($af['atributo'] ?? null) ?></span>
                    </td>
                    <td><?= eSeg($af['valor'] ?? null) ?></td>
                    <td>
                        <?= badgeEstado($af['estado_evidencia'] ?? null) ?><br>
                        <span class="muted"><?= eSeg($af['vigencia'] ?? null) ?></span>
                    </td>
                    <td>
                        <strong><?= eSeg($af['codigo_fuente'] ?? null) ?></strong>
                        <?php if ((int)($af['fuente_simulada'] ?? 0) === 1): ?>
                            <span class="badge badge-sim">Simulado</span>
                        <?php else: ?>
                            <span class="badge badge-ok">Oficial Real</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php renderFooter(); ?>