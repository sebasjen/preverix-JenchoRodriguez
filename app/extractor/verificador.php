<?php
declare(strict_types=1);

/**
 * Ejecuta las 8 reglas deterministas de verificación (VR-1 a VR-8)
 * sobre las afirmaciones extraídas por Gemini antes de tocar la BD.
 *
 * @return array{aprobadas: array, descartadas: array}
 */
function verificarAfirmaciones(array $afirmaciones, array $fuente, PDO $pdo): array
{
    $aprobadas = [];
    $descartadas = [];
    $huellasVistas = [];

    $textoFuenteNorm = normalizarTexto((string)($fuente['texto_original'] ?? ''));
    $tiposPermitidos = ['persona', 'cargo', 'organizacion', 'vinculo'];

    foreach ($afirmaciones as $item) {
        $sujetoTipo   = limpiarHtml(trim((string)($item['sujeto_tipo'] ?? '')));
        $sujetoNombre = limpiarHtml(trim((string)($item['sujeto_nombre'] ?? '')));
        $atributo     = limpiarHtml(trim((string)($item['atributo'] ?? '')));
        $valor        = limpiarHtml(trim((string)($item['valor'] ?? '')));
        $textoLiteral = limpiarHtml(trim((string)($item['texto_literal'] ?? '')));
        $fechaDato    = isset($item['fecha_dato']) && trim((string)$item['fecha_dato']) !== ''
                        ? trim((string)$item['fecha_dato'])
                        : ($fuente['fecha_dato'] ?? null);
        $confianza    = (float)($item['confianza_modelo'] ?? 0.0);

        $rechazo = null;

        // VR-1: Campos obligatorios no vacíos
        if ($sujetoNombre === '' || $atributo === '' || $valor === '' || $textoLiteral === '') {
            $rechazo = ['VR-1', 'Campos obligatorios incompletos o vacíos'];
        }
        // VR-2: Tipo de sujeto dentro del catálogo cerrado
        elseif (!in_array($sujetoTipo, $tiposPermitidos, true)) {
            $rechazo = ['VR-2', "sujeto_tipo inválido: {$sujetoTipo}"];
        }
        // VR-3: Cita literal exacta presente en el texto fuente
        elseif ($textoFuenteNorm === '' || !str_contains($textoFuenteNorm, normalizarTexto($textoLiteral))) {
            $rechazo = ['VR-3', 'La cita texto_literal no aparece literalmente en el texto de la fuente'];
        }
        // VR-4: Valor sustancial presente en la cita literal
        elseif (!valorRespaldadoEnCita($valor, $textoLiteral)) {
            $rechazo = ['VR-4', 'El valor extraído no tiene respaldo directo dentro de texto_literal'];
        }
        // VR-5: Umbral mínimo de confianza del modelo (>= 0.65)
        elseif ($confianza < 0.65) {
            $rechazo = ['VR-5', "Confianza insuficiente del modelo ({$confianza} < 0.65)"];
        }
        // VR-6: Formato de fecha válido (YYYY-MM-DD) si se proporciona fecha_dato
        elseif ($fechaDato !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDato)) {
            $rechazo = ['VR-6', "Formato de fecha_dato inválido: {$fechaDato}"];
        }
        // VR-7: Deduplicación dentro del mismo lote de extracción
        else {
            $huella = mb_strtolower("{$sujetoTipo}|{$sujetoNombre}|{$atributo}|{$valor}");
            if (isset($huellasVistas[$huella])) {
                $rechazo = ['VR-7', 'Afirmación duplicada dentro del mismo lote de extracción'];
            } else {
                $huellasVistas[$huella] = true;
            }
        }

        // VR-8: Clasificación o registro en tabla descartes
        if ($rechazo !== null) {
            [$regla, $motivo] = $rechazo;
            $descartadas[] = [
                'fuente_id'     => (int)($fuente['id'] ?? 0),
                'sujeto'        => $sujetoNombre !== '' ? $sujetoNombre : '(vacío)',
                'atributo'      => $atributo !== '' ? $atributo : '(vacío)',
                'valor'         => $valor !== '' ? $valor : '(vacío)',
                'texto_literal' => $textoLiteral !== '' ? $textoLiteral : '(vacío)',
                'regla_rechazo' => $regla,
                'motivo'        => $motivo
            ];
            continue;
        }

        $estadoEvidencia = determinarEstadoEvidencia((string)($fuente['tipo_fuente'] ?? ''), $fechaDato);

        $aprobadas[] = [
            'fuente_id'        => (int)($fuente['id'] ?? 0),
            'sujeto_tipo'      => $sujetoTipo,
            'sujeto_nombre'    => $sujetoNombre,
            'atributo'         => $atributo,
            'valor'            => $valor,
            'texto_literal'    => $textoLiteral,
            'fecha_dato'       => $fechaDato,
            'estado_evidencia' => $estadoEvidencia,
            'confianza_modelo' => $confianza
        ];
    }

    return [
        'aprobadas'   => $aprobadas,
        'descartadas' => $descartadas
    ];
}

function limpiarHtml(string $texto): string
{
    return html_entity_decode($texto, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function normalizarTexto(string $texto): string
{
    $texto = limpiarHtml($texto);
    $texto = mb_strtolower($texto, 'UTF-8');
    $texto = preg_replace('/\s+/u', ' ', $texto) ?? $texto;
    return trim($texto);
}

function valorRespaldadoEnCita(string $valor, string $cita): bool
{
    $citaNorm = normalizarTexto($cita);
    $tokens = preg_split('/[\s,;:.()"\-]+/u', normalizarTexto($valor), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (count($tokens) === 0) {
        return false;
    }
    $coincidencias = 0;
    foreach ($tokens as $tok) {
        if (mb_strlen($tok) <= 2 || str_contains($citaNorm, $tok)) {
            $coincidencias++;
        }
    }
    return ($coincidencias / count($tokens)) >= 0.75;
}

function determinarEstadoEvidencia(string $tipoFuente, ?string $fechaDato): string
{
    $tipo = mb_strtolower(trim($tipoFuente), 'UTF-8');
    if ($tipo === 'fuente oficial del cliente') {
        return 'verificada';
    }
    if ($tipo === 'declaracion del profesional') {
        return 'declarada_no_corroborada';
    }
    if (str_contains($tipo, 'tercero') || str_contains($tipo, 'demo')) {
        return 'Confirmado por tercero';
    }
    return 'pendiente_corroboracion';
}