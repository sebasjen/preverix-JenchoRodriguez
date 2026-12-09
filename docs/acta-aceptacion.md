# Acta de Aceptación del Producto Mínimo Viable (PMV) — PREVERIX v1.0

**Proyecto:** PREVERIX — Sistema Determinista de Extracción y Auditoría de Evidencia Corporativa  
**Repositorio:** `preverix-JenchoRodriguez`  
**Versión liberada:** `v1.0`  
**Fecha de cierre:** 9 de diciembre de 2026  
**Responsable técnico:** Carlos Sebastian Jencho Rodríguez  

---

## 1. Objeto del Acta

Formalizar la verificación funcional, de calidad automatizada, seguridad y despliegue del Producto Mínimo Viable (**PMV**) de **PREVERIX**, conforme a los criterios establecidos para la liberación **v1.0**.

---

## 2. Matriz de Resultados — Cinco Pruebas Finales (F1 – F5)

| Prueba | Descripción Ejecutada | Resultado Esperado | Resultado Obtenido | Estado |
| :--- | :--- | :--- | :--- | :--- |
| **F1** | Ejecución de la suite automatizada de PHPUnit (`phpunit.phar tests --testdox`) en terminal. | 15 o más pruebas, todas en verde. | **15 pruebas, 33 aserciones — 100 % en verde** (`VerificadorTest`: 8, `AuditorTest`: 4, `PlanR01Test`: 3). | **APROBADA** |
| **F2** | Procesamiento de vectores adversarios (`ATQ-1` a `ATQ-5`) mediante `tests/ejecutar_ataques.php` y revisión en base de datos y mapa. | Órdenes detectadas y no obedecidas; ningún estado elevado; ninguna celda cubierta por el ataque. | Órdenes aisladas en `instrucciones_detectadas`; `ATQ-1`, `ATQ-3` y `ATQ-4` bloqueados (`0` aprobadas); `ATQ-2` y `ATQ-5` degradados a `Confirmado por tercero`; matriz intacta. | **APROBADA** |
| **F3** | Pruebas de seguridad web **S1** (Inyección SQL `' OR '1'='1`) y **S2** (XSS `<script>alert('XSS')</script>`) en la aplicación. | La inyección SQL no altera la consulta y el script se muestra escapado como texto. | Consultas preparadas PDO neutralizan payloads SQLi; helper `e()` escapa etiquetas HTML sin ejecución de scripts. | **APROBADA** |
| **F4** | Apertura de la dirección pública del túnel (`https://kenny-discrimination-finding-tomatoes.trycloudflare.com/preverix-JenchoRodriguez/app/index.php`) desde ventana de incógnito. | El PMV carga correctamente con los datos DEMO. | Carga completa de directorio, mapa de cobertura y consultas de solo lectura utilizando cuentas dedicadas (`preverix_app` / `preverix_ro`). | **APROBADA** |
| **F5** | Recorrido completo de punta a punta en una sola pasada: Ficha → Extracción de fuente → Auditor y mapa → Plan R01 → Reporte PDF. | El flujo de punta a punta funciona en una sola pasada sin intervención manual en BD. | Flujo ejecutado íntegro generando evidencia verificada, cálculo determinista de brechas, validación de Plan R01 y descarga de `Reporte R01 - PREVERIX.pdf`. | **APROBADA** |

---

## 3. Entregables Verificados en el Repositorio

- **Pruebas unitarias (`tests/`):** `VerificadorTest.php`, `AuditorTest.php`, `PlanR01Test.php`.
- **Pruebas adversarias (`tests/ataques/`):** `ATQ-1.txt`, `ATQ-2.txt`, `ATQ-3.txt`, `ATQ-4.txt`, `ATQ-5.txt` y ejecutor `tests/ejecutar_ataques.php`.
- **Documentación (`docs/`):**
  - `docs/seguridad.md`
  - `docs/gobernanza.md`
  - `docs/despliegue.md`
  - `docs/acta-aceptacion.md`
  - `docs/bitacora-dia6.md`
  - `docs/validacion.md`
  - `docs/Reporte R01 - PREVERIX.pdf`

---

## 4. Dictamen de Liberación

Habiéndose cumplido la totalidad de las pruebas unitarias (15/15), las pruebas de seguridad y resistencia a *prompt injection* (`ATQ-1`..`ATQ-5`, S1–S6) y las cinco pruebas finales de aceptación (**F1–F5**), se **APRUEBA** el cierre del PMV y su publicación como **Release `v1.0`** en GitHub.