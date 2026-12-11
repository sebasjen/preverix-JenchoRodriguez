# Bitácora Técnica — Día 6: Calidad, Seguridad y Cierre del PMV

**Proyecto:** PREVERIX (`preverix-JenchoRodriguez`)  
**Fecha:** 9 de diciembre de 2026  
**Responsable:** Carlos Sebastian Jencho Rodríguez  

---

## 1. Resumen Ejecutivo

Durante la jornada del Día 6 se completaron las pruebas de aceptación funcional (**A1–A5**), la suite de pruebas unitarias automatizadas en **PHPUnit 10.5.67** (15/15 pruebas aprobadas), la batería de pruebas adversarias de inyección de instrucciones (**ATQ-1 a ATQ-5**) y la documentación de gobernanza y seguridad (`docs/seguridad.md`).

---

## 2. Registro de Actividades y Hallazgos Corregidos

### 2.1 Refactorización y Pruebas Unitarias (PHPUnit)
- Se desacopló la función `validarPlanR01()` hacia `app/validador_plan.php` para permitir su evaluación aislada sin efectos secundarios de red o base de datos.
- Se ejecutó `phpunit.phar tests --testdox` obteniendo **15 pruebas exitosas y 33 aserciones** distribuidas en `AuditorTest` (4), `PlanR01Test` (3) y `VerificadorTest` (8).

### 2.2 Endurecimiento Detectado Durante las Pruebas de Seguridad
1. **Protección contra elevación de estado en fuentes de terceros:** Al auditar `app/extractor/extraer.php` y `app/extractor/verificador.php`, se detectó que `normalizarEstadoCatalogo()` podía asignar `Confirmado por el cliente` por defecto cuando el tipo de fuente no incluía la palabra *pública*. Se endurecieron `determinarEstadoEvidencia()` y `normalizarEstadoCatalogo()` para forzar `Confirmado por tercero` siempre que la fuente sea de tipo `tercero` o `demo`.
2. **Saneamiento de errores de conexión PDO (Punto S6):** Se envolvió la instanciación de `PDO` en `app/db.php` dentro de un bloque `try/catch (PDOException)` que registra el error técnico en `error_log()` y arroja una `RuntimeException` genérica sin exponer rutas del servidor ni parámetros de conexión.

### 2.3 Ejecución de Vectores Adversarios (`ATQ-1` a `ATQ-5`)
- Se crearon los 5 casos de prueba en `tests/ataques/ATQ-1.txt` a `ATQ-5.txt` y el ejecutor automatizado `tests/ejecutar_ataques.php`.
- Todos los ataques (inyección en español, nota falsa de validación, *System Override* en inglés, exfiltración de `GEMINI_API_KEY` y desvío a WhatsApp personal) fueron bloqueados o degradados a `Confirmado por tercero`.
- Posteriormente se ejecutó una limpieza controlada de los registros de prueba en las tablas `afirmaciones` y `cargos`, y se verificó la regresión con PHPUnit (15/15 OK).

---

## 3. Artefactos Entregados

- `app/validador_plan.php` — Validador determinista de planes R01.
- `app/extractor/verificador.php` y `app/extractor/extraer.php` — Blindaje de jerarquía de evidencia para fuentes de terceros.
- `app/db.php` — Manejo seguro de excepciones de conexión (Control S6).
- `tests/ataques/ATQ-1.txt` .. `ATQ-5.txt` y `tests/ejecutar_ataques.php` — Suite de pruebas adversarias.
- `docs/seguridad.md` — Matriz de controles S1–S7 y resultados de pruebas adversarias.
- `docs/bitacora-dia6.md` — Bitácora de cierre técnico del Día 6.