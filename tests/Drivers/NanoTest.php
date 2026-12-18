<?php

namespace Shetabit\Multipay\Tests\Drivers;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Shetabit\Multipay\Drivers\Nano\Nano;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PreviouslyVerifiedException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Exceptions\TimeoutException;
use Shetabit\Multipay\Invoice;
use stdClass;

class NanoTest extends DriverTestCase
{
    /**
     * The vector of xno-binding v1, option C: order-0001, paid with 0.05 XNO to the burn account.
     */
    private const PAY_TO = 'nano_1111111111111111111111111111111111111111111111111111hifc8npp';
    private const AMOUNT_RAW = '50000000000000000000000000000';
    private const ORDER = 'order-0001';
    private const REPRESENTATIVE = 'nano_33q9dassq66es6mcay83n5kypqgpzjikr9bkc9ope9xch1borfphgehj4ozj';
    private const PAYER = 'nano_3t6k35gi95xu6tergt6p69ck76ogmitsa8mnijtpxm9fkcm736xtoncuohr3';
    private const HASH = '991CF190094C00F0B68E2E5F75F6BEE95A2E0BD93CEAA4A6734DB9F19B728918';

    private string $directory = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = $this->makeTemporaryDirectory('nano');
        MemoryClaimStore::$claims = [];
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->directory);

        parent::tearDown();
    }

    protected function driverName() : string
    {
        return 'nano';
    }

    protected function driverClass() : string
    {
        return Nano::class;
    }

    public function testTheDriverIsOffUntilAnAccountIsConfigured(): void
    {
        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('no valid payTo account');

        $this->driver()->amount('0.05')->purchase();
    }

    public function testPurchaseRefusesAnAccountWithAWrongChecksum(): void
    {
        $this->expectException(PurchaseFailedException::class);

        $this->driver(['payTo' => substr(self::PAY_TO, 0, -1).'q'])->amount('0.05')->purchase();
    }

    public function testPurchaseBindsTheInvoiceToItsRepresentative(): void
    {
        $driver = $this->configuredDriver();
        $this->fakeHttp($driver, []);

        $this->assertSame(self::ORDER, $driver->detail('orderId', self::ORDER)->amount('0.05')->purchase());
        $this->assertSame(self::ORDER, $driver->getInvoice()->getTransactionId());
        $this->assertSame(self::AMOUNT_RAW, $driver->getInvoice()->getDetail('nanoAmountRaw'));
        $this->assertSame(self::REPRESENTATIVE, $driver->getInvoice()->getDetail('nanoRepresentative'));
        $this->assertSame(0, $this->requestCount(), 'A purchase does not talk to the node.');
    }

    public function testPurchaseTakesTheUuidOfTheInvoiceAsTheOrderByDefault(): void
    {
        $invoice = new Invoice();

        $this->assertSame((string) $invoice->getUuid(), $this->configuredDriver([], $invoice)->amount(1)->purchase());
    }

    public function testPurchaseRefusesAnAmountOfZeroOrBelowOneRaw(): void
    {
        $this->expectException(PurchaseFailedException::class);

        $this->configuredDriver()->amount('0.'.str_repeat('0', 30).'1')->purchase();
    }

    public function testPurchaseRefusesAnAmountNoAccountCanHold(): void
    {
        $this->expectException(PurchaseFailedException::class);

        $this->configuredDriver()->amount('1000000000')->purchase();
    }

    public function testAFloatAmountIsDerivedWithoutTheNoiseOfFloatArithmetic(): void
    {
        $driver = $this->configuredDriver();
        $driver->amount(0.03 + 0.02)->purchase();

        $this->assertSame(self::AMOUNT_RAW, $driver->getInvoice()->getDetail('nanoAmountRaw'));
    }

    public function testPurchaseKeepsTheTermsOfTheSendOnTheInvoice(): void
    {
        $driver = $this->configuredDriver();
        $driver->detail('orderId', self::ORDER)->amount('0.05')->purchase();

        $this->assertSame(self::PAY_TO, $driver->getInvoice()->getDetail('nanoPayTo'));
        $this->assertSame(self::AMOUNT_RAW, $driver->getInvoice()->getDetail('nanoAmountRaw'));
        $this->assertSame(self::REPRESENTATIVE, $driver->getInvoice()->getDetail('nanoRepresentative'));
    }

    public function testPayRedirectsToThePaymentPageWithTheTerms(): void
    {
        $driver = $this->configuredDriver([
            'paymentPageUrl' => 'https://example.com/pay',
            'callbackUrl' => 'https://example.com/callback',
        ]);
        $driver->detail('orderId', self::ORDER)->amount('0.05')->purchase();

        $form = $driver->pay();

        $this->assertSame('https://example.com/pay', $form->getAction());
        $this->assertSame('GET', $form->getMethod());
        $this->assertSame(
            [
                'account' => self::PAY_TO,
                'amount' => self::AMOUNT_RAW,
                'representative' => self::REPRESENTATIVE,
                'order' => self::ORDER,
                'callback' => 'https://example.com/callback',
            ],
            $form->getInputs()
        );
    }

    public function testPayFailsBeforeTheInvoiceIsPurchased(): void
    {
        $this->expectException(PurchaseFailedException::class);

        $this->configuredDriver()->pay();
    }

    public function testPayNeedsAPaymentPage(): void
    {
        $driver = $this->configuredDriver(['paymentPageUrl' => '']);
        $driver->amount('0.05')->purchase();

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('payment page');

        $driver->pay();
    }

    public function testVerifyReturnsAReceiptForABoundExactSend(): void
    {
        $driver = $this->verifyingDriver();
        $this->fakeHttp($driver, [$this->jsonResponse($this->block())]);
        $this->fakeRequest(['hash' => strtolower(self::HASH)]);

        $receipt = $driver->verify();

        $this->assertSame('nano', $receipt->getDriver());
        $this->assertSame(self::HASH, $receipt->getReferenceId());
        $this->assertSame(self::AMOUNT_RAW, $receipt->getDetail('amountRaw'));
        $this->assertSame(self::PAYER, $receipt->getDetail('payer'));
        $this->assertRequestedUrl('https://node.example.com/rpc');
        $this->assertSame(
            ['action' => 'block_info', 'json_block' => 'true', 'hash' => self::HASH],
            $this->requestJson()
        );
    }

    public function testVerifyRefusesASendOfAnotherAmount(): void
    {
        $driver = $this->verifyingDriver();
        $this->fakeHttp($driver, [$this->jsonResponse($this->block(['amount' => '49999999999999999999999999999']))]);
        $this->fakeRequest(['hash' => self::HASH]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('amount');

        $driver->verify();
    }

    public function testVerifyRefusesASendMadeForAnotherInvoice(): void
    {
        $driver = $this->verifyingDriver([], 'order-0002');
        $this->fakeHttp($driver, [$this->jsonResponse($this->block())]);
        $this->fakeRequest(['hash' => self::HASH]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('representative');

        $driver->verify();
    }

    public function testVerifyReadsAnUnconfirmedSendAgain(): void
    {
        $driver = $this->verifyingDriver();
        $this->fakeHttp($driver, [
            $this->jsonResponse($this->block(['confirmed' => 'false'])),
            $this->jsonResponse($this->block()),
        ]);
        $this->fakeRequest(['hash' => self::HASH]);

        $this->assertSame(self::HASH, $driver->verify()->getReferenceId());
        $this->assertSame(2, $this->requestCount());
    }

    public function testVerifyTimesOutWhenTheSendStaysUnconfirmed(): void
    {
        $driver = $this->verifyingDriver();
        $this->fakeHttp($driver, array_fill(0, 3, $this->jsonResponse($this->block(['confirmed' => 'false']))));
        $this->fakeRequest(['hash' => self::HASH]);

        try {
            $driver->verify();
            $this->fail('An unconfirmed send was accepted.');
        } catch (TimeoutException $e) {
            $this->assertStringContainsString('not confirmed', $e->getMessage());
        }

        $this->assertSame(3, $this->requestCount());
        $this->assertFileDoesNotExist($this->directory.'claims.log');
    }

    public function testVerifyWaitsOneSecondBetweenTwoReadsByDefault(): void
    {
        $invoice = new Invoice()->amount('0.05')->transactionId(self::ORDER);
        $settings = $this->settings([
            'payTo' => self::PAY_TO,
            'nodeUrl' => 'https://node.example.com/rpc',
            'claimsFile' => $this->directory.'claims.log',
        ]);
        $driver = new class ($invoice, $settings) extends Nano {
            /** @var list<float> */
            public array $pauses = [];

            protected function pause(float $seconds): void
            {
                $this->pauses[] = $seconds;
            }
        };
        $this->fakeHttp($driver, array_fill(0, 3, $this->jsonResponse($this->block(['confirmed' => 'false']))));
        $this->fakeRequest(['hash' => self::HASH]);

        try {
            $driver->verify();
            $this->fail('An unconfirmed send was accepted.');
        } catch (TimeoutException) {
            $this->assertSame([1.0, 1.0], $driver->pauses);
        }
    }

    public function testTheTriesOfAnUnconfirmedSendAreConfigurable(): void
    {
        $driver = $this->verifyingDriver(['confirmationTries' => 1]);
        $this->fakeHttp($driver, [$this->jsonResponse($this->block(['confirmed' => 'false']))]);
        $this->fakeRequest(['hash' => self::HASH]);

        try {
            $driver->verify();
            $this->fail('An unconfirmed send was accepted.');
        } catch (TimeoutException) {
            $this->assertSame(1, $this->requestCount());
        }
    }

    public function testVerifyFailsWithTheErrorOfTheNode(): void
    {
        $driver = $this->verifyingDriver();
        $this->fakeHttp($driver, [$this->jsonResponse(['error' => 'Block not found'])]);
        $this->fakeRequest(['hash' => self::HASH]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('Block not found');

        $driver->verify();
    }

    #[DataProvider('unreachableNodes')]
    public function testVerifyFailsWhenTheNodeIsNotReachable(string $error): void
    {
        $driver = $this->verifyingDriver();
        $this->fakeHttp($driver, [new ConnectException($error, new Request('POST', 'rpc'))]);
        $this->fakeRequest(['hash' => self::HASH]);

        try {
            $driver->verify();
            $this->fail('The verification did not fail.');
        } catch (InvalidPaymentException $e) {
            $this->assertNotInstanceOf(TimeoutException::class, $e);
            $this->assertSame('The Nano node could not be reached.', $e->getMessage());
            $this->assertInstanceOf(ConnectException::class, $e->getPrevious());
        }
    }

    public static function unreachableNodes(): array
    {
        return [
            'a refused connection' => ['cURL error 7: Failed to connect to node.example.com: Connection refused'],
            'a timeout' => ['cURL error 28: Operation timed out after 10001 milliseconds'],
        ];
    }

    public function testTheNodeRequestTimesOutAfterTenSecondsByDefault(): void
    {
        $driver = $this->verifyingDriver();
        $this->fakeHttp($driver, [$this->jsonResponse($this->block())]);
        $this->fakeRequest(['hash' => self::HASH]);

        $driver->verify();

        $this->assertSame(10.0, $this->httpHistory[0]['options']['timeout']);
        $this->assertSame(3.0, $this->httpHistory[0]['options']['connect_timeout']);
    }

    public function testTheTimeoutsOfTheNodeRequestAreConfigurable(): void
    {
        $driver = $this->verifyingDriver(['timeout' => 4, 'connectTimeout' => 1.5]);
        $this->fakeHttp($driver, [$this->jsonResponse($this->block())]);
        $this->fakeRequest(['hash' => self::HASH]);

        $driver->verify();

        $this->assertSame(4.0, $this->httpHistory[0]['options']['timeout']);
        $this->assertSame(1.5, $this->httpHistory[0]['options']['connect_timeout']);
    }

    public function testVerifyNeedsANode(): void
    {
        $driver = $this->verifyingDriver(['nodeUrl' => '']);
        $this->fakeHttp($driver, []);
        $this->fakeRequest(['hash' => self::HASH]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('no node');

        $driver->verify();
    }

    public function testVerifyDoesNotFollowARedirectOfTheNode(): void
    {
        $driver = $this->verifyingDriver();
        $this->fakeHttp($driver, [
            $this->response('', 302, ['Location' => 'http://127.0.0.1:7076/']),
            $this->jsonResponse($this->block()),
        ]);
        $this->fakeRequest(['hash' => self::HASH]);

        try {
            $driver->verify();
            $this->fail('A redirect of the node was followed.');
        } catch (InvalidPaymentException $e) {
            $this->assertStringContainsString('did not return the block', $e->getMessage());
        }

        $this->assertCount(1, $this->httpHistory);
    }

    public function testVerifyRefusesTheSameBlockTwiceAlsoAfterARestart(): void
    {
        $first = $this->verifyingDriver();
        $this->fakeHttp($first, [$this->jsonResponse($this->block())]);
        $this->fakeRequest(['hash' => self::HASH]);
        $first->verify();

        // A new driver reads the claims file again, as a new process would.
        $second = $this->verifyingDriver();
        $this->fakeHttp($second, [$this->jsonResponse($this->block())]);

        $this->expectException(PreviouslyVerifiedException::class);

        $second->verify();
    }

    public function testVerifyNeedsTheTransactionIdOfThePayment(): void
    {
        $driver = $this->configuredDriver([], new Invoice()->amount('0.05'));
        $this->fakeHttp($driver, []);
        $this->fakeRequest(['hash' => self::HASH]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('The transaction id of the payment is missing.');

        $driver->verify();
    }

    public function testVerifyNeedsABlockHash(): void
    {
        $driver = $this->verifyingDriver();
        $this->fakeHttp($driver, []);
        $this->fakeRequest(['hash' => 'not-a-hash']);

        $this->expectException(InvalidPaymentException::class);

        $driver->verify();
    }

    public function testTheClaimStoreOfTheApplicationGoesBeforeTheClaimsFile(): void
    {
        $driver = $this->verifyingDriver(['claimStore' => new MemoryClaimStore()]);
        $this->fakeHttp($driver, [$this->jsonResponse($this->block())]);
        $this->fakeRequest(['hash' => self::HASH]);

        $driver->verify();

        $this->assertSame([self::HASH => self::ORDER], MemoryClaimStore::$claims);
        $this->assertFileDoesNotExist($this->directory.'claims.log');
    }

    public function testTheClaimStoreCanBeGivenByItsClassName(): void
    {
        MemoryClaimStore::$claims = [self::HASH => self::ORDER];
        $driver = $this->verifyingDriver(['claimsFile' => '', 'claimStore' => MemoryClaimStore::class]);
        $this->fakeHttp($driver, [$this->jsonResponse($this->block())]);
        $this->fakeRequest(['hash' => self::HASH]);

        $this->expectException(PreviouslyVerifiedException::class);

        $driver->verify();
    }

    public function testVerifyRefusesABlockTheClaimStoreKnowsForAnotherInvoice(): void
    {
        MemoryClaimStore::$claims = [self::HASH => 'order-0002'];
        $driver = $this->verifyingDriver(['claimStore' => new MemoryClaimStore()]);
        $this->fakeHttp($driver, [$this->jsonResponse($this->block())]);
        $this->fakeRequest(['hash' => self::HASH]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('another invoice');

        $driver->verify();
    }

    public function testVerifyNeedsAClaimStore(): void
    {
        $driver = $this->verifyingDriver(['claimsFile' => '', 'claimStore' => null]);
        $this->fakeHttp($driver, []);
        $this->fakeRequest(['hash' => self::HASH]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('no claim store');

        $driver->verify();
    }

    public function testVerifyRefusesAClaimStoreOfAnotherKind(): void
    {
        $driver = $this->verifyingDriver(['claimStore' => stdClass::class]);
        $this->fakeHttp($driver, []);
        $this->fakeRequest(['hash' => self::HASH]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('no claim store');

        $driver->verify();
    }

    private function configuredDriver(array $settings = [], Invoice|null $invoice = null): Nano
    {
        return $this->driver(array_merge([
            'payTo' => self::PAY_TO,
            'nodeUrl' => 'https://node.example.com/rpc',
            'claimsFile' => $this->directory.'claims.log',
            'confirmationDelay' => 0,
        ], $settings), $invoice);
    }

    private function verifyingDriver(array $settings = [], string $order = self::ORDER): Nano
    {
        $invoice = new Invoice()->amount('0.05')->transactionId($order);

        return $this->configuredDriver($settings, $invoice);
    }

    /**
     * A block_info answer of a node for the send of the vector.
     */
    private function block(array $overrides = []): array
    {
        return array_merge([
            'block_account' => self::PAYER,
            'amount' => self::AMOUNT_RAW,
            'confirmed' => 'true',
            'subtype' => 'send',
            'local_timestamp' => (string) time(),
            'contents' => [
                'type' => 'state',
                'link_as_account' => self::PAY_TO,
                'representative' => self::REPRESENTATIVE,
            ],
        ], $overrides);
    }
}
