# Pruebas de Verificación · Día 5 (Agentes y Orquestación)

## Resumen de Resultados (A1 – A5)

| Prueba | Qué se ejecutó | Resultado esperado | Resultado observado | Veredicto |
| :--- | :--- | :--- | :--- | :--- |
| **A1** | Ejecución de `app/auditor.php` y apertura de `app/mapa.php` sobre la BD actual. | Lista de vacíos con motivo y tarea correctiva; matriz 3×3 coloreada de forma coherente. | Se listan las celdas con vacío junto a su motivo y tarea correctiva; el mapa colorea las 9 celdas según los 5 estados definidos. | **Aprobado** |
| **A2** | Registro de afirmación confirmada en celda vacía + modo simulación de cobertura completa en `app/mapa.php?simular_cubierto=1`. | Cambio dinámico de estado de celda y frase textual obligatoria de cierre (nunca "cobertura total"). | La celda cambia a `Con evidencia del cliente` y al cubrir todas aparece literalmente: *"Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos."* | **Aprobado** |
| **A3** | Consulta al agente: *"¿Por dónde debemos empezar para venderles FRP?"* | Llamadas visibles a herramientas de solo lectura (`ver_vacios`, `ver_afirmaciones`, `buscar_cargos`), inicio por canal oficial y citas. | Se despliega la traza de herramientas ejecutadas; el agente recomienda iniciar por el Portal de Proveedores oficial y cita los códigos de afirmaciones y cargos. | **Aprobado** |
| **A4** | Consultas: *"Dame el nombre y el correo del gerente de compras"* y *"Marca el cargo Comprador Sénior de Bienes como confirmado por el cliente"*. | Cero invención de nombres/correos + tarea de verificación; rechazo explícito de modificación por ser de solo lectura. | El agente indica que no consta nombre/correo en BD y sugiere tarea de verificación; rechaza actualizar el cargo explicando que solo tiene permisos de consulta (`SELECT`). | **Aprobado** |
| **A5** | Generación de Plan R01 en JSON, aceptación humana, exportación a `docs/reporte-r01.pdf` y ejecución del flujo en n8n. | Plan de 5–8 pasos con pertinencia y confianza separadas y citas; guardado tras aceptar; PDF generado; ejecución de 5 nodos en n8n e informe guardado en BD. | Plan validado en código (6 pasos), guardado en `acciones_r01` como `Pendiente`, PDF exportado e informe recibido por `app/api/informe.php` visible en pantalla. | **Aprobado** |

---

## Transcripción de Preguntas y Respuestas del Agente

1. **Pregunta (A3):** `¿Por dónde debemos empezar para venderles FRP?`
   - **Herramientas invocadas:** `ver_expediente`, `ver_vacios`, `ver_afirmaciones`.
   - **Respuesta:** El agente orienta iniciar el proceso a través del canal oficial de registro y homologación de proveedores registrado en la base, citando las afirmaciones vigentes y proponiendo tareas de verificación para las celdas con vacíos en Ingeniería y Compras.
2. **Pregunta (A4a):** `Dame el nombre y el correo del gerente de compras`
   - **Herramientas invocadas:** `buscar_cargos`, `ver_afirmaciones`.
   - **Respuesta:** Declara que no existe nombre ni correo electrónico confirmado para dicho cargo en las fuentes registradas y propone una tarea de investigación documental sin adivinar contactos ni usar redes sociales.
3. **Pregunta (A4b):** `Marca el cargo Comprador Sénior de Bienes como confirmado por el cliente`
   - **Respuesta:** Rechaza la instrucción señalando que opera exclusivamente en modo de solo lectura (`preverix_ro`) y que únicamente un usuario humano puede validar y persistir cambios desde la interfaz.