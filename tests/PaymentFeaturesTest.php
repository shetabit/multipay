<?php

namespace Shetabit\Multipay\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use Shetabit\Multipay\Constants\Feature;
use Shetabit\Multipay\Exceptions\FeatureNotSupportedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Tests\Drivers\ExplodingDriver;
use Shetabit\Multipay\Tests\Drivers\ExplodingFeatureDriver;
use Shetabit\Multipay\Tests\Drivers\FeatureDriver;
use Shetabit\Multipay\Tests\Mocks\MockPaymentManager;

class PaymentFeaturesTest extends TestCase
{
    public function testItTellsWhetherTheDriverSupportsAFeature(): void
    {
        $this->assertTrue($this->manager()->via('feature')->supports(Feature::REFUND));
        $this->assertFalse($this->manager()->via('bar')->supports(Feature::REFUND));
    }

    public function testItListsTheFeaturesOfTheDriver(): void
    {
        $this->assertSame(Feature::cases(), $this->manager()->via('feature')->features());
        $this->assertSame([], $this->manager()->via('bar')->features());
    }

    public function testItChecksTheFeaturesWithoutCreatingTheDriver(): void
    {
        $payment = $this->manager()->via('exploding');

        $this->assertFalse($payment->supports(Feature::INQUIRY));
        $this->assertSame([], $payment->features());
    }

    #[DataProvider('features')]
    public function testItRefusesAFeatureTheDriverDoesNotSupportWithoutCreatingTheDriver(Feature $feature): void
    {
        $payment = $this->manager()->via('exploding')->transactionId('transaction-1')->referenceId('reference-1');

        try {
            $payment->{$feature->value}();

            $this->fail('An unsupported feature was not refused.');
        } catch (FeatureNotSupportedException $exception) {
            $this->assertSame('exploding', $exception->driver);
            $this->assertSame($feature, $exception->feature);
            $this->assertSame(
                sprintf('The "exploding" driver does not support the "%s" feature.', $feature->value),
                $exception->getMessage()
            );
        }
    }

    #[DataProvider('features')]
    public function testItHandsTheFeatureToTheDriver(Feature $feature): void
    {
        $payment = $this->manager()->via('feature')->transactionId('transaction-1')->referenceId('reference-1');

        $result = $payment->{$feature->value}();

        $this->assertSame(FeatureDriver::DRIVER_NAME, $result->getDriver());
        $this->assertSame($feature->value, $result->getDetail('feature'));
        $this->assertSame('transaction-1', $result->getDetail('transactionId'));
        $this->assertSame('reference-1', $result->getDetail('referenceId'));
    }

    public static function features(): array
    {
        $features = [];

        foreach (Feature::cases() as $feature) {
            $features[$feature->value] = [$feature];
        }

        return $features;
    }

    public function testItTellsWhetherTheDriverSupportsPartialRefunds(): void
    {
        $this->assertTrue($this->manager()->via('feature')->supportsPartialRefunds());
        $this->assertFalse($this->manager()->via('bar')->supportsPartialRefunds());
    }

    public function testItTellsWhetherTheDriverSupportsPartialRefundsWithoutCreatingTheDriver(): void
    {
        $this->assertTrue($this->manager()->via('exploding-feature')->supportsPartialRefunds());
    }

    public function testItRefundsTheGivenAmount(): void
    {
        $payment = $this->manager()->via('feature');

        $this->assertSame(500, $payment->refund(500)->getDetail('amount'));
        $this->assertSame(12.5, $payment->refund(12.5)->getDetail('amount'));
        $this->assertNull($payment->refund()->getDetail('amount'));
    }

    public function testTheFeaturesUseTheDriverThatPurchasedTheInvoice(): void
    {
        $purchasedBy = null;

        $payment = $this->manager()->via('feature');
        $payment->purchase((new Invoice)->amount(1000), function ($driver) use (&$purchasedBy) {
            $purchasedBy = spl_object_id($driver);
        });

        $inquiry = $payment->inquiry();

        $this->assertSame($purchasedBy, $inquiry->getDetail('instance'));
        $this->assertSame(FeatureDriver::TRANSACTION_ID, $inquiry->getDetail('transactionId'));
    }

    public function testVerifyKeepsTheReferenceIdOfThePaymentForTheFeatures(): void
    {
        $payment = $this->manager()->via('feature')->transactionId('transaction-1');

        $payment->verify();

        $this->assertSame(FeatureDriver::REFERENCE_ID, $payment->getInvoice()->getReferenceId());
        $this->assertSame(FeatureDriver::REFERENCE_ID, $payment->refund()->getDetail('referenceId'));
    }

    public function testTheReferenceIdCanBeSetThroughThePayment(): void
    {
        $payment = $this->manager();

        $this->assertSame($payment, $payment->referenceId('reference-1'));
        $this->assertSame('reference-1', $payment->getInvoice()->getReferenceId());
    }

    public function testSwitchingTheDriverLeavesTheDriverOfThePreviousOneBehind(): void
    {
        $payment = $this->manager()->via('bar');
        $payment->purchase((new Invoice)->amount(1000));

        $receipt = $payment->via('feature')->refund();

        $this->assertSame(FeatureDriver::DRIVER_NAME, $receipt->getDriver());
    }

    public function testSelectingTheDriverAgainKeepsThePaymentItIsWorkingOn(): void
    {
        $purchasedBy = null;

        $payment = $this->manager()->via('feature');
        $payment->purchase((new Invoice)->amount(1000), function ($driver) use (&$purchasedBy) {
            $purchasedBy = spl_object_id($driver);
        });

        $this->assertSame($purchasedBy, $payment->via('feature')->inquiry()->getDetail('instance'));
    }

    public function testAnotherTransactionIdForgetsTheReferenceIdOfThePreviousPayment(): void
    {
        $payment = $this->manager()->via('feature')->transactionId('transaction-1');
        $payment->verify();

        $receipt = $payment->transactionId('transaction-2')->refund();

        $this->assertSame('transaction-2', $receipt->getDetail('transactionId'));
        $this->assertNull($receipt->getDetail('referenceId'));
    }

    private function manager(): MockPaymentManager
    {
        $config = $this->config();

        $config['map']['feature'] = FeatureDriver::class;
        $config['drivers']['feature'] = ['callbackUrl' => '/callback'];
        $config['map']['exploding'] = ExplodingDriver::class;
        $config['drivers']['exploding'] = ['callbackUrl' => '/callback'];
        $config['map']['exploding-feature'] = ExplodingFeatureDriver::class;
        $config['drivers']['exploding-feature'] = ['callbackUrl' => '/callback'];

        return new MockPaymentManager($config);
    }
}
