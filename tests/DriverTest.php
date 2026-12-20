<?php

namespace Shetabit\Multipay\Tests;

use FilesystemIterator;
use PHPUnit\Framework\Attributes\DataProvider;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionMethod;
use Shetabit\Multipay\Constants\IranCurrency;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\InvalidRefundException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Request;
use Shetabit\Multipay\Tests\Drivers\BarDriver;
use Exception;

class DriverTest extends TestCase
{
    public function testItExposesTheGivenInvoice(): void
    {
        $invoice = new Invoice;
        $driver = new BarDriver($invoice, []);

        $this->assertSame($invoice, $driver->getInvoice());
    }

    public function testTheInvoiceCanBeReplaced(): void
    {
        $driver = new BarDriver(new Invoice, []);
        $invoice = new Invoice;

        $this->assertSame($driver, $driver->invoice($invoice));
        $this->assertSame($invoice, $driver->getInvoice());
    }

    public function testItReadsTheGivenRequest(): void
    {
        $driver = new BarDriver(new Invoice, []);
        $request = new Request([], ['status' => 'OK']);

        $this->assertSame($driver, $driver->request($request));
        $this->assertSame($request, $driver->getRequest());
    }

    public function testWithoutARequestItReadsTheSuperGlobalsEveryTime(): void
    {
        $driver = new BarDriver(new Invoice, []);

        $this->fakeRequest(['status' => 'OK']);
        $this->assertSame('OK', $driver->getRequest()->input('status'));

        $this->fakeRequest(['status' => 'NOK']);
        $this->assertSame('NOK', $driver->getRequest()->input('status'));
    }

    public function testTheAmountIsSetOnTheInvoice(): void
    {
        $driver = new BarDriver(new Invoice, []);

        $this->assertSame($driver, $driver->amount(10000));
        $this->assertSame(10000, $driver->getInvoice()->getAmount());
    }

    public function testAnInvalidAmountIsRejected(): void
    {
        $driver = new BarDriver(new Invoice, []);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Amount value should be a number (integer or float).');

        $driver->amount('not-a-number');
    }

    public function testADetailIsSetOnTheInvoice(): void
    {
        $driver = new BarDriver(new Invoice, []);

        $this->assertSame($driver, $driver->detail('foo', 'bar'));
        $this->assertSame(['foo' => 'bar'], $driver->getInvoice()->getDetails());
    }

    public function testMultipleDetailsCanBeSetUsingAnArray(): void
    {
        $driver = new BarDriver(new Invoice, []);
        $driver->detail(['foo' => 'bar', 'john' => 'doe']);

        $this->assertSame(['foo' => 'bar', 'john' => 'doe'], $driver->getInvoice()->getDetails());
    }

    public function testItBuildsARedirectionForm(): void
    {
        $driver = new BarDriver(new Invoice, []);

        $form = $driver->redirectWithForm('https://example.com/pay', ['amount' => 10000], 'GET');

        $this->assertInstanceOf(RedirectionForm::class, $form);
        $this->assertSame('https://example.com/pay', $form->getAction());
        $this->assertSame(['amount' => 10000], $form->getInputs());
        $this->assertSame('GET', $form->getMethod());
    }

    public function testARedirectionFormIsSubmittedUsingPostByDefault(): void
    {
        $driver = new BarDriver(new Invoice, []);

        $form = $driver->redirectWithForm('https://example.com/pay');

        $this->assertSame([], $form->getInputs());
        $this->assertSame('POST', $form->getMethod());
    }

    public function testItNormalizesPriceWithTomanCurrency(): void
    {
        $driver = new BarDriver(new Invoice, ['currency' => IranCurrency::TOMAN]);

        $this->assertSame(10000, $driver->normalizePrice(1000));
        $this->assertSame(1050.0, $driver->normalizePrice(105.0));
    }

    public function testItNormalizesPriceWithRialCurrency(): void
    {
        $driver = new BarDriver(new Invoice, ['currency' => IranCurrency::RIAL]);

        $this->assertSame(1000, $driver->normalizePrice(1000));
        $this->assertSame(105.5, $driver->normalizePrice(105.5));
    }

    #[DataProvider('numericUuids')]
    public function testANumericUuidIsSentAsItIs(string|int $uuid, int $expected): void
    {
        $this->assertSame($expected, $this->numericUuid($uuid));
    }

    public static function numericUuids(): array
    {
        return [
            'a number' => [1234, 1234],
            'a numeric string' => ['1234', 1234],
            'eighteen digits' => ['999999999999999999', 999999999999999999],
        ];
    }

    #[DataProvider('otherUuids')]
    public function testAnyOtherUuidBecomesANumberOfFifteenDigits(string|int $uuid): void
    {
        $number = $this->numericUuid($uuid);

        $this->assertMatchesRegularExpression('/^[1-9]\d{14}$/', (string) $number);
        $this->assertSame($number, $this->numericUuid($uuid));
    }

    public static function otherUuids(): array
    {
        return [
            'a uuid' => ['76be7924-bce9-4448-b683-d5e5f13f60e3'],
            'letters' => ['order-1'],
            'nineteen digits' => ['1234567890123456789'],
            'a leading zero' => ['01234'],
            'zero' => [0],
            'a negative number' => [-1234],
        ];
    }

    public function testTheNumberOfAUuidNeverChanges(): void
    {
        $this->assertSame(545984413035487, $this->numericUuid('76be7924-bce9-4448-b683-d5e5f13f60e3'));
        $this->assertSame(533768010000024, $this->numericUuid('order-1'));
    }

    public function testUuidsThatCrc32MixesUpGetDifferentNumbers(): void
    {
        $this->assertSame(crc32('plumless'), crc32('buckeroo'));

        $this->assertNotSame($this->numericUuid('plumless'), $this->numericUuid('buckeroo'));
    }

    public function testTheUuidOfTheInvoiceIsUsedByDefault(): void
    {
        $this->assertSame(42, $this->numericUuid(null, (new Invoice)->uuid(42)));
    }

    public function testNoDriverChangesTheUuidOfTheInvoice(): void
    {
        $sources = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(dirname(__DIR__) . '/src/Drivers', FilesystemIterator::SKIP_DOTS)
        );

        foreach ($sources as $source) {
            if ($source->getExtension() !== 'php') {
                continue;
            }

            $this->assertDoesNotMatchRegularExpression(
                '/->uuid\(|crc32\(/',
                (string) file_get_contents($source->getPathname()),
                $source->getFilename() . ' must keep the uuid of the invoice; numericUuid() gives it as a number.'
            );
        }
    }

    #[DataProvider('wholeRefunds')]
    public function testARefundOfTheWholePaymentIsAccepted(int|float|null $amount): void
    {
        $this->requireWholeRefund($amount, (new Invoice)->amount(1000));

        $this->addToAssertionCount(1);
    }

    public static function wholeRefunds(): array
    {
        return [
            'no amount' => [null],
            'the amount of the invoice' => [1000],
            'the amount of the invoice as a float' => [1000.0],
        ];
    }

    public function testARefundOfAPartOfThePaymentIsRefused(): void
    {
        $this->expectException(InvalidRefundException::class);
        $this->expectExceptionMessage('The gateway can only refund the whole amount of the payment.');

        $this->requireWholeRefund(300, (new Invoice)->amount(1000));
    }

    public function testAFailedRefundIsAnInvalidPaymentToo(): void
    {
        $this->assertInstanceOf(InvalidPaymentException::class, new InvalidRefundException());
    }

    public function testAMissingReferenceIdThrowsTheGivenException(): void
    {
        $driver = new BarDriver(new Invoice, []);

        try {
            new ReflectionMethod($driver, 'requireReferenceId')->invoke($driver, InvalidRefundException::class);

            $this->fail('requireReferenceId() did not fail.');
        } catch (InvalidRefundException $exception) {
            $this->assertSame('The reference id of the payment is missing.', $exception->getMessage());
        }
    }

    public function testAMissingReferenceIdThrowsAnInvalidPaymentByDefault(): void
    {
        $driver = new BarDriver(new Invoice, []);

        try {
            new ReflectionMethod($driver, 'requireReferenceId')->invoke($driver);

            $this->fail('requireReferenceId() did not fail.');
        } catch (InvalidPaymentException $exception) {
            $this->assertSame(InvalidPaymentException::class, $exception::class);
            $this->assertSame('The reference id of the payment is missing.', $exception->getMessage());
        }
    }

    private function requireWholeRefund(int|float|null $amount, Invoice $invoice): void
    {
        $driver = new BarDriver($invoice, []);

        new ReflectionMethod($driver, 'requireWholeRefund')->invoke($driver, $amount);
    }

    private function numericUuid(string|int|null $uuid, Invoice $invoice = new Invoice()): int
    {
        $driver = new BarDriver($invoice, []);

        return new ReflectionMethod($driver, 'numericUuid')->invoke($driver, $uuid);
    }
}
