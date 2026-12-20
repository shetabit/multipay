<?php

namespace Shetabit\Multipay\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use ReflectionMethod;
use Shetabit\Multipay\Constants\Feature;
use Shetabit\Multipay\Contracts\Inquirable;
use Shetabit\Multipay\Contracts\Refundable;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Payment;
use Shetabit\Multipay\Tests\Drivers\BarDriver;
use Shetabit\Multipay\Tests\Drivers\FeatureDriver;

class FeatureTest extends TestCase
{
    /**
     * The methods a contract has beside the one that runs its feature.
     */
    private const array OTHER_METHODS = ['refund' => ['supportsPartialRefunds']];

    #[DataProvider('features')]
    public function testEachFeatureHasASmallContract(Feature $feature): void
    {
        $contract = new ReflectionClass($feature->contract());

        $this->assertTrue($contract->isInterface());
        $this->assertSame([], $contract->getInterfaceNames());
        $this->assertSame(
            [$feature->value, ...(self::OTHER_METHODS[$feature->value] ?? [])],
            array_map(fn (ReflectionMethod $method) => $method->getName(), $contract->getMethods())
        );
    }

    #[DataProvider('features')]
    public function testThePaymentOffersEachFeatureUnderTheSameName(Feature $feature): void
    {
        $method = new ReflectionMethod(Payment::class, $feature->value);
        $contract = new ReflectionMethod($feature->contract(), $feature->value);

        $this->assertTrue($method->isPublic());
        $this->assertSame((string) $contract->getReturnType(), (string) $method->getReturnType());
        $this->assertSame($contract->getNumberOfParameters(), $method->getNumberOfParameters());
    }

    public static function features(): array
    {
        $features = [];

        foreach (Feature::cases() as $feature) {
            $features[$feature->value] = [$feature];
        }

        return $features;
    }

    public function testItTellsWhetherADriverClassSupportsIt(): void
    {
        $this->assertTrue(Feature::REFUND->isSupportedBy(FeatureDriver::class));
        $this->assertFalse(Feature::REFUND->isSupportedBy(BarDriver::class));
    }

    public function testItTellsWhetherADriverSupportsIt(): void
    {
        $driver = new BarDriver(new Invoice, []);

        $this->assertFalse(Feature::INQUIRY->isSupportedBy($driver));
        $this->assertTrue(Feature::INQUIRY->isSupportedBy(new FeatureDriver(new Invoice, [])));
    }

    public function testItNamesItsContract(): void
    {
        $this->assertSame(Inquirable::class, Feature::INQUIRY->contract());
        $this->assertSame(Refundable::class, Feature::REFUND->contract());
    }
}
