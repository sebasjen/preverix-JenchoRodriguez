import json
import urllib.request
import mysql.connector
from mcp.server.fastmcp import FastMCP

mcp = FastMCP("PREVERIX-ReadOnly-Dia5")

DB_CONFIG = {
    "host": "127.0.0.1",
    "port": 3306,
    "user": "preverix_ro",
    "password": "preverix_ro_2026",
    "database": "preverix_pmv",
}

def query_ro(sql: str, params: tuple = ()):
    conn = mysql.connector.connect(**DB_CONFIG)
    try:
        cur = conn.cursor(dictionary=True)
        cur.execute(sql, params)
        return cur.fetchall()
    finally:
        conn.close()

@mcp.tool()
def buscar_cargos(familia: str = "", nivel: str = "") -> str:
    """Consulta cargos registrados por familia funcional y nivel jerárquico (solo SELECT)."""
    sql = "SELECT id, codigo_cargo, titulo_original, titulo_traducido_es, familia_funcional, nivel_jerarquico, estado_vacante, es_simulado FROM cargos WHERE 1=1"
    params = []
    if familia:
        sql += " AND familia_funcional LIKE %s"
        params.append(f"%{familia}%")
    if nivel:
        sql += " AND nivel_jerarquico LIKE %s"
        params.append(f"%{nivel}%")
    return json.dumps(query_ro(sql, tuple(params)), ensure_ascii=False, default=str)

@mcp.tool()
def ver_afirmaciones(filtro: str = "") -> str:
    """Consulta afirmaciones vigentes con su código, estado de evidencia y fuente (solo SELECT)."""
    sql = """
        SELECT a.id, a.sujeto, a.atributo, a.valor, a.estado_evidencia, a.vigencia, a.es_simulado, f.codigo_fuente
        FROM afirmaciones a
        LEFT JOIN fuentes f ON f.id = a.fuente_id
        WHERE a.es_historico = 0
    """
    params = []
    if filtro:
        sql += " AND (a.sujeto LIKE %s OR a.valor LIKE %s OR a.atributo LIKE %s)"
        params.extend([f"%{filtro}%", f"%{filtro}%", f"%{filtro}%"])
    sql += " LIMIT 40"
    return json.dumps(query_ro(sql, tuple(params)), ensure_ascii=False, default=str)

@mcp.tool()
def ver_vacios() -> str:
    """Obtiene el resultado del auditor determinista de vacíos de la matriz 3x3."""
    with urllib.request.urlopen("http://localhost/preverix-JenchoRodriguez/app/api/auditoria.php", timeout=10) as resp:
        return resp.read().decode("utf-8")

@mcp.tool()
def ver_expediente() -> str:
    """Devuelve la ficha del expediente R01 y las acciones aceptadas (solo SELECT)."""
    acciones = query_ro("SELECT id, paso, accion, cargo_o_canal, pertinencia, confianza, estado FROM acciones_r01 ORDER BY paso ASC")
    expediente = {
        "cliente": "Compañía Minera Antamina S.A. (Operación Yanacancha)",
        "oferta": "Tuberías y accesorios industriales en FRP",
        "ruta": "R01 - Primer contacto y solicitud de cotización",
        "acciones_r01": acciones,
    }
    return json.dumps(expediente, ensure_ascii=False, default=str)

if __name__ == "__main__":
    mcp.run()