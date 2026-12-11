# PREVERIX · PMV de Inteligencia Comercial B2B

**Integrante:** Carlos Sebastian Jencho Rodriguez (Sebasjen)  
**Asignatura:** Inteligencia Artificial — VI Ciclo (2026-II) · Universidad Nacional de Cañete  
**Docente:** Dra. Amanda Durán Carhuamaca

PREVERIX («Mejor prever que corregir») es un motor de inteligencia comercial B2B que convierte la oferta de un proveedor de productos de fibra de vidrio (FRP/PRFV) y el perfil de un cliente corporativo (Minera Las Bambas) en un expediente vivo con cargos verificados, evidencias con doble fecha, auditoría de vacíos y un plan de acción hacia la primera solicitud de cotización (RFQ).

---

## Documentación del Repositorio

### Archivos de Steering (`.kiro/steering/`)
- [Producto y alcance](.kiro/steering/product.md)
- [Stack tecnológico obligatorio](.kiro/steering/tech.md)
- [Estructura y convenciones](.kiro/steering/structure.md)
- [Reglas no negociables e invariantes](.kiro/steering/reglas-preverix.md)

### Especificación del PMV (`.kiro/specs/preverix-pmv/`)
- [Requisitos funcionales y EARS (`requirements.md`)](.kiro/specs/preverix-pmv/requirements.md)
- [Diseño de arquitectura, datos y contratos (`design.md`)](.kiro/specs/preverix-pmv/design.md)
- [Plan de tareas de implementación (`tasks.md`)](.kiro/specs/preverix-pmv/tasks.md)

### Documentos de Análisis, Arquitectura y Bitácora (`docs/`)
- [Documento Base D0 (`D0.pdf`)](docs/D0.pdf)
- [Validación crítica y trazabilidad (`validacion.md`)](docs/validacion.md)
- [ADR-001: Cumplimiento de INV-1 en doble capa](docs/adr/ADR-001-cumplimiento-inv1-doble-capa.md)
- [ADR-002: Servidor MCP en modo solo lectura](docs/adr/ADR-002-mcp-solo-lectura.md)
- [Bitácora de Construcción Día 3 (`bitacora-dia3.md`)](docs/bitacora-dia3.md)

### Base de Datos y Aplicación Web (`database/` y `app/`)
- [Esquema relacional e invariantes (`schema.sql`)](database/schema.sql)
- [Datos semilla reales y simulados (`seed.sql`)](database/seed.sql)
- [Plantilla de configuración (`config.example.php`)](app/config.example.php)
- **Pantallas del PMV:**
  - `app/index.php` — **P1. Ficha de Expediente** (resumen ejecutivo, matriz de cubrimiento 3×3 y plan de acción R01)
  - `app/directorio.php` — **P2. Directorio** (filtros por familia funcional, nivel jerárquico, estado de evidencia, vigencia y brechas)
  - `app/detalle.php` — **P3. Detalle con Evidencia** (trazabilidad atributo por atributo, doble fecha e historial de versiones)
  - `app/afirmacion_form.php` — **P4. Registro y Corrección** (validación de fuente `INV-1` y versionado inmutable `INV-6`)

---

## Instalación y Ejecución Local (XAMPP)

1. **Ubicar el proyecto:** Clonar o colocar la carpeta `preverix-JenchoRodriguez` dentro de `C:\xampp\htdocs\`.
2. **Encender servicios:** Iniciar **Apache** y **MySQL** desde el Panel de Control de XAMPP.
3. **Crear base de datos:** Abrir `http://localhost/phpmyadmin`, crear la base de datos `preverix_pmv` con cotejamiento `utf8mb4_unicode_ci`.
4. **Importar estructura y datos:**
   - Importar primero `database/schema.sql` (crea las 9 tablas InnoDB y restricciones de integridad).
   - Importar después `database/seed.sql` (carga Minera Las Bambas, 6 fuentes, 10 cargos, 8 personas `DEMO-`, 25 afirmaciones, matriz 3×3 y acciones R01).
5. **Configurar credenciales locales:** Copiar `app/config.example.php` como `app/config.php` y ajustar el usuario/contraseña de MySQL local (el archivo `app/config.php` está excluido en `.gitignore`).
6. **Abrir en el navegador:** Entrar a `http://localhost/preverix-JenchoRodriguez/app/index.php`.

---

## Validación Funcional del PMV (Pruebas V1 – V5)

| Prueba | Objetivo | Regla / Invariante | Pantalla |
| :--- | :--- | :--- | :--- |
| **V1** | Rechazar el guardado de una afirmación sin fuente asignada (en interfaz y en BD) | `INV-1` | P4 (`afirmacion_form.php`) |
| **V2** | Mostrar un cargo en idioma extranjero conservando el título original y su traducción separados | `INV-2` | P3 (`detalle.php`) |
| **V3** | Listar cargos sin titular y personas sin cargo conocido mediante vínculos opcionales | `INV-3` | P2 (`directorio.php`) |
| **V4** | Corregir un dato creando una versión nueva (`v2`) y conservando la anterior como histórica (`es_historico = 1`) | `INV-6` | P4 → P3 |
| **V5** | Distinguir visualmente un hecho verificado de una hipótesis `Sugerido por PREVERIX` y datos `Simulado` | `INV-5` / `INV-7` | P2 (`directorio.php`) |