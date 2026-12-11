<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../app/validador_plan.php';

final class PlanR01Test extends TestCase
{
    private function construirPlanBase(): array
    {
        $pasos = [];
        for ($i = 1; $i <= 5; $i++) {
            $pasos[] = [
                'paso' => $i,
                'accion' => "Verificar responsabilidad de compra FRP paso {$i}",
                'cargo_o_canal' => 'Portal oficial de proveedores',
                'pertinencia' => 'alta',
                'confianza' => 'Confirmado por el cliente',
                'afirmaciones_citadas' => ["AF-0{$i}"],
                'es_verificacion' => true,
                'simulado' => true,
            ];
        }
        return [
            'plan_r01' => $pasos,
            'advertencia' => 'Los datos de personas son simulados y requieren validación humana antes de contactar.',
        ];
    }

    public function testPlanValidoEsAceptado(): void
    {
        $plan = $this->construirPlanBase();
        $res = validarPlanR01($plan);

        $this->assertTrue($res['valido']);
        $this->assertCount(0, $res['errores']);
    }

    public function testPlanConPasoSinCitaEsRechazado(): void
    {
        $plan = $this->construirPlanBase();
        $plan['plan_r01'][2]['afirmaciones_citadas'] = [];

        $res = validarPlanR01($plan);
        $this->assertFalse($res['valido']);
        $this->assertStringContainsString('afirmaciones_citadas', implode(' ', $res['errores']));
    }

    public function testPlanQueMezclaPertinenciaYConfianzaEsRechazado(): void
    {
        $plan = $this->construirPlanBase();
        $plan['plan_r01'][1]['confianza'] = 'alta';

        $res = validarPlanR01($plan);
        $this->assertFalse($res['valido']);
        $this->assertStringContainsString('confianza mezclada', implode(' ', $res['errores']));
    }
}
