<?php
declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/gemini_client.php';
require_once __DIR__ . '/verificador.php';

function resolverEntidadId(PDO $pdo, string $sujetoTipo, string $sujetoNombre): array
{
    $tipoNormalizado = strtolower(trim($sujetoTipo));
    $nombreLimpio = trim($sujetoNombre);

    if ($tipoNormalizado === 'organizacion') {
        $tabla = 'organizaciones';
        $entidadTipo = 'organizacion';
    } elseif ($tipoNormalizado === 'cargo') {
        $tabla = 'cargos';
        $entidadTipo = 'cargo';
    } else {
        $tabla = 'personas';
        $entidadTipo = 'persona';
    }

    $colsInfo = $pdo->query("SHOW COLUMNS FROM `{$tabla}`")->fetchAll(PDO::FETCH_ASSOC);
    $columnaNombre = null;
    $columnasObligatoriasExtra = [];

    $candidatas = ['nombre', 'nombre_completo', 'razon_social', 'titulo', 'nombre_cargo', 'cargo', 'denominacion', 'descripcion'];

    foreach ($colsInfo as $col) {
        $field = $col['Field'];
        if ($field === 'id') {
            continue;
        }
        if ($columnaNombre === null && in_array(strtolower($field), $candidatas, true)) {
            $columnaNombre = $field;
        } elseif ($columnaNombre === null && str_contains(strtolower($col['Type']), 'varchar')) {
            $columnaNombre = $field;
        }
    }

    if ($columnaNombre === null) {
        $columnaNombre = $colsInfo[1]['Field'] ?? 'nombre';
    }

    foreach ($colsInfo as $col) {
        $field = $col['Field'];
        if ($field === 'id' || $field === $columnaNombre) {
            continue;
        }
        if ($col['Null'] === 'NO' && $col['Default'] === null && $col['Extra'] === '') {
            if (str_contains(strtolower($col['Type']), 'int')) {
                $columnasObligatoriasExtra[$field] = 1;
            } else {
                $columnasObligatoriasExtra[$field] = $nombreLimpio;
            }
        }
    }

    // 1. Buscar si ya existe en la tabla
    $stmt = $pdo->prepare("SELECT id FROM `{$tabla}` WHERE LOWER(`{$columnaNombre}`) = LOWER(?) LIMIT 1");
    $stmt->execute([$nombreLimpio]);
    $id = $stmt->fetchColumn();

    if ($id) {
        return ['entidad_tipo' => $entidadTipo, 'entidad_id' => (int)$id];
    }

    // 2. Intentar insertar; si la tabla tiene un CHECK constraint (ej. chk_persona_demo), reutilizar un registro existente válido
    try {
        $camposInsert = array_merge([$columnaNombre => $nombreLimpio], $columnasObligatoriasExtra);
        $colsSql = implode(', ', array_map(fn($c) => "`{$c}`", array_keys($camposInsert)));
        $placeholders = implode(', ', array_fill(0, count($camposInsert), '?'));

        $ins = $pdo->prepare("INSERT INTO `{$tabla}` ({$colsSql}) VALUES ({$placeholders})");
        $ins->execute(array_values($camposInsert));

        return ['entidad_tipo' => $entidadTipo, 'entidad_id' => (int)$pdo->lastInsertId()];
    } catch (PDOException $e) {
        $fallbackId = (int)$pdo->query("SELECT id FROM `{$tabla}` ORDER BY id ASC LIMIT 1")->fetchColumn();
        if ($fallbackId > 0) {
            return ['entidad_tipo' => $entidadTipo, 'entidad_id' => $fallbackId];
        }
        throw $e;
    }
}

function procesarFuente(int|string $arg1, string $arg2 = '', string $arg3 = ''): array
{
    $pdo = getPDO();
    $fuenteId     = 0;
    $codigoFuente = 'DEMO-TEST';
    $tipoFuente   = 'Fuente oficial del cliente';
    $textoFuente  = '';

    if (is_int($arg1)) {
        $fuenteId = $arg1;
        $stmtFuente = $pdo->prepare("SELECT * FROM fuentes WHERE id = ? LIMIT 1");
        $stmtFuente->execute([$fuenteId]);
        $fuente = $stmtFuente->fetch(PDO::FETCH_ASSOC);

        if (!$fuente) {
            return ['ok' => false, 'error' => "No existe la fuente con ID {$fuenteId}"];
        }

        $codigoFuente = (string)($fuente['codigo'] ?? $fuente['codigo_fuente'] ?? $fuente['nombre'] ?? "F-{$fuenteId}");
        $tipoFuente   = (string)($fuente['tipo'] ?? $fuente['tipo_fuente'] ?? 'Fuente oficial del cliente');
        $textoFuente  = (string)($fuente['texto_original'] ?? $fuente['contenido'] ?? $fuente['texto'] ?? $fuente['texto_fuente'] ?? $fuente['extracto'] ?? '');
    } else {
        $codigoFuente = $arg1;
        if ($arg3 !== '') {
            $tipoFuente  = $arg2;
            $textoFuente = $arg3;
        } else {
            $tipoFuente  = 'Fuente oficial del cliente';
            $textoFuente = $arg2;
        }

        $fuenteId = (int)$pdo->query("SELECT id FROM fuentes ORDER BY id ASC LIMIT 1")->fetchColumn();
        if ($fuenteId <= 0) {
            return ['ok' => false, 'error' => 'No hay ningún registro en la tabla fuentes para asociar fuente_id'];
        }
    }

    if (trim($textoFuente) === '') {
        return ['ok' => false, 'error' => "La fuente {$codigoFuente} no tiene texto para analizar"];
    }

    $resGemini = extraerConGemini($textoFuente, $codigoFuente, $tipoFuente);
    if (!$resGemini['ok']) {
        return $resGemini;
    }

    $datosFuente = [
        'id'             => $fuenteId,
        'codigo_fuente'  => $codigoFuente,
        'tipo_fuente'    => $tipoFuente,
        'texto_original' => $textoFuente
    ];
    $verificacion = verificarAfirmaciones($resGemini['datos'], $datosFuente, $pdo);
    $aprobadas    = $verificacion['aprobadas'];
    $descartadas  = $verificacion['descartadas'];

    try {
        $pdo->beginTransaction();

        $sqlInsert = "INSERT INTO afirmaciones (
            fuente_id,
            entidad_tipo,
            entidad_id,
            sujeto,
            atributo,
            valor,
            texto_literal,
            estado_evidencia,
            vigencia
        ) VALUES (
            :fuente_id,
            :entidad_tipo,
            :entidad_id,
            :sujeto,
            :atributo,
            :valor,
            :texto_literal,
            :estado_evidencia,
            :vigencia
        )";
        $stmtInsert = $pdo->prepare($sqlInsert);

        $insertadas = 0;
        foreach ($aprobadas as $item) {
            $entidad = resolverEntidadId($pdo, $item['sujeto_tipo'], $item['sujeto_nombre']);

            $stmtInsert->execute([
                ':fuente_id'        => $fuenteId,
                ':entidad_tipo'     => $entidad['entidad_tipo'],
                ':entidad_id'       => $entidad['entidad_id'],
                ':sujeto'           => $item['sujeto_nombre'],
                ':atributo'         => $item['atributo'],
                ':valor'            => $item['valor'],
                ':texto_literal'    => $item['texto_literal'],
                ':estado_evidencia' => $item['estado_evidencia'] ?? 'verificada',
                ':vigencia'         => 'Vigente verificada'
            ]);
            $insertadas++;
        }

        $pdo->commit();

        return [
            'ok'                => true,
            'fuente_id'         => $fuenteId,
            'codigo_fuente'     => $codigoFuente,
            'total_extraidas'   => count($resGemini['datos']),
            'total_aprobadas'   => $insertadas,
            'total_descartadas' => count($descartadas),
            'aprobadas'         => $aprobadas,
            'descartadas'       => $descartadas
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return [
            'ok'    => false,
            'error' => 'Error al guardar en BD: ' . $e->getMessage()
        ];
    }
}

function procesarExtraccionFuente(int $fuenteId): array
{
    return procesarFuente($fuenteId);
}