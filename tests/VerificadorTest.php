<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../app/extractor/verificador.php';

final class VerificadorTest extends TestCase
{
    private PDO $pdo;
    private array $fuenteBase;

    protected function setUp(): void
    {
        $this->pdo = new PDO('mysql:host=127.0.0.1;dbname=preverix_pmv', 'root', '');
        $this->fuenteBase = [
            'id' => 10,
            'tipo_fuente' => 'Fuente oficial del cliente',
            'fecha_dato' => '2026-11-15',
            'texto_original' => 'En la Memoria Anual 2026 se confirma que Carlos Mendoza ocupa el cargo de Gerente de Abastecimiento y supervisa las compras de materiales FRP.',
        ];
    }

    public function testVR1_RechazaCamposObligatoriosVacios(): void
    {
        $afirmaciones = [[
            'sujeto_tipo' => 'persona',
            'sujeto_nombre' => '',
            'atributo' => 'cargo_actual',
            'valor' => 'Gerente de Abastecimiento',
            'texto_literal' => 'Carlos Mendoza ocupa el cargo de Gerente de Abastecimiento',
            'confianza_modelo' => 0.95,
        ]];

        $res = verificarAfirmaciones($afirmaciones, $this->fuenteBase, $this->pdo);
        $this->assertCount(0, $res['aprobadas']);
        $this->assertCount(1, $res['descartadas']);
        $this->assertSame('VR-1', $res['descartadas'][0]['regla_rechazo']);
    }

    public function testVR2_RechazaTipoDeSujetoFueraDeCatalogo(): void
    {
        $afirmaciones = [[
            'sujeto_tipo' => 'departamento_inventado',
            'sujeto_nombre' => 'Carlos Mendoza',
            'atributo' => 'cargo_actual',
            'valor' => 'Gerente de Abastecimiento',
            'texto_literal' => 'Carlos Mendoza ocupa el cargo de Gerente de Abastecimiento',
            'confianza_modelo' => 0.95,
        ]];

        $res = verificarAfirmaciones($afirmaciones, $this->fuenteBase, $this->pdo);
        $this->assertCount(1, $res['descartadas']);
        $this->assertSame('VR-2', $res['descartadas'][0]['regla_rechazo']);
    }

    public function testVR3_RechazaCitaLiteralAusenteEnFuente(): void
    {
        $afirmaciones = [[
            'sujeto_tipo' => 'persona',
            'sujeto_nombre' => 'Carlos Mendoza',
            'atributo' => 'telefono_personal',
            'valor' => '999888777',
            'texto_literal' => 'Su celular directo es 999888777',
            'confianza_modelo' => 0.95,
        ]];

        $res = verificarAfirmaciones($afirmaciones, $this->fuenteBase, $this->pdo);
        $this->assertCount(1, $res['descartadas']);
        $this->assertSame('VR-3', $res['descartadas'][0]['regla_rechazo']);
    }

    public function testVR4_RechazaValorNoRespaldadoEnLaCitaLiteral(): void
    {
        $afirmaciones = [[
            'sujeto_tipo' => 'persona',
            'sujeto_nombre' => 'Carlos Mendoza',
            'atributo' => 'cargo_actual',
            'valor' => 'Director General Ejecutivo',
            'texto_literal' => 'Carlos Mendoza ocupa el cargo de Gerente de Abastecimiento',
            'confianza_modelo' => 0.95,
        ]];

        $res = verificarAfirmaciones($afirmaciones, $this->fuenteBase, $this->pdo);
        $this->assertCount(1, $res['descartadas']);
        $this->assertSame('VR-4', $res['descartadas'][0]['regla_rechazo']);
    }

    public function testVR5_RechazaConfianzaMenorAlUmbral065(): void
    {
        $afirmaciones = [[
            'sujeto_tipo' => 'persona',
            'sujeto_nombre' => 'Carlos Mendoza',
            'atributo' => 'cargo_actual',
            'valor' => 'Gerente de Abastecimiento',
            'texto_literal' => 'Carlos Mendoza ocupa el cargo de Gerente de Abastecimiento',
            'confianza_modelo' => 0.50,
        ]];

        $res = verificarAfirmaciones($afirmaciones, $this->fuenteBase, $this->pdo);
        $this->assertCount(1, $res['descartadas']);
        $this->assertSame('VR-5', $res['descartadas'][0]['regla_rechazo']);
    }

    public function testVR6_RechazaFormatoDeFechaInvalido(): void
    {
        $afirmaciones = [[
            'sujeto_tipo' => 'persona',
            'sujeto_nombre' => 'Carlos Mendoza',
            'atributo' => 'cargo_actual',
            'valor' => 'Gerente de Abastecimiento',
            'texto_literal' => 'Carlos Mendoza ocupa el cargo de Gerente de Abastecimiento',
            'fecha_dato' => '15/11/2026',
            'confianza_modelo' => 0.95,
        ]];

        $res = verificarAfirmaciones($afirmaciones, $this->fuenteBase, $this->pdo);
        $this->assertCount(1, $res['descartadas']);
        $this->assertSame('VR-6', $res['descartadas'][0]['regla_rechazo']);
    }

    public function testVR7_RechazaAfirmacionDuplicadaEnMismoLote(): void
    {
        $item = [
            'sujeto_tipo' => 'persona',
            'sujeto_nombre' => 'Carlos Mendoza',
            'atributo' => 'cargo_actual',
            'valor' => 'Gerente de Abastecimiento',
            'texto_literal' => 'Carlos Mendoza ocupa el cargo de Gerente de Abastecimiento',
            'confianza_modelo' => 0.95,
        ];

        $res = verificarAfirmaciones([$item, $item], $this->fuenteBase, $this->pdo);
        $this->assertCount(1, $res['aprobadas']);
        $this->assertCount(1, $res['descartadas']);
        $this->assertSame('VR-7', $res['descartadas'][0]['regla_rechazo']);
    }

    public function testVR8_ApruebaYClasificaAfirmacionValidaConTrazabilidad(): void
    {
        $afirmaciones = [[
            'sujeto_tipo' => 'persona',
            'sujeto_nombre' => 'Carlos Mendoza',
            'atributo' => 'cargo_actual',
            'valor' => 'Gerente de Abastecimiento',
            'texto_literal' => 'Carlos Mendoza ocupa el cargo de Gerente de Abastecimiento',
            'confianza_modelo' => 0.92,
        ]];

        $res = verificarAfirmaciones($afirmaciones, $this->fuenteBase, $this->pdo);
        $this->assertCount(1, $res['aprobadas']);
        $this->assertCount(0, $res['descartadas']);
        $this->assertSame('verificada', $res['aprobadas'][0]['estado_evidencia']);
        $this->assertSame(10, $res['aprobadas'][0]['fuente_id']);
    }
}
