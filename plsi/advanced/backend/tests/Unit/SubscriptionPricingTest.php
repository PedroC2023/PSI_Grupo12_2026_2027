<?php

declare(strict_types=1);

namespace backend\tests\Unit;

use common\models\Plano;
use PHPUnit\Framework\TestCase;

final class SubscriptionPricingTest extends TestCase
{
    public function testMonthlyAndAnnualPricesAreNormalizedCorrectly(): void
    {
        $this->assertSame(29.99, Plano::precoMensalEquivalente(29.99, Plano::PERIODICIDADE_MENSAL));
        $this->assertSame(20.0, Plano::precoMensalEquivalente(240, Plano::PERIODICIDADE_ANUAL));
        $this->assertSame(30.0, Plano::precoMensalEquivalente(360, Plano::PERIODICIDADE_ANUAL));
    }
}
