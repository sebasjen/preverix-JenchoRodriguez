-- ============================================================================
-- PREVERIX PMV - Datos Semilla (Día 3)
-- Cumple mínimos de sección 3.2 y regla de datos simulados de sección 3.3
-- ============================================================================

USE preverix_pmv;

-- 1. ORGANIZACIÓN (1 real)
INSERT INTO organizaciones (id, razon_social, nombre_comercial, alias_es, alias_en, dominio_oficial, pais) VALUES
(1, 'Minera Las Bambas S.A.', 'Minera Las Bambas', 'Las Bambas / MLB', 'Las Bambas Copper Mine / MMG Las Bambas', 'lasbambas.com', 'Perú');

-- 2. FUENTES (6: 3 oficiales reales + 3 simuladas DEMO-)
INSERT INTO fuentes (id, codigo_fuente, es_simulada, tipo_fuente, titulo, url_o_documento, autor, seccion, fecha_dato, fecha_consulta) VALUES
(1, 'REAL-MLB-01', 0, 'Portal Corporativo Oficial', 'Quiénes Somos y Operación Minera Las Bambas', 'https://www.lasbambas.com/quienes-somos/', 'Minera Las Bambas S.A.', 'Identidad Corporativa y Operación', '2026-01-15', '2026-12-06 09:30:00'),
(2, 'REAL-MLB-02', 0, 'Portal de Proveedores Oficial', 'Proveedores y Homologación - Minera Las Bambas', 'https://www.lasbambas.com/proveedores/', 'Minera Las Bambas S.A.', 'Abastecimiento y Contratos', '2026-03-10', '2026-12-06 09:40:00'),
(3, 'REAL-MLB-03', 0, 'Reporte de Sostenibilidad Oficial', 'Reporte de Sostenibilidad y Gestión Operativa Las Bambas', 'https://www.lasbambas.com/sostenibilidad/', 'Minera Las Bambas S.A.', 'Ubicación Apurímac y Cadena de Suministro', '2026-05-20', '2026-12-06 09:50:00'),
(4, 'DEMO-FUENTE-01', 1, 'Directorio Simulado B2B', 'Mapa Referencial de Compras Industriales (Simulado)', 'https://demo.preverix.local/fuentes/directorio-compras-mlb', 'Equipo PREVERIX (Simulado)', 'Compras y Materiales', '2026-10-01', '2026-12-06 10:00:00'),
(5, 'DEMO-FUENTE-02', 1, 'Ficha Técnica Simulada', 'Estructura de Ingeniería y Mantenimiento de Planta (Simulado)', 'https://demo.preverix.local/fuentes/ingenieria-planta-mlb', 'Equipo PREVERIX (Simulado)', 'Proyectos e Ingeniería', NULL, '2026-12-06 10:05:00'),
(6, 'DEMO-FUENTE-03', 1, 'Nota de Prospección Simulada', 'Registro de Interlocutores de Homologación FRP (Simulado)', 'https://demo.preverix.local/fuentes/homologacion-frp-mlb', 'Equipo PREVERIX (Simulado)', 'Contratos y Homologación', '2026-11-12', '2026-12-06 10:10:00');

-- 3. CARGOS (10: 3 familias, 3 niveles, 2 en inglés con traducción, 2 sin titular: ids 9 y 10)
INSERT INTO cargos (id, organizacion_id, codigo_cargo, es_simulado, sede, familia_funcional, nivel_jerarquico, titulo_original, idioma, titulo_traducido) VALUES
(1, 1, 'DEMO-CARGO-01', 1, 'Oficina Corporativa Lima', 'Compras de bienes', 'Dirección / Gerencia', 'Gerente de Cadena de Suministro', 'es', NULL),
(2, 1, 'DEMO-CARGO-02', 1, 'Unidad Minera Chalcobamba / Ferrobamba', 'Compras de bienes', 'Jefatura / Superintendencia', 'Superintendente de Compras y Abastecimiento', 'es', NULL),
(3, 1, 'DEMO-CARGO-03', 1, 'Oficina Corporativa Lima', 'Compras de bienes', 'Operativo / Técnico', 'Senior Buyer - Industrial Materials & Composites', 'en', 'Comprador Senior - Materiales Industriales y Compuestos'),
(4, 1, 'DEMO-CARGO-04', 1, 'Unidad Minera Apurímac', 'Ingeniería y proyectos', 'Dirección / Gerencia', 'Gerente de Ingeniería y Proyectos', 'es', NULL),
(5, 1, 'DEMO-CARGO-05', 1, 'Unidad Minera Apurímac', 'Ingeniería y proyectos', 'Jefatura / Superintendencia', 'Superintendente de Mantenimiento de Planta Concentradora', 'es', NULL),
(6, 1, 'DEMO-CARGO-06', 1, 'Unidad Minera Apurímac', 'Ingeniería y proyectos', 'Operativo / Técnico', 'Ingeniero Especialista de Confiabilidad Estructural', 'es', NULL),
(7, 1, 'DEMO-CARGO-07', 1, 'Oficina Corporativa Lima', 'Contratos y homologación', 'Dirección / Gerencia', 'Gerente de Contratos y Administración', 'es', NULL),
(8, 1, 'DEMO-CARGO-08', 1, 'Oficina Corporativa Lima', 'Contratos y homologación', 'Jefatura / Superintendencia', 'Contracts & Vendor Qualification Superintendent', 'en', 'Superintendente de Contratos y Calificación de Proveedores'),
(9, 1, 'DEMO-CARGO-09', 1, 'Unidad Minera Apurímac', 'Contratos y homologación', 'Operativo / Técnico', 'Analista de Homologación de Proveedores', 'es', NULL),
(10, 1, 'DEMO-CARGO-10', 1, 'Unidad Minera Apurímac', 'Compras de bienes', 'Operativo / Técnico', 'Planificador de Repuestos y Materiales FRP', 'es', NULL);

-- 4. PERSONAS (8: todas simuladas DEMO-, sin correo ni teléfono)
INSERT INTO personas (id, codigo_persona, nombre_mostrado, es_simulada) VALUES
(1, 'DEMO-PER-01', 'Carlos Mendoza Quispe (Simulado)', 1),
(2, 'DEMO-PER-02', 'Valeria Huamán Torres (Simulado)', 1),
(3, 'DEMO-PER-03', 'Jorge Salazar Ríos (Simulado)', 1),
(4, 'DEMO-PER-04', 'Lucía Paredes Chávez (Simulado)', 1),
(5, 'DEMO-PER-05', 'Martín Cárdenas Vega (Simulado)', 1),
(6, 'DEMO-PER-06', 'Elena Gutiérrez Solís (Simulado)', 1),
(7, 'DEMO-PER-07', 'Ricardo Flores Mamani (Simulado)', 1),
(8, 'DEMO-PER-08', 'Sofía Rojas Castillo (Simulado)', 1);

-- 5. VÍNCULOS (8: 6 con cargo [cargos 1..6] y 2 con cargo NULL [personas 7 y 8]; cargos 9 y 10 quedan sin titular)
INSERT INTO vinculos (id, persona_id, organizacion_id, cargo_id, fecha_inicio, fecha_fin) VALUES
(1, 1, 1, 1, '2024-03-01', NULL),
(2, 2, 1, 2, '2024-06-15', NULL),
(3, 3, 1, 3, '2025-01-10', NULL),
(4, 4, 1, 4, '2023-11-01', NULL),
(5, 5, 1, 5, '2024-08-20', NULL),
(6, 6, 1, 8, '2025-02-01', NULL),
(7, 7, 1, NULL, '2025-04-01', NULL),
(8, 8, 1, NULL, '2025-05-12', NULL);

-- 6. AFIRMACIONES (25 total: 3 sobre organización con fuentes reales 1..3; 22 sobre cargos/personas con fuentes DEMO 4..6; cubre 7 estados, 3 vigencias y 1 afirmación con 2 versiones)
INSERT INTO afirmaciones (id, fuente_id, entidad_tipo, entidad_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia, version, es_historico) VALUES
-- 3 afirmaciones sobre la organización usando fuentes oficiales reales (1, 2, 3)
(1, 1, 'organizacion', 1, 'Minera Las Bambas S.A.', 'actividad_principal', 'Operación minera productora de concentrado de cobre en Apurímac, Perú', 'Minera Las Bambas es una operación minera de cobre ubicada en la región Apurímac, Perú.', 'Fuente pública oficial', 'Vigente verificada', 1, 0),
(2, 2, 'organizacion', 1, 'Minera Las Bambas S.A.', 'proceso_proveedores', 'Exige registro y homologación previa en su portal oficial de proveedores', 'Los proveedores interesados en participar en licitaciones deben completar el proceso de homologación en el portal oficial.', 'Confirmado por el cliente', 'Vigente verificada', 1, 0),
(3, 3, 'organizacion', 1, 'Minera Las Bambas S.A.', 'ubicacion_operativa', 'Distritos de Challhuahuacho, Tambobamba y Coyllurqui, provincia de Cotabambas, Apurímac', 'La unidad minera opera en la provincia de Cotabambas, región Apurímac.', 'Fuente pública oficial', 'Vigente verificada', 1, 0),

-- Afirmaciones con versión 1 (histórica) y versión 2 (vigente) para INV-6 / prueba V4
(4, 4, 'cargo', 2, 'Superintendente de Compras y Abastecimiento', 'canal_recepcion_propuestas', 'Recepción mediante correo corporativo de abastecimiento (versión anterior)', 'Las propuestas técnicas se recibían vía buzón general de compras.', 'Confirmado por tercero', 'Histórica / desactualizada', 1, 1),
(5, 6, 'cargo', 2, 'Superintendente de Compras y Abastecimiento', 'canal_recepcion_propuestas', 'Recepción exclusivamente a través de plataforma de licitaciones homologadas', 'Toda propuesta técnica y comercial de materiales compuestos se canaliza por la plataforma de proveedores homologados.', 'Confirmado por el cliente', 'Vigente verificada', 2, 0),

-- Resto de afirmaciones (ids 6..25) cubriendo los 7 estados de evidencia y 3 estados de vigencia
(6, 4, 'cargo', 1, 'Gerente de Cadena de Suministro', 'alcance_decision', 'Aprueba estrategias globales de abastecimiento de bienes críticos', 'La Gerencia de Cadena de Suministro define los lineamientos de compra de bienes críticos.', 'Confirmado por tercero', 'Vigente verificada', 1, 0),
(7, 4, 'cargo', 3, 'Senior Buyer - Industrial Materials & Composites', 'categoria_compra', 'Gestiona compras de rejillas, perfiles y tuberías de fibra de vidrio (FRP/PRFV)', 'El puesto Senior Buyer - Industrial Materials & Composites atiende requerimientos de materiales compuestos y FRP.', 'Inferido de estructura', 'Vigente por confirmar', 1, 0),
(8, 5, 'cargo', 4, 'Gerente de Ingeniería y Proyectos', 'rol_tecnico', 'Valida especificaciones técnicas de ampliaciones y mejoras de planta', 'La Gerencia de Ingeniería y Proyectos aprueba estándares técnicos para instalaciones industriales.', 'Inferido de estructura', 'Vigente verificada', 1, 0),
(9, 5, 'cargo', 5, 'Superintendente de Mantenimiento de Planta Concentradora', 'necesidad_operativa', 'Supervisa reposición de rejillas corrosivas y pasarelas en áreas húmedas', 'Mantenimiento de Planta Concentradora evalúa reemplazo de estructuras metálicas corroídas por soluciones FRP.', 'Sugerido por PREVERIX', 'Vigente por confirmar', 1, 0),
(10, 5, 'cargo', 6, 'Ingeniero Especialista de Confiabilidad Estructural', 'criterio_evaluacion', 'Revisa resistencia química, carga mecánica y normativa ASTM en estructuras FRP', 'El área de confiabilidad estructural solicita ensayos de carga y resistencia química.', 'Sugerido por PREVERIX', 'Vigente por confirmar', 1, 0),
(11, 6, 'cargo', 7, 'Gerente de Contratos y Administración', 'atribucion_contractual', 'Suscribe contratos marco de suministro recurrente', 'La Gerencia de Contratos formaliza acuerdos marco con proveedores homologados.', 'Confirmado por tercero', 'Vigente verificada', 1, 0),
(12, 6, 'cargo', 8, 'Contracts & Vendor Qualification Superintendent', 'responsabilidad_homologacion', 'Dirige la calificación técnica y documental de nuevos proveedores industriales', 'Contracts & Vendor Qualification Superintendent supervisa el alta y homologación de nuevos contratistas y proveedores.', 'Confirmado por el cliente', 'Vigente verificada', 1, 0),
(13, 6, 'cargo', 9, 'Analista de Homologación de Proveedores', 'estado_plaza', 'Cargo operativo identificado en organigrama sin titular asignado en el expediente', 'Se identifica la función de análisis de homologación pendiente de identificar titular.', 'Pendiente de verificación', 'Vigente por confirmar', 1, 0),
(14, 4, 'cargo', 10, 'Planificador de Repuestos y Materiales FRP', 'estado_plaza', 'Rol de planificación de materiales sin titular registrado aún', 'Función de planificación de repuestos registrada para futura validación.', 'Pendiente de verificación', 'Vigente por confirmar', 1, 0),
(15, 4, 'persona', 1, 'Carlos Mendoza Quispe (Simulado)', 'trayectoria_area', 'Lidera iniciativas de optimización de cadena de suministro minero', 'Perfil simulado vinculado a dirección de abastecimiento.', 'Confirmado por tercero', 'Vigente verificada', 1, 0),
(16, 4, 'persona', 2, 'Valeria Huamán Torres (Simulado)', 'enfoque_gestion', 'Coordina procesos de compra de bienes industriales para operaciones', 'Perfil simulado con experiencia en compras de bienes operativos.', 'Confirmado por el cliente', 'Vigente verificada', 1, 0),
(17, 4, 'persona', 3, 'Jorge Salazar Ríos (Simulado)', 'especialidad_compra', 'Evalúa cotizaciones de materiales poliméricos y compuestos industriales', 'Perfil simulado asignado a compras técnicas de materiales industriales.', 'Inferido de estructura', 'Vigente por confirmar', 1, 0),
(18, 5, 'persona', 4, 'Lucía Paredes Chávez (Simulado)', 'area_influencia', 'Participa en comités técnicos de proyectos de infraestructura de planta', 'Perfil simulado en gerencia de ingeniería.', 'Inferido de estructura', 'Vigente verificada', 1, 0),
(19, 5, 'persona', 5, 'Martín Cárdenas Vega (Simulado)', 'prioridad_mantenimiento', 'Busca reducir paradas por corrosión en áreas de lixiviación y flotación', 'Perfil simulado en superintendencia de mantenimiento.', 'Sugerido por PREVERIX', 'Vigente por confirmar', 1, 0),
(20, 6, 'persona', 6, 'Elena Gutiérrez Solís (Simulado)', 'gestion_proveedores', 'Supervisa requisitos de seguridad y calidad para homologación B2B', 'Perfil simulado en superintendencia de calificación de proveedores.', 'Confirmado por el cliente', 'Vigente verificada', 1, 0),
(21, 6, 'persona', 7, 'Ricardo Flores Mamani (Simulado)', 'observacion_vinculo', 'Mencionado en directorio sectorial como contacto técnico sin cargo confirmado', 'Contacto simulado sin cargo formal asignado en la base.', 'Pendiente de verificación', 'Vigente por confirmar', 1, 0),
(22, 5, 'persona', 8, 'Sofía Rojas Castillo (Simulado)', 'observacion_vinculo', 'Referenciada en proyectos de mejora operativa, cargo exacto en revisión', 'Contacto simulado con cargo en disputa entre mantenimiento e ingeniería.', 'Contradictorio / en revisión', 'Vigente por confirmar', 1, 0),
(23, 4, 'cargo', 1, 'Gerente de Cadena de Suministro', 'ciclo_licitacion', 'Ventana anual de renovación de proveedores de materiales estructurales', 'Las licitaciones anuales de materiales se programan en el primer trimestre.', 'Sugerido por PREVERIX', 'Vigente por confirmar', 1, 0),
(24, 5, 'cargo', 5, 'Superintendente de Mantenimiento de Planta Concentradora', 'especificacion_previa', 'Uso histórico de rejillas metálicas galvanizadas en pasarelas', 'Registro histórico previo a la transición hacia materiales compuestos FRP.', 'Fuente pública oficial', 'Histórica / desactualizada', 1, 0),
(25, 6, 'cargo', 8, 'Contracts & Vendor Qualification Superintendent', 'requisito_seguridad', 'Exige certificación ISO 9001 y estándares de seguridad minera para homologación', 'La calificación de proveedores requiere acreditación de calidad y seguridad.', 'Contradictorio / en revisión', 'Vigente por confirmar', 1, 0);

-- 7. EXPEDIENTE (1 ficha del caso)
INSERT INTO expedientes (id, organizacion_id, cliente_nombre, pais, oferta_proveedor, objetivo_comercial, ruta_activa, hito_objetivo, decision_profundidad, decision_modo, decision_formato) VALUES
(1, 1, 'Minera Las Bambas S.A.', 'Perú', 'Rejillas, plataformas, escaleras y tuberías en FRP / PRFV resistente a corrosión', 'Lograr la homologación como proveedor industrial e ingresar a procesos de solicitud de cotización (RFQ) en áreas de mantenimiento e ingeniería.', 'R01', 'Homologación y habilitación en portal de proveedores', 'Estándar', 'Desde cero', 'HTML/PDF');

-- 8. CELDAS DE MATRIZ (9 celdas 3x3)
INSERT INTO celdas_matriz (id, expediente_id, familia_funcional, nivel_jerarquico, aplica, prioridad, consulta_es, consulta_en, estado_investigacion) VALUES
(1, 1, 'Compras de bienes', 'Dirección / Gerencia', 1, 'Media', 'Gerente Cadena de Suministro Las Bambas', 'Supply Chain Manager Las Bambas', 'cubierto'),
(2, 1, 'Compras de bienes', 'Jefatura / Superintendencia', 1, 'Alta', 'Superintendente Compras Abastecimiento Las Bambas', 'Procurement Superintendent Las Bambas', 'cubierto'),
(3, 1, 'Compras de bienes', 'Operativo / Técnico', 1, 'Alta', 'Comprador materiales industriales FRP Las Bambas', 'Senior Buyer Industrial Materials Las Bambas', 'en_curso'),
(4, 1, 'Ingeniería y proyectos', 'Dirección / Gerencia', 1, 'Media', 'Gerente Ingeniería Proyectos Las Bambas', 'Engineering Projects Manager Las Bambas', 'cubierto'),
(5, 1, 'Ingeniería y proyectos', 'Jefatura / Superintendencia', 1, 'Alta', 'Superintendente Mantenimiento Planta Las Bambas', 'Plant Maintenance Superintendent Las Bambas', 'en_curso'),
(6, 1, 'Ingeniería y proyectos', 'Operativo / Técnico', 1, 'Media', 'Ingeniero Confiabilidad Estructural Las Bambas', 'Structural Reliability Engineer Las Bambas', 'pendiente'),
(7, 1, 'Contratos y homologación', 'Dirección / Gerencia', 1, 'Media', 'Gerente Contratos Administración Las Bambas', 'Contracts Manager Las Bambas', 'cubierto'),
(8, 1, 'Contratos y homologación', 'Jefatura / Superintendencia', 1, 'Alta', 'Superintendente Contratos Homologación Las Bambas', 'Contracts Vendor Qualification Superintendent Las Bambas', 'cubierto'),
(9, 1, 'Contratos y homologación', 'Operativo / Técnico', 1, 'Alta', 'Analista Homologación Proveedores Las Bambas', 'Vendor Qualification Analyst Las Bambas', 'pendiente');

-- 9. ACCIONES (6 hitos del plan R01 en estado pendiente)
INSERT INTO acciones (id, expediente_id, cargo_id, hito_codigo, paso_descripcion, responsable, fecha_programada, canal, estado, etiqueta_origen) VALUES
(1, 1, 8, 'HITO-01-REGISTRO', 'Completar registro inicial de empresa proveedora de FRP en el portal oficial de Minera Las Bambas', 'Responsable Comercial', '2026-12-10', 'Portal de Proveedores Las Bambas', 'pendiente', 'Hecho verificado'),
(2, 1, 8, 'HITO-02-CATEGORIA', 'Seleccionar y acreditar la categoría de suministro: Materiales Compuestos, Rejillas y Tuberías FRP/PRFV', 'Responsable Comercial', '2026-12-12', 'Portal de Proveedores Las Bambas', 'pendiente', 'Sugerido por PREVERIX'),
(3, 1, 2, 'HITO-03-INTERLOCUTOR', 'Validar interlocutor técnico-comercial en Superintendencia de Compras y Abastecimiento', 'Equipo Comercial B2B', '2026-12-15', 'Canal Corporativo / Directorio Oficial', 'pendiente', 'Sugerido por PREVERIX'),
(4, 1, 5, 'HITO-04-PRESENTACION', 'Enviar dossier técnico de resistencia química y catálogo FRP orientado a Mantenimiento de Planta', 'Ingeniero de Aplicaciones FRP', '2026-12-18', 'Reunión Técnica / Portal Proveedores', 'pendiente', 'Sugerido por PREVERIX'),
(5, 1, 8, 'HITO-05-EVALUACION', 'Subir certificaciones ISO 9001, fichas ASTM y documentación de seguridad para evaluación de homologación', 'Responsable de Calidad', '2026-12-22', 'Plataforma de Calificación', 'pendiente', 'Hecho verificado'),
(6, 1, 3, 'HITO-06-COTIZACION', 'Solicitar inclusión en el padrón activo para futuras solicitudes de cotización (RFQ) de rejillas y tuberías FRP', 'Responsable Comercial', '2026-12-28', 'Plataforma de Licitaciones', 'pendiente', 'Sugerido por PREVERIX');