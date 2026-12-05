# Stack Tecnológico Obligatorio

Toda especificación, diseño y código generado para PREVERIX debe ceñirse estrictamente a estas tecnologías:

- **Aplicación web y backend:** PHP 8+ sobre XAMPP (Apache).
- **Frontend:** HTML5, CSS3 y JavaScript nativo (Vanilla JS). Prohibido usar React, Vue, Angular, Tailwind CDN externo complejo o frameworks pesados.
- **Base de datos:** MySQL / MariaDB sobre XAMPP (motor InnoDB, cotejamiento `utf8mb4_unicode_ci`).
- **Inteligencia Artificial:** API de Google Gemini con salida estructurada estricta en formato JSON (`response_schema`).
- **Acceso de datos para agentes:** Servidor MCP (Model Context Protocol) desarrollado en Python, configurado estrictamente en **modo de solo lectura** (`SELECT` únicamente).
- **Orquestación de flujos:** n8n (local o cloud) conectado por webhooks HTTP.
- **Control de versiones y diagramas:** GitHub; todos los diagramas de arquitectura (C4) y base de datos (E-R) deben escribirse en código **Mermaid** dentro de los archivos `.md`.
