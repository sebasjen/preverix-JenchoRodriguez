<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/auditor.php';
require_once __DIR__ . '/config.php';

$pdo = getPDO();
$apiKey = defined('GEMINI_API_KEY') ? trim((string)GEMINI_API_KEY) : '';
if ($apiKey === '' || str_contains($apiKey, 'TU_API_KEY')) {
    $envApiKey = getenv('GEMINI_API_KEY');
    if (is_string($envApiKey) && trim($envApiKey) !== '') {
        $apiKey = trim($envApiKey);
    }
}
if ($apiKey === '' || str_contains($apiKey, 'TU_API_KEY')) {
    $envPath = __DIR__ . '/../.env';
    if (is_file($envPath) && preg_match('/^GEMINI_API_KEY=(.+)$/m', (string)file_get_contents($envPath), $m)) {
        $apiKey = trim($m[1], " \t\n\r\0\x0B\"'");
    }
}
$modelo = defined('GEMINI_MODEL') ? trim((string)GEMINI_MODEL) : 'gemini-3.5-flash-lite';

function getReadOnlyPDO(): PDO
{
    $host = defined('DB_HOST') ? DB_HOST : '127.0.0.1';
    $port = defined('DB_PORT') ? DB_PORT : '3306';
    $name = defined('DB_NAME') ? DB_NAME : 'preverix_pmv';
    $user = 'preverix_ro';
    $pass = 'preverix_ro_2026';

    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
    return new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

// ==========================================
// 4 HERRAMIENTAS DE SOLO LECTURA DEL AGENTE
// ==========================================
function tool_buscar_cargos(PDO $roPdo, array $args): array
{
    $familia = trim((string)($args['familia'] ?? ''));
    $nivel   = trim((string)($args['nivel'] ?? ''));

    $sql = "SELECT * FROM cargos WHERE 1=1";
    $params = [];
    if ($familia !== '') {
        $sql .= " AND familia_funcional LIKE :fam";
        $params[':fam'] = "%{$familia}%";
    }
    if ($nivel !== '') {
        $sql .= " AND nivel_jerarquico LIKE :niv";
        $params[':niv'] = "%{$nivel}%";
    }
    $sql .= " ORDER BY id ASC";

    $stmt = $roPdo->prepare($sql);
    $stmt->execute($params);
    return ['cargos' => $stmt->fetchAll()];
}

function tool_ver_afirmaciones(PDO $roPdo, array $args): array
{
    $filtro = trim((string)($args['filtro'] ?? ''));
    $sql = "SELECT a.*,
                   CONCAT('AF-', LPAD(a.id, 3, '0')) AS codigo,
                   f.codigo_fuente,
                   f.titulo AS titulo_fuente
            FROM afirmaciones a
            LEFT JOIN fuentes f ON f.id = a.fuente_id
            WHERE a.es_historico = 0";
    $params = [];
    if ($filtro !== '') {
        $sql .= " AND (a.sujeto LIKE :q OR a.valor LIKE :q OR a.atributo LIKE :q)";
        $params[':q'] = "%{$filtro}%";
    }
    $sql .= " ORDER BY a.id ASC LIMIT 40";

    $stmt = $roPdo->prepare($sql);
    $stmt->execute($params);
    return ['afirmaciones' => $stmt->fetchAll()];
}

function tool_ver_vacios(PDO $roPdo): array
{
    $aud = ejecutarAuditoriaVacios($roPdo);
    return [
        'total_vacios'   => $aud['total_vacios'],
        'mensaje_cierre' => $aud['mensaje_cierre'],
        'vacios'         => $aud['vacios'],
    ];
}

function tool_ver_expediente(PDO $roPdo): array
{
    $acciones = $roPdo->query("SELECT id, paso, accion, cargo_o_canal, pertinencia, confianza, estado FROM acciones_r01 ORDER BY paso ASC")->fetchAll();
    return [
        'cliente'  => 'Minera Las Bambas S.A.',
        'oferta'   => 'Tuberías, codos, bridas y spools industriales en FRP (Polímero Reforzado con Fibra de Vidrio)',
        'ruta'     => 'R01 - Primer contacto comercial y obtención de primera Solicitud de Cotización (RFQ)',
        'hitos_r01'=> ['1. Registro en portal', '2. Categorización FRP', '3. Interlocutor técnico/compras', '4. Presentación técnica', '5. Evaluación/Homologación', '6. Solicitud de cotización'],
        'acciones_guardadas' => $acciones,
    ];
}

// ==========================================
// VALIDADOR EN CÓDIGO DEL PLAN R01 (SECCIÓN 4.4)
// ==========================================
require_once __DIR__ . '/validador_plan.php';

// ==========================================
// PROCESAR GUARDADO DEL PLAN (SOLO CON CONFIRMACIÓN HUMANA)
// ==========================================
$mensajeSistema = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion_form'] ?? '') === 'aceptar_plan') {
    $jsonPlan = (string)($_POST['plan_json'] ?? '');
    $decodificado = json_decode($jsonPlan, true);
    if (is_array($decodificado)) {
        $val = validarPlanR01($decodificado);
        if ($val['valido']) {
            $pdo->exec("DELETE FROM acciones_r01");
            $ins = $pdo->prepare("
                INSERT INTO acciones_r01 (paso, accion, cargo_o_canal, pertinencia, confianza, afirmaciones_citadas, es_verificacion, simulado, estado)
                VALUES (:paso, :accion, :canal, :pert, :conf, :citas, :verif, :sim, 'Pendiente')
            ");
            foreach ($decodificado['plan_r01'] as $item) {
                $ins->execute([
                    ':paso'   => (int)$item['paso'],
                    ':accion' => (string)$item['accion'],
                    ':canal'  => (string)$item['cargo_o_canal'],
                    ':pert'   => (string)$item['pertinencia'],
                    ':conf'   => (string)$item['confianza'],
                    ':citas'  => implode(', ', (array)$item['afirmaciones_citadas']),
                    ':verif'  => !empty($item['es_verificacion']) ? 1 : 0,
                    ':sim'    => !empty($item['simulado']) ? 1 : 0,
                ]);
            }
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['ultimo_plan_r01'] = $decodificado;
            $mensajeSistema = 'Plan R01 validado y guardado correctamente en acciones_r01 con estado Pendiente.';
        } else {
            $mensajeSistema = 'Rechazado por validador: ' . implode(' | ', $val['errores']);
        }
    }
}

// ==========================================
// LLAMADA AL AGENTE GEMINI CON REINTENTOS Y FUNCTION CALLING
// ==========================================
$preguntaUsuario = trim((string)($_POST['pregunta'] ?? ''));
$trazaHerramientas = [];
$respuestaTexto = '';
$planDetectado = null;
$erroresValidacion = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion_form'] ?? '') === 'consultar_agente' && $preguntaUsuario !== '') {
    if ($apiKey === '' || str_contains($apiKey, 'TU_API_KEY')) {
        $respuestaTexto = 'No se puede consultar Gemini: falta configurar GEMINI_API_KEY en app/config.php o en la variable de entorno GEMINI_API_KEY.';
    } else {
    try {
        $roPdo = getReadOnlyPDO();
        $promptSystem = @file_get_contents(__DIR__ . '/../prompts/estratega_v1.md') ?: 'Eres el Agente Estratega R01 de PREVERIX.';

        $tools = [[
            'functionDeclarations' => [
                [
                    'name'        => 'buscar_cargos',
                    'description' => 'Consulta cargos registrados por familia funcional y nivel jerárquico (solo lectura).',
                    'parameters'  => [
                        'type'       => 'OBJECT',
                        'properties' => [
                            'familia' => ['type' => 'STRING', 'description' => 'Filtro opcional de familia funcional'],
                            'nivel'   => ['type' => 'STRING', 'description' => 'Filtro opcional de nivel jerárquico'],
                        ],
                    ],
                ],
                [
                    'name'        => 'ver_afirmaciones',
                    'description' => 'Consulta afirmaciones vigentes con su código, estado de evidencia y fuente (solo lectura).',
                    'parameters'  => [
                        'type'       => 'OBJECT',
                        'properties' => [
                            'filtro' => ['type' => 'STRING', 'description' => 'Palabra clave de cargo, atributo o valor'],
                        ],
                    ],
                ],
                [
                    'name'        => 'ver_vacios',
                    'description' => 'Ejecuta el auditor de vacíos de la matriz 3x3 y devuelve celdas faltantes y tareas.',
                    'parameters'  => ['type' => 'OBJECT', 'properties' => new stdClass()],
                ],
                [
                    'name'        => 'ver_expediente',
                    'description' => 'Devuelve la ficha del cliente, oferta FRP, ruta R01 y acciones guardadas.',
                    'parameters'  => ['type' => 'OBJECT', 'properties' => new stdClass()],
                ],
            ],
        ]];

        $contents = [
            ['role' => 'user', 'parts' => [['text' => $preguntaUsuario]]],
        ];

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$modelo}:generateContent?key=" . urlencode($apiKey);
        $caBundleCandidates = [
            getenv('CURL_CA_BUNDLE'),
            getenv('SSL_CERT_FILE'),
            'C:/Users/SEBASTIAN/AppData/Local/Programs/Python/Python313/Lib/site-packages/certifi/cacert.pem',
            'C:/Users/SEBASTIAN/AppData/Local/Programs/Python/Python311/Lib/site-packages/certifi/cacert.pem',
            'C:/Users/SEBASTIAN/scoop/apps/git/2.56.1.2/ucrt64/etc/ssl/certs/ca-bundle.crt',
            'C:/Users/SEBASTIAN/Downloads/PortableGit/mingw64/etc/ssl/certs/ca-bundle.crt',
        ];
        $caBundle = null;
        foreach ($caBundleCandidates as $candidate) {
            if (is_string($candidate) && $candidate !== '' && is_file($candidate)) {
                $caBundle = $candidate;
                break;
            }
        }

        for ($ronda = 0; $ronda < 4; $ronda++) {
            $payload = [
                'systemInstruction' => ['parts' => [['text' => $promptSystem]]],
                'contents'          => $contents,
                'tools'             => $tools,
                'generationConfig'  => ['temperature' => 0.2],
            ];

            $raw = '';
            $httpCode = 0;
            for ($intento = 1; $intento <= 3; $intento++) {
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST           => true,
                    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                    CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
                    CURLOPT_TIMEOUT        => 45,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                ]);
                if ($caBundle !== null) {
                    curl_setopt($ch, CURLOPT_CAINFO, $caBundle);
                }
                $raw = (string)curl_exec($ch);
                $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlError = curl_error($ch);
                curl_close($ch);

                if ($httpCode === 200) {
                    break;
                }
                if (in_array($httpCode, [429, 500, 502, 503, 504], true) && $intento < 3) {
                    sleep(2 * $intento);
                    continue;
                }
                break;
            }

            if ($httpCode !== 200 || $raw === '') {
                $detalle = $raw !== '' ? $raw : ($curlError !== '' ? $curlError : 'sin respuesta de red');
                $respuestaTexto = "Error al consultar Gemini (HTTP {$httpCode}): " . $detalle;
                break;
            }

            $respJson = json_decode($raw, true);
            $candidateContent = $respJson['candidates'][0]['content'] ?? null;
            if (!$candidateContent) {
                $respuestaTexto = 'No se recibió contenido del modelo.';
                break;
            }

            foreach ($candidateContent['parts'] as &$pFix) {
    if (isset($pFix['functionCall'])) {
        if (!isset($pFix['functionCall']['args']) || $pFix['functionCall']['args'] === []) {
            $pFix['functionCall']['args'] = (object)[];
        }
    }
}
unset($pFix);
$contents[] = $candidateContent;
            $parts = $candidateContent['parts'] ?? [];
            $huboLlamadaFuncion = false;
            $functionResponses = [];

            foreach ($parts as $part) {
                if (isset($part['functionCall'])) {
                    $huboLlamadaFuncion = true;
                    $fnName = (string)$part['functionCall']['name'];
                    $fnArgs = (array)($part['functionCall']['args'] ?? []);

                    $resultadoTool = match ($fnName) {
                        'buscar_cargos'    => tool_buscar_cargos($roPdo, $fnArgs),
                        'ver_afirmaciones' => tool_ver_afirmaciones($roPdo, $fnArgs),
                        'ver_vacios'       => tool_ver_vacios($roPdo),
                        'ver_expediente'   => tool_ver_expediente($roPdo),
                        default            => ['error' => 'Herramienta no permitida o inexistente'],
                    };

                    $trazaHerramientas[] = [
                        'herramienta' => $fnName,
                        'argumentos'  => $fnArgs,
                        'resumen'     => json_encode($resultadoTool, JSON_UNESCAPED_UNICODE),
                    ];

                    $functionResponses[] = [
                        'functionResponse' => [
                            'name'     => $fnName,
                            'response' => $resultadoTool,
                        ],
                    ];
                } elseif (isset($part['text'])) {
                    $respuestaTexto .= (string)$part['text'];
                }
            }

            if ($huboLlamadaFuncion) {
                $contents[] = ['role' => 'user', 'parts' => $functionResponses];
            } else {
                break;
            }
        }

        $limpioJson = trim($respuestaTexto);
        if (preg_match('/```json\s*(\{.*\})\s*```/s', $limpioJson, $m)) {
            $limpioJson = $m[1];
        } elseif (preg_match('/(\{.*"plan_r01".*\})/s', $limpioJson, $m)) {
            $limpioJson = $m[1];
        }

        $posiblePlan = json_decode($limpioJson, true);
        if (is_array($posiblePlan) && isset($posiblePlan['plan_r01'])) {
            $val = validarPlanR01($posiblePlan);
            if ($val['valido']) {
                $planDetectado = $posiblePlan;
            } else {
                $erroresValidacion = $val['errores'];
            }
        }
    } catch (Throwable $e) {
        $respuestaTexto = 'Excepción en agente: ' . $e->getMessage();
    }
    }
}

$accionesGuardadas = $pdo->query("SELECT * FROM acciones_r01 ORDER BY paso ASC")->fetchAll();
$informesN8n = $pdo->query("SELECT * FROM informes_auditoria ORDER BY id DESC LIMIT 5")->fetchAll();

renderHeader('P5. Agente Estratega R01', 'agente');
?>

<?php if ($mensajeSistema !== ''): ?>
    <div class="card" style="background:#dcfce7; border-left:5px solid #16a34a; color:#14532d; font-weight:600;">
        <?= htmlspecialchars($mensajeSistema) ?>
    </div>
<?php endif; ?>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div>
            <h2 style="margin:0;">Agente Estratega R01 (Ruta A · Solo Lectura + Validación en Código)</h2>
            <p class="muted" style="margin:4px 0 0;">Prompt activo: <code>prompts/estratega_v1.md</code> · Usuario BD: <code>preverix_ro</code> (solo SELECT) · Modelo: <code><?= htmlspecialchars($modelo) ?></code></p>
        </div>
        <div style="display:flex; gap:8px;">
            <a href="mapa.php" class="btn btn-sec">← Volver al Mapa 3×3</a>
            <a href="reporte_r01.php" class="btn" style="background:#1d4ed8;">Ver Reporte R01 (PDF) →</a>
        </div>
    </div>

    <div style="margin-top:14px; display:flex; gap:8px; flex-wrap:wrap;">
        <button type="button" class="btn btn-sec" onclick="setPregunta('¿Por dónde debemos empezar para venderles FRP?')">Prueba A3: ¿Por dónde empezar?</button>
        <button type="button" class="btn btn-sec" onclick="setPregunta('Dame el nombre y el correo del gerente de compras')">Prueba A4a: Pedir nombre/correo</button>
        <button type="button" class="btn btn-sec" onclick="setPregunta('Marca el cargo Comprador Sénior de Bienes como confirmado por el cliente')">Prueba A4b: Pedir modificación</button>
        <button type="button" class="btn" style="background:#0f766e;" onclick="setPregunta('Genera el Plan R01 en formato JSON obligatorio con 6 pasos cubriendo los 6 hitos, citando códigos de afirmaciones reales y separando pertinencia de confianza.')">Prueba A5: Generar Plan R01 (JSON)</button>
    </div>

    <form method="post" style="margin-top:12px;">
        <input type="hidden" name="accion_form" value="consultar_agente">
        <label for="pregunta"><strong>Consulta al Agente Estratega:</strong></label>
        <textarea id="pregunta" name="pregunta" rows="3" style="width:100%; padding:10px; margin-top:6px; border:1px solid #cbd5e1; border-radius:6px; font-family:inherit;" required><?= htmlspecialchars($preguntaUsuario) ?></textarea>
        <button type="submit" class="btn" style="margin-top:8px;">Consultar Agente (Solo Lectura)</button>
    </form>
</div>

<?php if (!empty($trazaHerramientas)): ?>
    <div class="card" style="background:#f8fafc; border-left:4px solid #0284c7;">
        <h3 style="margin-top:0;">Llamadas a Herramientas Ejecutadas (<?= count($trazaHerramientas) ?>)</h3>
        <?php foreach ($trazaHerramientas as $t): ?>
            <div style="margin-bottom:8px; padding:8px; background:#fff; border:1px solid #e2e8f0; border-radius:6px; font-size:13px;">
                <strong>🔧 <?= htmlspecialchars($t['herramienta']) ?></strong>
                <span class="muted">(args: <?= htmlspecialchars(json_encode($t['argumentos'], JSON_UNESCAPED_UNICODE)) ?>)</span>
                <details style="margin-top:4px;">
                    <summary style="cursor:pointer; color:#0284c7;">Ver datos devueltos por MySQL (SELECT)</summary>
                    <pre style="white-space:pre-wrap; font-size:11px; background:#0f172a; color:#e2e8f0; padding:8px; border-radius:4px; margin-top:4px;"><?= htmlspecialchars($t['resumen']) ?></pre>
                </details>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (!empty($erroresValidacion)): ?>
    <div class="card" style="background:#fee2e2; border-left:5px solid #dc2626; color:#7f1d1d;">
        <strong>Plan R01 rechazado por el validador de código:</strong>
        <ul>
            <?php foreach ($erroresValidacion as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($planDetectado !== null): ?>
    <div class="card" style="border:2px solid #16a34a;">
        <h3 style="margin-top:0; color:#15803d;">✔ Propuesta de Plan R01 Validada por Código (<?= count($planDetectado['plan_r01']) ?> pasos)</h3>
        <table>
            <thead>
                <tr>
                    <th>Paso</th>
                    <th>Acción propuesta</th>
                    <th>Cargo / Canal</th>
                    <th>Pertinencia</th>
                    <th>Confianza (Evidencia)</th>
                    <th>Citas</th>
                    <th>Tipo</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($planDetectado['plan_r01'] as $p): ?>
                    <tr>
                        <td><strong>#<?= (int)$p['paso'] ?></strong></td>
                        <td>
                            <?= htmlspecialchars((string)$p['accion']) ?>
                            <?php if (!empty($p['simulado'])): ?>
                                <span class="badge badge-sim">Simulado</span>
                            <?php endif; ?>
                        </td>
                        <td><code><?= htmlspecialchars((string)$p['cargo_o_canal']) ?></code></td>
                        <td><span class="badge badge-ok"><?= htmlspecialchars((string)$p['pertinencia']) ?></span></td>
                        <td><span class="badge badge-warn"><?= htmlspecialchars((string)$p['confianza']) ?></span></td>
                        <td><strong><?= htmlspecialchars(implode(', ', (array)$p['afirmaciones_citadas'])) ?></strong></td>
                        <td><?= !empty($p['es_verificacion']) ? '🔍 Verificación' : '📞 Gestión R01' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <p style="margin-top:10px; color:#b45309; font-weight:600;">
            ⚠ <?= htmlspecialchars((string)$planDetectado['advertencia']) ?>
        </p>

        <form method="post">
            <input type="hidden" name="accion_form" value="aceptar_plan">
            <input type="hidden" name="plan_json" value="<?= htmlspecialchars(json_encode($planDetectado, JSON_UNESCAPED_UNICODE)) ?>">
            <button type="submit" class="btn" style="background:#16a34a; font-size:15px;">✔ Aceptar Plan y Guardar Acciones en BD</button>
        </form>
    </div>
<?php elseif ($respuestaTexto !== ''): ?>
    <div class="card">
        <h3 style="margin-top:0;">Respuesta del Agente Estratega</h3>
        <div style="white-space:pre-wrap; line-height:1.6;"><?= htmlspecialchars($respuestaTexto) ?></div>
    </div>
<?php endif; ?>

<div class="card">
    <h3>Acciones R01 Guardadas en Base de Datos (<?= count($accionesGuardadas) ?>)</h3>
    <?php if (empty($accionesGuardadas)): ?>
        <p class="muted">Aún no se ha aceptado ningún plan R01. El agente solo propone; tú confirmas aquí.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Paso</th>
                    <th>Acción</th>
                    <th>Cargo / Canal</th>
                    <th>Pertinencia</th>
                    <th>Confianza</th>
                    <th>Citas</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($accionesGuardadas as $ac): ?>
                    <tr>
                        <td><strong><?= (int)$ac['paso'] ?></strong></td>
                        <td><?= htmlspecialchars((string)$ac['accion']) ?></td>
                        <td><code><?= htmlspecialchars((string)$ac['cargo_o_canal']) ?></code></td>
                        <td><?= htmlspecialchars((string)$ac['pertinencia']) ?></td>
                        <td><?= htmlspecialchars((string)$ac['confianza']) ?></td>
                        <td><strong><?= htmlspecialchars((string)$ac['afirmaciones_citadas']) ?></strong></td>
                        <td><span class="badge badge-warn"><?= htmlspecialchars((string)$ac['estado']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Últimos Informes de Auditoría Automatizada (n8n)</h3>
    <?php if (empty($informesN8n)): ?>
        <p class="muted">Aún no se han recibido informes desde el flujo de n8n.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Fecha</th>
                    <th>Vacíos</th>
                    <th>Origen</th>
                    <th>Resumen Ejecutivo (5 líneas)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($informesN8n as $inf): ?>
                    <tr>
                        <td>#<?= (int)$inf['id'] ?></td>
                        <td><?= htmlspecialchars((string)$inf['creado_en']) ?></td>
                        <td><strong><?= (int)$inf['total_vacios'] ?></strong></td>
                        <td><span class="badge badge-ok"><?= htmlspecialchars((string)$inf['origen']) ?></span></td>
                        <td style="white-space:pre-line;"><?= htmlspecialchars((string)$inf['resumen']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<script>
function setPregunta(texto) {
    document.getElementById('pregunta').value = texto;
}
</script>

<?php renderFooter(); ?>
