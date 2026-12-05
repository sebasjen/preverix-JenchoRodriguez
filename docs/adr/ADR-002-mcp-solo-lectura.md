# ADR-002: Servidor MCP en Python configurado estrictamente en modo solo lectura

## Contexto
El Agente estratega de PREVERIX necesita consultar el expediente, el directorio de cargos y las afirmaciones verificadas para proponer el plan de acción R01 hacia la primera solicitud de cotización (RFQ) con Minera Las Bambas. Permitir que un agente conversacional ejecute escrituras directas sobre MySQL conlleva el riesgo de sobrescribir evidencias históricas (violando INV-6) o registrar recomendaciones no verificadas como hechos confirmados (violando INV-5).

## Decisión
Se construye un servidor MCP (Model Context Protocol) en Python configurado exclusivamente en **modo de solo lectura**, exponiendo herramientas de consulta (`consultar_expediente`, `listar_cargos_evidencia`, `obtener_brechas_matriz`) respaldadas por un usuario de MySQL con privilegios limitados únicamente a `SELECT`. Toda escritura o generación de planes de acción pasa por endpoints PHP auditados que etiquetan las salidas del agente como «Sugerido por PREVERIX».

## Alternativas descartadas
- **Conexión directa del agente con permisos de lectura/escritura (`INSERT`/`UPDATE`):** Descartado por el alto riesgo de corrupción de datos históricos y falta de separación entre hechos e inferencias.
- **Pasar toda la base de datos en el prompt sin servidor MCP:** Descartado porque no escala cuando crece el expediente y rompe la arquitectura desacoplada exigida por el reto.

## Consecuencias
- **Positivas:** Seguridad total sobre la base de evidencias, cumplimiento estricto de INV-5 e INV-6 y trazabilidad clara de qué lee el agente en cada consulta.
- **Negativas:** El agente no puede actualizar automáticamente el estado de una acción o registrar una nueva afirmación durante la conversación; el usuario debe confirmar el guardado mediante la interfaz web PHP.
