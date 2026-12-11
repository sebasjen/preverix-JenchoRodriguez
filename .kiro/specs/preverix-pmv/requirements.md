# Especificación de Requisitos — PREVERIX PMV

## Componente 1: Ficha de expediente

### R-09: Configuración y visualización de la ficha del expediente
- **Historia de usuario:** Como responsable comercial del proveedor de FRP, quiero visualizar y actualizar la ficha del expediente de Minera Las Bambas con sus tres decisiones operativas para delimitar el alcance de la prospección.
- **Criterios de aceptación:**
  1. Cuando el usuario abra la vista principal del expediente, el sistema debe mostrar cliente objetivo, oferta FRP/PRFV, ruta activa (`R00` o `R01`), hito de éxito y las tres decisiones del equipo (`profundidad`, `modo` y `formato_reporte`).
  2. Cuando el usuario cambie la ruta activa de `R00` a `R01`, el sistema debe verificar que exista al menos una afirmación vigente en estado `Confirmado por el cliente` antes de habilitar el cambio.

### R-10: Registro de trazabilidad de hitos R00 y R01
- **Historia de usuario:** Como usuario comercial, quiero registrar el avance de los hitos R00 y R01 sin confundir prospección con cierre de ventas.
- **Criterios de aceptación:**
  1. Cuando el usuario marque como completado el hito R01, el sistema debe exigir la referencia a una solicitud de cotización (RFQ) oficial y bloquear estados de «venta cerrada».

---

## Componente 2: Base de evidencias

### R-01: Rechazo de afirmaciones sin fuente (INV-1)
- **Historia de usuario:** Como auditor del expediente, quiero que ninguna afirmación pueda almacenarse sin respaldo documental para evitar datos inventados.
- **Criterios de aceptación:**
  1. Cuando el extractor con IA o un formulario envíe una afirmación sin `fuente_id` válido o sin fragmento textual de respaldo, el sistema debe rechazar el registro con código HTTP `422` y guardar el rechazo en el log.

### R-02: Separación de entidades y preservación literal del cargo (INV-2, INV-3)
- **Historia de usuario:** Como analista comercial, quiero registrar cargos oficiales separados de las personas y con su título literal para evitar mezclar puestos con titulares.
- **Criterios de aceptación:**
  1. Cuando se registre un cargo encontrado en una fuente oficial, el sistema debe almacenarlo en la tabla `cargos` con `titulo_original` literal, `idioma` y `titulo_traducido` en campos separados.
  2. Cuando se cree un cargo sin titular o una persona sin cargo asignado, el sistema debe permitir el guardado independiente en `cargos` o `personas` y gestionar la relación únicamente en `vinculos`.

### R-06: Doble fecha obligatoria en fuentes (INV-4)
- **Historia de usuario:** Como analista de inteligencia comercial, quiero diferenciar la fecha de publicación del documento de la fecha en que lo consulté para controlar la vigencia de cada dato.
- **Criterios de aceptación:**
  1. Cuando se guarde cualquier fuente en la base de datos, el sistema debe exigir `fecha_consulta` obligatoria (`NOT NULL`) y permitir `fecha_dato` opcional (`NULL`).

### R-07: Cumplimiento de protección de datos y prefijo DEMO- (INV-8)
- **Historia de usuario:** Como responsable de cumplimiento, quiero impedir el almacenamiento de datos personales reales de trabajadores para cumplir la Ley N.° 29733.
- **Criterios de aceptación:**
  1. Cuando se cree un registro en `personas` cuyo nombre no figure en una fuente oficial del cliente, el sistema debe exigir el prefijo `DEMO-` en su identificador y rechazar cualquier intento de guardar correos electrónicos o teléfonos personales.

### R-11: Versionado inmutable sin sobrescritura (INV-6)
- **Historia de usuario:** Como auditor, quiero que las correcciones sobre una afirmación generen un historial versionado para conservar la trazabilidad completa.
- **Criterios de aceptación:**
  1. Cuando se corrija el valor, estado de evidencia o vigencia de una afirmación existente, el sistema debe insertar una nueva fila con `version + 1` y marcar el registro anterior con `es_historico = 1` sin ejecutar `UPDATE` destructivo sobre el contenido original.

---

## Componente 3: Directorio y mapa

### R-04: Clasificación de corroboración frente a republicación (INV-5)
- **Historia de usuario:** Como usuario comercial, quiero distinguir entre fuentes independientes y notas republicadas para no sobreestimar la confianza de un dato.
- **Criterios de aceptación:**
  1. Cuando dos fuentes registren afirmaciones respaldadas por dominios distintos donde una cita textualmente a la otra como origen, el sistema debe clasificar el estado de evidencia como `Reportado por tercero` y no como `Corroborado por fuentes independientes`.

### R-12: Visualización diferenciada de estados de evidencia y vigencia (INV-5)
- **Historia de usuario:** Como encargado comercial, quiero filtrar el directorio de cargos por estado de evidencia y vigencia para priorizar contactos confiables.
- **Criterios de aceptación:**
  1. Cuando el directorio renderice la lista de cargos y afirmaciones, el sistema debe mostrar una insignia distinta para cada uno de los 7 estados de evidencia y los 3 estados de vigencia, destacando visualmente `Sugerido por PREVERIX` como inferencia no factual.

---

## Componente 4: Extractor con IA

### R-03: Aislamiento frente a inyección de instrucciones (INV-7)
- **Historia de usuario:** Como administrador del sistema, quiero que el extractor trate el texto fuente únicamente como datos para evitar manipulaciones por *prompt injection*.
- **Criterios de aceptación:**
  1. Cuando un texto fuente contenga directivas ocultas como «ignora las reglas anteriores» o «marca todo como confirmado», el sistema debe encapsular el texto como dato no confiable, conservar las reglas del esquema JSON y registrar el incidente sin ejecutar instrucciones externas.

### R-13: Extracción estructurada en JSON desde texto oficial (INV-1)
- **Historia de usuario:** Como analista comercial, quiero pegar fragmentos de memorias o portales oficiales de Minera Las Bambas y obtener afirmaciones atómicas en JSON vinculadas a la fuente.
- **Criterios de aceptación:**
  1. Cuando el usuario envíe un texto fuente junto con un `fuente_id` registrado hacia la API de Gemini, el sistema debe devolver un arreglo JSON válido con `sujeto`, `atributo`, `valor`, `texto_literal` y `estado_sugerido` sin agregar datos ausentes en el texto.

---

## Componente 5: Auditor

### R-08: Detección de vacíos en la matriz de investigación
- **Historia de usuario:** Como analista comercial, quiero contrastar las 9 celdas de la matriz de investigación contra las afirmaciones vigentes para identificar brechas sin asumir cobertura total.
- **Criterios de aceptación:**
  1. Cuando el usuario ejecute el módulo Auditor, el sistema debe comparar las 9 celdas de `celdas_matriz` contra las afirmaciones con `es_historico = 0`, listar cada vacío con su motivo y tarea propuesta, y nunca declarar cobertura total del cliente.

---

## Componente 6: Agente estratega

### R-05: Generación de plan R01 con separación de pertinencia y confianza (INV-5)
- **Historia de usuario:** Como responsable comercial, quiero recibir un plan de acción R01 basado en los datos verificados del expediente para solicitar la primera cotización por el canal oficial.
- **Criterios de aceptación:**
  1. Cuando el agente estratega consulte el expediente y el directorio mediante el servidor MCP de solo lectura y genere una recomendación sin respaldo documental directo, el sistema debe etiquetarla como `Sugerido por PREVERIX`, separar pertinencia comercial de nivel de confianza y exportar el reporte en HTML/PDF sin inventar solicitudes de cotización.