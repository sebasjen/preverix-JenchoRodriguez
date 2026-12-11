<?php
declare(strict_types=1);

function validarPlanR01(array $data): array
{
    $errores = [];
    if (!isset($data['plan_r01']) || !is_array($data['plan_r01'])) {
        return ['valido' => false, 'errores' => ['Falta el arreglo obligatorio plan_r01.']];
    }

    $pasos = $data['plan_r01'];
    $total = count($pasos);
    if ($total < 5 || $total > 8) {
        $errores[] = "El plan debe tener entre 5 y 8 pasos (actualmente tiene {$total}).";
    }

    $pertinenciasValidas = ['alta', 'media', 'baja'];
    foreach ($pasos as $idx => $p) {
        $num = $idx + 1;
        if (empty($p['accion']) || empty($p['cargo_o_canal'])) {
            $errores[] = "Paso {$num}: faltan campos accion o cargo_o_canal.";
        }
        $pert = mb_strtolower(trim((string)($p['pertinencia'] ?? '')));
        if (!in_array($pert, $pertinenciasValidas, true)) {
            $errores[] = "Paso {$num}: pertinencia inválida ('{$pert}'). Debe ser alta, media o baja.";
        }
        $conf = trim((string)($p['confianza'] ?? ''));
        if ($conf === '' || in_array(mb_strtolower($conf), $pertinenciasValidas, true)) {
            $errores[] = "Paso {$num}: confianza mezclada o vacía ('{$conf}'). Debe reflejar el estado de evidencia.";
        }
        if (empty($p['afirmaciones_citadas']) || !is_array($p['afirmaciones_citadas'])) {
            $errores[] = "Paso {$num}: no tiene afirmaciones_citadas (regla obligatoria).";
        }
    }

    if (empty($data['advertencia'])) {
        $errores[] = 'Falta el campo advertencia obligatorio.';
    }

    return ['valido' => count($errores) === 0, 'errores' => $errores];
}
