<?php
// Plantilla de configuración de base de datos - PREVERIX PMV
// Copiar este archivo como app/config.php y completar con credenciales locales.

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'preverix_pmv');
define('DB_USER', 'tu_usuario_mysql');
define('DB_PASS', 'tu_password_mysql');
define('DB_CHARSET', 'utf8mb4');

// Opcional: API de Gemini para P5/Agente Estratega.
// También puede configurarse como variable de entorno GEMINI_API_KEY.
define('GEMINI_API_KEY', 'TU_API_KEY');
define('GEMINI_MODEL', 'gemini-3.5-flash-lite');