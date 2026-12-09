<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../app/auditor.php';

final class AuditorTest extends TestCase
{
    private function crearBdMemoria(): PDO
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec("
            CREATE TABLE cargos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                titulo_original TEXT,
                familia_funcional TEXT,
                nivel_jerarquico TEXT
            );
            CREATE TABLE fuentes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                codigo_fuente TEXT,
                es_simulada INTEGER DEFAULT 1
            );
            CREATE TABLE afirmaciones (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                fuente_id INTEGER,
                entidad_tipo TEXT,
                entidad_id INTEGER,
                sujeto TEXT,
                atributo TEXT,
                valor TEXT,
                estado_evidencia TEXT,
                es_historico INTEGER DEFAULT 0
            );
        ");
        return $pdo;
    }

    public function testCeldaSinEvidencia(): void
    {
        $pdo = $this->crearBdMemoria();
        $res = ejecutarAuditoriaVacios($pdo);
        $celda = $res['celdas'][0];

        $this->assertSame('Sin evidencia', $celda['estado']);
        $this->assertSame(9, $res['total_vacios']);
    }

    public function testCeldaSoloSugerida(): void
    {
        $pdo = $this->crearBdMemoria();
        $pdo->exec("INSERT INTO cargos (id, titulo_original, familia_funcional, nivel_jerarquico) VALUES (1, 'Gerente de Abastecimiento', 'Compras de bienes', 'Dirección / Gerencia')");
        $pdo->exec("INSERT INTO afirmaciones (entidad_tipo, entidad_id, sujeto, atributo, valor, estado_evidencia, es_historico) VALUES ('cargo', 1, 'Gerente de Abastecimiento', 'alcance', 'Compras FRP', 'Sugerido por PREVERIX', 0)");

        $res = ejecutarAuditoriaVacios($pdo);
        $celda = $res['celdas'][0];

        $this->assertSame('Solo sugerida', $celda['estado']);
    }

    public function testCeldaConEvidenciaDelCliente(): void
    {
        $pdo = $this->crearBdMemoria();
        $pdo->exec("INSERT INTO cargos (id, titulo_original, familia_funcional, nivel_jerarquico) VALUES (1, 'Gerente de Abastecimiento', 'Compras de bienes', 'Dirección / Gerencia')");
        $pdo->exec("INSERT INTO afirmaciones (entidad_tipo, entidad_id, sujeto, atributo, valor, estado_evidencia, es_historico) VALUES ('cargo', 1, 'Gerente de Abastecimiento', 'alcance', 'Compras FRP', 'Confirmado por el cliente', 0)");

        $res = ejecutarAuditoriaVacios($pdo);
        $celda = $res['celdas'][0];

        $this->assertSame('Con evidencia del cliente', $celda['estado']);
        $this->assertSame(8, $res['total_vacios']);
    }

    public function testTodasLasCeldasCubiertasEmiteFraseDeCierreTextual(): void
    {
        $pdo = $this->crearBdMemoria();
        $res = ejecutarAuditoriaVacios($pdo, [], true);

        $this->assertSame(0, $res['total_vacios']);
        $this->assertSame(
            'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos.',
            $res['mensaje_cierre']
        );
    }
}
