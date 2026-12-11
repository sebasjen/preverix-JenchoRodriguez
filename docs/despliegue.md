# Documento de Despliegue — PREVERIX (PMV)

**Proyecto:** PREVERIX (`preverix-JenchoRodriguez`)  
**Versión:** v1.0 (PMV)  
**Fecha:** 9 de diciembre de 2026  

---

## 1. Arquitectura y Opción de Despliegue Seleccionada

- **Opción elegida:** **Opción 2 (Contingencia — XAMPP local expuesto mediante túnel HTTPS público con Cloudflare Tunnel)** con la base de datos DEMO `preverix_pmv` cargada desde el Día 3.
- **Dirección pública de prueba:** `https://kenny-discrimination-finding-tomatoes.trycloudflare.com/preverix-JenchoRodriguez/app/index.php` (túnel efímero `trycloudflare.com`, nodo `lim02`).
- **Componentes locales declarados:** El servidor MCP / herramientas de extracción en PHP (`app/extractor/`) y el flujo de orquestación en n8n se ejecutan conectados al entorno local durante la demostración.

---

## 2. Seguridad de Configuración y Base de Datos en Despliegue

1. **Aislamiento de secretos:** La clave `GEMINI_API_KEY` y las credenciales de conexión residen exclusivamente en `app/config.php` (excluido del repositorio mediante `.gitignore`; se distribuye `app/config.example.php` como plantilla).
2. **Usuarios de base de datos distintos de `root`:**
   - `preverix_app@localhost`: cuenta operativa del PMV con permisos restringidos (`SELECT, INSERT, UPDATE, DELETE` únicamente sobre `preverix_pmv.*`).
   - `preverix_ro@localhost`: cuenta de solo lectura (`SELECT` exclusivamente) utilizada por el agente de consulta y el auditor determinista (`app/agente.php`, `app/auditor.php`).

---

## 3. Pasos Seguidos para el Despliegue

1. Verificación de servicios **Apache** y **MySQL** en XAMPP y carga de la base de datos `preverix_pmv` con los datos DEMO.
2. Creación de las cuentas dedicadas `preverix_app` y `preverix_ro` en MySQL y actualización de `app/config.php`.
3. Ejecución del túnel público HTTPS mediante `cloudflared.exe tunnel --url http://localhost`.
4. Validación de acceso externo desde una ventana de incógnito (`Prueba F4`), comprobando la carga íntegra del directorio, el mapa de cobertura y los reportes R01.

---

## 4. Problemas Encontrados y Resoluciones

| Problema Detectado | Causa | Resolución Aplicada |
| :--- | :--- | :--- |
| URL efímera de `trycloudflare.com` cambia al reiniciar `cloudflared.exe`. | Los túneles rápidos sin cuenta asignan un subdominio aleatorio por sesión. | Se documenta el comando exacto de arranque en `despliegue.md` y se levanta el túnel activo al inicio de la demostración. |
| Exposición potencial de detalles de conexión PDO si MySQL está detenido. | `getPDO()` en `app/db.php` no capturaba `PDOException` inicialmente. | Se envolvió la conexión en `try/catch` registrando el detalle en `error_log()` y mostrando un mensaje genérico al usuario (Control S6). |
| Elevación accidental de estado en fuentes de terceros/demo. | `normalizarEstadoCatalogo()` asignaba `Confirmado por el cliente` por defecto si no detectaba la palabra *pública*. | Se endurecieron `verificador.php` y `extraer.php` para forzar `Confirmado por tercero` en fuentes de terceros o prueba. |