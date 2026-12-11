<?php
function renderHeader(string $titulo, string $activa): void {
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo) ?> · PREVERIX PMV</title>
    <style>
        :root {
            --bg: #f4f6f9;
            --card: #ffffff;
            --primary: #1e3a8a;
            --primary-light: #dbeafe;
            --text: #1f2937;
            --muted: #6b7280;
            --border: #d1d5db;
            --ok-bg: #dcfce7;
            --ok-text: #166534;
            --warn-bg: #fef3c7;
            --warn-text: #92400e;
            --sim-bg: #f3e8ff;
            --sim-text: #6b21a8;
            --sug-bg: #e0f2fe;
            --sug-text: #075985;
            --err-bg: #fee2e2;
            --err-text: #991b1b;
        }
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; background: var(--bg); color: var(--text); margin: 0; padding: 0; }
        header { background: var(--primary); color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
        header h1 { margin: 0; font-size: 1.15rem; letter-spacing: 0.3px; }
        nav { display: flex; gap: 8px; flex-wrap: wrap; }
        nav a { color: #e5e7eb; text-decoration: none; padding: 7px 13px; border-radius: 6px; font-size: 0.9rem; font-weight: 500; }
        nav a:hover { background: rgba(255,255,255,0.15); color: #fff; }
        nav a.active { background: #fff; color: var(--primary); font-weight: 700; }
        main { max-width: 1180px; margin: 24px auto; padding: 0 18px 40px; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 8px; padding: 20px; margin-bottom: 20px; box-shadow: 0 1px 2px rgba(0,0,0,0.04); }
        h2 { margin-top: 0; font-size: 1.25rem; color: var(--primary); }
        h3 { margin-top: 0; font-size: 1.05rem; }
        .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px; }
        .grid-4 { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; }
        label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 5px; }
        input[type="text"], input[type="date"], select, textarea { width: 100%; padding: 8px 10px; border: 1px solid var(--border); border-radius: 6px; font-size: 0.92rem; font-family: inherit; }
        textarea { min-height: 76px; resize: vertical; }
        .btn { display: inline-block; background: var(--primary); color: #fff; border: none; padding: 9px 16px; border-radius: 6px; font-size: 0.92rem; font-weight: 600; cursor: pointer; text-decoration: none; }
        .btn:hover { opacity: 0.92; }
        .btn-sec { background: #4b5563; }
        .alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; font-size: 0.92rem; border: 1px solid transparent; }
        .alert-ok { background: var(--ok-bg); color: var(--ok-text); border-color: #86efac; }
        .alert-err { background: var(--err-bg); color: var(--err-text); border-color: #fca5a5; }
        table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
        th, td { padding: 10px; border-bottom: 1px solid var(--border); text-align: left; vertical-align: top; }
        th { background: #f9fafb; font-weight: 700; color: #374151; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 0.76rem; font-weight: 700; margin: 2px 2px 2px 0; }
        .badge-ok { background: var(--ok-bg); color: var(--ok-text); }
        .badge-warn { background: var(--warn-bg); color: var(--warn-text); }
        .badge-sim { background: var(--sim-bg); color: var(--sim-text); border: 1px dashed #a855f7; }
        .badge-sug { background: var(--sug-bg); color: var(--sug-text); border: 1px dashed #0284c7; }
        .badge-hist { background: #e5e7eb; color: #374151; }
        .row-sugerido { background: #f0f9ff; border-left: 4px solid #0284c7; }
        .row-hecho { border-left: 4px solid #16a34a; }
        .muted { color: var(--muted); font-size: 0.84rem; }
    </style>
</head>
<body>
<header>
    <h1>PREVERIX PMV · Base de Evidencias Comerciales B2B</h1>
    <nav>
        <a href="index.php" class="<?= $activa === 'p1' ? 'active' : '' ?>">P1. Ficha de Expediente</a>
        <a href="directorio.php" class="<?= $activa === 'p2' ? 'active' : '' ?>">P2. Directorio</a>
        <a href="detalle.php" class="<?= $activa === 'p3' ? 'active' : '' ?>">P3. Detalle con Evidencia</a>
        <a href="afirmacion_form.php" class="<?= $activa === 'p4' ? 'active' : '' ?>">P4. Registrar / Corregir</a>
        <a href="mapa.php" class="<?= $activa === 'mapa' ? 'active' : '' ?>">Mapa 3 x 3</a>
        <a href="agente.php" class="<?= $activa === 'agente' ? 'active' : '' ?>">Agente R01</a>
        <a href="reporte_r01.php" class="<?= $activa === 'reporte' ? 'active' : '' ?>">Reporte R01</a>
    </nav>
</header>
<main>
<?php
}

function renderFooter(): void {
?>
</main>
</body>
</html>
<?php
}