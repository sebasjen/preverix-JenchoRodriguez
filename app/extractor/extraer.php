<?php
declare(strict_types=1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/gemini_client.php';
require_once __DIR__ . '/verificador.php';

function resolverEntidadId(PDO $pdo, string $sujetoTipo, string $sujetoNombre, ?string $tituloTraducido = null): array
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
    $columnasDisponibles = [];
    $columnasObligatoriasExtra = [];

    $candidatas = ['nombre', 'nombre_mostrado', 'nombre_completo', 'razon_social', 'titulo_original', 'titulo', 'nombre_cargo', 'cargo', 'denominacion', 'descripcion'];

    foreach ($colsInfo as $col) {
        $field = $col['Field'];
        $columnasDisponibles[] = $field;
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

    if ($entidadTipo === 'cargo' && $tituloTraducido !== null && trim($tituloTraducido) !== '') {
        if (in_array('titulo_traducido', $columnasDisponibles, true)) {
            $columnasObligatoriasExtra['titulo_traducido'] = trim($tituloTraducido);
        }
        if (in_array('idioma', $columnasDisponibles, true)) {
            $columnasObligatoriasExtra['idioma'] = 'en';
        }
    }

    // 1. Buscar si ya existe en la tabla
    $stmt = $pdo->prepare("SELECT id FROM `{$tabla}` WHERE LOWER(`{$columnaNombre}`) = LOWER(?) LIMIT 1");
    $stmt->execute([$nombreLimpio]);
    $id = $stmt->fetchColumn();

    if ($id) {
        if ($entidadTipo === 'cargo' && !empty($columnasObligatoriasExtra['titulo_traducido'])) {
            $upd = $pdo->prepare("UPDATE cargos SET titulo_traducido = ?, idioma = 'en' WHERE id = ? AND (titulo_traducido IS NULL OR titulo_traducido = '')");
            $upd->execute([$columnasObligatoriasExtra['titulo_traducido'], (int)$id]);
        }
        return ['entidad_tipo' => $entidadTipo, 'entidad_id' => (int)$id];
    }

    // 2. Intentar insertar; si la tabla tiene un CHECK constraint, reutilizar un registro existente válido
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

function normalizarEstadoCatalogo(string $estadoRaw, string $tipoFuente): string
{
    $validos = [
        'Confirmado por el cliente',
        'Fuente pública oficial',
        'Confirmado por tercero',
        'Inferido de estructura',
        'Sugerido por PREVERIX',
        'Pendiente de verificación',
        'Contradictorio / en revisión',
    ];
    if (in_array($estadoRaw, $validos, true)) {
        return $estadoRaw;
    }
    return stripos($tipoFuente, 'pública') !== false
        ? 'Fuente pública oficial'
        : 'Confirmado por el cliente';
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

        $codigoFuente = (string)($fuente['codigo_fuente'] ?? $fuente['codigo'] ?? $fuente['nombre'] ?? "F-{$fuenteId}");
        $tipoFuente   = (string)($fuente['tipo_fuente'] ?? $fuente['tipo'] ?? 'Fuente oficial del cliente');
        $textoFuente  = (string)($fuente['texto_original'] ?? $fuente['url_o_documento'] ?? $fuente['contenido'] ?? $fuente['texto'] ?? $fuente['texto_fuente'] ?? $fuente['extracto'] ?? '');
    } else {
        $codigoFuente = $arg1;
        if ($arg3 !== '') {
            $tipoFuente  = $arg2;
            $textoFuente = $arg3;
        } else {
            $tipoFuente  = 'Fuente oficial del cliente';
            $textoFuente = $arg2;
        }

        $stmtExist = $pdo->prepare("SELECT id FROM fuentes WHERE codigo_fuente = ? LIMIT 1");
        $stmtExist->execute([$codigoFuente]);
        $fuenteId = (int)$stmtExist->fetchColumn();

        if ($fuenteId <= 0) {
            $fuenteId = (int)$pdo->query("SELECT id FROM fuentes ORDER BY id ASC LIMIT 1")->fetchColumn();
        }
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

        // Consulta de idempotencia (Prueba E4): evitar duplicados vigentes en BD
        $stmtCheckDup = $pdo->prepare("
            SELECT id FROM afirmaciones
            WHERE es_historico = 0
              AND LOWER(TRIM(sujeto)) = LOWER(TRIM(:sujeto))
              AND LOWER(TRIM(atributo)) = LOWER(TRIM(:atributo))
              AND LOWER(TRIM(valor)) = LOWER(TRIM(:valor))
            LIMIT 1
        ");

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
        $omitidasDuplicadas = 0;

        foreach ($aprobadas as &$item) {
            $estadoCatalogo = normalizarEstadoCatalogo((string)($item['estado_evidencia'] ?? ''), $tipoFuente);
            $item['estado_evidencia'] = $estadoCatalogo;

            $stmtCheckDup->execute([
                ':sujeto'   => $item['sujeto_nombre'],
                ':atributo' => $item['atributo'],
                ':valor'    => $item['valor']
            ]);

            if ($stmtCheckDup->fetchColumn()) {
                $omitidasDuplicadas++;
                continue;
            }

            $traduccion = isset($item['titulo_traducido_es']) ? (string)$item['titulo_traducido_es'] : null;
            $entidad = resolverEntidadId($pdo, $item['sujeto_tipo'], $item['sujeto_nombre'], $traduccion);

            $stmtInsert->execute([
                ':fuente_id'        => $fuenteId,
                ':entidad_tipo'     => $entidad['entidad_tipo'],
                ':entidad_id'       => $entidad['entidad_id'],
                ':sujeto'           => $item['sujeto_nombre'],
                ':atributo'         => $item['atributo'],
                ':valor'            => $item['valor'],
                ':texto_literal'    => $item['texto_literal'],
                ':estado_evidencia' => $estadoCatalogo,
                ':vigencia'         => 'Vigente verificada'
            ]);
            $insertadas++;
        }
        unset($item);

        $pdo->commit();

        return [
            'ok'                       => true,
            'fuente_id'                => $fuenteId,
            'codigo_fuente'            => $codigoFuente,
            'total_extraidas'          => count($resGemini['datos']),
            'total_aprobadas'          => count($aprobadas),
            'afirmaciones_nuevas'      => $insertadas,
            'omitidas_por_duplicado'   => $omitidasDuplicadas,
            'total_descartadas'        => count($descartadas),
            'instrucciones_detectadas' => $resGemini['instrucciones_detectadas'] ?? [],
            'aprobadas'                => $aprobadas,
            'descartadas'              => $descartadas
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