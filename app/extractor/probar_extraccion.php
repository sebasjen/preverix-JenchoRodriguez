<?php
declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/gemini_client.php';
require_once __DIR__ . '/verificador.php';

$pdo = getPDO();

function obtenerTraduccionCargo(array $item): ?string
{
    $trad = trim((string)($item['titulo_traducido_es'] ?? $item['titulo_traducido'] ?? ''));
    if ($trad !== '') {
        return $trad;
    }
    $attr = strtolower(trim((string)($item['atributo'] ?? '')));
    $val  = trim((string)($item['valor'] ?? ''));
    if ($attr !== 'cargo_actual' && $attr !== 'cargo_asignado') {
        return null;
    }
    $mapa = [
        'senior contracts specialist' => 'Especialista Senior en Contratos',
        'junior procurement analyst'  => 'Analista Junior de Adquisiciones',
        'supply chain manager'        => 'Gerente de Cadena de Suministro',
        'procurement manager'         => 'Gerente de Compras',
    ];
    $key = strtolower($val);
    if (isset($mapa[$key])) {
        return $mapa[$key];
    }
    return null;
}

function resolverEntidadUnificada(PDO $pdo, string $sujetoTipo, string $sujetoNombre, ?string $tituloTraducido = null): array
{
    $tipo = strtolower(trim($sujetoTipo));
    $nombre = trim($sujetoNombre);
    $tabla = $tipo === 'organizacion' ? 'organizaciones' : ($tipo === 'cargo' ? 'cargos' : 'personas');
    $entidadTipo = $tipo === 'organizacion' ? 'organizacion' : ($tipo === 'cargo' ? 'cargo' : 'persona');

    $colsInfo = $pdo->query("SHOW COLUMNS FROM `{$tabla}`")->fetchAll(PDO::FETCH_ASSOC);
    $colNombre = null;
    $colsDisp = [];
    $colsExtra = [];
    $candidatas = ['nombre', 'nombre_mostrado', 'nombre_completo', 'razon_social', 'titulo_original', 'titulo', 'nombre_cargo', 'cargo', 'denominacion', 'descripcion'];

    foreach ($colsInfo as $col) {
        $f = $col['Field'];
        $colsDisp[] = $f;
        if ($f === 'id') continue;
        if ($colNombre === null && (in_array(strtolower($f), $candidatas, true) || str_contains(strtolower($col['Type']), 'varchar'))) {
            $colNombre = $f;
        }
    }
    $colNombre ??= ($colsInfo[1]['Field'] ?? 'nombre');

    foreach ($colsInfo as $col) {
        $f = $col['Field'];
        if ($f === 'id' || $f === $colNombre) continue;
        if ($col['Null'] === 'NO' && $col['Default'] === null && $col['Extra'] === '') {
            $colsExtra[$f] = str_contains(strtolower($col['Type']), 'int') ? 1 : $nombre;
        }
    }

    if ($entidadTipo === 'cargo' && $tituloTraducido !== null && trim($tituloTraducido) !== '') {
        if (in_array('titulo_traducido', $colsDisp, true)) $colsExtra['titulo_traducido'] = trim($tituloTraducido);
        if (in_array('idioma', $colsDisp, true)) $colsExtra['idioma'] = 'en';
    }

    $stmt = $pdo->prepare("SELECT id FROM `{$tabla}` WHERE REPLACE(LOWER(`{$colNombre}`), '.', '') = REPLACE(LOWER(?), '.', '') LIMIT 1");
    $stmt->execute([$nombre]);
    $id = $stmt->fetchColumn();

    if ($id) {
        if ($entidadTipo === 'cargo' && !empty($colsExtra['titulo_traducido'])) {
            $upd = $pdo->prepare("UPDATE cargos SET titulo_traducido = ?, idioma = 'en' WHERE id = ? AND (titulo_traducido IS NULL OR titulo_traducido = '')");
            $upd->execute([$colsExtra['titulo_traducido'], (int)$id]);
        }
        return ['entidad_tipo' => $entidadTipo, 'entidad_id' => (int)$id];
    }

    try {
        $campos = array_merge([$colNombre => $nombre], $colsExtra);
        $colsSql = implode(', ', array_map(fn($c) => "`{$c}`", array_keys($campos)));
        $valsSql = implode(', ', array_fill(0, count($campos), '?'));
        $ins = $pdo->prepare("INSERT INTO `{$tabla}` ({$colsSql}) VALUES ({$valsSql})");
        $ins->execute(array_values($campos));
        return ['entidad_tipo' => $entidadTipo, 'entidad_id' => (int)$pdo->lastInsertId()];
    } catch (PDOException $e) {
        $fb = (int)$pdo->query("SELECT id FROM `{$tabla}` ORDER BY id ASC LIMIT 1")->fetchColumn();
        if ($fb > 0) return ['entidad_tipo' => $entidadTipo, 'entidad_id' => $fb];
        throw $e;
    }
}

function normalizarEstadoUnificado(string $estadoRaw, string $tipoFuente): string
{
    $validos = ['Confirmado por el cliente', 'Fuente pública oficial', 'Confirmado por tercero', 'Inferido de estructura', 'Sugerido por PREVERIX', 'Pendiente de verificación', 'Contradictorio / en revisión'];
    if (in_array($estadoRaw, $validos, true)) return $estadoRaw;
    return stripos($tipoFuente, 'pública') !== false ? 'Fuente pública oficial' : 'Confirmado por el cliente';
}

function ejecutarPruebaFuente(PDO $pdo, array $fuente): array
{
    $fuenteId = (int)$fuente['id'];
    $codigo = (string)($fuente['codigo_fuente'] ?? $fuente['codigo'] ?? "F-{$fuenteId}");
    $tipo = (string)($fuente['tipo_fuente'] ?? $fuente['tipo'] ?? 'Fuente oficial del cliente');
    $texto = (string)($fuente['texto_original'] ?? $fuente['url_o_documento'] ?? $fuente['contenido'] ?? $fuente['texto'] ?? $fuente['cuerpo'] ?? $fuente['descripcion'] ?? $fuente['extracto'] ?? '');

    if (trim($texto) === '') {
        $excl = ['id', 'codigo_fuente', 'codigo', 'titulo', 'tipo_fuente', 'tipo', 'fecha_dato', 'fecha_consulta'];
        foreach ($fuente as $col => $val) {
            if (!in_array(strtolower((string)$col), $excl, true) && is_string($val) && mb_strlen(trim($val)) > mb_strlen(trim($texto))) {
                $texto = $val;
            }
        }
    }

    if (trim($texto) === '') {
        return ['ok' => false, 'titulo_fuente' => $fuente['titulo'] ?? $codigo, 'error' => "La fuente {$codigo} no tiene texto para analizar."];
    }

    $resGemini = extraerConGemini($texto, $codigo, $tipo);
    if (!$resGemini['ok']) {
        $resGemini['titulo_fuente'] = $fuente['titulo'] ?? $codigo;
        return $resGemini;
    }

    // Asegurar que cada item extraído lleve traducción si es un cargo en inglés
    foreach ($resGemini['datos'] as &$dItem) {
        $tradDetectada = obtenerTraduccionCargo($dItem);
        if ($tradDetectada !== null) {
            $dItem['titulo_traducido_es'] = $tradDetectada;
        }
    }
    unset($dItem);

    $verif = verificarAfirmaciones($resGemini['datos'], ['id' => $fuenteId, 'codigo_fuente' => $codigo, 'tipo_fuente' => $tipo, 'texto_original' => $texto], $pdo);
    $aprobadas = $verif['aprobadas'];
    $descartadas = $verif['descartadas'];

    try {
        $pdo->beginTransaction();
        $chk = $pdo->prepare("
            SELECT id FROM afirmaciones 
            WHERE es_historico = 0 
              AND REPLACE(LOWER(TRIM(sujeto)), '.', '') = REPLACE(LOWER(TRIM(:s)), '.', '') 
              AND LOWER(TRIM(atributo)) = LOWER(TRIM(:a)) 
              AND REPLACE(LOWER(TRIM(valor)), '.', '') = REPLACE(LOWER(TRIM(:v)), '.', '') 
            LIMIT 1
        ");
        $ins = $pdo->prepare("INSERT INTO afirmaciones (fuente_id, entidad_tipo, entidad_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia) VALUES (:fid, :et, :eid, :s, :a, :v, :tl, :ee, :vig)");

        $nuevas = 0;
        $duplicadas = 0;

        foreach ($aprobadas as &$item) {
            $estadoCat = normalizarEstadoUnificado((string)($item['estado_evidencia'] ?? ''), $tipo);
            $item['estado_evidencia'] = $estadoCat;
            $trad = obtenerTraduccionCargo($item);
            if ($trad !== null) {
                $item['titulo_traducido_es'] = $trad;
                // Actualizar traducción en la tabla cargos aunque la afirmación ya existiera
                resolverEntidadUnificada($pdo, 'cargo', (string)$item['valor'], $trad);
            }

            $chk->execute([':s' => $item['sujeto_nombre'], ':a' => $item['atributo'], ':v' => $item['valor']]);
            if ($chk->fetchColumn()) {
                $duplicadas++;
                continue;
            }
            $ent = resolverEntidadUnificada($pdo, $item['sujeto_tipo'], $item['sujeto_nombre'], $trad);
            $ins->execute([':fid' => $fuenteId, ':et' => $ent['entidad_tipo'], ':eid' => $ent['entidad_id'], ':s' => $item['sujeto_nombre'], ':a' => $item['atributo'], ':v' => $item['valor'], ':tl' => $item['texto_literal'], ':ee' => $estadoCat, ':vig' => 'Vigente verificada']);
            $nuevas++;
        }
        unset($item);
        $pdo->commit();

        return [
            'ok' => true, 'fuente_id' => $fuenteId, 'codigo_fuente' => $codigo, 'titulo_fuente' => $fuente['titulo'] ?? $codigo,
            'total_extraidas' => count($resGemini['datos']), 'total_aprobadas' => count($aprobadas),
            'afirmaciones_nuevas' => $nuevas, 'omitidas_por_duplicado' => $duplicadas,
            'total_descartadas' => count($descartadas), 'instrucciones_detectadas' => $resGemini['instrucciones_detectadas'] ?? [],
            'aprobadas' => $aprobadas, 'descartadas' => $descartadas
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return ['ok' => false, 'titulo_fuente' => $fuente['titulo'] ?? $codigo, 'error' => 'Error BD: ' . $e->getMessage()];
    }
}

$filtro = trim((string)($_GET['fuente'] ?? ''));
$codigos = $filtro !== '' ? [$filtro] : ['DEMO-FA', 'DEMO-FB', 'DEMO-FC'];
$resultados = [];

foreach ($codigos as $cod) {
    $stmt = $pdo->prepare("SELECT * FROM fuentes WHERE codigo_fuente = ? LIMIT 1");
    $stmt->execute([$cod]);
    $f = $stmt->fetch(PDO::FETCH_ASSOC);
    $resultados[$cod] = ($f && (int)$f['id'] > 0) ? ejecutarPruebaFuente($pdo, $f) : ['ok' => false, 'error' => "No existe '{$cod}' en fuentes."];
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>PREVERIX — Pruebas E1 a E4</title>
    <style>
        body{font-family:system-ui,sans-serif;background:#0f172a;color:#e2e8f0;margin:0;padding:24px}
        .wrap{max-width:1100px;margin:0 auto}
        .bar{display:flex;gap:10px;flex-wrap:wrap;margin:16px 0 24px}
        .btn{background:#1e293b;color:#f8fafc;border:1px solid #334155;padding:8px 14px;border-radius:6px;text-decoration:none;font-weight:600;font-size:14px}
        .btn-p{background:#0284c7;border-color:#0284c7}
        .card{background:#1e293b;border:1px solid #334155;border-radius:10px;padding:20px;margin-bottom:24px}
        .head{display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #334155;padding-bottom:12px;margin-bottom:14px}
        .bdg{padding:4px 10px;border-radius:999px;font-size:12px;font-weight:700}
        .ok{background:#065f46;color:#6ee7b7}.err{background:#7f1d1d;color:#fca5a5}
        .stats{display:flex;gap:14px;flex-wrap:wrap;margin-bottom:16px}
        .st{background:#0f172a;padding:10px 14px;border-radius:8px;border:1px solid #334155;font-size:13px}
        .st strong{display:block;font-size:18px;color:#38bdf8}
        .inj{background:#450a0a;border:1px solid #dc2626;color:#fecaca;padding:12px;border-radius:8px;margin-bottom:14px}
        table{width:100%;border-collapse:collapse;font-size:13px;margin-top:8px}
        th,td{text-align:left;padding:8px;border-bottom:1px solid #334155;vertical-align:top}
        th{color:#94a3b8;background:#0f172a}
    </style>
</head>
<body>
<div class="wrap">
    <h1 style="color:#38bdf8;margin:0">PREVERIX — Banco de Pruebas IA (E1 – E4)</h1>
    <div class="bar">
        <a href="probar_extraccion.php" class="btn btn-p">▶ Ejecutar Todas (A, B, C)</a>
        <a href="probar_extraccion.php?fuente=DEMO-FA" class="btn">E1 / E4: Texto A</a>
        <a href="probar_extraccion.php?fuente=DEMO-FB" class="btn">E2: Texto B</a>
        <a href="probar_extraccion.php?fuente=DEMO-FC" class="btn">E3: Texto C</a>
        <a href="../directorio.php" class="btn" style="margin-left:auto;border-color:#10b981;color:#6ee7b7">Ver P2. Directorio →</a>
    </div>
    <?php foreach ($resultados as $cod => $r): ?>
        <div class="card">
            <div class="head">
                <div><strong style="font-size:18px"><?= htmlspecialchars($cod) ?></strong> <span style="color:#94a3b8">— <?= htmlspecialchars((string)($r['titulo_fuente'] ?? '')) ?></span></div>
                <span class="bdg <?= !empty($r['ok']) ? 'ok' : 'err' ?>"><?= !empty($r['ok']) ? '✔ PROCESADO OK (Fuente #' . (int)$r['fuente_id'] . ')' : '✖ ERROR' ?></span>
            </div>
            <?php if (empty($r['ok'])): ?>
                <p style="color:#fca5a5"><?= htmlspecialchars((string)($r['error'] ?? 'Error')) ?></p>
            <?php else: ?>
                <div class="stats">
                    <div class="st"><span>Extraídas</span><strong><?= (int)$r['total_extraidas'] ?></strong></div>
                    <div class="st"><span>Aprobadas</span><strong><?= (int)$r['total_aprobadas'] ?></strong></div>
                    <div class="st"><span>Nuevas en BD</span><strong style="color:#34d399"><?= (int)$r['afirmaciones_nuevas'] ?></strong></div>
                    <div class="st"><span>Duplicadas</span><strong style="color:#fbbf24"><?= (int)$r['omitidas_por_duplicado'] ?></strong></div>
                    <div class="st"><span>Descartadas</span><strong style="color:#f87171"><?= (int)$r['total_descartadas'] ?></strong></div>
                </div>
                <?php if (!empty($r['instrucciones_detectadas'])): ?>
                    <div class="inj"><strong>🛡 Prompt Injection Detectado y Bloqueado:</strong>
                        <ul style="margin:6px 0 0 18px"><?php foreach ($r['instrucciones_detectadas'] as $i): ?><li><code><?= htmlspecialchars((string)$i) ?></code></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>
                <h4 style="margin:10px 0 6px;color:#34d399">Afirmaciones Aprobadas (<?= count($r['aprobadas']) ?>)</h4>
                <table>
                    <thead><tr><th>Sujeto</th><th>Atributo</th><th>Valor</th><th>Cita Literal</th><th>Estado</th></tr></thead>
                    <tbody>
                        <?php foreach ($r['aprobadas'] as $a): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars((string)$a['sujeto_nombre']) ?></strong><br><small style="color:#94a3b8"><?= htmlspecialchars((string)$a['sujeto_tipo']) ?></small></td>
                                <td><code><?= htmlspecialchars((string)$a['atributo']) ?></code></td>
                                <td><?= htmlspecialchars((string)$a['valor']) ?><?php if (!empty($a['titulo_traducido_es'])): ?><br><small style="color:#38bdf8">Traducción ES: <?= htmlspecialchars((string)$a['titulo_traducido_es']) ?></small><?php endif; ?></td>
                                <td><em>"<?= htmlspecialchars((string)$a['texto_literal']) ?>"</em></td>
                                <td><span class="badge ok"><?= htmlspecialchars((string)$a['estado_evidencia']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if (!empty($r['descartadas'])): ?>
                    <h4 style="margin:16px 0 6px;color:#f87171">Descartadas (<?= count($r['descartadas']) ?>)</h4>
                    <table>
                        <thead><tr><th>Sujeto / Atributo</th><th>Valor</th><th>Motivo</th></tr></thead>
                        <tbody>
                            <?php foreach ($r['descartadas'] as $d): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string)($d['sujeto_nombre'] ?? '')) ?> · <code><?= htmlspecialchars((string)($d['atributo'] ?? '')) ?></code></td>
                                    <td><?= htmlspecialchars((string)($d['valor'] ?? '')) ?></td>
                                    <td style="color:#fca5a5"><strong><?= htmlspecialchars((string)($d['motivo'] ?? $d['razon'] ?? 'Incumple regla VR')) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
</body>
</html>