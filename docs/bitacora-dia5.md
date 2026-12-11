# Bitácora Técnica · Día 5 — Agentes y Orquestación (PREVERIX)

- **Fecha:** 2026-12-08
- **Integrante:** Carlos Sebastian Jencho Rodriguez (`Sebasjen`)
- **Repositorio:** `preverix-JenchoRodriguez`

## 1. Ruta Elegida (Ruta A vs. Ruta B)
- **Decisión:** **Ruta A (Agente dentro de la aplicación PHP)** complementada con las herramientas `ver_vacios` y `ver_expediente` en `mcp/servidor.py`.
- **Justificación:** Permite integrar el chat con Gemini Function Calling, mostrar la traza de herramientas en tiempo real, ejecutar el validador estrictamente en código antes de renderizar la propuesta y persistir el plan aprobado en `acciones_r01` con un solo clic para generar el reporte imprimible en PDF.

## 2. Ubicación de Reglas Críticas en el Código
- **Auditor determinista (sin IA):** `app/auditor.php` → función `ejecutarAuditoriaVacios()`, evalúa las 9 celdas (`3 familias × 3 niveles`) con los estados `No aplica`, `Sin evidencia`, `Solo sugerida`, `Evidencia parcial` y `Con evidencia del cliente`, incluyendo la frase obligatoria de cierre.
- **Mapa interactivo 3×3:** `app/mapa.php` → renderiza la matriz coloreada, permite inspeccionar cargos/evidencia P3 por celda e incluye el modo de verificación de cierre completo (Prueba A2).
- **Prompt versionado del agente:** `prompts/estratega_v1.md` (v1.0) → define las 7 reglas de citas, separación de `pertinencia` y `confianza`, uso exclusivo de canales oficiales, etiquetado de registros simulados y rechazo de escritura.
- **Conexión de solo lectura y validador del Plan R01:** `app/agente.php` → función `getReadOnlyPDO()` (usuario MySQL `preverix_ro` con permiso exclusivo `SELECT`) y función `validarPlanR01()` (verifica longitud 5–8 pasos, citas obligatorias y no mezcla de `pertinencia` con `confianza`).
- **Reporte exportable:** `app/reporte_r01.php` → vista de impresión de una sola página exportada a `docs/reporte-r01.pdf`.

## 3. Decisiones sobre el Flujo de n8n
- Se implementó el flujo de 5 nodos en `n8n/flujo_auditoria.json` (`1. Disparador Manual` → `2. Obtener Auditoria` → `3. Hay Vacios` → `4. Gemini Resumen 5 Lineas` → `5. Guardar Informe en App`).
- **Seguridad y alcance:** El flujo no envía correos ni mensajes externos; `app/api/informe.php` valida que el resumen tenga como máximo 1000 caracteres y lo almacena como dato plano en `informes_auditoria`. El JSON exportado en `n8n/flujo_auditoria.json` fue limpiado de credenciales antes del commit.

## 4. Enmiendas a `design.md`
- Se incorporaron las tablas `acciones_r01` e `informes_auditoria` al esquema `preverix_pmv` para soportar la aprobación humana del plan estratégico y la recepción automatizada de resúmenes desde n8n.