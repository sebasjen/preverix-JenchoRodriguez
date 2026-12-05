# Documento de Diseño Técnico — PREVERIX PMV

## 5.1 Arquitectura del Sistema (Diagramas C4 en Mermaid)

### Nivel 1: Diagrama de Contexto
```mermaid
C4Context
    title Diagrama de Contexto — PMV PREVERIX
    Person(usuario, "Responsable Comercial (Proveedor FRP)", "Gestiona el expediente de Minera Las Bambas, carga fuentes oficiales y revisa el plan R01.")
    System(preverix, "Motor PREVERIX (PMV)", "Sistema de inteligencia comercial B2B que estructura evidencias verificables, audita vacíos y orienta la ruta hacia la primera RFQ.")
    System_Ext(gemini, "API de Google Gemini", "Servicio externo de IA para extracción estructurada en JSON y razonamiento estratégico.")
    System_Ext(fuentes_ext, "Fuentes Públicas Oficiales", "Memorias anuales, portal de proveedores y comunicados públicos de Minera Las Bambas (consulta manual).")

    Rel(usuario, preverix, "Registra fuentes, revisa directorio, ejecuta auditoría y exporta reporte", "HTTPS / Navegador")
    Rel(fuentes_ext, usuario, "Provee documentos públicos oficiales", "Lectura manual")
    Rel(preverix, gemini, "Envía textos delimitados y consultas estructuradas", "HTTPS / JSON")