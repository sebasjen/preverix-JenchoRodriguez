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