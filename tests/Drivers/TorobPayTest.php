<?php

namespace Shetabit\Multipay\Tests\Drivers;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use Shetabit\Multipay\Constants\PaymentStatus;
use Shetabit\Multipay\Drivers\TorobPay\TorobPay;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\InvalidRefundException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Constants\IranCurrency;

/**
 * The driver fetches a jwt token on its first request, so the answer with the
 * token comes first in the queue of the responses.
 */
class TorobPayTest extends DriverTestCase
{
    protected function driverName() : string
    {
        return 'torobpay';
    }

    protected function driverClass() : string
    {
        return TorobPay::class;
    }

    public function testItDoesNotTalkToTheGatewayWhileItIsBeingConstructed(): void
    {
        $server = $this->stubServer();

        $this->driver(['api_url' => rtrim($server->url(), '/')]);

        $this->assertSame([], $server->requests());
    }

    public function testItFetchesAJwtTokenOnTheFirstRequest(): void
    {
        $driver = $this->driver(
            [
                'client_id' => 'the-client',
                'client_secret' => 'the-secret',
                'username' => 'the-user',
                'password' => 'the-pass&word=1',
            ],
            new Invoice()->transactionId('payment-token-1')
        );
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-1']]),
        ]);

        $driver->verify();

        $this->assertSame('POST', $this->request()->getMethod());
        $this->assertRequestedUrl($this->settings()['api_url'].'/api/online/v1/oauth/token');
        $this->assertSame(
            'Basic '.base64_encode('the-client:the-secret'),
            $this->request()->getHeaderLine('Authorization')
        );
        $this->assertSame('application/x-www-form-urlencoded', $this->request()->getHeaderLine('Content-Type'));
        $this->assertSame(
            [
                'grant_type' => 'password',
                'scope' => 'online-merchant',
                'username' => 'the-user',
                'password' => 'the-pass&word=1',
            ],
            $this->requestForm()
        );
        $this->assertSame('Bearer jwt-token', $this->request(1)->getHeaderLine('Authorization'));
    }

    public function testItFetchesTheJwtTokenOnlyOnce(): void
    {
        $driver = $this->driver([], new Invoice()->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-1']]),
            $this->jsonResponse(['successful' => true, 'response' => ['status' => 'VERIFY']]),
        ]);

        $driver->verify();
        $driver->inquiry();

        $this->assertSame(3, $this->requestCount());
        $this->assertSame('Bearer jwt-token', $this->request(1)->getHeaderLine('Authorization'));
        $this->assertSame('Bearer jwt-token', $this->request(2)->getHeaderLine('Authorization'));
    }

    #[DataProvider('stages')]
    public function testItFailsWhenTheCredentialsAreWrong(string $stage, string $exception): void
    {
        $driver = $this->driver([], new Invoice()->amount(1000)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [$this->jsonResponse(['error' => 'unauthorized'], 401)]);

        try {
            $driver->{$stage}();

            $this->fail("The $stage did not fail.");
        } catch (PurchaseFailedException|InvalidPaymentException $failure) {
            $this->assertInstanceOf($exception, $failure);
            $this->assertSame('خطا نام کاربری یا رمز عبور شما اشتباه می‌باشد.', $failure->getMessage());
            $this->assertSame(1, $this->requestCount());
        }
    }

    #[DataProvider('stages')]
    public function testItFailsWhenTheGatewayCannotBeReachedToAuthenticate(string $stage, string $exception): void
    {
        $driver = $this->driver([], new Invoice()->amount(1000)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [new ConnectException('timed out', new Request('POST', 'oauth'))]);

        try {
            $driver->{$stage}();

            $this->fail("The $stage did not fail.");
        } catch (PurchaseFailedException|InvalidPaymentException $failure) {
            $this->assertInstanceOf($exception, $failure);
            $this->assertSame('خطا در هنگام احراز هویت.', $failure->getMessage());
            $this->assertInstanceOf(ConnectException::class, $failure->getPrevious());
            $this->assertSame(1, $this->requestCount());
        }
    }

    /**
     * The stages that talk to the gateway, with the exception each of them fails with.
     */
    public static function stages(): array
    {
        return [
            'purchase' => ['purchase', PurchaseFailedException::class],
            'verify' => ['verify', InvalidPaymentException::class],
            'inquiry' => ['inquiry', InvalidPaymentException::class],
            'checkEligibility' => ['checkEligibility', InvalidPaymentException::class],
            'settle' => ['settle', InvalidPaymentException::class],
            'refund' => ['refund', InvalidRefundException::class],
            'cancel' => ['cancel', InvalidPaymentException::class],
            'update' => ['update', InvalidPaymentException::class],
        ];
    }

    #[DataProvider('refusedLogins')]
    public function testItFailsWhenTheGatewayRefusesTheLogin(Response $response, string $message): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [$response]);

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage($message);

        $driver->amount(1000)->purchase();
    }

    public static function refusedLogins(): array
    {
        return [
            'an error of the gateway' => [
                new Response(403, [], json_encode([
                    'successful' => false,
                    'error' => ['code' => 1099, 'message' => 'merchant inactive'],
                ])),
                'merchant inactive',
            ],
            'no access token' => [new Response(200, [], '{}'), 'خطا در هنگام احراز هویت.'],
        ];
    }

    public function testCheckEligibilityReturnsTheOfferOfTheGateway(): void
    {
        $driver = $this->driver(['currency' => IranCurrency::TOMAN]);
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse([
                'successful' => true,
                'response' => [
                    'eligible' => true,
                    'title_message' => 'پرداخت اقساطی با ترب پی',
                    'description' => 'در ۴ قسط',
                ],
            ]),
        ]);

        $eligibility = $driver->amount(1000)->checkEligibility();

        $this->assertSame('torobpay', $eligibility->getDriver());
        $this->assertTrue($eligibility->isEligible());
        $this->assertSame('پرداخت اقساطی با ترب پی', $eligibility->getTitle());
        $this->assertSame('در ۴ قسط', $eligibility->getDescription());
        $this->assertTrue($eligibility->getDetail('eligible'));

        $this->assertSame('GET', $this->request(1)->getMethod());
        $this->assertRequestedUrl($this->settings()['api_url'].'/api/online/offer/v1/eligible?amount=10000', 1);
        $this->assertSame('Bearer jwt-token', $this->request(1)->getHeaderLine('Authorization'));
    }

    public function testCheckEligibilityTellsWhenTheGatewayDoesNotOfferCredit(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['successful' => true, 'response' => ['eligible' => false]]),
        ]);

        $eligibility = $driver->amount(1000)->checkEligibility();

        $this->assertFalse($eligibility->isEligible());
        $this->assertNull($eligibility->getTitle());
        $this->assertNull($eligibility->getDescription());
    }

    public function testCheckEligibilityFailsWithTheMessageOfTheGateway(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse([
                'successful' => false,
                'error' => ['code' => 1011, 'message' => 'Invalid amount'],
            ], 400),
        ]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('Invalid amount');
        $this->expectExceptionCode(400);

        $driver->amount(1000)->checkEligibility();
    }

    public function testPurchaseReturnsThePaymentTokenOfTheGateway(): void
    {
        $driver = $this->driver(['currency' => IranCurrency::TOMAN]);
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse([
                'successful' => true,
                'response' => [
                    'paymentToken' => 'payment-token-1',
                    'paymentPageUrl' => 'https://cpg.torobpay.com/pay',
                ],
            ]),
        ]);

        $transactionId = $driver
            ->detail([
                'mobile' => '09120000000',
                'optionalField' => [
                    'discountAmount' => 500,
                    'externalSourceAmount' => 200,
                    'address' => 'Tehran, Valiasr St',
                    'postalCode' => '1234567890',
                    'customer_full_name' => 'Ali Rezaei',
                    'city' => 'Tehran',
                    'province' => 'Tehran',
                    'registration_phone_number' => '09120000000',
                ],
            ])
            ->amount(1000)
            ->purchase();

        $this->assertSame('payment-token-1', $transactionId);
        $this->assertSame('payment-token-1', $driver->getInvoice()->getTransactionId());

        $body = $this->requestJson(1);

        $this->assertRequestedUrl($this->settings()['api_url'].'/api/online/payment/v1/token', 1);
        $this->assertSame('Bearer jwt-token', $this->request(1)->getHeaderLine('Authorization'));
        $this->assertSame(10000, $body['amount']);
        $this->assertSame(5000, $body['discountAmount']);
        $this->assertSame(2000, $body['externalSourceAmount']);
        $this->assertSame('ONLINE_CREDIT', $body['paymentMethodTypeDto']);
        $this->assertSame('09120000000', $body['mobile']);
        $this->assertSame('Tehran, Valiasr St', $body['address']);
        $this->assertSame('1234567890', $body['postalCode']);
        $this->assertSame('Ali Rezaei', $body['customer_full_name']);
        $this->assertSame('Tehran', $body['city']);
        $this->assertSame('Tehran', $body['province']);
        $this->assertSame('09120000000', $body['registration_phone_number']);
        $this->assertSame($this->settings()['callbackUrl'], $body['returnURL']);
        $this->assertSame((string) $driver->getInvoice()->getUuid(), $body['transactionId']);
        $this->assertArrayNotHasKey('taxAmount', $body['cartList'][0]);
        $this->assertArrayNotHasKey('shippingAmount', $body['cartList'][0]);
        $this->assertArrayNotHasKey('isTaxIncluded', $body['cartList'][0]);
        $this->assertArrayNotHasKey('isShipmentIncluded', $body['cartList'][0]);
    }

    public function testPurchaseSendsOnlyTheDocumentedOptionalFields(): void
    {
        $driver = $this->driver(['currency' => IranCurrency::TOMAN]);
        $this->fakeHttp($driver, [$this->tokenResponse(), $this->purchaseResponse()]);

        $driver
            ->detail('optionalField', [
                'amount' => 1,
                'transactionId' => 'another-transaction',
                'returnURL' => 'https://example.com/elsewhere',
                'paymentMethodTypeDto' => 'SOMETHING_ELSE',
                'something' => 'else',
                'address' => 'Tehran, Valiasr St',
            ])
            ->amount(1000)
            ->purchase();

        $body = $this->requestJson(1);

        $this->assertSame(10000, $body['amount']);
        $this->assertSame((string) $driver->getInvoice()->getUuid(), $body['transactionId']);
        $this->assertSame($this->settings()['callbackUrl'], $body['returnURL']);
        $this->assertSame('ONLINE_CREDIT', $body['paymentMethodTypeDto']);
        $this->assertSame('Tehran, Valiasr St', $body['address']);
        $this->assertArrayNotHasKey('something', $body);
    }

    #[DataProvider('phoneDetails')]
    public function testPurchaseSendsThePhoneOfThePayerAsTheMobile(string $detail): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [$this->tokenResponse(), $this->purchaseResponse()]);

        $driver->detail($detail, '09121111111')->amount(1000)->purchase();

        $this->assertSame('09121111111', $this->requestJson(1)['mobile']);
    }

    public static function phoneDetails(): array
    {
        return [
            'phone' => ['phone'],
            'cellphone' => ['cellphone'],
            'mobile' => ['mobile'],
        ];
    }

    public function testPurchaseSendsTheCartOfTheInvoice(): void
    {
        $driver = $this->driver(['currency' => IranCurrency::TOMAN]);
        $this->fakeHttp($driver, [$this->tokenResponse(), $this->purchaseResponse()]);

        $driver
            ->detail([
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
            ])
            ->amount(1000)
            ->purchase();

        $cart = $this->requestJson(1)['cartList'][0];

        $this->assertSame((string) $driver->getInvoice()->getUuid(), $cart['cartId']);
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

    public function testPurchaseReadsTheOldKeysOfTheCart(): void
    {
        $driver = $this->driver(['currency' => IranCurrency::TOMAN]);
        $this->fakeHttp($driver, [$this->tokenResponse(), $this->purchaseResponse()]);

        $driver
            ->detail([
                'tax_amount' => 90,
                'shipping_amount' => 50,
                'is_tax_included' => true,
                'is_shipment_included' => false,
                'cartItems' => [
                    [
                        'id' => 1,
                        'title' => 'a product',
                        'quantity' => '2',
                        'price' => 500,
                        'category' => 'books',
                        'comission_type' => '0',
                    ],
                    [
                        'id' => 2,
                        'name' => 'the new name',
                        'title' => 'the old name',
                        'count' => 1,
                        'amount' => 300,
                        'category' => 'books',
                    ],
                ],
            ])
            ->amount(1000)
            ->purchase();

        $cart = $this->requestJson(1)['cartList'][0];

        $this->assertSame(900, $cart['taxAmount']);
        $this->assertSame(500, $cart['shippingAmount']);
        $this->assertTrue($cart['isTaxIncluded']);
        $this->assertFalse($cart['isShipmentIncluded']);
        $this->assertArrayNotHasKey('tax_amount', $cart);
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
        $this->assertSame('the new name', $cart['cartItems'][1]['name']);
        $this->assertArrayNotHasKey('commissionType', $cart['cartItems'][1]);
    }

    public function testPurchaseFailsWithTheMessageOfTheGateway(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse([
                'successful' => false,
                'error' => ['code' => 1003, 'message' => 'invalid input'],
            ], 400),
        ]);

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('invalid input');
        $this->expectExceptionCode(400);

        $driver->amount(1000)->purchase();
    }

    /**
     * The documentation names the envelope of an error "error", the gateway sends "errorData".
     */
    #[DataProvider('errorEnvelopes')]
    public function testAStageFailsWithTheMessageOfEitherErrorEnvelope(string $envelope): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['successful' => false, $envelope => ['message' => 'invalid input']], 400),
            $this->jsonResponse(['successful' => false, $envelope => ['message' => 'invalid token']], 400),
        ]);

        try {
            $driver->amount(1000)->purchase();

            $this->fail('The purchase did not fail.');
        } catch (PurchaseFailedException $exception) {
            $this->assertSame('invalid input', $exception->getMessage());
        }

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('invalid token');

        $driver->verify();
    }

    #[DataProvider('errorEnvelopes')]
    public function testTheLoginFailsWithTheMessageOfEitherErrorEnvelope(string $envelope): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->jsonResponse(['successful' => false, $envelope => ['message' => 'merchant inactive']], 403),
        ]);

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('merchant inactive');

        $driver->amount(1000)->purchase();
    }

    public function testAStageFailsWithItsOwnMessageWhenTheGatewayGivesNone(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse([
                'successful' => false,
                'error' => ['code' => 400, 'message' => '', 'data' => null, 'user_message' => ''],
            ], 400),
        ]);

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('خطا در هنگام درخواست برای پرداخت رخ داده است.');

        $driver->amount(1000)->purchase();
    }

    public static function errorEnvelopes(): array
    {
        return [
            'the envelope of the documentation' => ['error'],
            'the envelope of the gateway' => ['errorData'],
        ];
    }

    public function testPurchaseFailsWhenTheGatewayCannotBeReached(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            new ConnectException('timed out', new Request('POST', 'token')),
        ]);

        try {
            $driver->amount(1000)->purchase();

            $this->fail('The purchase did not fail.');
        } catch (PurchaseFailedException $exception) {
            $this->assertSame('خطا در هنگام درخواست برای پرداخت رخ داده است.', $exception->getMessage());
            $this->assertInstanceOf(ConnectException::class, $exception->getPrevious());
        }
    }

    public function testPayRedirectsToThePaymentPageOfThePurchase(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->purchaseResponse('https://cpg.torobpay.com/pay'),
        ]);

        $driver->amount(1000)->purchase();

        $form = $driver->pay();

        $this->assertSame('https://cpg.torobpay.com/pay', $form->getAction());
        $this->assertSame('GET', $form->getMethod());
        $this->assertSame(['payment_token' => 'payment-token-1'], $form->getInputs());
    }

    public function testVerifyReturnsAReceipt(): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse([
                'successful' => true,
                'response' => ['transactionId' => 'transaction-1'],
            ]),
        ]);

        $receipt = $driver->verify();

        $this->assertSame('torobpay', $receipt->getDriver());
        $this->assertSame('transaction-1', $receipt->getReferenceId());
        $this->assertTrue($receipt->getDetail('successful'));

        $this->assertRequestedUrl($this->settings()['api_url'].'/api/online/payment/v1/verify', 1);
        $this->assertSame('payment-token-1', $this->requestJson(1)['paymentToken']);
    }

    /**
     * The callback posts the transactionId the shop gave the purchase, not the payment token.
     */
    public function testVerifyNeedsThePaymentTokenOfThePurchase(): void
    {
        $this->fakeRequest(['transactionId' => 'the-uuid-of-the-invoice', 'state' => 'OK', 'amount' => '10000']);

        $driver = $this->driver();
        $this->fakeHttp($driver, []);

        try {
            $driver->verify();

            $this->fail('The verification did not need the payment token.');
        } catch (InvalidPaymentException $exception) {
            $this->assertSame('The transaction id of the payment is missing.', $exception->getMessage());
            $this->assertSame(0, $this->requestCount());
        }
    }

    public function testVerifyFailsWithoutAskingTheGatewayWhenThePaymentFailed(): void
    {
        $this->fakeRequest(['transactionId' => 'transaction-1', 'state' => 'FAILED', 'amount' => '10000']);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, []);

        try {
            $driver->verify();

            $this->fail('The verification did not fail.');
        } catch (InvalidPaymentException $exception) {
            $this->assertSame('پرداخت توسط کاربر انجام نشد یا ناموفق بود.', $exception->getMessage());
            $this->assertSame(0, $this->requestCount());
        }
    }

    public function testVerifyAsksTheGatewayWhenThePaymentSucceeded(): void
    {
        $this->fakeRequest(['transactionId' => 'transaction-1', 'state' => 'OK', 'amount' => '10000']);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-1']]),
        ]);

        $this->assertSame('transaction-1', $driver->verify()->getReferenceId());
        $this->assertSame('payment-token-1', $this->requestJson(1)['paymentToken']);
    }

    public function testVerifyFailsWithTheMessageOfTheGateway(): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['successful' => false, 'error' => ['message' => 'the token is not valid']]),
        ]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('the token is not valid');

        $driver->verify();
    }

    public function testVerifyFailsWhenTheGatewayCannotBeReached(): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            new ConnectException('timed out', new Request('POST', 'verify')),
        ]);

        try {
            $driver->verify();

            $this->fail('The verification did not fail.');
        } catch (InvalidPaymentException $exception) {
            $this->assertSame('تراکنش تایید نشد', $exception->getMessage());
            $this->assertInstanceOf(ConnectException::class, $exception->getPrevious());
        }
    }

    #[DataProvider('operations')]
    public function testAnOperationSendsThePaymentTokenToTheGateway(string $operation, string $uri): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-1']]),
        ]);

        $receipt = $driver->{$operation}();

        $this->assertSame('torobpay', $receipt->getDriver());
        $this->assertSame('transaction-1', $receipt->getReferenceId());
        $this->assertSame('transaction-1', $receipt->getDetail('transactionId'));

        $this->assertSame('POST', $this->request(1)->getMethod());
        $this->assertRequestedUrl($this->settings()['api_url'].$uri, 1);
        $this->assertSame(['paymentToken' => 'payment-token-1'], $this->requestJson(1));
        $this->assertSame('Bearer jwt-token', $this->request(1)->getHeaderLine('Authorization'));
    }

    #[DataProvider('operationFailures')]
    public function testAnOperationFailsWithTheMessageOfTheGateway(string $operation, string $exception): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['successful' => false, 'error' => ['message' => 'not allowed']]),
        ]);

        $this->expectException($exception);
        $this->expectExceptionMessage('not allowed');

        $driver->{$operation}();
    }

    #[DataProvider('operationsNeedingThePaymentToken')]
    public function testAnOperationNeedsThePaymentToken(string $operation, string $exception): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, []);

        try {
            $driver->{$operation}();

            $this->fail('The operation did not need the payment token.');
        } catch (InvalidPaymentException $failure) {
            $this->assertInstanceOf($exception, $failure);
            $this->assertSame('The transaction id of the payment is missing.', $failure->getMessage());
            $this->assertSame(0, $this->requestCount());
        }
    }

    public static function operations(): array
    {
        return [
            'settle' => ['settle', '/api/online/payment/v1/settle'],
            'refund' => ['refund', '/api/online/payment/v1/revert'],
            'cancel' => ['cancel', '/api/online/payment/v1/cancel'],
        ];
    }

    public function testARefundOfAPartOfThePaymentIsRefusedWithoutAskingTheGateway(): void
    {
        $driver = $this->driver([], (new Invoice)->amount(1000)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, []);

        try {
            $driver->refund(300);

            $this->fail('A part of the payment was refunded.');
        } catch (InvalidRefundException $exception) {
            $this->assertSame('The gateway can only refund the whole amount of the payment.', $exception->getMessage());
            $this->assertSame(0, $this->requestCount());
        }
    }

    /**
     * The operations, with the exception each of them fails with.
     */
    public static function operationFailures(): array
    {
        return [
            'settle' => ['settle', InvalidPaymentException::class],
            'refund' => ['refund', InvalidRefundException::class],
            'cancel' => ['cancel', InvalidPaymentException::class],
            'update' => ['update', InvalidPaymentException::class],
        ];
    }

    /**
     * The operations that send the payment token, with the exception each of them fails with without it.
     */
    public static function operationsNeedingThePaymentToken(): array
    {
        return [...self::operationFailures(), 'inquiry' => ['inquiry', InvalidPaymentException::class]];
    }

    public function testUpdateSendsTheChangedOrderToTheGateway(): void
    {
        $driver = $this->driver(['currency' => IranCurrency::TOMAN], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-1']]),
        ]);

        $receipt = $driver
            ->amount(800)
            ->detail([
                'optionalField' => [
                    'discountAmount' => 0,
                    'externalSourceAmount' => 100,
                    'address' => 'Tehran, Azadi St',
                ],
                'cartItems' => [
                    ['id' => 2, 'name' => 'a product', 'count' => 1, 'amount' => 800, 'category' => 'books'],
                ],
            ])
            ->update();

        $this->assertSame('torobpay', $receipt->getDriver());
        $this->assertSame('transaction-1', $receipt->getReferenceId());

        $body = $this->requestJson(1);

        $this->assertSame('POST', $this->request(1)->getMethod());
        $this->assertRequestedUrl($this->settings()['api_url'].'/api/online/payment/v1/update', 1);
        $this->assertSame('payment-token-1', $body['paymentToken']);
        $this->assertSame(8000, $body['amount']);
        $this->assertSame(0, $body['discountAmount']);
        $this->assertSame(1000, $body['externalSourceAmount']);
        $this->assertSame('ONLINE_CREDIT', $body['paymentMethodTypeDto']);
        $this->assertSame('Tehran, Azadi St', $body['address']);
        $this->assertSame(8000, $body['cartList'][0]['totalAmount']);
        $this->assertSame(8000, $body['cartList'][0]['cartItems'][0]['amount']);
        $this->assertArrayNotHasKey('transactionId', $body);
        $this->assertArrayNotHasKey('returnURL', $body);
    }

    #[DataProvider('statuses')]
    public function testInquiryNormalizesTheStatusOfThePayment(string $status, PaymentStatus $expected): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['successful' => true, 'response' => ['status' => $status]]),
        ]);

        $inquiry = $driver->inquiry();

        $this->assertSame('torobpay', $inquiry->getDriver());
        $this->assertSame($expected, $inquiry->getStatus());
        $this->assertSame($status, $inquiry->getDetail('status'));
    }

    public function testAnOperationFailsWhenTheGatewayCannotBeReached(): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            new ConnectException('timed out', new Request('GET', 'status')),
        ]);

        try {
            $driver->inquiry();
            $this->fail('The inquiry did not fail.');
        } catch (InvalidPaymentException $exception) {
            $this->assertInstanceOf(ConnectException::class, $exception->getPrevious());
        }
    }

    public static function statuses(): array
    {
        return [
            'pending' => ['PENDING', PaymentStatus::PENDING],
            'verified' => ['VERIFY', PaymentStatus::VERIFIED],
            'settled' => ['SETTLE', PaymentStatus::SETTLED],
            'failed, reverted or canceled' => ['REVERT', PaymentStatus::FAILED],
            'not documented' => ['CANCEL', PaymentStatus::UNKNOWN],
            'unknown' => ['SOMETHING-NEW', PaymentStatus::UNKNOWN],
        ];
    }

    public function testInquiryEncodesThePaymentTokenIntoTheQuery(): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('token+with/special&chars'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['successful' => true, 'response' => ['status' => 'PENDING']]),
        ]);

        $driver->inquiry();

        $this->assertSame('GET', $this->request(1)->getMethod());
        $this->assertRequestedUrl(
            $this->settings()['api_url'].'/api/online/payment/v1/status?paymentToken=token%2Bwith%2Fspecial%26chars',
            1
        );
    }

    public function testInquiryFailsWithTheMessageOfTheGateway(): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['successful' => false, 'error' => ['message' => 'unknown token']], 404),
        ]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('unknown token');
        $this->expectExceptionCode(404);

        $driver->inquiry();
    }

    /**
     * The answer of the gateway with the jwt token.
     */
    private function tokenResponse(): Response
    {
        return $this->jsonResponse(['access_token' => 'jwt-token']);
    }

    /**
     * The answer of the gateway to a purchase.
     */
    private function purchaseResponse(string $paymentPageUrl = 'https://cpg.torobpay.com'): Response
    {
        return $this->jsonResponse([
            'successful' => true,
            'response' => ['paymentToken' => 'payment-token-1', 'paymentPageUrl' => $paymentPageUrl],
        ]);
    }
}
