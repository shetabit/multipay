<?php

namespace Shetabit\Multipay\Tests\Drivers;

use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Shetabit\Multipay\Drivers\Saman\Saman;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Invoice;
use SoapClient;

#[RequiresPhpExtension('soap')]
class SamanTest extends DriverTestCase
{
    /**
     * The calls the fake soap client received, in order.
     */
    private array $soapCalls = [];

    protected function driverName() : string
    {
        return 'saman';
    }

    protected function driverClass() : string
    {
        return Saman::class;
    }

    public function testPurchaseReturnsTheResNumAsTheTransactionId(): void
    {
        $driver = $this->samanWith(['RequestToken' => 'token-1'], new Invoice()->uuid('order-1'));

        $this->assertSame('order-1', $driver->amount(1000)->purchase());
        $this->assertSame('order-1', $driver->getInvoice()->getTransactionId());
        $this->assertSame(
            [['RequestToken', [$this->settings()['merchantId'], 'order-1', 10000, '']]],
            $this->soapCalls
        );
    }

    public function testPurchaseKeepsTheTokenForThePaymentPage(): void
    {
        $driver = $this->samanWith(['RequestToken' => 'token-1'], new Invoice()->uuid('order-1'));
        $driver->amount(1000)->purchase();

        $this->assertSame('token-1', $driver->getInvoice()->getDetail('token'));
        $this->assertSame(
            ['Token' => 'token-1', 'RedirectUrl' => $this->settings()['callbackUrl']],
            $driver->pay()->getInputs()
        );
    }

    public function testVerifyAcceptsTheCallbackOfThePurchase(): void
    {
        $transactionId = $this->samanWith(['RequestToken' => 'token-1'], new Invoice()->uuid('order-1'))
            ->amount(1000)
            ->purchase();

        $this->fakeRequest(['ResNum' => 'order-1', 'RefNum' => 'ref-1', 'TraceNo' => 'trace-1']);
        $this->soapCalls = [];

        $receipt = $this->samanWith(['VerifyTransaction' => 10000], new Invoice()->transactionId($transactionId))
            ->amount(1000)
            ->verify();

        $this->assertSame('ref-1', $receipt->getReferenceId());
        $this->assertSame('trace-1', $receipt->getDetail('traceNo'));
        $this->assertSame([['VerifyTransaction', ['ref-1', $this->settings()['merchantId']]]], $this->soapCalls);
    }

    public function testVerifyRefusesTheCallbackOfAnotherPurchaseWithoutAskingTheGateway(): void
    {
        $this->fakeRequest(['ResNum' => 'order-2', 'RefNum' => 'ref-2']);
        $driver = $this->samanWith(['VerifyTransaction' => 10000], new Invoice()->transactionId('order-1'));

        try {
            $driver->amount(1000)->verify();
            $this->fail('The callback of another purchase was accepted.');
        } catch (InvalidPaymentException $exception) {
            $this->assertSame(-101, $exception->getCode());
            $this->assertSame([], $this->soapCalls);
        }
    }

    public function testVerifyNeedsTheTransactionIdOfThePayment(): void
    {
        $this->fakeRequest(['RefNum' => 'ref-1']);
        $driver = $this->samanWith(['VerifyTransaction' => 10000]);

        try {
            $driver->amount(1000)->verify();
            $this->fail('A callback was accepted without the transaction id of the payment.');
        } catch (InvalidPaymentException) {
            $this->assertSame([], $this->soapCalls);
        }
    }

    public function testVerifyReversesAPaymentOfAnotherAmount(): void
    {
        $this->fakeRequest(['ResNum' => 'order-1', 'RefNum' => 'ref-1']);
        $driver = $this->samanWith(['VerifyTransaction' => 5000], new Invoice()->transactionId('order-1'));
        $settings = $this->settings();

        try {
            $driver->amount(1000)->verify();
            $this->fail('A payment of another amount was accepted.');
        } catch (InvalidPaymentException $exception) {
            $this->assertSame(-100, $exception->getCode());
            $this->assertSame(
                ['reverseTransaction1', ['ref-1', $settings['merchantId'], $settings['password'], 5000]],
                $this->soapCalls[1]
            );
        }
    }

    /**
     * A saman driver whose soap client answers each method with the given value.
     */
    private function samanWith(array $answers, Invoice $invoice = new Invoice()): Saman
    {
        $soap = new class ($answers, $this->soapCalls) extends SoapClient {
            public function __construct(private array $answers, private array &$calls)
            {
                parent::__construct(null, ['location' => 'http://localhost', 'uri' => 'urn:saman']);
            }

            public function __call(string $name, array $args): mixed
            {
                $this->calls[] = [$name, $args];

                return $this->answers[$name] ?? null;
            }
        };

        $driver = new class ($invoice, $this->settings()) extends Saman {
            public SoapClient $soap;

            protected function soapClient(string $wsdl): SoapClient
            {
                return $this->soap;
            }
        };
        $driver->soap = $soap;

        return $driver;
    }
}
