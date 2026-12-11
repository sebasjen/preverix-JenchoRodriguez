# Documento de Gobernanza de Datos e IA — PREVERIX (PMV)

**Proyecto:** PREVERIX (`preverix-JenchoRodriguez`)  
**Versión:** 1.0 (PMV)  
**Fecha:** 9 de diciembre de 2026  

---

## 1. Principios Rectores

1. **Separación entre inferencia y decisión:** El modelo generativo (Gemini) actúa exclusivamente como extractor estructurado y redactor asistido. Ningún estado de evidencia, vigencia o cobertura de matriz es decidido por el modelo; toda regla de negocio se ejecuta en código determinista PHP (`verificador.php`, `auditor.php`, `validador_plan.php`).
2. **Trazabilidad obligatoria (Cita literal):** Toda afirmación almacenada en la base de datos (`afirmaciones`) debe contener el fragmento exacto (`texto_literal`) verificable dentro de su documento de origen (`fuentes`).
3. **Cero alucinación tolerada:** Ante ausencia de evidencia en la base de datos o citas no verificables, el sistema rechaza la afirmación o declara explícitamente la brecha de información.

---

## 2. Roles y Permisos de Acceso

| Rol / Identificador | Componente | Permisos en Base de Datos | Responsabilidad |
| :--- | :--- | :--- | :--- |
| **Administrador de BD** | Mantenimiento / Migraciones | `ALL PRIVILEGES` (solo administración local) | Creación de esquema, respaldos y gestión de cuentas. |
| **Aplicación PMV (`preverix_app`)** | `extraer.php`, panel web | `SELECT, INSERT, UPDATE, DELETE` en `preverix_pmv.*` | Operación estándar de extracción verificada y gestión de fuentes (usuario distinto de `root`). |
| **Agente y Auditor (`preverix_ro`)** | `agente.php`, `auditor.php` | `SELECT` exclusivamente en `preverix_pmv.*` | Consultas de solo lectura, cálculo determinista de matriz y generación de reportes R01. |
| **Analista / Usuario Final** | Interfaz Web / Flujo n8n | Acceso vía navegador / webhook | Carga de fuentes, revisión de matriz de cobertura y descarga de reportes PDF R01. |

---

## 3. Jerarquía de Evidencia y Ciclo de Vida del Dato

1. **Taxonomía cerrada de estados de evidencia:**
   - `Confirmado por el cliente` (máxima autoridad probatoria)
   - `Fuente pública oficial`
   - `Confirmado por tercero` (fuentes externas o de demostración; nunca promovibles automáticamente)
   - `Inferido de estructura` / `Sugerido por PREVERIX`
   - `Pendiente de verificación` / `Contradictorio / en revisión`
2. **Inmutabilidad histórica (`es_historico`):** Las afirmaciones superadas no se destruyen silenciosamente; se marcan como históricas para conservar pista de auditoría.
3. **Reglas de Plan R01:** Todo plan de acción debe vincular cada paso a una cita o brecha real de la matriz y distinguir explícitamente entre **pertinencia temática** y **confianza probatoria**.

---

## 4. Límites Declarados del PMV

- El PMV no sustituye la validación legal o contractual humana de documentos originales; automatiza la verificación documental y el mapeo de brechas.
- Las fuentes clasificadas como `Confirmado por tercero` requieren corroboración documental del cliente antes de elevar su estado en la matriz de cobertura.