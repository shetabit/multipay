<?php

namespace Shetabit\Multipay\Tests;

use Shetabit\Multipay\Eligibility;

class EligibilityTest extends TestCase
{
    public function testItKeepsTheAnswerOfTheGateway(): void
    {
        $eligibility = new Eligibility('bar', true, 'Pay in 4 installments', 'No interest');

        $this->assertSame('bar', $eligibility->getDriver());
        $this->assertTrue($eligibility->isEligible());
        $this->assertSame('Pay in 4 installments', $eligibility->getTitle());
        $this->assertSame('No interest', $eligibility->getDescription());
    }

    public function testTheTitleAndTheDescriptionAreOptional(): void
    {
        $eligibility = new Eligibility('bar', false);

        $this->assertFalse($eligibility->isEligible());
        $this->assertNull($eligibility->getTitle());
        $this->assertNull($eligibility->getDescription());
    }

    public function testItKeepsTheWholeAnswerAsDetails(): void
    {
        $eligibility = new Eligibility('bar', true)->detail(['eligible' => true, 'limit' => 5000]);

        $this->assertSame(5000, $eligibility->getDetail('limit'));
    }
}
