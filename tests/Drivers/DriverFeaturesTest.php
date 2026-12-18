<?php

namespace Shetabit\Multipay\Tests\Drivers;

use FilesystemIterator;
use PHPUnit\Framework\Attributes\DataProvider;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionMethod;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Constants\Feature;
use Shetabit\Multipay\Payment;
use Shetabit\Multipay\Tests\TestCase;

/**
 * An application can only switch to another driver when the drivers share
 * their methods, so a driver offers what the gateway can do beyond purchase,
 * pay and verify through the feature contracts, not through methods of its own.
 */
class DriverFeaturesTest extends TestCase
{
    #[DataProvider('drivers')]
    public function testADriverHasNoPublicMethodsBesideItsContracts(string $driver): void
    {
        $allowed = $this->publicMethodsOf(Driver::class);

        foreach (Feature::cases() as $feature) {
            if ($feature->isSupportedBy($driver)) {
                $allowed[] = $feature->value;
            }
        }

        $this->assertSame(
            [],
            array_values(array_diff($this->publicMethodsOf($driver), $allowed)),
            "Make these methods of $driver protected, or offer them through a feature contract."
        );
    }

    /**
     * The driver classes in the src/Drivers directory, the strategies of the drivers included.
     */
    public static function drivers(): array
    {
        $root = dirname(__DIR__, 2).'/src/';
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
            $root.'Drivers',
            FilesystemIterator::SKIP_DOTS
        ));
        $drivers = [];

        foreach ($files as $file) {
            if (!preg_match('/^[A-Z]\w*\.php$/', $file->getFilename())) {
                continue;
            }

            $class = 'Shetabit\\Multipay\\'.str_replace('/', '\\', substr($file->getPathname(), strlen($root), -4));

            if (is_subclass_of($class, Driver::class) && !new ReflectionClass($class)->isAbstract()) {
                $drivers[$class] = [$class];
            }
        }

        ksort($drivers);

        return $drivers;
    }

    /**
     * The features of a driver are known from its class, without creating it.
     */
    #[DataProvider('featuresOfTheDrivers')]
    public function testThePaymentKnowsTheFeaturesOfADriver(string $driver, array $features): void
    {
        $this->assertSame($features, new Payment($this->config())->via($driver)->features());
    }

    public static function featuresOfTheDrivers(): array
    {
        return [
            'asanpardakht' => ['asanpardakht', [Feature::REVERSE, Feature::CANCEL]],
            'bajet' => ['bajet', [Feature::INQUIRY]],
            'digipay' => ['digipay', [Feature::REVERSE, Feature::REFUND, Feature::DELIVER]],
            'snapppay' => ['snapppay', [
                Feature::INQUIRY,
                Feature::CHECK_ELIGIBILITY,
                Feature::SETTLE,
                Feature::REVERSE,
                Feature::CANCEL,
                Feature::UPDATE,
            ]],
            'torobpay' => ['torobpay', [
                Feature::INQUIRY,
                Feature::CHECK_ELIGIBILITY,
                Feature::SETTLE,
                Feature::REVERSE,
                Feature::CANCEL,
                Feature::UPDATE,
            ]],
            'xendit' => ['xendit', [Feature::INQUIRY]],
            'zarinpal' => ['zarinpal', [Feature::INQUIRY, Feature::REVERSE]],
            'local' => ['local', []],
        ];
    }

    /**
     * @return list<string>
     */
    private function publicMethodsOf(string $class): array
    {
        return array_map(
            fn (ReflectionMethod $method) => $method->getName(),
            new ReflectionClass($class)->getMethods(ReflectionMethod::IS_PUBLIC)
        );
    }
}
