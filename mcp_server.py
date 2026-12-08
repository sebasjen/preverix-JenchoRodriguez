import json
import os
import re
from pathlib import Path
import pymysql
from mcp.server.fastmcp import FastMCP

mcp = FastMCP("PREVERIX-MCP")


def detectar_nombre_bd() -> str:
    """Lee el nombre de la BD desde app/db.php si existe; de lo contrario usa preverix_pmv."""
    db_php = Path(__file__).parent / "app" / "db.php"
    if db_php.exists():
        contenido = db_php.read_text(encoding="utf-8", errors="ignore")
        match = re.search(r"dbname=([a-zA-Z0-9_]+)", contenido)
        if match:
            return match.group(1)
    return os.getenv("PREVERIX_DB", "preverix_pmv")


def get_ro_connection():
    """Conexión estrictamente con usuario de solo lectura (SELECT)."""
    return pymysql.connect(
        host=os.getenv("PREVERIX_HOST", "127.0.0.1"),
        port=int(os.getenv("PREVERIX_PORT", "3306")),
        user=os.getenv("PREVERIX_RO_USER", "preverix_ro"),
        password=os.getenv("PREVERIX_RO_PASS", "preverix123"),
        database=detectar_nombre_bd(),
        charset="utf8mb4",
        cursorclass=pymysql.cursors.DictCursor,
    )


@mcp.tool()
def buscar_cargos(termino: str = "", limite: int = 20) -> str:
    """
    Busca cargos registrados en PREVERIX junto con su traducción, titular vigente
    y las fuentes de evidencia que los respaldan (solo lectura).
    """
    conn = get_ro_connection()
    try:
        with conn.cursor() as cur:
            like_param = f"%{termino.strip()}%"
            sql = """
                SELECT 
                    c.id,
                    c.titulo_original,
                    c.titulo_traducido,
                    c.idioma,
                    c.familia_funcional,
                    c.nivel_jerarquico,
                    (
                        SELECT a.sujeto
                        FROM afirmaciones a
                        WHERE a.es_historico = 0
                          AND a.atributo = 'cargo_actual'
                          AND LOWER(TRIM(a.valor)) = LOWER(TRIM(c.titulo_original))
                        ORDER BY a.id DESC LIMIT 1
                    ) AS titular_vigente,
                    (
                        SELECT GROUP_CONCAT(DISTINCT f.codigo_fuente SEPARATOR ', ')
                        FROM afirmaciones a
                        INNER JOIN fuentes f ON f.id = a.fuente_id
                        WHERE a.es_historico = 0
                          AND (
                              (a.entidad_tipo = 'cargo' AND a.entidad_id = c.id)
                              OR LOWER(TRIM(a.valor)) = LOWER(TRIM(c.titulo_original))
                          )
                    ) AS fuentes_respaldo
                FROM cargos c
                WHERE (%s = '' OR c.titulo_original LIKE %s OR IFNULL(c.titulo_traducido, '') LIKE %s)
                ORDER BY c.id ASC
                LIMIT %s
            """
            cur.execute(sql, (termino.strip(), like_param, like_param, int(limite)))
            filas = cur.fetchall()

        return json.dumps(
            {
                "total_encontrados": len(filas),
                "filtro_aplicado": termino.strip() or "(todos)",
                "modo_conexion": "SOLO_LECTURA (SELECT)",
                "cargos": filas,
            },
            ensure_ascii=False,
            indent=2,
            default=str,
        )
    finally:
        conn.close()


if __name__ == "__main__":
    mcp.run()