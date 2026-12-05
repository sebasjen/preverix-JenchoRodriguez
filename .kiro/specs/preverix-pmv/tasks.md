# Plan de Tareas de Implementación — PREVERIX PMV (Insumo para el Día 3)

> **Nota:** En cumplimiento de la guía del Día 2, este documento define las tareas ordenadas para su ejecución a partir del Día 3. Hoy no se ejecuta código de implementación.

## Fase 1: Base de datos y estructura base (Día 3)
- [ ] **T-01:** Crear el script `sql/schema.sql` en MySQL (InnoDB, `utf8mb4_unicode_ci`) con las 10 tablas (`organizaciones`, `sedes`, `cargos`, `personas`, `vinculos`, `fuentes`, `afirmaciones`, `expedientes`, `celdas_matriz`, `acciones`) aplicando `NOT NULL` en `fuente_id` (INV-1) y `fecha_consulta` (INV-4), y omitiendo campos de contacto personal en `personas` (INV-8).
- [ ] **T-02:** Crear `sql/seed.sql` con el expediente inicial de Minera Las Bambas (FRP/PRFV), las 9 celdas de la matriz de investigación y registros simulados `DEMO-001`.
- [ ] **T-03:** Configurar `api/db.php` mediante PDO leyendo credenciales desde `.env` (ignorado por Git).

## Fase 2: Aplicación núcleo en PHP y Vanilla JS (Día 3)
- [ ] **T-04:** Implementar `public/index.php` y `api/expediente.php` para visualizar la ficha del expediente, sus tres decisiones del D0 y validar el hito R00 antes de pasar a R01 (`R-09`, `R-10`).
- [ ] **T-05:** Implementar `public/directorio.php` y `api/guardar_entidad.php` para gestionar cargos (título literal, idioma y traducción separados), personas `DEMO-` y vínculos (`R-02`, `R-07`).
- [ ] **T-06:** Implementar el versionado inmutable en `api/afirmaciones.php` (`version + 1` y `es_historico = 1`) y el listado visual con insignias de los 7 estados de evidencia (`R-04`, `R-11`, `R-12`).

## Fase 3: Motor de IA y Servidor MCP (Día 4)
- [ ] **T-07:** Implementar `api/extractor.php` y `public/extractor.php` conectando con Gemini API (`response_schema` JSON), delimitando el texto fuente contra *prompt injection* (`R-03`, `R-13`) y rechazando con HTTP `422` afirmaciones sin fuente (`R-01`).
- [ ] **T-08:** Desarrollar `mcp-server/server.py` en Python en modo estrictamente de solo lectura (`SELECT`) exponiendo las herramientas de consulta del expediente y directorio.

## Fase 4: Auditor, Estratega R01 y Orquestación n8n (Día 5)
- [ ] **T-09:** Implementar `public/auditor.php` y `api/auditor.php` para cruzar las 9 celdas de `celdas_matriz` y listar vacíos sin declarar cobertura total (`R-08`).
- [ ] **T-10:** Configurar el flujo en `n8n` conectado al servidor MCP y Gemini API para generar el plan R01 en `public/estratega.php`, etiquetando inferencias como `Sugerido por PREVERIX` y exportando el reporte (`R-05`).

## Fase 5: Pruebas de seguridad y entrega final (Día 6)
- [ ] **T-11:** Ejecutar batería de pruebas verificables de los 8 invariantes (`INV-1` a `INV-8`), inyección de instrucciones y exportación final del expediente.