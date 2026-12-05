# Validación Crítica y Trazabilidad — PREVERIX PMV

## A. Del D0 a la especificación

| # | Requisito original en D0 | Identificador en `requirements.md` | Estado de incorporación |
| :--- | :--- | :--- | :--- |
| **1** | Regla 2.5 (No inventar): Rechazar afirmación sin URL/documento o cita textual con HTTP 422. | **R-01** | Incorporado con validación en PHP y restricción `NOT NULL` en MySQL. |
| **2** | Regla 2.5 (Entidades separadas): Guardar cargo literal en `cargos` separado de `personas` y `sedes`. | **R-02** | Incorporado y ampliado con campos separados para `idioma` y `titulo_traducido` (INV-2). |
| **3** | Regla 2.5 (Prompt injection): Tratar directivas ocultas en textos fuente como texto plano. | **R-03** | Incorporado con aislamiento XML/JSON y registro de incidentes (INV-7). |
| **4** | Evidencia (2.6): Clasificar fuentes que citan a otra como `Reportado por tercero`. | **R-04** | Incorporado en las reglas de clasificación del Directorio (INV-5). |
| **5** | Evidencia (2.6): Etiquetar recomendaciones sin respaldo directo como `Sugerido por PREVERIX`. | **R-05** | Incorporado en el contrato de salida del Agente Estratega (INV-5). |
| **6** | Vigencia (2.6): Exigir `fecha_dato` y `fecha_consulta` independientes. | **R-06** | Ajustado según INV-4: `fecha_consulta` obligatoria (`NOT NULL`) y `fecha_dato` opcional (`NULL`). |
| **7** | Regla de datos (2.8): Exigir prefijo `DEMO-` y bloquear correos o teléfonos personales. | **R-07** | Incorporado eliminando columnas de contacto personal en `personas` (INV-8). |
| **8** | Libre (Auditoría): Comparar las 9 celdas de la matriz contra afirmaciones vigentes y listar vacíos. | **R-08** | Incorporado prohibiendo declarar cobertura total (INV-3 / Regla 5). |

---

## B. Trazabilidad de invariantes

| Invariante | Requisito que lo cubre (`requirements.md`) | Elemento concreto en `design.md` |
| :--- | :--- | :--- |
| **INV-1** (Afirmación sin fuente no se guarda) | **R-01**, **R-13** | Tabla `afirmaciones` columna `fuente_id INT NOT NULL` (FK a `fuentes.id`) y validación HTTP 422 en `api/extractor.php`. |
| **INV-2** (Título literal; idioma y traducción separados) | **R-02** | Tabla `cargos` con columnas independientes `titulo_original`, `idioma` y `titulo_traducido`. |
| **INV-3** (Cargo, persona y vínculo separados) | **R-02**, **R-08** | Entidades independientes `cargos`, `personas` y `vinculos` (con `cargo_id` opcional `NULL`). |
| **INV-4** (`fecha_consulta` obligatoria y `fecha_dato` opcional) | **R-06** | Tabla `fuentes` con `fecha_consulta DATETIME NOT NULL` y `fecha_dato DATE NULL`. |
| **INV-5** (7 estados evidencia, 3 vigencia; sugerido distinto de hecho) | **R-04**, **R-05**, **R-12** | Tabla `afirmaciones` (`estado_evidencia`, `vigencia`) y campo `etiqueta_origen` en `acciones`. |
| **INV-6** (Corrección crea nueva versión sin sobrescribir) | **R-11** | Tabla `afirmaciones` con columnas `version INT` y `es_historico TINYINT` para mantener historial inmutable. |
| **INV-7** (Texto fuente tratado como dato, no instrucciones) | **R-03** | Contrato del `Extractor con IA` (sección 5.3) con delimitadores `<fuente_no_confiable>` y campo `incidente_inyeccion`. |
| **INV-8** (Persona simulada con `DEMO-`; sin correo ni teléfono) | **R-07** | Tabla `personas` con restricción de prefijo `DEMO-` en `codigo_persona` y ausencia total de columnas de email/teléfono. |

---

## C. Cinco correcciones realizadas a la generación de IA

| # | Qué generó inicialmente la herramienta | Por qué era incorrecto o insuficiente para el caso | Cómo quedó corregido |
| :--- | :--- | :--- | :--- |
| **1** | Propuso usar **React + Node.js + PostgreSQL** en el diagrama de contenedores de `design.md`. | Incumplía el stack obligatorio de `tech.md` (PHP 8, MySQL sobre XAMPP y HTML/CSS/JS nativo sin frameworks). | Se regeneró el diagrama C4 de contenedores fijando **PHP 8 + Vanilla JS + MySQL (XAMPP) + Python MCP + n8n**. |
| **2** | Incluyó columnas `correo_corporativo` y `telefono` en la tabla `personas` y un campo de texto `cargo_actual`. | Violaba los invariantes **INV-3** (cargo y persona separados) e **INV-8** (prohibición de campos de correo/teléfono personal por Ley N.° 29733). | Se eliminaron los campos de contacto y cargo de `personas`, exigiendo `DEMO-` y moviendo la relación a la tabla `vinculos`. |
| **3** | En la tabla `fuentes`, marcó `fecha_dato` como `NOT NULL` obligatoria. | Incumplía **INV-4**, ya que muchos documentos públicos consultados no indican fecha de publicación, por lo que `fecha_dato` debe ser opcional. | Se dejó `fecha_consulta` como `NOT NULL` obligatoria y `fecha_dato` como `DATE NULL` opcional (`R-06`). |
| **4** | Añadió un requisito funcional para que el Agente Estratega envíe correos electrónicos de presentación automáticamente a los compradores. | El envío automático de correos está explícitamente fuera del alcance del reto (sección C del D0 y sección 2.7 del Documento 1). | Se eliminó el envío de correos y se limitó el Agente Estratega a proponer el plan R01 y exportar el reporte HTML/PDF (`R-05`). |
| **5** | En `cargos`, guardaba un único campo `nombre_cargo` sin distinguir idioma original ni traducción. | Incumplía **INV-2**, que exige conservar el título literal de la fuente y separar idioma y traducción (búsquedas en español e inglés). | Se dividió en tres columnas obligatorias en `cargos`: `titulo_original`, `idioma` y `titulo_traducido` (`R-02`). |

---

## D. Registro de uso de IA

- **Herramientas utilizadas:** Visual Studio Code (agente de código en contingencia oficial según Sección 8 del Documento 2) y Google Gemini para revisión de consistencia de invariantes y diagramas Mermaid.
- **Prompt principal utilizado (en texto literal):**
  > `Crea la especificación «preverix-pmv» siguiendo los archivos de steering en .kiro/steering/. El producto es un motor de inteligencia comercial B2B llamado PREVERIX que ayuda a un proveedor de rejillas, plataformas y tuberías de fibra de vidrio (FRP/PRFV) a ingresar por primera vez a Minera Las Bambas (Perú), mapeando cargos oficiales con evidencia verificable hasta conseguir su primera solicitud de cotización (RFQ). Alcance: únicamente estos seis componentes: 1) Ficha de expediente, 2) Base de evidencias, 3) Directorio y mapa, 4) Extractor con IA, 5) Auditor y 6) Agente estratega. Fuera de alcance: búsqueda automática masiva en internet, redes sociales (LinkedIn), generación o envío automático de correos, cuentas de varios clientes y pagos. Conserva los requisitos R-01 a R-08 del D0, agrega R-09 a R-13 en notación EARS en español, cubre los ocho invariantes INV-1 a INV-8 en requirements.md y design.md, incluye diagramas C4 y E-R de 9 entidades en Mermaid, ejemplos JSON y tabla de 5 pantallas. No propongas tecnologías distintas de las de tech.md.`