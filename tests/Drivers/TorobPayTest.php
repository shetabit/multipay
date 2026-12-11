<?php

namespace Shetabit\Multipay\Tests\Drivers;

use PHPUnit\Framework\Attributes\DataProvider;
use Shetabit\Multipay\Drivers\TorobPay\TorobPay;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Tests\Support\StubServer;
use Shetabit\Multipay\Constants\IranCurrency;

/**
 * The driver fetches a jwt token while it is being constructed, so it is pointed
 * at the stub http server.
 */
class TorobPayTest extends DriverTestCase
{
    private StubServer $server;

    protected function setUp() : void
    {
        parent::setUp();

        $this->server = $this->stubServer();
    }

    protected function driverName() : string
    {
        return 'torobpay';
    }

    protected function driverClass() : string
    {
        return TorobPay::class;
    }

    protected function settings(array $overrides = []) : array
    {
        return parent::settings([
            'api_url' => rtrim($this->server->url(), '/'),
            ...$overrides,
        ]);
    }

    public function testItFetchesAJwtTokenWhileItIsBeingConstructed(): void
    {
        $this->server->queue([$this->stubResponse(['access_token' => 'jwt-token'])]);

        $this->driver([
            'client_id' => 'the-client',
            'client_secret' => 'the-secret',
            'username' => 'the-user',
            'password' => 'the-pass',
        ]);

        $requests = $this->server->requests();
        $body = json_decode($requests[0]['body'], true);

        $this->assertCount(1, $requests);
        $this->assertSame('POST', $requests[0]['method']);
        $this->assertSame('/api/online/v1/oauth/token', $requests[0]['uri']);
        $this->assertSame(
            'Basic '.base64_encode('the-client:the-secret'),
            $requests[0]['headers']['authorization']
        );
        $this->assertSame(['username' => 'the-user', 'password' => 'the-pass'], $body);
    }

    #[DataProvider('failedJwtTokenProvider')]
    public function testItFailsWhenTheJwtTokenCannotBeFetched(array $response, int $status, string $message): void
    {
        $this->server->queue([$this->stubResponse($response, $status)]);

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage($message);

        $this->driver();
    }

    /**
     * @return array<string, array{0: array, 1: int, 2: string}>
     */
    public static function failedJwtTokenProvider(): array
    {
        return [
            'wrong credentials' => [[], 401, 'خطا نام کاربری یا رمز عبور شما اشتباه می‌باشد.'],
            'gateway error' => [
                ['successful' => false, 'error' => ['code' => 1099, 'message' => 'merchant inactive']],
                403,
                'merchant inactive',
            ],
            'no access token' => [[], 200, 'خطا در هنگام احراز هویت.'],
        ];
    }

    public function testEligibleReturnsEligibilityDetails(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse([
                'successful' => true,
                'response' => [
                    'eligible' => true,
                    'title_message' => 'پرداخت اقساطی با ترب پی',
                    'description' => 'پرداخت اقساطی با ترب پی',
                ],
            ]),
        ]);

        $driver = $this->driver(['currency' => IranCurrency::TOMAN]);
        $result = $driver->amount(1000)->eligible();

        $this->assertTrue($result['eligible']);
        $this->assertSame('پرداخت اقساطی با ترب پی', $result['title_message']);
        $this->assertSame('پرداخت اقساطی با ترب پی', $result['description']);

        $request = $this->server->requests()[1];

        $this->assertSame('GET', $request['method']);
        $this->assertSame('/api/online/offer/v1/eligible?amount=10000', $request['uri']);
        $this->assertSame('Bearer jwt-token', $request['headers']['authorization']);
    }

    public function testEligibleFailsWithTheMessageOfTheGateway(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse([
                'successful' => false,
                'error' => ['code' => 1011, 'message' => 'Invalid amount'],
            ], 400),
        ]);

        $driver = $this->driver();

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('Invalid amount');
        $this->expectExceptionCode(400);

        $driver->amount(1000)->eligible();
    }

    public function testPurchaseReturnsThePaymentTokenOfTheGateway(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse([
                'successful' => true,
                'response' => [
                    'paymentToken' => 'payment-token-1',
                    'paymentPageUrl' => 'https://cpg.torobpay.com/pay',
                ],
            ]),
        ]);

        $driver = $this->driver(['currency' => IranCurrency::TOMAN]);

        $transactionId = $driver
            ->detail($this->requiredDetails([
                'mobile' => '09120000000',
                'optionalField' => [
                    'discountAmount' => 500,
                    'externalSourceAmount' => 200,
                ],
            ]))
            ->amount(1000)
            ->purchase();

        $this->assertSame('payment-token-1', $transactionId);
        $this->assertSame('payment-token-1', $driver->getInvoice()->getTransactionId());

        $request = $this->server->requests()[1];
        $body = json_decode($request['body'], true);

        $this->assertSame('/api/online/payment/v1/token', $request['uri']);
        $this->assertSame('Bearer jwt-token', $request['headers']['authorization']);
        $this->assertSame(10000, $body['amount']);
        $this->assertSame(500, $body['discountAmount']);
        $this->assertSame(200, $body['externalSourceAmount']);
        $this->assertSame('ONLINE_CREDIT', $body['paymentMethodTypeDto']);
        $this->assertSame('09120000000', $body['mobile']);
        $this->assertSame('Tehran, Valiasr St', $body['address']);
        $this->assertSame('1234567890', $body['postalCode']);
        $this->assertSame('Ali Rezaei', $body['customer_full_name']);
        $this->assertSame('Tehran', $body['city']);
        $this->assertSame('Tehran', $body['province']);
        $this->assertSame('09120000000', $body['registration_phone_number']);
        $this->assertSame($this->settings()['callbackUrl'], $body['returnURL']);
        $this->assertArrayNotHasKey('taxAmount', $body['cartList'][0]);
        $this->assertArrayNotHasKey('shippingAmount', $body['cartList'][0]);
        $this->assertArrayNotHasKey('isTaxIncluded', $body['cartList'][0]);
        $this->assertArrayNotHasKey('isShipmentIncluded', $body['cartList'][0]);
    }

    public function testPurchaseAcceptsPhoneAndCellphoneDetailsForMobile(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse([
                'successful' => true,
                'response' => ['paymentToken' => 'payment-token-1', 'paymentPageUrl' => 'https://cpg.torobpay.com'],
            ]),
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse([
                'successful' => true,
                'response' => ['paymentToken' => 'payment-token-2', 'paymentPageUrl' => 'https://cpg.torobpay.com'],
            ]),
        ]);

        $this->driver()->detail($this->requiredDetails(['phone' => '09121111111']))->amount(1000)->purchase();
        $this->driver()->detail($this->requiredDetails(['cellphone' => '09122222222']))->amount(1000)->purchase();

        $requests = $this->server->requests();

        $this->assertSame('09121111111', json_decode($requests[1]['body'], true)['mobile']);
        $this->assertSame('09122222222', json_decode($requests[3]['body'], true)['mobile']);
    }

    #[DataProvider('requiredPurchaseFieldsProvider')]
    public function testPurchaseRequiresBuyerAndShippingDetails(string $missingField): void
    {
        $this->server->queue([$this->stubResponse(['access_token' => 'jwt-token'])]);

        $details = $this->requiredDetails();
        unset($details[$missingField]);

        $driver = $this->driver();

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('"'.$missingField.'" is required for this driver');

        $driver->detail($details)->amount(1000)->purchase();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function requiredPurchaseFieldsProvider(): array
    {
        return [
            'address' => ['address'],
            'postalCode' => ['postalCode'],
            'customer_full_name' => ['customer_full_name'],
            'city' => ['city'],
            'province' => ['province'],
            'registration_phone_number' => ['registration_phone_number'],
        ];
    }

    public function testPurchaseSendsTheCartOfTheInvoice(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse([
                'successful' => true,
                'response' => ['paymentToken' => 'payment-token-1', 'paymentPageUrl' => 'https://cpg.torobpay.com'],
            ]),
        ]);

        $this->driver(['currency' => IranCurrency::TOMAN])
            ->detail($this->requiredDetails([
                'taxAmount' => 90,
                'shippingAmount' => 50,
                'isTaxIncluded' => true,
                'isShipmentIncluded' => true,
                'cartItems' => [
                    [
                        'id' => 1,
                        'name' => 'a product',
                        'count' => 2,
                        'amount' => 500,
                        'category' => 'books',
                        'commissionType' => 0,
                    ],
                ],
            ]))
            ->amount(1000)
            ->purchase();

        $cart = json_decode($this->server->requests()[1]['body'], true)['cartList'][0];

        $this->assertSame(10000, $cart['totalAmount']);
        $this->assertSame(900, $cart['taxAmount']);
        $this->assertSame(500, $cart['shippingAmount']);
        $this->assertTrue($cart['isTaxIncluded']);
        $this->assertTrue($cart['isShipmentIncluded']);
        $this->assertSame(
            [
                'id' => '1',
                'name' => 'a product',
                'count' => 2,
                'amount' => 5000,
                'category' => 'books',
                'commissionType' => 0,
            ],
            $cart['cartItems'][0]
        );
    }

    public function testPurchaseFailsWithTheMessageOfTheGateway(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse([
                'successful' => false,
                'error' => ['code' => 1003, 'message' => 'the amount is not valid'],
            ], 400),
        ]);

        $driver = $this->driver();

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('the amount is not valid');

        $driver->detail($this->requiredDetails())->amount(1000)->purchase();
    }

    public function testPayRedirectsToThePaymentPageOfThePurchase(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse([
                'successful' => true,
                'response' => [
                    'paymentToken' => 'payment-token-1',
                    'paymentPageUrl' => 'https://cpg.torobpay.com/pay',
                ],
            ]),
        ]);

        $driver = $this->driver();
        $driver->detail($this->requiredDetails())->amount(1000)->purchase();

        $form = $driver->pay();

        $this->assertSame('https://cpg.torobpay.com/pay', $form->getAction());
        $this->assertSame('GET', $form->getMethod());
        $this->assertSame(['payment_token' => 'payment-token-1'], $form->getInputs());
    }

    public function testVerifyReturnsAReceipt(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse([
                'successful' => true,
                'response' => ['transactionId' => 'transaction-1'],
            ]),
        ]);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));

        $receipt = $driver->verify();

        $this->assertSame('torobpay', $receipt->getDriver());
        $this->assertSame('transaction-1', $receipt->getReferenceId());
        $this->assertTrue($receipt->getDetail('successful'));

        $request = $this->server->requests()[1];

        $this->assertSame('/api/online/payment/v1/verify', $request['uri']);
        $this->assertSame('payment-token-1', json_decode($request['body'], true)['paymentToken']);
    }

    public function testVerifyFallsBackToTheTransactionIdOfTheCallback(): void
    {
        $this->fakeRequest(['transactionId' => 'payment-token-from-callback']);

        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-1']]),
        ]);

        $this->driver()->verify();

        $body = json_decode($this->server->requests()[1]['body'], true);

        $this->assertSame('payment-token-from-callback', $body['paymentToken']);
    }

    public function testVerifyFailsWithTheMessageOfTheGateway(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse(['successful' => false, 'error' => ['message' => 'the token is not valid']]),
        ]);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('the token is not valid');

        $driver->verify();
    }

    public function testSettleFinalizesThePayment(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-1']]),
            $this->stubResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-2']]),
        ]);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));

        $first = $driver->settle();
        $second = $driver->settle('payment-token-2');

        $this->assertSame(['transactionId' => 'transaction-1'], $first);
        $this->assertSame(['transactionId' => 'transaction-2'], $second);

        $requests = $this->server->requests();
        $this->assertSame('/api/online/payment/v1/settle', $requests[1]['uri']);
        $this->assertSame('payment-token-1', json_decode($requests[1]['body'], true)['paymentToken']);
        $this->assertSame('payment-token-2', json_decode($requests[2]['body'], true)['paymentToken']);
    }

    public function testSettleFailsWithTheMessageOfTheGateway(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse([
                'successful' => false,
                'error' => ['code' => 1053, 'message' => 'invalid order state'],
            ], 400),
        ]);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('invalid order state');

        $driver->settle();
    }

    public function testUpdateUpdatesAnOngoingOrder(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-1']]),
        ]);

        $driver = $this->driver(
            ['currency' => IranCurrency::TOMAN],
            (new Invoice)->transactionId('payment-token-1')
        );

        $result = $driver
            ->amount(800)
            ->detail([
                'optionalField' => [
                    'discountAmount' => 0,
                    'externalSourceAmount' => 100,
                    'address' => 'Tehran, Azadi St',
                ],
                'cartItems' => [
                    ['id' => 2, 'name' => 'updated item', 'count' => 1, 'amount' => 800, 'category' => 'books'],
                ],
            ])
            ->update();

        $this->assertSame(['transactionId' => 'transaction-1'], $result);

        $request = $this->server->requests()[1];
        $body = json_decode($request['body'], true);

        $this->assertSame('POST', $request['method']);
        $this->assertSame('/api/online/payment/v1/update', $request['uri']);
        $this->assertSame('payment-token-1', $body['paymentToken']);
        $this->assertSame(8000, $body['amount']);
        $this->assertSame(0, $body['discountAmount']);
        $this->assertSame(100, $body['externalSourceAmount']);
        $this->assertSame('ONLINE_CREDIT', $body['paymentMethodTypeDto']);
        $this->assertSame('Tehran, Azadi St', $body['address']);
        $this->assertSame(8000, $body['cartList'][0]['totalAmount']);
        $this->assertSame(8000, $body['cartList'][0]['cartItems'][0]['amount']);
    }

    public function testUpdateFailsWithTheMessageOfTheGateway(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse([
                'successful' => false,
                'error' => ['code' => 1016, 'message' => 'orders with discounts cannot be updated'],
            ], 400),
        ]);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('orders with discounts cannot be updated');

        $driver->amount(800)->update();
    }

    public function testVerifyFailsWithoutCallingTheGatewayWhenTheCallbackStateIsNotOk(): void
    {
        $this->fakeRequest(['transactionId' => 'transaction-1', 'state' => 'FAILED']);

        $this->server->queue([$this->stubResponse(['access_token' => 'jwt-token'])]);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));

        try {
            $driver->verify();
            $this->fail('An InvalidPaymentException was expected.');
        } catch (InvalidPaymentException) {
            $this->assertCount(1, $this->server->requests());
        }
    }

    public function testStatusReturnsTheStatusOfTheOrder(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse(['successful' => true, 'response' => ['status' => 'SETTLE']]),
            $this->stubResponse(['successful' => false, 'error' => ['message' => 'no order']], 404),
        ]);

        $driver = $this->driver([], (new Invoice)->transactionId('payment token/1'));

        $this->assertSame('SETTLE', $driver->status());
        $this->assertSame('UNKNOWN', $driver->status('payment-token-2'));

        $requests = $this->server->requests();
        $this->assertSame('GET', $requests[1]['method']);
        $this->assertSame('/api/online/payment/v1/status?paymentToken=payment%20token%2F1', $requests[1]['uri']);
        $this->assertSame('/api/online/payment/v1/status?paymentToken=payment-token-2', $requests[2]['uri']);
    }

    #[DataProvider('revertAndCancelProvider')]
    public function testRevertAndCancelReportWhetherTheGatewayAccepted(string $method, string $uri): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-1']]),
            $this->stubResponse(['successful' => false, 'error' => ['message' => 'invalid order state']], 400),
        ]);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));

        $this->assertTrue($driver->{$method}());
        $this->assertFalse($driver->{$method}('payment-token-2'));

        $requests = $this->server->requests();
        $this->assertSame($uri, $requests[1]['uri']);
        $this->assertSame('Bearer jwt-token', $requests[1]['headers']['authorization']);
        $this->assertSame('payment-token-1', json_decode($requests[1]['body'], true)['paymentToken']);
        $this->assertSame('payment-token-2', json_decode($requests[2]['body'], true)['paymentToken']);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function revertAndCancelProvider(): array
    {
        return [
            'revert' => ['revert', '/api/online/payment/v1/revert'],
            'cancel' => ['cancel', '/api/online/payment/v1/cancel'],
        ];
    }

    private function requiredDetails(array $overrides = []): array
    {
        return [
            'address' => 'Tehran, Valiasr St',
            'postalCode' => '1234567890',
            'customer_full_name' => 'Ali Rezaei',
            'city' => 'Tehran',
            'province' => 'Tehran',
            'registration_phone_number' => '09120000000',
            ...$overrides,
        ];
    }
}
