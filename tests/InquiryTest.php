<?php

namespace Shetabit\Multipay\Tests;

use Shetabit\Multipay\Constants\PaymentStatus;
use Shetabit\Multipay\Inquiry;

class InquiryTest extends TestCase
{
    public function testItKeepsTheDriverAndTheStatus(): void
    {
        $inquiry = new Inquiry('bar', PaymentStatus::SETTLED);

        $this->assertSame('bar', $inquiry->getDriver());
        $this->assertSame(PaymentStatus::SETTLED, $inquiry->getStatus());
    }

    public function testItKeepsTheAnswerOfTheGatewayAsDetails(): void
    {
        $inquiry = new Inquiry('bar', PaymentStatus::PAID)->detail(['status' => 'PAID', 'amount' => 1000]);

        $this->assertSame('PAID', $inquiry->getDetail('status'));
        $this->assertSame(['status' => 'PAID', 'amount' => 1000], $inquiry->getDetails());
    }
}
