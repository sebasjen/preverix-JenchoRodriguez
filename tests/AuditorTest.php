<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../app/auditor.php';

final class AuditorTest extends TestCase
{
    private function crearBdMemoria(): PDO
    {
        $pdo = new PDO('mysql:host=127.0.0.1;dbname=preverix_pmv', 'root', '');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
        $pdo->exec("DROP TABLE IF EXISTS afirmaciones, fuentes, cargos;");
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
        $pdo->exec("
            CREATE TABLE cargos (
                id INT AUTO_INCREMENT PRIMARY KEY,
                titulo_original VARCHAR(255),
                familia_funcional VARCHAR(255),
                nivel_jerarquico VARCHAR(255)
            );
            CREATE TABLE fuentes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                codigo_fuente VARCHAR(255),
                es_simulada INT DEFAULT 1
            );
            CREATE TABLE afirmaciones (
                id INT AUTO_INCREMENT PRIMARY KEY,
                fuente_id INT,
                entidad_tipo VARCHAR(255),
                entidad_id INT,
                sujeto VARCHAR(255),
                atributo VARCHAR(255),
                valor TEXT,
                estado_evidencia VARCHAR(255),
                es_historico INT DEFAULT 0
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
