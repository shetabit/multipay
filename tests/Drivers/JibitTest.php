<?php

namespace Shetabit\Multipay\Tests\Drivers;

use PHPUnit\Framework\Attributes\DataProvider;
use Shetabit\Multipay\Drivers\Jibit\Jibit;
use Shetabit\Multipay\Drivers\Jibit\JibitClient;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Tests\Support\StubServer;
use Shetabit\Multipay\Constants\IranCurrency;

/**
 * The driver talks to the gateway with cURL through its own client, so it is
 * pointed at the stub http server by overwriting the base url in its settings. Its
 * tokens are cached on disk, so the tests give it a directory of their own.
 */
class JibitTest extends DriverTestCase
{
    private StubServer $server;

    private string $tokenStoragePath;

    protected function setUp() : void
    {
        parent::setUp();

        $this->server = $this->stubServer();
        $this->tokenStoragePath = $this->makeTemporaryDirectory('jibit');
    }

    protected function tearDown() : void
    {
        $this->removeDirectory($this->tokenStoragePath);

        parent::tearDown();
    }

    protected function driverName() : string
    {
        return 'jibit';
    }

    protected function driverClass() : string
    {
        return Jibit::class;
    }

    protected function settings(array $overrides = []) : array
    {
        return parent::settings(array_merge([
            'apiPaymentUrl' => rtrim($this->server->url(), '/'),
            'apiKey' => 'the-api-key',
            'apiSecret' => 'the-api-secret',
            'tokenStoragePath' => $this->tokenStoragePath,
        ], $overrides));
    }

    public function testPurchaseAuthenticatesAndReturnsThePurchaseId(): void
    {
        $this->server->queue([
            $this->stubResponse(['accessToken' => 'the-access-token', 'refreshToken' => 'the-refresh-token']),
            $this->stubResponse([
                'purchaseId' => 'purchase-1',
                'clientReferenceNumber' => 'reference-1',
                'pspSwitchingUrl' => 'https://napi.jibit.ir/pay/purchase-1',
            ]),
        ]);

        $driver = $this->driver(['currency' => IranCurrency::TOMAN]);

        $transactionId = $driver->detail('mobile', '09120000000')->amount(1000)->purchase();

        $this->assertSame('purchase-1', $transactionId);
        $this->assertSame('purchase-1', $driver->getInvoice()->getTransactionId());
        $this->assertSame('reference-1', $driver->getInvoice()->getDetail('referenceNumber'));

        $requests = $this->server->requests();

        $this->assertSame('/tokens', $requests[0]['uri']);
        $this->assertSame('/purchases', $requests[1]['uri']);
        $this->assertSame('Bearer the-access-token', $requests[1]['headers']['authorization']);

        $body = json_decode($requests[1]['body'], true);

        $this->assertSame(10000, $body['amount']);
        $this->assertSame('09120000000', $body['userIdentifier']);
        $this->assertSame('IRR', $body['currency']);
        $this->assertSame($this->settings()['callbackUrl'], $body['callbackUrl']);
    }

    public function testPurchaseSendsTheDetailsOfTheInvoice(): void
    {
        $this->queueTokenAndPurchase();

        $driver = $this->driver(['currency' => IranCurrency::TOMAN]);
        $driver->amount(1000)->detail([
            'mobile' => '09129999999',
            'payerMobileNumber' => '09120000000',
            'checkPayerMobileNumber' => true,
            'payerCardNumbers' => ['6037990000000000', '6219860000000000'],
            'payerNationalCode' => '0012345678',
            'wage' => 50,
            'userIdentifier' => 'user-12',
            'description' => 'Order 12',
            'additionalData' => ['orderId' => 12],
            'switching' => ['terminalIds' => ['terminal-1'], 'autoSwitching' => false],
        ])->purchase();

        $body = $this->purchaseRequestBody();

        $this->assertSame(10000, $body['amount']);
        $this->assertSame(500, $body['wage']);
        $this->assertSame('IRR', $body['currency']);
        $this->assertSame('09120000000', $body['payerMobileNumber']);
        $this->assertTrue($body['checkPayerMobileNumber']);
        $this->assertSame(['6037990000000000', '6219860000000000'], $body['payerCardNumbers']);
        $this->assertSame('0012345678', $body['payerNationalCode']);
        $this->assertSame('user-12', $body['userIdentifier']);
        $this->assertSame('Order 12', $body['description']);
        $this->assertSame(['orderId' => 12], $body['additionalData']);
        $this->assertSame(['terminalIds' => ['terminal-1'], 'autoSwitching' => false], $body['switching']);
        $this->assertArrayNotHasKey('payerCardNumber', $body);
    }

    public function testPurchaseSendsTheMobileDetailAsTheMobileNumberAndTheUserIdentifierOfThePayer(): void
    {
        $this->queueTokenAndPurchase();

        $driver = $this->driver();
        $driver->amount(1000)->detail([
            'mobile' => '09120000000',
            'payerCardNumber' => '6037990000000000',
            'additionalData' => [],
        ])->purchase();

        $body = $this->purchaseRequestBody();

        $this->assertSame('09120000000', $body['payerMobileNumber']);
        $this->assertSame('09120000000', $body['userIdentifier']);
        $this->assertSame('6037990000000000', $body['payerCardNumber']);
        $this->assertStringContainsString('"additionalData":{}', $this->server->requests()[1]['body']);
    }

    public function testPurchaseWorksWithoutAMobileNumber(): void
    {
        $this->queueTokenAndPurchase();

        $driver = $this->driver([], new Invoice()->uuid(1234));
        $transactionId = $driver->amount(1000)->purchase();

        $this->assertSame('purchase-1', $transactionId);

        $body = $this->purchaseRequestBody();

        $this->assertSame('1234', $body['clientReferenceNumber']);
        $this->assertNull($body['userIdentifier']);
        $this->assertSame($this->settings()['description'], $body['description']);
        $this->assertNull($body['additionalData']);

        $optionalFields = [
            'wage',
            'payerMobileNumber',
            'checkPayerMobileNumber',
            'payerCardNumber',
            'payerCardNumbers',
            'payerNationalCode',
            'switching',
        ];

        foreach ($optionalFields as $field) {
            $this->assertArrayNotHasKey($field, $body);
        }
    }

    #[DataProvider('currencies')]
    public function testPurchaseSendsTheAmountAndTheWageInRial(IranCurrency $currency, int $amount, int $wage): void
    {
        $this->queueTokenAndPurchase();

        $driver = $this->driver(['currency' => $currency]);
        $driver->amount(1000)->detail('wage', 50)->purchase();

        $body = $this->purchaseRequestBody();

        $this->assertSame($amount, $body['amount']);
        $this->assertSame($wage, $body['wage']);
        $this->assertSame('IRR', $body['currency']);
    }

    public static function currencies(): array
    {
        return [
            'toman' => [IranCurrency::TOMAN, 10000, 500],
            'rial' => [IranCurrency::RIAL, 1000, 50],
        ];
    }

    public function testThePaymentRequestOfTheClientTakesThePayloadAfterItsParameters(): void
    {
        $this->queueTokenAndPurchase();

        $client = new JibitClient(
            'the-api-key',
            'the-api-secret',
            rtrim($this->server->url(), '/'),
            $this->tokenStoragePath
        );

        $client->paymentRequest(
            10000,
            1234,
            'user-12',
            'https://example.com/callback',
            'IRR',
            'Order 12',
            ['orderId' => 12],
            ['wage' => 500, 'userIdentifier' => 'someone-else', 'payerNationalCode' => null]
        );

        $body = $this->purchaseRequestBody();

        $this->assertSame(10000, $body['amount']);
        $this->assertSame('1234', $body['clientReferenceNumber']);
        $this->assertSame('user-12', $body['userIdentifier']);
        $this->assertSame('https://example.com/callback', $body['callbackUrl']);
        $this->assertSame('Order 12', $body['description']);
        $this->assertSame(['orderId' => 12], $body['additionalData']);
        $this->assertSame(500, $body['wage']);
        $this->assertArrayNotHasKey('payerNationalCode', $body);
    }

    public function testPurchaseFailsWithTheErrorCodesOfTheGateway(): void
    {
        $this->server->queue([
            $this->stubResponse(['accessToken' => 'the-access-token', 'refreshToken' => 'the-refresh-token']),
            $this->stubResponse(['errors' => [['code' => 'purchase.amount_is_too_low']]]),
        ]);

        $driver = $this->driver();

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('purchase.amount_is_too_low');

        $driver->amount(1000)->purchase();
    }

    public function testPurchaseFailsWhenTheAuthenticationIsRefused(): void
    {
        $this->server->queue([$this->stubResponse(['errors' => [['code' => 'security.auth_failed']]])]);

        $driver = $this->driver();

        $this->expectException(PurchaseFailedException::class);

        $driver->amount(1000)->purchase();
    }

    public function testPayRedirectsToTheSwitchingUrlOfThePurchase(): void
    {
        $this->server->queue([
            $this->stubResponse(['accessToken' => 'the-access-token', 'refreshToken' => 'the-refresh-token']),
            $this->stubResponse([
                'purchaseId' => 'purchase-1',
                'clientReferenceNumber' => 'reference-1',
                'pspSwitchingUrl' => 'https://napi.jibit.ir/pay/purchase-1',
            ]),
        ]);

        $driver = $this->driver();
        $driver->amount(1000)->purchase();

        $form = $driver->pay();

        $this->assertSame('https://napi.jibit.ir/pay/purchase-1', $form->getAction());
        $this->assertSame('GET', $form->getMethod());
    }

    public function testVerifyReturnsAReceipt(): void
    {
        $this->server->queue([
            $this->stubResponse(['accessToken' => 'the-access-token', 'refreshToken' => 'the-refresh-token']),
            $this->stubResponse(['status' => 'SUCCESSFUL']),
            $this->stubResponse(self::purchases([self::purchase(1234455, '603799******1234')])),
        ]);

        $driver = $this->driver([], (new Invoice)->transactionId('1234455'));

        $receipt = $driver->verify();

        $this->assertSame('jibit', $receipt->getDriver());
        $this->assertSame('1234455', $receipt->getReferenceId());
        $this->assertSame('603799******1234', $receipt->getDetail('payerCard'));

        $requests = $this->server->requests();

        $this->assertSame('/purchases/1234455/verify', $requests[1]['uri']);
        $this->assertSame('/purchases?purchaseId=1234455', $requests[2]['uri']);
    }

    public function testVerifyReadsTheCardOfThePurchaseItVerified(): void
    {
        $this->server->queue([
            $this->stubResponse(['accessToken' => 'the-access-token', 'refreshToken' => 'the-refresh-token']),
            $this->stubResponse(['status' => 'SUCCESSFUL']),
            $this->stubResponse(self::purchases([
                self::purchase(1234400, '502229******9999'),
                self::purchase(1234455, '603799******1234'),
            ])),
        ]);

        $driver = $this->driver([], (new Invoice)->transactionId(1234455));

        $this->assertSame('603799******1234', $driver->verify()->getDetail('payerCard'));
    }

    #[DataProvider('ordersWithoutTheCard')]
    public function testVerifyReturnsNoCardWhenTheOrderDoesNotListIt(array $order): void
    {
        $this->server->queue([
            $this->stubResponse(['accessToken' => 'the-access-token', 'refreshToken' => 'the-refresh-token']),
            $this->stubResponse(['status' => 'SUCCESSFUL']),
            $this->stubResponse($order),
        ]);

        $driver = $this->driver([], (new Invoice)->transactionId('1234455'));

        $this->assertSame('', $driver->verify()->getDetail('payerCard'));
    }

    public static function ordersWithoutTheCard(): array
    {
        $purchase = self::purchase(1234455, '603799******1234');
        unset($purchase['pspMaskedCardNumber']);

        return [
            'no purchases' => [self::purchases([])],
            'another purchase' => [self::purchases([self::purchase(1234400, '502229******9999')])],
            'a purchase without its card' => [self::purchases([$purchase])],
            'no elements' => [['pageNumber' => 0]],
        ];
    }

    public function testVerifyFailsWhenTheAuthenticationIsRefused(): void
    {
        $this->server->queue([$this->stubResponse(['errors' => [['code' => 'security.auth_failed']]])]);

        $driver = $this->driver([], (new Invoice)->transactionId('purchase-1'));

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('Token generation encoutered an error.');

        $driver->verify();
    }

    public function testVerifyFailsWhenThePaymentWasNotSuccessful(): void
    {
        $this->server->queue([
            $this->stubResponse(['accessToken' => 'the-access-token', 'refreshToken' => 'the-refresh-token']),
            $this->stubResponse(['status' => 'FAILED']),
        ]);

        $driver = $this->driver([], (new Invoice)->transactionId('purchase-1'));

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('Payment encountered an issue.');

        $driver->verify();
    }

    /**
     * The answer of the order lookup: a page of purchases.
     */
    private static function purchases(array $purchases): array
    {
        return [
            'pageNumber' => 0,
            'size' => 6,
            'numberOfElements' => count($purchases),
            'elements' => $purchases,
        ];
    }

    /**
     * A purchase of the order lookup.
     */
    private static function purchase(int $purchaseId, string $maskedCardNumber): array
    {
        return [
            'purchaseId' => $purchaseId,
            'purchaseIdStr' => (string) $purchaseId,
            'state' => 'SUCCESS',
            'pspMaskedCardNumber' => $maskedCardNumber,
            'payerCardNumber' => '6037990000000000',
        ];
    }

    private function queueTokenAndPurchase(): void
    {
        $this->server->queue([
            $this->stubResponse(['accessToken' => 'the-access-token', 'refreshToken' => 'the-refresh-token']),
            $this->stubResponse([
                'purchaseId' => 'purchase-1',
                'clientReferenceNumber' => 'reference-1',
                'pspSwitchingUrl' => 'https://napi.jibit.ir/pay/purchase-1',
            ]),
        ]);
    }

    private function purchaseRequestBody(): array
    {
        return json_decode($this->server->requests()[1]['body'], true);
    }
}
