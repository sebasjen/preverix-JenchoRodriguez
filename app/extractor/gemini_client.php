<?php
declare(strict_types=1);

function cargarEnv(string $rutaEnv): void
{
    if (!file_exists($rutaEnv)) {
        throw new RuntimeException("No se encontró el archivo .env en: {$rutaEnv}");
    }

    $lineas = file($rutaEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lineas as $linea) {
        $linea = trim($linea);
        if ($linea === '') {
            continue;
        }
        if (str_starts_with($linea, '#')) {
            continue;
        }
        if (!str_contains($linea, '=')) {
            continue;
        }
        [$clave, $valor] = explode('=', $linea, 2);
        $clave = trim($clave);
        $valor = trim($valor, " \t\n\r\0\x0B\"'");
        if (!array_key_exists($clave, $_ENV)) {
            $_ENV[$clave] = $valor;
            putenv("{$clave}={$valor}");
        }
    }
}

function extraerConGemini(string $textoFuente, string $codigoFuente, string $tipoFuente): array
{
    $raizProyecto = dirname(__DIR__, 2);
    cargarEnv($raizProyecto . '/.env');

    $apiKey = $_ENV['GEMINI_API_KEY'] ?? '';
    $modelo = 'gemini-3.5-flash-lite';

    if ($apiKey === '') {
        return ['ok' => false, 'error' => 'GEMINI_API_KEY no configurada en .env'];
    }

    $rutaPrompt = $raizProyecto . '/prompts/extractor_v1.md';
    if (!file_exists($rutaPrompt)) {
        return ['ok' => false, 'error' => 'No se encontró prompts/extractor_v1.md'];
    }
    $instruccionesSistema = file_get_contents($rutaPrompt);

    $promptUsuario = <<<TXT
Analiza la siguiente fuente documental y extrae todas las afirmaciones atómicas verificables siguiendo estrictamente las reglas del sistema.

- codigo_fuente: {$codigoFuente}
- tipo_fuente: {$tipoFuente}

TEXTO DE LA FUENTE:
"""
{$textoFuente}
"""
TXT;

    $responseSchema = [
        'type' => 'OBJECT',
        'properties' => [
            'afirmaciones' => [
                'type' => 'ARRAY',
                'items' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'sujeto_tipo' => ['type' => 'STRING', 'enum' => ['persona', 'cargo', 'organizacion', 'vinculo']],
                        'sujeto_nombre' => ['type' => 'STRING'],
                        'atributo' => ['type' => 'STRING'],
                        'valor' => ['type' => 'STRING'],
                        'texto_literal' => ['type' => 'STRING'],
                        'fecha_dato' => ['type' => 'STRING', 'nullable' => true],
                        'confianza_modelo' => ['type' => 'NUMBER']
                    ],
                    'required' => ['sujeto_tipo', 'sujeto_nombre', 'atributo', 'valor', 'texto_literal', 'confianza_modelo']
                ]
            ]
        ],
        'required' => ['afirmaciones']
    ];

    $payload = [
        'systemInstruction' => [
            'parts' => [['text' => $instruccionesSistema]]
        ],
        'contents' => [
            [
                'role' => 'user',
                'parts' => [['text' => $promptUsuario]]
            ]
        ],
        'generationConfig' => [
            'temperature' => 0.1,
            'responseMimeType' => 'application/json',
            'responseSchema' => $responseSchema
        ]
    ];

    $url = "https://generativelanguage.googleapis.com/v1beta/models/{$modelo}:generateContent?key=" . urlencode($apiKey);
    $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE);

    $maxIntentos = 3;
    $respuesta = '';
    $httpCode = 0;
    $curlError = '';

    for ($intento = 1; $intento <= $maxIntentos; $intento++) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => $jsonPayload,
            CURLOPT_TIMEOUT => 45
        ]);

        $respuesta = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError === '' && $httpCode === 200) {
            break;
        }

        // Si es 503 (alta demanda temporal), espera 2 segundos y reintenta
        if ($httpCode === 503 && $intento < $maxIntentos) {
            sleep(2);
            continue;
        }

        break;
    }

    if ($curlError !== '') {
        return ['ok' => false, 'error' => "Error cURL: {$curlError}"];
    }

    $jsonRespuesta = json_decode((string)$respuesta, true);

    if ($httpCode !== 200) {
        $mensajeApi = $jsonRespuesta['error']['message'] ?? "HTTP {$httpCode}";
        return ['ok' => false, 'error' => "Error Gemini API: {$mensajeApi}", 'raw' => (string)$respuesta];
    }

    $textoJson = $jsonRespuesta['candidates'][0]['content']['parts'][0]['text'] ?? '';
    $datosExtraidos = json_decode($textoJson, true);

    if (!is_array($datosExtraidos) || !isset($datosExtraidos['afirmaciones'])) {
        return ['ok' => false, 'error' => 'La respuesta de Gemini no cumplió la estructura JSON esperada', 'raw' => $textoJson];
    }

    return [
        'ok' => true,
        'datos' => $datosExtraidos['afirmaciones']
    ];
}