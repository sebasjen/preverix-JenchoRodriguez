# Documento de Diseño Técnico — PREVERIX PMV

## 5.1 Arquitectura del Sistema (Diagramas C4 en Mermaid)

### Nivel 1: Diagrama de Contexto
```mermaid
flowchart LR
    usuario(["👤 Responsable Comercial<br/>(Proveedor FRP)"])
    preverix["🔷 Motor PREVERIX (PMV)<br/>Inteligencia Comercial B2B"]
    gemini["☁️ API de Google Gemini<br/>Extracción JSON y Estrategia"]
    fuentes["📄 Fuentes Públicas Oficiales<br/>Minera Las Bambas"]

    fuentes -->|"Lectura manual"| usuario
    usuario -->|"Registra fuentes y revisa plan R01<br/>(HTTPS / Navegador)"| preverix
    preverix <-->|"Textos delimitados y JSON<br/>(HTTPS / REST)"| gemini
```

### Nivel 2: Diagrama de Contenedores
```mermaid
flowchart TB
    usuario(["👤 Responsable Comercial"])

    subgraph XAMPP ["Entorno Local XAMPP & Automatización"]
        web["🌐 Aplicación Web PHP + Vanilla JS<br/>(PHP 8, HTML5, CSS3, JS)"]
        db[("🗄️ Base de Datos MySQL<br/>(10 tablas InnoDB)")]
        mcp["🔒 Servidor MCP Solo Lectura<br/>(Python SDK - SELECT)"]
        n8n["⚙️ Orquestador n8n<br/>(Webhooks HTTP)"]
    end

    gemini["☁️ API de Google Gemini<br/>(response_schema JSON)"]

    usuario -->|"HTTP"| web
    web -->|"PDO / SQL"| db
    web -->|"REST API"| gemini
    web -->|"Webhook POST"| n8n
    n8n -->|"MCP Read-Only"| mcp
    mcp -->|"SELECT únicamente"| db
    n8n -->|"REST API"| gemini
```

---

## 5.2 Modelo de Datos (Diagrama Entidad-Relación en Mermaid)

```mermaid
erDiagram
    ORGANIZACIONES ||--o{ SEDES : posee
    ORGANIZACIONES ||--o{ CARGOS : define
    ORGANIZACIONES ||--o{ EXPEDIENTES : es_cliente_de
    ORGANIZACIONES ||--o{ VINCULOS : agrupa
    SEDES ||--o{ CARGOS : ubica
    PERSONAS ||--o{ VINCULOS : participa
    CARGOS ||--o{ VINCULOS : ocupa
    FUENTES ||--o{ AFIRMACIONES : respalda
    EXPEDIENTES ||--o{ CELDAS_MATRIZ : planifica
    EXPEDIENTES ||--o{ ACCIONES : ejecuta
    CARGOS ||--o{ ACCIONES : dirige_a

    ORGANIZACIONES {
        int id PK
        varchar razon_social
        varchar nombre_comercial
        varchar alias_es "Alias en español"
        varchar alias_en "Alias en inglés"
        varchar dominio_oficial
    }

    SEDES {
        int id PK
        int organizacion_id FK
        varchar nombre_sede
        varchar ubicacion
    }

    CARGOS {
        int id PK
        int organizacion_id FK
        int sede_id FK "NULL permitido"
        varchar familia_funcional
        varchar nivel_jerarquico
        varchar titulo_original "Literal de la fuente (INV-2)"
        varchar idioma "es o en (INV-2)"
        varchar titulo_traducido "Traducción separada (INV-2)"
    }

    PERSONAS {
        int id PK
        varchar codigo_persona "Prefijo DEMO- obligatorio si es simulada (INV-8)"
        varchar nombre_mostrado "Sin campos de correo ni teléfono (INV-8)"
        tinyint es_simulada
    }

    VINCULOS {
        int id PK
        int persona_id FK
        int organizacion_id FK
        int cargo_id FK "Opcional NULL (INV-3)"
        date fecha_inicio "Opcional NULL"
        date fecha_fin "Opcional NULL"
    }

    FUENTES {
        int id PK
        varchar tipo_fuente
        text url_o_documento
        varchar autor
        varchar seccion
        date fecha_dato "Opcional NULL (INV-4)"
        datetime fecha_consulta "Obligatoria NOT NULL (INV-4)"
    }

    AFIRMACIONES {
        int id PK
        int fuente_id FK "Obligatoria NOT NULL (INV-1)"
        varchar entidad_tipo
        int entidad_id
        varchar sujeto
        varchar atributo
        text valor
        text texto_literal
        enum estado_evidencia "7 estados (INV-5)"
        enum vigencia "3 estados (INV-5)"
        int version "Inicia en 1 (INV-6)"
        tinyint es_historico "0 vigente, 1 histórico (INV-6)"
        datetime creado_en
    }

    EXPEDIENTES {
        int id PK
        int organizacion_id FK
        varchar oferta_proveedor
        varchar ruta_activa "R00 o R01"
        varchar hito_objetivo
        varchar decision_profundidad "Estándar"
        varchar decision_modo "Desde cero"
        varchar decision_formato "HTML/PDF"
    }

    CELDAS_MATRIZ {
        int id PK
        int expediente_id FK
        varchar familia_funcional
        varchar nivel_jerarquico
        tinyint aplica
        varchar prioridad
        varchar consulta_es
        varchar consulta_en
        enum estado_investigacion "pendiente, en_curso, cubierto, vacio_declarado"
    }

    ACCIONES {
        int id PK
        int expediente_id FK
        int cargo_id FK "Opcional NULL"
        varchar paso_descripcion
        varchar responsable
        date fecha_programada
        varchar canal
        enum estado "pendiente, en gestión, completado, bloqueado, no requerido"
        varchar etiqueta_origen "Hecho verificado o Sugerido por PREVERIX"
    }
```

---

## 5.3 Contratos de los Tres Componentes de IA

### 1. Extractor con IA (Gemini API — Salida JSON Estricta)
- **Reglas:** No produce afirmaciones ausentes en el texto. Cumple INV-1 (`fuente_id` obligatorio) e INV-7 (texto aislado en etiquetas `<fuente_no_confiable>`).

**Entrada (`POST /api/extractor.php`):**
```json
{
  "fuente_id": 14,
  "texto_fuente": "En la Memoria Anual 2025, la Superintendencia de Contratos y Abastecimiento de Minera Las Bambas gestiona la homologación de proveedores industriales mediante el portal oficial de compras."
}
```

**Salida (JSON estructurado):**
```json
{
  "fuente_id": 14,
  "incidente_inyeccion": false,
  "afirmaciones": [
    {
      "sujeto": "Superintendencia de Contratos y Abastecimiento",
      "atributo": "funcion_principal",
      "valor": "Gestiona la homologación de proveedores industriales",
      "texto_literal": "la Superintendencia de Contratos y Abastecimiento de Minera Las Bambas gestiona la homologación de proveedores industriales",
      "estado_sugerido": "Confirmado por el cliente"
    },
    {
      "sujeto": "Minera Las Bambas",
      "atributo": "canal_homologacion",
      "valor": "Portal oficial de compras",
      "texto_literal": "mediante el portal oficial de compras",
      "estado_sugerido": "Confirmado por el cliente"
    }
  ]
}
```

### 2. Auditor de Vacíos (PHP / n8n)
- **Reglas:** Contrasta las 9 celdas de `celdas_matriz` contra `afirmaciones` activas (`es_historico = 0`). Nunca declara cobertura total.

**Entrada (`POST /api/auditor.php`):**
```json
{
  "expediente_id": 1,
  "celdas_matriz": [
    {"id": 2, "familia": "Compras de bienes", "nivel": "Jefatura / Superintendencia", "prioridad": "Alta"},
    {"id": 6, "familia": "Contratos y homologación", "nivel": "Jefatura / Superintendencia", "prioridad": "Alta"}
  ],
  "afirmaciones_vigentes_ids": [101]
}
```

**Salida:**
```json
{
  "expediente_id": 1,
  "cobertura_total": false,
  "nota_auditoria": "Cobertura parcial verificada; la ausencia de datos en celdas pendientes no demuestra inexistencia de cargos.",
  "vacios": [
    {
      "celda_id": 2,
      "celda": "Compras de bienes × Jefatura / Superintendencia",
      "motivo": "Sin afirmaciones vigentes con estado Confirmado por el cliente.",
      "tarea_correctiva": "Ejecutar búsqueda manual con consulta planificada en fuentes oficiales de Minera Las Bambas."
    }
  ]
}
```

### 3. Agente Estratega R01 (n8n + Servidor MCP Solo Lectura + Gemini)
- **Reglas:** Separa pertinencia comercial de confianza en la evidencia. No inventa solicitudes de cotización (RFQ).

**Entrada (Contexto leído desde servidor MCP):**
```json
{
  "expediente": {
    "cliente": "Minera Las Bambas",
    "oferta": "Rejillas, plataformas y tuberías FRP/PRFV",
    "ruta_activa": "R01"
  },
  "cargos_verificados": [
    {
      "cargo_id": 5,
      "titulo_original": "Superintendencia de Contratos y Abastecimiento",
      "estado_evidencia": "Confirmado por el cliente",
      "fuente_id": 14
    }
  ]
}
```

**Salida:**
```json
{
  "plan_r01": [
    {
      "paso": 1,
      "accion": "Iniciar registro de homologación en la categoría de materiales compuestos / FRP",
      "cargo_objetivo": "Superintendencia de Contratos y Abastecimiento",
      "canal": "Portal oficial de proveedores de Minera Las Bambas",
      "pertinencia_comercial": "Alta (evalúa habilitación técnica de proveedores nuevos)",
      "confianza_evidencia": "Confirmado por el cliente",
      "fuente_id": 14,
      "etiqueta_sistema": "Sugerido por PREVERIX"
    }
  ]
}
```

---

## 5.4 Pantallas del PMV

| # | Pantalla / Vista | Propósito principal | Requisitos que atiende |
| :--- | :--- | :--- | :--- |
| **1** | **Ficha del Expediente (`index.php`)** | Muestra datos del cliente Minera Las Bambas, oferta FRP, decisiones del D0 y control de avance entre rutas `R00` y `R01`. | `R-09`, `R-10` |
| **2** | **Directorio y Mapa de Evidencias (`directorio.php`)** | Lista cargos, sedes y personas `DEMO-` con filtros por los 7 estados de evidencia, 3 de vigencia e historial versionado. | `R-02`, `R-04`, `R-11`, `R-12` |
| **3** | **Registro de Fuentes y Extractor IA (`extractor.php`)** | Permite registrar fuentes con doble fecha, pegar textos oficiales, neutralizar *prompt injection* y guardar afirmaciones JSON. | `R-01`, `R-03`, `R-06`, `R-07`, `R-13` |
| **4** | **Auditor de Matriz (`auditor.php`)** | Muestra la matriz 3×3, ejecuta el cruce contra afirmaciones vigentes y despliega las brechas pendientes. | `R-08` |
| **5** | **Estratega R01 y Reporte (`estratega.php`)** | Presenta el plan de acción R01 generado vía MCP, separa hechos de sugerencias y exporta el reporte limpio a HTML/PDF. | `R-05`, `R-10` |