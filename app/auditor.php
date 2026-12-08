<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Auditor determinista de vacíos (código puro sin IA).
 * Evalúa las 9 celdas (3 familias x 3 niveles) y devuelve estados, motivos, tareas
 * y la frase obligatoria de cierre cuando no hay vacíos.
 */
function ejecutarAuditoriaVacios(PDO $pdo, array $celdasNoAplicables = [], bool $simularTodoCubierto = false): array
{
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

    $tareasBase = [
        'Compras de bienes|Dirección / Gerencia'            => 'Revisar memoria anual y organigrama ejecutivo para confirmar al Gerente de Cadena de Suministro / Abastecimiento.',
        'Compras de bienes|Jefatura / Superintendencia'     => 'Consultar en portal de proveedores y licitaciones al Superintendente de Compras y Abastecimiento.',
        'Compras de bienes|Operativo / Técnico'             => 'Identificar en registros de adquisiciones al Comprador Sénior y Planificador de Repuestos FRP.',
        'Ingeniería y proyectos|Dirección / Gerencia'       => 'Verificar en proyectos de ampliación de planta al Gerente de Ingeniería y Proyectos.',
        'Ingeniería y proyectos|Jefatura / Superintendencia'=> 'Relevar en áreas operativas al Superintendente de Mantenimiento de Planta Concentradora.',
        'Ingeniería y proyectos|Operativo / Técnico'        => 'Confirmar responsables técnicos de especificaciones estructurales FRP y confiabilidad.',
        'Contratos y homologación|Dirección / Gerencia'     => 'Validar en bases de licitación al Gerente de Contratos y Administración.',
        'Contratos y homologación|Jefatura / Superintendencia' => 'Buscar en el portal de proveedores al área/superintendencia que evalúa homologaciones.',
        'Contratos y homologación|Operativo / Técnico'      => 'Verificar en expediente de proveedores al Analista de Homologación documental.',
    ];

    // Cargar todos los cargos y sus afirmaciones vigentes
    $cargos = $pdo->query("SELECT * FROM cargos ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    $afirmaciones = $pdo->query("
        SELECT a.*, f.codigo_fuente, f.es_simulada AS fuente_simulada
        FROM afirmaciones a
        LEFT JOIN fuentes f ON f.id = a.fuente_id
        WHERE a.es_historico = 0
        ORDER BY a.id ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $celdas = [];
    $vacios = [];

    foreach ($familias as $fam) {
        foreach ($niveles as $niv) {
            $clave = "{$fam}|{$niv}";

            if (in_array($clave, $celdasNoAplicables, true)) {
                $celdas[] = [
                    'clave'             => $clave,
                    'familia'           => $fam,
                    'nivel'             => $niv,
                    'estado'            => 'No aplica',
                    'total_cargos'      => 0,
                    'total_afirmaciones'=> 0,
                    'cargos'            => [],
                    'motivo'            => 'Celda marcada como no aplicable en la matriz de investigación.',
                    'tarea_correctiva'  => null,
                ];
                continue;
            }

            // Filtrar cargos que pertenecen a esta familia y nivel
            $cargosCelda = array_values(array_filter($cargos, static function (array $c) use ($fam, $niv): bool {
                return trim((string)($c['familia_funcional'] ?? '')) === $fam
                    && trim((string)($c['nivel_jerarquico'] ?? '')) === $niv;
            }));

            // Recolectar afirmaciones vinculadas a esos cargos (por entidad_id o coincidencia de título)
            $idsCargos = array_map(static fn($c) => (int)$c['id'], $cargosCelda);
            $titulosCargos = array_map(static fn($c) => mb_strtolower(trim((string)$c['titulo_original'])), $cargosCelda);

            $afirmCelda = array_values(array_filter($afirmaciones, static function (array $a) use ($idsCargos, $titulosCargos): bool {
                if (($a['entidad_tipo'] ?? '') === 'cargo' && in_array((int)$a['entidad_id'], $idsCargos, true)) {
                    return true;
                }
                $suj = mb_strtolower(trim((string)($a['sujeto'] ?? '')));
                $val = mb_strtolower(trim((string)($a['valor'] ?? '')));
                return in_array($suj, $titulosCargos, true) || in_array($val, $titulosCargos, true);
            }));

            if ($simularTodoCubierto) {
                $estado = 'Con evidencia del cliente';
                $motivo = 'Simulación A2: evidencia confirmada vigente en la celda.';
                $tarea  = null;
            } elseif (count($afirmCelda) === 0) {
                $estado = 'Sin evidencia';
                $motivo = 'Ninguna afirmación vigente apunta a un cargo de esta familia y nivel.';
                $tarea  = $tareasBase[$clave] ?? "Investigar cargos y fuentes oficiales para {$fam} ({$niv}).";
            } else {
                $tieneEvidenciaCliente = false;
                $tieneParcial = false;

                foreach ($afirmCelda as $af) {
                    $est = trim((string)($af['estado_evidencia'] ?? ''));
                    if (in_array($est, ['Confirmado por el cliente', 'Fuente pública oficial', 'Corroborado por fuentes independientes'], true)) {
                        $tieneEvidenciaCliente = true;
                        break;
                    }
                    if (in_array($est, ['Confirmado por tercero', 'Inferido de estructura', 'Declarado por el profesional'], true)) {
                        $tieneParcial = true;
                    }
                }

                if ($tieneEvidenciaCliente) {
                    $estado = 'Con evidencia del cliente';
                    $motivo = 'Cuenta con al menos una afirmación confirmada o corroborada vigente.';
                    $tarea  = null;
                } elseif ($tieneParcial) {
                    $estado = 'Evidencia parcial';
                    $motivo = 'Solo existen afirmaciones de terceros o inferidas; falta confirmación directa del cliente.';
                    $tarea  = $tareasBase[$clave] ?? "Confirmar mediante fuente directa del cliente los roles de {$fam} ({$niv}).";
                } else {
                    $estado = 'Solo sugerida';
                    $motivo = 'Todas las afirmaciones registradas están en estado «Sugerido por PREVERIX» o pendientes/en revisión.';
                    $tarea  = $tareasBase[$clave] ?? "Verificar con evidencia documental las sugerencias de PREVERIX en {$fam} ({$niv}).";
                }
            }

            $itemCelda = [
                'clave'              => $clave,
                'familia'            => $fam,
                'nivel'              => $niv,
                'estado'             => $estado,
                'total_cargos'       => count($cargosCelda),
                'total_afirmaciones' => $simularTodoCubierto ? max(1, count($afirmCelda)) : count($afirmCelda),
                'cargos'             => $cargosCelda,
                'motivo'             => $motivo,
                'tarea_correctiva'   => $tarea,
            ];

            $celdas[] = $itemCelda;

            if (in_array($estado, ['Sin evidencia', 'Solo sugerida', 'Evidencia parcial'], true)) {
                $vacios[] = [
                    'celda'            => "{$fam} × {$niv}",
                    'clave'            => $clave,
                    'estado'           => $estado,
                    'motivo'           => $motivo,
                    'tarea_correctiva' => $tarea,
                ];
            }
        }
    }

    // Regla de cierre obligatoria (Sección 3 del Documento 5)
    $mensajeCierre = count($vacios) === 0
        ? 'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos.'
        : 'Se detectaron ' . count($vacios) . ' vacío(s) en la matriz familia × nivel que requieren investigación antes de cerrar el mapa.';

    return [
        'fecha_auditoria' => date('Y-m-d H:i:s'),
        'total_celdas'    => count($celdas),
        'total_vacios'    => count($vacios),
        'mensaje_cierre'  => $mensajeCierre,
        'celdas'          => $celdas,
        'vacios'          => $vacios,
    ];
}