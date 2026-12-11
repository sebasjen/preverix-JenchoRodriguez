        # Producto: PREVERIX (PMV)

## Qué es PREVERIX
PREVERIX es un motor de inteligencia comercial B2B («Mejor prever que corregir») que convierte dos entradas —la oferta del proveedor y el cliente objetivo— en un expediente vivo con cargos verificados, evidencias con doble fecha, auditoría de vacíos y un plan de acción hacia la primera cotización (RFQ).

## Usuario y escenario del caso
- **Usuario principal:** Responsable comercial o de licitaciones de una empresa proveedora.
- **Cliente objetivo:** Minera Las Bambas (Perú), corporativo y operaciones.
- **Oferta:** Productos de plástico reforzado con fibra de vidrio (FRP/PRFV): rejillas, plataformas y tuberías.
- **Rutas:** R00 («Conocer la organización»: ubicar cargo o canal oficial de registro) y R01 («Conseguir mi primera cotización»: recibir la primera RFQ por vía oficial).

## Componentes dentro del alcance (6)
1. **Ficha de expediente:** Vista y configuración única del caso Minera Las Bambas / FRP con decisiones (profundidad estándar, modo desde cero, reporte HTML/PDF).
2. **Base de evidencias:** Modelo relacional con entidades separadas (organización, sede, cargo, persona simulada `DEMO-`, vínculo, afirmación y fuente).
3. **Directorio y mapa:** Visualización de cargos y canales con los 7 estados de evidencia y 3 estados de vigencia.
4. **Extractor con IA:** Procesamiento de textos pegados manualmente hacia afirmaciones estructuradas en JSON.
5. **Auditor:** Contraste entre la matriz de investigación 3×3 y las afirmaciones vigentes para listar vacíos y conflictos.
6. **Agente estratega:** Consulta de solo lectura vía MCP para proponer el plan de acción R01 y exportar el reporte.

## Fuera de alcance (Prohibido implementar)
- Búsqueda automática masiva en internet o web scraping.
- Extracción de datos de LinkedIn u otras redes sociales.
- Generación o envío automático de correos electrónicos o mensajes.
- Gestión de múltiples clientes simultáneos o cuentas multiusuario.
- Pasarelas de pagos o cierre comercial de ventas.
