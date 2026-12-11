# Bitácora de Construcción · Día 3 (PMV PREVERIX)

**Proyecto:** PREVERIX — Motor de Inteligencia Comercial B2B  
**Cliente analizado:** Minera Las Bambas S.A.  
**Proveedor analizado:** Especialista en productos de fibra de vidrio (FRP/PRFV)  
**Integrante:** Carlos Sebastian Jencho Rodriguez (`sebasjen`)  
**Asignatura:** Inteligencia Artificial — VI Ciclo (2026-II) · UNDC  
**Docente:** Dra. Amanda Durán Carhuamaca  

---

## Bloque A. Prompts clave utilizados con la IA y su función en la construcción

1. **Diseño de esquema relacional e invariantes (`database/schema.sql`):**
   - *Objetivo:* Traducir las 8 invariantes (`INV-1` a `INV-8`) y las 9 tablas especificadas en `design.md` a sentencias DDL en MySQL 8/MariaDB (`InnoDB`, `utf8mb4_unicode_ci`) con claves foráneas estrictas (`ON DELETE RESTRICT`) y restricciones `CHECK` / `ENUM`.
   - *Resultado:* Creación de las tablas `organizaciones`, `expedientes`, `fuentes`, `cargos`, `personas`, `vinculos`, `afirmaciones`, `matriz_cubrimiento` y `acciones_r01`.

2. **Generación de datos semilla realistas y simulados (`database/seed.sql`):**
   - *Objetivo:* Poblar el expediente de *Minera Las Bambas S.A.* combinando fuentes públicas oficiales reales (web corporativa, canal de proveedores, LinkedIn oficial) con registros simulados (`es_simulado = 1` y códigos `DEMO-`) sin incluir correos ni teléfonos personales (`INV-8`).
   - *Resultado:* Inserción de 6 fuentes, 10 cargos (incluyendo títulos en inglés con traducción separada para `INV-2` y cargos vacantes para `INV-3`), 8 personas simuladas (incluyendo personas sin cargo conocido), 25 afirmaciones iniciales, 9 celdas de matriz 3×3 y 5 acciones R01.

3. **Construcción de capa segura de conexión y pantallas PHP (`app/`):**
   - *Objetivo:* Implementar las 4 pantallas (`P1` a `P4`) utilizando exclusivamente PHP 8.x y PDO con consultas preparadas (`prepare`/`execute`), escapado XSS (`htmlspecialchars`) y separación de credenciales en `app/config.php` excluido por `.gitignore`.
   - *Resultado:* Desarrollo de `db.php`, `layout.php`, `index.php` (`P1`), `directorio.php` (`P2`), `detalle.php` (`P3`) y `afirmacion_form.php` (`P4`).

4. **Implementación de historial inmutable de afirmaciones (`INV-6` en `P4`):**
   - *Objetivo:* Evitar que la edición de una afirmación sobrescriba el valor previo mediante un `UPDATE` destructivo.
   - *Resultado:* Transacción SQL que marca la fila previa con `es_historico = 1` y `vigencia = 'Histórica / desactualizada'`, e inserta un nuevo registro con `version = version + 1` y `es_historico = 0`.

---

## Bloque B. Decisiones de diseño y arquitectura aplicadas en el Día 3

- **D1 — Alineación de directorios en la raíz (`database/` y `app/`):** Se ubicaron `database/` y `app/` directamente en la raíz del repositorio (`C:\xampp\htdocs\preverix-JenchoRodriguez\`) para que Apache de XAMPP sirva la aplicación sin reescrituras complejas y mantenga una separación limpia respecto a `.kiro/` y `docs/`.
- **D2 — Protección de credenciales locales (`app/config.php`):** Se creó `app/config.example.php` como plantilla pública versionada y se añadió `app/config.php` al `.gitignore`, evitando exponer credenciales locales en GitHub.
- **D3 — Cumplimiento de `INV-1` en doble capa (ADR-001):** La obligatoriedad de fuente para toda afirmación se valida tanto en el backend PHP (`afirmacion_form.php` rechaza envíos sin `fuente_id` válido) como en el motor MySQL (`fuente_id INT UNSIGNED NOT NULL` con `FOREIGN KEY` hacia `fuentes(id)`).
- **D4 — Separación explícita entre hecho, sugerencia IA y simulación (`INV-5` e `INV-7`):** En `P2` y `P3`, las afirmaciones con estado `Sugerido por PREVERIX` se renderizan con distintivo visual propio separado de los hechos verificados (`Confirmado por el cliente`, `Fuente pública oficial`), y todo registro sintético porta la etiqueta `Simulado`.

---

## Bloque C. Errores encontrados y cómo se resolvieron

1. **Creación inicial de carpetas dentro de `.kiro/specs/preverix-pmv/`:**
   - *Problema:* Al crear `app/` y `database/` desde el explorador, quedaron anidados dentro de `.kiro/specs/preverix-pmv/` y luego en una subcarpeta duplicada `app/app/`.
   - *Solución:* Se movieron los archivos a la raíz mediante `Move-Item` en PowerShell, se eliminaron las carpetas vacías sobrantes y se verificó la estructura final con `git status -u`.

2. **Rastreo accidental de `app/config.php` antes de ajustar ruta:**
   - *Problema:* Mientras `config.php` estuvo temporalmente en `app/app/config.php`, la regla `app/config.php` de `.gitignore` no coincidía con esa ruta anidada.
   - *Solución:* Tras mover los archivos a `app/`, se confirmó que `.gitignore` ignorara `app/config.php` antes de ejecutar `git add` y `git commit`, asegurando que nunca subiera al historial remoto.

3. **Compatibilidad de cotejamiento y sintaxis DDL en MariaDB (XAMPP):**
   - *Problema:* Asegurar que las restricciones `CHECK` y claves foráneas funcionen sin conflictos en la versión de MariaDB incluida en XAMPP.
   - *Solución:* Se empleó el motor `InnoDB` con `utf8mb4_unicode_ci` en todas las tablas de `database/schema.sql` y se validó la importación limpia en `phpMyAdmin` antes de cargar `database/seed.sql`.

---

## Bloque D. Matriz de validación en vivo (Pruebas V1 – V5)

| ID Prueba | Caso ejecutado en vivo | Comportamiento observado | Regla verificada | Estado |
| :--- | :--- | :--- | :--- | :--- |
| **V1** | En `P4` (`afirmacion_form.php`), intentar guardar una afirmación dejando el selector de fuente vacío (`-- Sin fuente --`). | El sistema bloquea el registro y muestra la alerta roja: *«Error INV-1: No se puede guardar una afirmación sin seleccionar una fuente válida»*. | `INV-1` (Ninguna afirmación sin fuente) | ✅ Aprobado |
| **V2** | En `P3` (`detalle.php?tipo=cargo&id=3`), consultar un cargo extraído en inglés (*Procurement & Contracts Superintendent*). | Muestra en campos separados el título literal original en inglés (`[EN]`) y su traducción al español (`Superintendente de Compras y Contratos`). | `INV-2` (Idioma original + traducción separada) | ✅ Aprobado |
| **V3** | En `P2` (`directorio.php`), aplicar el filtro rápido de brechas para *«Solo cargos sin titular»* y *«Solo personas sin cargo conocido»*. | Lista correctamente los cargos vacantes (`Cargo sin titular`) y las personas sin puesto asignado (`Persona sin cargo conocido`) gracias a `LEFT JOIN` sobre `vinculos`. | `INV-3` (Vínculos opcionales en ambos sentidos) | ✅ Aprobado |
| **V4** | En `P4`, seleccionar una afirmación vigente (`v1`), modificar su valor y guardarla; luego abrir `P3` para esa entidad. | `P3` conserva la versión 1 marcada como `Histórica (es_historico = 1)` y muestra la nueva versión 2 como `Vigente (es_historico = 0)`. | `INV-6` (Historial inmutable, sin sobrescritura) | ✅ Aprobado |
| **V5** | En `P2` (`directorio.php`), comparar afirmaciones verificadas contra afirmaciones con estado `Sugerido por PREVERIX` y registros `DEMO-`. | Cada registro muestra su estado exacto entre los 7 valores posibles, resalta visualmente `Sugerido por PREVERIX` y etiqueta todo dato sintético como `Simulado`. | `INV-5` e `INV-7` (Hechos vs hipótesis vs simulado) | ✅ Aprobado |

---

## Bloque E. Pendientes y mejoras identificadas para el Día 4 (MCP y Auditoría)

1. **Servidor MCP de solo lectura (`mcp-server/`):** Implementar las 4 herramientas MCP (`preverix_buscar_cargos`, `preverix_detalle_cargo`, `preverix_ver_matriz`, `preverix_auditar_vacios`) conectadas a `preverix_pmv` con usuario MySQL con permisos estrictos `SELECT` (`ADR-002`).
2. **Automatización de actualización de `matriz_cubrimiento`:** Recalcular dinámicamente los contadores y niveles de cubrimiento (`Vacío`, `Parcial`, `Cubierto`) de la tabla `matriz_cubrimiento` cada vez que se registre una nueva afirmación verificada en `P4`.
3. **Exportación de ficha ejecutiva:** Incorporar vista de impresión limpia para entregar el expediente de Minera Las Bambas y las acciones `R01` al equipo comercial antes de la primera RFQ.