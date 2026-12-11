-- ============================================================================
-- PREVERIX PMV - Esquema de Base de Datos (Día 3)
-- Motor: MySQL / MariaDB (XAMPP) - 9 Entidades + Invariantes INV-1 a INV-6, INV-8
-- ============================================================================

DROP DATABASE IF EXISTS preverix_pmv;
CREATE DATABASE preverix_pmv CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE preverix_pmv;

-- 1. ORGANIZACIONES
CREATE TABLE organizaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    razon_social VARCHAR(200) NOT NULL,
    nombre_comercial VARCHAR(150) NOT NULL,
    alias_es VARCHAR(150) DEFAULT NULL,
    alias_en VARCHAR(150) DEFAULT NULL,
    dominio_oficial VARCHAR(150) NOT NULL,
    pais VARCHAR(100) NOT NULL DEFAULT 'Perú'
) ENGINE=InnoDB;

-- 2. FUENTES (INV-4: fecha_consulta NOT NULL, fecha_dato NULL; INV-8: prefijo DEMO- si es simulada)
CREATE TABLE fuentes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo_fuente VARCHAR(50) NOT NULL UNIQUE,
    es_simulada TINYINT(1) NOT NULL DEFAULT 0,
    tipo_fuente VARCHAR(80) NOT NULL,
    titulo VARCHAR(255) NOT NULL,
    url_o_documento TEXT NOT NULL,
    autor VARCHAR(150) DEFAULT NULL,
    seccion VARCHAR(150) DEFAULT NULL,
    fecha_dato DATE NULL,
    fecha_consulta DATETIME NOT NULL,
    CONSTRAINT chk_fuente_demo CHECK (
        (es_simulada = 1 AND codigo_fuente LIKE 'DEMO-%') OR
        (es_simulada = 0 AND codigo_fuente NOT LIKE 'DEMO-%')
    )
) ENGINE=InnoDB;

-- 3. CARGOS (INV-2: titulo_original, idioma, titulo_traducido NULL; INV-8: DEMO- si es simulado)
CREATE TABLE cargos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organizacion_id INT NOT NULL,
    codigo_cargo VARCHAR(50) NOT NULL UNIQUE,
    es_simulado TINYINT(1) NOT NULL DEFAULT 0,
    sede VARCHAR(120) DEFAULT NULL,
    familia_funcional ENUM('Compras de bienes', 'Ingeniería y proyectos', 'Contratos y homologación') NOT NULL,
    nivel_jerarquico ENUM('Dirección / Gerencia', 'Jefatura / Superintendencia', 'Operativo / Técnico') NOT NULL,
    titulo_original VARCHAR(200) NOT NULL,
    idioma ENUM('es', 'en') NOT NULL DEFAULT 'es',
    titulo_traducido VARCHAR(200) NULL,
    CONSTRAINT fk_cargo_org FOREIGN KEY (organizacion_id) REFERENCES organizaciones(id) ON DELETE CASCADE,
    CONSTRAINT chk_cargo_demo CHECK (
        (es_simulado = 1 AND codigo_cargo LIKE 'DEMO-%') OR
        (es_simulado = 0 AND codigo_cargo NOT LIKE 'DEMO-%')
    )
) ENGINE=InnoDB;

-- 4. PERSONAS (INV-3: sin ningún campo de cargo; INV-8: código DEMO- obligatorio y SIN correo ni teléfono)
CREATE TABLE personas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo_persona VARCHAR(50) NOT NULL UNIQUE,
    nombre_mostrado VARCHAR(150) NOT NULL,
    es_simulada TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT chk_persona_demo CHECK (es_simulada = 1 AND codigo_persona LIKE 'DEMO-%')
) ENGINE=InnoDB;

-- 5. VÍNCULOS (INV-3: tabla separada; cargo_id admite NULL para personas sin cargo conocido)
CREATE TABLE vinculos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    persona_id INT NOT NULL,
    organizacion_id INT NOT NULL,
    cargo_id INT NULL,
    fecha_inicio DATE NULL,
    fecha_fin DATE NULL,
    CONSTRAINT fk_vinculo_persona FOREIGN KEY (persona_id) REFERENCES personas(id) ON DELETE CASCADE,
    CONSTRAINT fk_vinculo_org FOREIGN KEY (organizacion_id) REFERENCES organizaciones(id) ON DELETE CASCADE,
    CONSTRAINT fk_vinculo_cargo FOREIGN KEY (cargo_id) REFERENCES cargos(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 6. AFIRMACIONES (INV-1: fuente_id NOT NULL + FK; INV-5: ENUM 7 y 3; INV-6: version y es_historico)
CREATE TABLE afirmaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fuente_id INT NOT NULL,
    entidad_tipo ENUM('organizacion', 'cargo', 'persona') NOT NULL,
    entidad_id INT NOT NULL,
    sujeto VARCHAR(180) NOT NULL,
    atributo VARCHAR(120) NOT NULL,
    valor TEXT NOT NULL,
    texto_literal TEXT NOT NULL,
    estado_evidencia ENUM(
        'Confirmado por el cliente',
        'Fuente pública oficial',
        'Confirmado por tercero',
        'Inferido de estructura',
        'Sugerido por PREVERIX',
        'Pendiente de verificación',
        'Contradictorio / en revisión'
    ) NOT NULL,
    vigencia ENUM(
        'Vigente verificada',
        'Vigente por confirmar',
        'Histórica / desactualizada'
    ) NOT NULL DEFAULT 'Vigente verificada',
    version INT NOT NULL DEFAULT 1,
    es_historico TINYINT(1) NOT NULL DEFAULT 0,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_afirmacion_fuente FOREIGN KEY (fuente_id) REFERENCES fuentes(id) ON DELETE RESTRICT,
    CONSTRAINT chk_version_positiva CHECK (version >= 1)
) ENGINE=InnoDB;

-- 7. EXPEDIENTES (P1: Ficha del caso)
CREATE TABLE expedientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organizacion_id INT NOT NULL,
    cliente_nombre VARCHAR(180) NOT NULL,
    pais VARCHAR(100) NOT NULL,
    oferta_proveedor VARCHAR(255) NOT NULL,
    objetivo_comercial TEXT NOT NULL,
    ruta_activa ENUM('R00', 'R01') NOT NULL DEFAULT 'R01',
    hito_objetivo VARCHAR(180) NOT NULL,
    decision_profundidad VARCHAR(80) NOT NULL DEFAULT 'Estándar',
    decision_modo VARCHAR(80) NOT NULL DEFAULT 'Desde cero',
    decision_formato VARCHAR(80) NOT NULL DEFAULT 'HTML/PDF',
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_expediente_org FOREIGN KEY (organizacion_id) REFERENCES organizaciones(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. CELDAS_MATRIZ (Matriz 3x3 de búsqueda de cargos)
CREATE TABLE celdas_matriz (
    id INT AUTO_INCREMENT PRIMARY KEY,
    expediente_id INT NOT NULL,
    familia_funcional ENUM('Compras de bienes', 'Ingeniería y proyectos', 'Contratos y homologación') NOT NULL,
    nivel_jerarquico ENUM('Dirección / Gerencia', 'Jefatura / Superintendencia', 'Operativo / Técnico') NOT NULL,
    aplica TINYINT(1) NOT NULL DEFAULT 1,
    prioridad ENUM('Alta', 'Media', 'Baja') NOT NULL DEFAULT 'Alta',
    consulta_es VARCHAR(255) NOT NULL,
    consulta_en VARCHAR(255) NOT NULL,
    estado_investigacion ENUM('pendiente', 'en_curso', 'cubierto', 'vacio_declarado') NOT NULL DEFAULT 'pendiente',
    CONSTRAINT fk_celda_expediente FOREIGN KEY (expediente_id) REFERENCES expedientes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 9. ACCIONES (Los 6 hitos del plan R01)
CREATE TABLE acciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    expediente_id INT NOT NULL,
    cargo_id INT NULL,
    hito_codigo VARCHAR(40) NOT NULL,
    paso_descripcion VARCHAR(255) NOT NULL,
    responsable VARCHAR(120) NOT NULL,
    fecha_programada DATE NULL,
    canal VARCHAR(150) NOT NULL,
    estado ENUM('pendiente', 'en gestión', 'completado', 'bloqueado', 'no requerido') NOT NULL DEFAULT 'pendiente',
    etiqueta_origen ENUM('Hecho verificado', 'Sugerido por PREVERIX') NOT NULL DEFAULT 'Sugerido por PREVERIX',
    CONSTRAINT fk_accion_expediente FOREIGN KEY (expediente_id) REFERENCES expedientes(id) ON DELETE CASCADE,
    CONSTRAINT fk_accion_cargo FOREIGN KEY (cargo_id) REFERENCES cargos(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 10. ACCIONES GENERADAS POR EL AGENTE R01
CREATE TABLE acciones_r01 (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paso INT NOT NULL,
    accion TEXT NOT NULL,
    cargo_o_canal VARCHAR(255) NOT NULL,
    pertinencia VARCHAR(100) NOT NULL,
    confianza VARCHAR(100) NOT NULL,
    afirmaciones_citadas TEXT NULL,
    es_verificacion TINYINT(1) NOT NULL DEFAULT 0,
    simulado TINYINT(1) NOT NULL DEFAULT 0,
    estado VARCHAR(50) NOT NULL DEFAULT 'Pendiente',
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 11. INFORMES GENERADOS POR N8N
CREATE TABLE informes_auditoria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    resumen VARCHAR(1000) NOT NULL,
    total_vacios INT NOT NULL DEFAULT 0,
    origen VARCHAR(100) NOT NULL DEFAULT 'n8n',
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Usuario de solo lectura para el Agente Estratega y MCP
CREATE USER IF NOT EXISTS 'preverix_ro'@'localhost' IDENTIFIED BY 'preverix_ro_2026';
CREATE USER IF NOT EXISTS 'preverix_ro'@'127.0.0.1' IDENTIFIED BY 'preverix_ro_2026';
GRANT SELECT ON preverix_pmv.* TO 'preverix_ro'@'localhost';
GRANT SELECT ON preverix_pmv.* TO 'preverix_ro'@'127.0.0.1';