# ADR-001: Cumplimiento del invariante INV-1 en doble capa (Aplicación y Base de Datos)

## Contexto
El invariante INV-1 establece que «una afirmación sin fuente no se guarda». En PREVERIX, el Extractor con IA (Gemini API) procesa textos públicos de Minera Las Bambas y devuelve afirmaciones atómicas en JSON. Si el modelo alucina un dato o emite una afirmación sin respaldo documental, el sistema debe impedir su persistencia sin depender únicamente de la buena voluntad del prompt.

## Decisión
Se implementa la validación de INV-1 en **doble capa**:
1. **Capa de aplicación (API PHP):** Antes de ejecutar cualquier `INSERT` en la tabla `afirmaciones`, el endpoint verifica que existan `fuente_id` válido, URL o documento origen y un fragmento textual literal no vacío; de lo contrario, rechaza la petición con código HTTP `422` y registra el incidente en un log de auditoría.
2. **Capa de base de datos (MySQL):** La columna `fuente_id` en la tabla `afirmaciones` se define como `INT NOT NULL` con restricción de clave foránea `FOREIGN KEY (fuente_id) REFERENCES fuentes(id) ON DELETE RESTRICT`.

## Alternativas descartadas
- **Validar solo en el prompt de Gemini:** Descartado porque los modelos de lenguaje son probabilísticos y pueden omitir campos ante textos ambiguos o intentos de *prompt injection*.
- **Validar solo en PHP sin restricción `NOT NULL` en MySQL:** Descartado porque un error en un script futuro o una carga directa podría dejar afirmaciones huérfanas sin fuente.

## Consecuencias
- **Positivas:** Garantía determinista de integridad referencial y trazabilidad total; cualquier intento de guardar datos sin fuente deja rastro en los logs de rechazo.
- **Negativas:** Obliga a registrar primero la fila en `fuentes` (con `fecha_consulta` obligatoria) antes de poder insertar sus afirmaciones asociadas, añadiendo un paso transaccional en el flujo de guardado.
