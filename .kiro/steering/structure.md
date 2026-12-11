# Estructura del Proyecto y Convenciones

## Organización de carpetas

```text
preverix-JenchoRodriguez/
├── README.md
├── .gitignore
├── .kiro/
│   ├── steering/              # Reglas de contexto para Kiro
│   └── specs/preverix-pmv/    # Especificación técnica (requisitos, diseño, tareas)
├── docs/                      # D0.pdf, validacion.md y ADRs
├── public/                    # Vistas PHP, hojas de estilo CSS y scripts JS (Día 3+)
├── api/                       # Endpoints REST en PHP (Día 3+)
├── mcp-server/                # Servidor MCP en Python de solo lectura (Día 4+)
└── sql/                       # Scripts DDL y datos semilla MySQL (Día 3+)
```

## Convenciones de nombres

* **Archivos PHP/JS/SQL:** `snake_case.php` (ej. `guardar_afirmacion.php`, `auditor_vacios.php`).
* **Tablas MySQL:** En español, plural y `snake_case` (`organizaciones`, `sedes`, `cargos`, `personas`, `vinculos`, `fuentes`, `afirmaciones`, `expedientes`, `celdas_matriz`, `acciones`).
* **Columnas MySQL:** `snake_case` con llaves primarias `id` (`INT AUTO_INCREMENT`) y extranjeras `<entidad_singular>_id` (ej. `fuente_id`, `cargo_id`).
* **Identificadores de requisitos:** `R-01` hasta `R-13`.
* **Identificadores de invariantes:** `INV-1` hasta `INV-8`.