<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/layout.php';

$pdo = getPDO();
$mensaje = null;
$error = null;

$corregirId = (int)($_GET['corregir_id'] ?? ($_POST['corregir_id'] ?? 0));
$afirmacionOriginal = null;

if ($corregirId > 0) {
    $stmtOrig = $pdo->prepare("SELECT * FROM afirmaciones WHERE id = :id");
    $stmtOrig->execute([':id' => $corregirId]);
    $afirmacionOriginal = $stmtOrig->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fuenteId       = trim($_POST['fuente_id'] ?? '');
    $entidadTipo    = $_POST['entidad_tipo'] ?? 'cargo';
    $entidadId      = (int)($_POST['entidad_id'] ?? 1);
    $sujeto         = trim($_POST['sujeto'] ?? '');
    $atributo       = trim($_POST['atributo'] ?? '');
    $valor          = trim($_POST['valor'] ?? '');
    $textoLiteral   = trim($_POST['texto_literal'] ?? '');
    $estadoEvidencia= $_POST['estado_evidencia'] ?? 'Confirmado por el cliente';
    $vigencia       = $_POST['vigencia'] ?? 'Vigente verificada';

    // Validación INV-1: ninguna afirmación puede guardarse sin fuente
    if ($fuenteId === '' || !ctype_digit($fuenteId) || (int)$fuenteId <= 0) {
        $error = 'Error INV-1: No se puede guardar una afirmación sin seleccionar una fuente válida.';
    } elseif ($sujeto === '' || $atributo === '' || $valor === '' || $textoLiteral === '') {
        $error = 'Todos los campos de la afirmación (sujeto, atributo, valor y texto literal) son obligatorios.';
    } else {
        try {
            $pdo->beginTransaction();

            if ($afirmacionOriginal) {
                // INV-6: Nunca se sobreescribe el valor anterior. Se marca como histórica y se inserta versión nueva.
                $nuevaVersion = (int)$afirmacionOriginal['version'] + 1;

                $stmtHist = $pdo->prepare("
                    UPDATE afirmaciones 
                    SET es_historico = 1, vigencia = 'Histórica / desactualizada'
                    WHERE id = :id
                ");
                $stmtHist->execute([':id' => $afirmacionOriginal['id']]);

                $stmtIns = $pdo->prepare("
                    INSERT INTO afirmaciones (
                        fuente_id, entidad_tipo, entidad_id, sujeto, atributo, valor, texto_literal,
                        estado_evidencia, vigencia, version, es_historico
                    ) VALUES (
                        :fuente_id, :entidad_tipo, :entidad_id, :sujeto, :atributo, :valor, :texto_literal,
                        :estado_evidencia, :vigencia, :version, 0
                    )
                ");
                $stmtIns->execute([
                    ':fuente_id'        => (int)$fuenteId,
                    ':entidad_tipo'     => $afirmacionOriginal['entidad_tipo'],
                    ':entidad_id'       => (int)$afirmacionOriginal['entidad_id'],
                    ':sujeto'           => $sujeto,
                    ':atributo'         => $atributo,
                    ':valor'            => $valor,
                    ':texto_literal'    => $textoLiteral,
                    ':estado_evidencia' => $estadoEvidencia,
                    ':vigencia'         => $vigencia,
                    ':version'          => $nuevaVersion,
                ]);

                $pdo->commit();
                $mensaje = "Corrección guardada (INV-6): Versión {$nuevaVersion} creada como vigente y versión {$afirmacionOriginal['version']} archivada como histórica.";
                $entidadTipo = $afirmacionOriginal['entidad_tipo'];
                $entidadId   = (int)$afirmacionOriginal['entidad_id'];
                $corregirId  = 0;
                $afirmacionOriginal = null;
            } else {
                // Nueva afirmación (versión 1)
                $stmtIns = $pdo->prepare("
                    INSERT INTO afirmaciones (
                        fuente_id, entidad_tipo, entidad_id, sujeto, atributo, valor, texto_literal,
                        estado_evidencia, vigencia, version, es_historico
                    ) VALUES (
                        :fuente_id, :entidad_tipo, :entidad_id, :sujeto, :atributo, :valor, :texto_literal,
                        :estado_evidencia, :vigencia, 1, 0
                    )
                ");
                $stmtIns->execute([
                    ':fuente_id'        => (int)$fuenteId,
                    ':entidad_tipo'     => $entidadTipo,
                    ':entidad_id'       => $entidadId,
                    ':sujeto'           => $sujeto,
                    ':atributo'         => $atributo,
                    ':valor'            => $valor,
                    ':texto_literal'    => $textoLiteral,
                    ':estado_evidencia' => $estadoEvidencia,
                    ':vigencia'         => $vigencia,
                ]);

                $pdo->commit();
                $mensaje = "Afirmación nueva (Versión 1) registrada correctamente con fuente #{$fuenteId}.";
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Error de integridad en base de datos: ' . $ex->getMessage();
        }
    }
}

$fuentes  = $pdo->query("SELECT id, codigo_fuente, es_simulada, titulo FROM fuentes ORDER BY id ASC")->fetchAll();
$cargos   = $pdo->query("SELECT id, codigo_cargo, titulo_original FROM cargos ORDER BY id ASC")->fetchAll();
$personas = $pdo->query("SELECT id, codigo_persona, nombre_mostrado FROM personas ORDER BY id ASC")->fetchAll();
$afirmacionesVigentes = $pdo->query("SELECT id, entidad_tipo, entidad_id, sujeto, atributo, valor, version FROM afirmaciones WHERE es_historico = 0 ORDER BY id ASC")->fetchAll();

$tipoSel    = $afirmacionOriginal['entidad_tipo'] ?? ($_GET['tipo'] ?? 'cargo');
$entidadSel = (int)($afirmacionOriginal['entidad_id'] ?? ($_GET['entidad_id'] ?? 2));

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

renderHeader('P4. Registrar o Corregir Afirmación', 'p4');
?>

<?php if ($mensaje): ?>
    <div class="alert alert-ok">
        <?= e($mensaje) ?> —
        <a href="detalle.php?tipo=<?= e($tipoSel) ?>&id=<?= (int)$entidadSel ?>"><strong>Ver resultado en P3 (Detalle con Evidencia)</strong></a>
    </div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-err"><?= e($error) ?></div>
<?php endif; ?>

<div class="card">
    <h2><?= $afirmacionOriginal ? 'P4. Corregir Afirmación Existente (Crear Versión ' . ((int)$afirmacionOriginal['version'] + 1) . ')' : 'P4. Registrar Nueva Afirmación con Evidencia' ?></h2>
    <p class="muted">
        Cumple <strong>INV-1</strong> (fuente obligatoria) e <strong>INV-6</strong> (una corrección nunca borra ni sobrescribe el dato anterior: crea una versión nueva y archiva la anterior como histórica).
    </p>

    <form method="GET" action="afirmacion_form.php" style="margin-bottom: 18px; padding: 12px; background: #f9fafb; border-radius: 6px;">
        <label for="corregir_id">¿Deseas corregir una afirmación vigente existente? (Prueba V4)</label>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <select name="corregir_id" id="corregir_id" style="max-width: 650px;">
                <option value="0">-- Modo: Registrar nueva afirmación (Versión 1) --</option>
                <?php foreach ($afirmacionesVigentes as $av): ?>
                    <option value="<?= (int)$av['id'] ?>" <?= $corregirId === (int)$av['id'] ? 'selected' : '' ?>>
                        #<?= (int)$av['id'] ?> (v<?= (int)$av['version'] ?>) · <?= e($av['sujeto']) ?> → <?= e($av['atributo']) ?>: <?= e(mb_strimwidth($av['valor'], 0, 55, '...')) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-sec">Cargar para corregir</button>
        </div>
    </form>

    <form method="POST" action="afirmacion_form.php" novalidate>
        <input type="hidden" name="corregir_id" value="<?= (int)$corregirId ?>">

        <div class="grid-2">
            <div>
                <label for="fuente_id">Fuente de respaldo (INV-1 — Obligatoria) *</label>
                <select name="fuente_id" id="fuente_id">
                    <option value="">-- Sin fuente (prohibido por INV-1) --</option>
                    <?php foreach ($fuentes as $f): ?>
                        <option value="<?= (int)$f['id'] ?>" <?= ($afirmacionOriginal && (int)$afirmacionOriginal['fuente_id'] === (int)$f['id']) ? 'selected' : '' ?>>
                            #<?= (int)$f['id'] ?> · <?= e($f['codigo_fuente']) ?> — <?= e($f['titulo']) ?> <?= (int)$f['es_simulada'] === 1 ? '[Simulado]' : '[Real]' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="entidad_tipo">Tipo de entidad objetivo</label>
                <select name="entidad_tipo" id="entidad_tipo" <?= $afirmacionOriginal ? 'disabled' : '' ?>>
                    <option value="cargo" <?= $tipoSel === 'cargo' ? 'selected' : '' ?>>Cargo</option>
                    <option value="persona" <?= $tipoSel === 'persona' ? 'selected' : '' ?>>Persona (Simulada)</option>
                    <option value="organizacion" <?= $tipoSel === 'organizacion' ? 'selected' : '' ?>>Organización (Real)</option>
                </select>
                <?php if ($afirmacionOriginal): ?>
                    <input type="hidden" name="entidad_tipo" value="<?= e($afirmacionOriginal['entidad_tipo']) ?>">
                <?php endif; ?>
            </div>

            <div>
                <label for="entidad_id">ID de la entidad (1..10 cargos / 1..8 personas / 1 org)</label>
                <input type="text" name="entidad_id" id="entidad_id" value="<?= (int)$entidadSel ?>" <?= $afirmacionOriginal ? 'readonly' : '' ?>>
            </div>

            <div>
                <label for="sujeto">Sujeto de la afirmación *</label>
                <input type="text" name="sujeto" id="sujeto" value="<?= e($afirmacionOriginal['sujeto'] ?? '') ?>">
            </div>

            <div>
                <label for="atributo">Atributo *</label>
                <input type="text" name="atributo" id="atributo" placeholder="ej. canal_recepcion_propuestas" value="<?= e($afirmacionOriginal['atributo'] ?? '') ?>">
            </div>

            <div>
                <label for="estado_evidencia">Estado de evidencia (7 estados INV-5)</label>
                <select name="estado_evidencia" id="estado_evidencia">
                    <?php foreach ($estadosLista as $est): ?>
                        <option value="<?= e($est) ?>" <?= ($afirmacionOriginal && $afirmacionOriginal['estado_evidencia'] === $est) ? 'selected' : '' ?>>
                            <?= e($est) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div style="margin-top: 14px;">
            <label for="valor">Valor de la afirmación *</label>
            <textarea name="valor" id="valor"><?= e($afirmacionOriginal['valor'] ?? '') ?></textarea>
        </div>

        <div style="margin-top: 14px;">
            <label for="texto_literal">Texto literal extraído de la fuente *</label>
            <textarea name="texto_literal" id="texto_literal"><?= e($afirmacionOriginal['texto_literal'] ?? '') ?></textarea>
        </div>

        <div style="margin-top: 14px; max-width: 340px;">
            <label for="vigencia">Vigencia (3 estados INV-5)</label>
            <select name="vigencia" id="vigencia">
                <?php foreach ($vigenciasLista as $vig): ?>
                    <option value="<?= e($vig) ?>" <?= ($afirmacionOriginal && $afirmacionOriginal['vigencia'] === $vig && $vig !== 'Histórica / desactualizada') ? 'selected' : '' ?>>
                        <?= e($vig) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="margin-top: 18px;">
            <button type="submit" class="btn">
                <?= $afirmacionOriginal ? 'Guardar nueva versión (v' . ((int)$afirmacionOriginal['version'] + 1) . ') y archivar anterior' : 'Guardar afirmación (v1)' ?>
            </button>
        </div>
    </form>
</div>

<?php renderFooter(); ?>