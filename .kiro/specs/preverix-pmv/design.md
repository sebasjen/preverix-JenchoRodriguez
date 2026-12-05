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