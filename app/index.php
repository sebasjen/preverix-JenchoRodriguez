<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/layout.php';

$pdo = getPDO();
$mensaje = null;
$error = null;

// Procesar creación o edición de expediente (P1)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accionForm       = $_POST['accion_form'] ?? 'editar';
    $expedienteId     = (int)($_POST['expediente_id'] ?? 1);
    $organizacionId   = (int)($_POST['organizacion_id'] ?? 1);
    $clienteNombre    = trim($_POST['cliente_nombre'] ?? '');
    $pais             = trim($_POST['pais'] ?? '');
    $ofertaProveedor  = trim($_POST['oferta_proveedor'] ?? '');
    $objetivoComercial= trim($_POST['objetivo_comercial'] ?? '');
    $rutaActiva       = ($_POST['ruta_activa'] ?? 'R01') === 'R00' ? 'R00' : 'R01';
    $hitoObjetivo     = trim($_POST['hito_objetivo'] ?? 'Homologación en portal de proveedores');

    // Validación estricta de campos obligatorios (P1)
    if ($clienteNombre === '' || $pais === '' || $ofertaProveedor === '' || $objetivoComercial === '') {
        $error = 'Todos los campos obligatorios deben completarse: Cliente, País, Oferta del proveedor y Objetivo comercial.';
    } else {
        if ($accionForm === 'crear') {
            $stmt = $pdo->prepare(
                'INSERT INTO expedientes (organizacion_id, cliente_nombre, pais, oferta_proveedor, objetivo_comercial, ruta_activa, hito_objetivo)
                 VALUES (:org_id, :cliente, :pais, :oferta, :objetivo, :ruta, :hito)'
            );
            $stmt->execute([
                ':org_id'   => $organizacionId,
                ':cliente'  => $clienteNombre,
                ':pais'     => $pais,
                ':oferta'   => $ofertaProveedor,
                ':objetivo' => $objetivoComercial,
                ':ruta'     => $rutaActiva,
                ':hito'     => $hitoObjetivo,
            ]);
            $expedienteId = (int)$pdo->lastInsertId();
            $mensaje = "Nuevo expediente #{$expedienteId} creado correctamente.";
        } else {
            $stmt = $pdo->prepare(
                'UPDATE expedientes
                 SET cliente_nombre = :cliente,
                     pais = :pais,
                     oferta_proveedor = :oferta,
                     objetivo_comercial = :objetivo,
                     ruta_activa = :ruta,
                     hito_objetivo = :hito
                 WHERE id = :id'
            );
            $stmt->execute([
                ':cliente'  => $clienteNombre,
                ':pais'     => $pais,
                ':oferta'   => $ofertaProveedor,
                ':objetivo' => $objetivoComercial,
                ':ruta'     => $rutaActiva,
                ':hito'     => $hitoObjetivo,
                ':id'       => $expedienteId,
            ]);
            $mensaje = "Expediente #{$expedienteId} actualizado correctamente.";
        }
    }
}

$idSeleccionado = (int)($_GET['id'] ?? ($expedienteId ?? 1));
$stmtExp = $pdo->prepare('SELECT e.*, o.razon_social, o.dominio_oficial FROM expedientes e INNER JOIN organizaciones o ON e.organizacion_id = o.id WHERE e.id = :id');
$stmtExp->execute([':id' => $idSeleccionado]);
$expediente = $stmtExp->fetch();

if (!$expediente) {
    $expediente = $pdo->query('SELECT e.*, o.razon_social, o.dominio_oficial FROM expedientes e INNER JOIN organizaciones o ON e.organizacion_id = o.id ORDER BY e.id ASC LIMIT 1')->fetch();
}

$todosExpedientes = $pdo->query('SELECT id, cliente_nombre, pais, ruta_activa, actualizado_en FROM expedientes ORDER BY id ASC')->fetchAll();
$organizaciones = $pdo->query('SELECT id, razon_social FROM organizaciones ORDER BY id ASC')->fetchAll();

// Hitos R01 vinculados al expediente principal
$stmtAcciones = $pdo->prepare('SELECT a.*, c.titulo_original FROM acciones a LEFT JOIN cargos c ON a.cargo_id = c.id WHERE a.expediente_id = :exp_id ORDER BY a.id ASC');
$stmtAcciones->execute([':exp_id' => $expediente['id']]);
$acciones = $stmtAcciones->fetchAll();

renderHeader('P1. Ficha de Expediente', 'p1');
?>

<?php if ($mensaje): ?>
    <div class="alert alert-ok"><?= e($mensaje) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-err"><?= e($error) ?></div>
<?php endif; ?>

<div class="card">
    <h2>P1. Ficha de Expediente Comercial</h2>
    <p class="muted">Crea o edita el expediente del caso. Los campos Cliente, País, Oferta y Objetivo son obligatorios.</p>

    <form method="POST" action="index.php?id=<?= (int)$expediente['id'] ?>" novalidate>
        <input type="hidden" name="expediente_id" value="<?= (int)$expediente['id'] ?>">

        <div class="grid-2">
            <div>
                <label for="organizacion_id">Organización vinculada (base real) *</label>
                <select name="organizacion_id" id="organizacion_id">
                    <?php foreach ($organizaciones as $org): ?>
                        <option value="<?= (int)$org['id'] ?>" <?= ((int)$org['id'] === (int)$expediente['organizacion_id']) ? 'selected' : '' ?>>
                            <?= e($org['razon_social']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="cliente_nombre">Cliente (nombre en expediente) *</label>
                <input type="text" id="cliente_nombre" name="cliente_nombre" required value="<?= e($expediente['cliente_nombre']) ?>">
            </div>
            <div>
                <label for="pais">País de operación *</label>
                <input type="text" id="pais" name="pais" required value="<?= e($expediente['pais']) ?>">
            </div>
            <div>
                <label for="ruta_activa">Ruta activa</label>
                <select id="ruta_activa" name="ruta_activa">
                    <option value="R00" <?= $expediente['ruta_activa'] === 'R00' ? 'selected' : '' ?>>R00 · Exploración inicial</option>
                    <option value="R01" <?= $expediente['ruta_activa'] === 'R01' ? 'selected' : '' ?>>R01 · Homologación y habilitación B2B</option>
                </select>
            </div>
        </div>

        <div style="margin-top: 14px;">
            <label for="oferta_proveedor">Oferta del proveedor (productos / servicios) *</label>
            <input type="text" id="oferta_proveedor" name="oferta_proveedor" required value="<?= e($expediente['oferta_proveedor']) ?>">
        </div>

        <div style="margin-top: 14px;">
            <label for="objetivo_comercial">Objetivo comercial del expediente *</label>
            <textarea id="objetivo_comercial" name="objetivo_comercial" required><?= e($expediente['objetivo_comercial']) ?></textarea>
        </div>

        <div style="margin-top: 14px;">
            <label for="hito_objetivo">Hito objetivo inmediato</label>
            <input type="text" id="hito_objetivo" name="hito_objetivo" value="<?= e($expediente['hito_objetivo']) ?>">
        </div>

        <div style="margin-top: 16px; display: flex; gap: 10px; flex-wrap: wrap;">
            <button type="submit" name="accion_form" value="editar" class="btn">Guardar cambios en expediente #<?= (int)$expediente['id'] ?></button>
            <button type="submit" name="accion_form" value="crear" class="btn btn-sec">Guardar como nuevo expediente</button>
        </div>
    </form>
</div>

<div class="card">
    <h3>Expedientes registrados en la base</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Cliente</th>
                <th>País</th>
                <th>Ruta</th>
                <th>Última actualización</th>
                <th>Acción</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($todosExpedientes as $exp): ?>
                <tr>
                    <td>#<?= (int)$exp['id'] ?></td>
                    <td><strong><?= e($exp['cliente_nombre']) ?></strong></td>
                    <td><?= e($exp['pais']) ?></td>
                    <td><span class="badge badge-ok"><?= e($exp['ruta_activa']) ?></span></td>
                    <td><?= e($exp['actualizado_en']) ?></td>
                    <td><a href="index.php?id=<?= (int)$exp['id'] ?>">Cargar en ficha</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if (!empty($acciones)): ?>
<div class="card">
    <h3>Plan de Hitos R01 del Expediente #<?= (int)$expediente['id'] ?> (6 hitos semilla)</h3>
    <table>
        <thead>
            <tr>
                <th>Hito</th>
                <th>Descripción</th>
                <th>Cargo objetivo</th>
                <th>Origen</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($acciones as $acc): ?>
                <tr class="<?= $acc['etiqueta_origen'] === 'Sugerido por PREVERIX' ? 'row-sugerido' : 'row-hecho' ?>">
                    <td><strong><?= e($acc['hito_codigo']) ?></strong></td>
                    <td><?= e($acc['paso_descripcion']) ?></td>
                    <td><?= e($acc['titulo_original'] ?? 'Sin cargo') ?></td>
                    <td>
                        <?php if ($acc['etiqueta_origen'] === 'Sugerido por PREVERIX'): ?>
                            <span class="badge badge-sug">Sugerido por PREVERIX</span>
                        <?php else: ?>
                            <span class="badge badge-ok">Hecho verificado</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge badge-warn"><?= e($acc['estado']) ?></span></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php renderFooter(); ?>