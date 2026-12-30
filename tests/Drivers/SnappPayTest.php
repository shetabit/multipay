<?php

namespace Shetabit\Multipay\Tests\Drivers;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use Shetabit\Multipay\Constants\PaymentStatus;
use Shetabit\Multipay\Drivers\SnappPay\SnappPay;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\InvalidRefundException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Exceptions\TimeoutException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Constants\IranCurrency;

/**
 * Like the digipay driver, snapp pay authenticates itself on its first request,
 * so the answer to the authentication comes first in the queue of the responses.
 */
class SnappPayTest extends DriverTestCase
{
    protected function driverName() : string
    {
        return 'snapppay';
    }

    protected function driverClass() : string
    {
        return SnappPay::class;
    }

    public function testItDoesNotTalkToTheGatewayWhileItIsBeingConstructed(): void
    {
        $server = $this->stubServer();

        $this->driver(['apiPaymentUrl' => rtrim($server->url(), '/')]);

        $this->assertSame([], $server->requests());
    }

    public function testItAuthenticatesOnTheFirstRequest(): void
    {
        $driver = $this->driver(
            ['client_id' => 'the-client', 'client_secret' => 'the-secret', 'username' => 'the-user'],
            new Invoice()->transactionId('payment-token-1')
        );
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-1']]),
        ]);

        $driver->verify();

        $this->assertRequestedUrl($this->settings()['apiPaymentUrl'].'/api/online/v1/oauth/token');
        $this->assertSame(
            'Basic '.base64_encode('the-client:the-secret'),
            $this->request()->getHeaderLine('Authorization')
        );
        $this->assertSame('password', $this->requestForm()['grant_type']);
        $this->assertSame('the-user', $this->requestForm()['username']);
        $this->assertSame('Bearer oauth-token', $this->request(1)->getHeaderLine('Authorization'));
    }

    public function testItAuthenticatesOnlyOnce(): void
    {
        $driver = $this->driver([], new Invoice()->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-1']]),
            $this->jsonResponse(['successful' => true, 'response' => ['status' => 'VERIFY']]),
        ]);

        $driver->verify();
        $driver->inquiry();

        $this->assertSame(3, $this->requestCount());
        $this->assertSame('Bearer oauth-token', $this->request(1)->getHeaderLine('Authorization'));
        $this->assertSame('Bearer oauth-token', $this->request(2)->getHeaderLine('Authorization'));
    }

    #[DataProvider('stages')]
    public function testItFailsWhenTheAuthenticationIsRefused(string $stage, string $exception): void
    {
        $driver = $this->driver([], $this->invoiceForAnyStage());
        $this->fakeHttp($driver, [$this->jsonResponse(['error' => 'unauthorized'], 401)]);

        try {
            $driver->{$stage}();

            $this->fail("The $stage did not fail.");
        } catch (PurchaseFailedException|InvalidPaymentException $failure) {
            $this->assertInstanceOf($exception, $failure);
            $this->assertSame('خطا در هنگام احراز هویت.', $failure->getMessage());
            $this->assertSame(1, $this->requestCount());
        }
    }

    #[DataProvider('stages')]
    public function testItFailsWhenTheGatewayCannotBeReachedToAuthenticate(string $stage, string $exception): void
    {
        $driver = $this->driver([], $this->invoiceForAnyStage());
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
            'checkEligibility' => ['checkEligibility', InvalidPaymentException::class],
            'inquiry' => ['inquiry', InvalidPaymentException::class],
            'settle' => ['settle', InvalidPaymentException::class],
            'refund' => ['refund', InvalidRefundException::class],
            'cancel' => ['cancel', InvalidPaymentException::class],
            'update' => ['update', InvalidPaymentException::class],
        ];
    }

    public function testVerifyDoesNotTakeAnUnreachableAuthenticationForATimeout(): void
    {
        $driver = $this->driver([], new Invoice()->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            new ConnectException('timed out', new Request('POST', 'oauth')),
            // the answers of an inquiry, which would report the payment as verified
            $this->authenticationResponse(),
            $this->jsonResponse([
                'successful' => true,
                'response' => ['status' => 'VERIFY', 'transactionId' => 'transaction-1'],
            ]),
        ]);

        try {
            $driver->verify();

            $this->fail('The verification did not fail.');
        } catch (InvalidPaymentException $exception) {
            $this->assertNotInstanceOf(TimeoutException::class, $exception);
            $this->assertSame('خطا در هنگام احراز هویت.', $exception->getMessage());
            $this->assertInstanceOf(ConnectException::class, $exception->getPrevious());
            $this->assertSame(1, $this->requestCount());
        }
    }

    public function testPurchaseReturnsThePaymentTokenOfTheGateway(): void
    {
        $driver = $this->driver(['currency' => IranCurrency::TOMAN]);
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse([
                'successful' => true,
                'response' => [
                    'paymentToken' => 'payment-token-1',
                    'paymentPageUrl' => 'https://snapppay.ir/pay?token=payment-token-1',
                ],
            ]),
        ]);

        $transactionId = $driver
            ->detail([
                'mobile' => '09120000000',
                'cartList' => [['shippingAmount' => 100, 'totalAmount' => 1000, 'cartItems' => []]],
            ])
            ->amount(1000)
            ->purchase();

        $this->assertSame('payment-token-1', $transactionId);
        $this->assertSame('payment-token-1', $driver->getInvoice()->getTransactionId());

        $body = $this->requestJson(1);

        $this->assertRequestedUrl($this->settings()['apiPaymentUrl'].'/api/online/payment/v1/token', 1);
        $this->assertSame('Bearer oauth-token', $this->request(1)->getHeaderLine('Authorization'));
        $this->assertSame(10000, $body['amount']);
        $this->assertSame('+989120000000', $body['mobile']);
        $this->assertSame('INSTALLMENT', $body['paymentMethodTypeDto']);
        $this->assertSame($this->settings()['callbackUrl'], $body['returnURL']);
        $this->assertSame(1000, $body['cartList'][0]['shippingAmount']);
    }

    public function testPurchaseSendsTheUuidOfTheInvoiceAsItsTransactionId(): void
    {
        $driver = $this->driver([], (new Invoice)->uuid(1234));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse([
                'successful' => true,
                'response' => ['paymentToken' => 'payment-token-1', 'paymentPageUrl' => 'https://snapppay.ir/pay'],
            ]),
        ]);

        $driver
            ->detail(['mobile' => '09120000000', 'cartList' => [['totalAmount' => 1000, 'cartItems' => []]]])
            ->amount(1000)
            ->purchase();

        $this->assertSame('1234', $this->requestJson(1)['transactionId']);
        $this->assertSame(1234, $driver->getInvoice()->getUuid());
    }

    public function testPurchaseSendsTheDefaultInvoiceUuidAsItsTransactionId(): void
    {
        $invoice = new Invoice();
        $uuid = $invoice->getUuid();
        $driver = $this->driver([], $invoice);
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse([
                'successful' => true,
                'response' => ['paymentToken' => 'payment-token-1', 'paymentPageUrl' => 'https://snapppay.ir/pay'],
            ]),
        ]);

        $driver
            ->detail(['mobile' => '09120000000', 'cartList' => [['totalAmount' => 1000, 'cartItems' => []]]])
            ->amount(1000)
            ->purchase();

        $this->assertSame($uuid, $driver->getInvoice()->getUuid());
        $this->assertSame((string) $uuid, $this->requestJson(1)['transactionId']);
    }

    public function testPurchasePrefersTheOrderIdDetailAsItsTransactionId(): void
    {
        $invoice = new Invoice();
        $uuid = $invoice->getUuid();
        $driver = $this->driver([], $invoice);
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse([
                'successful' => true,
                'response' => ['paymentToken' => 'payment-token-1', 'paymentPageUrl' => 'https://snapppay.ir/pay'],
            ]),
        ]);

        $driver
            ->detail([
                'order_id' => 987654,
                'mobile' => '09120000000',
                'cartList' => [['totalAmount' => 1000, 'cartItems' => []]],
            ])
            ->amount(1000)
            ->purchase();

        $this->assertSame($uuid, $driver->getInvoice()->getUuid());
        $this->assertSame('987654', $this->requestJson(1)['transactionId']);
    }

    public function testPurchaseSendsTheOptionalAmountsOfTheInvoice(): void
    {
        $driver = $this->driver(['currency' => IranCurrency::TOMAN]);
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse([
                'successful' => true,
                'response' => ['paymentToken' => 'payment-token-1', 'paymentPageUrl' => 'https://snapppay.ir/pay'],
            ]),
        ]);

        $driver
            ->detail([
                'mobile' => '09120000000',
                'cartList' => [['totalAmount' => 1000, 'cartItems' => []]],
                'discountAmount' => 50,
                'externalSourceAmount' => 20,
            ])
            ->amount(1000)
            ->purchase();

        $body = $this->requestJson(1);

        $this->assertSame(500, $body['discountAmount']);
        $this->assertSame(200, $body['externalSourceAmount']);
    }

    public function testPurchaseNeedsACartList(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, []);

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('"cartList" is required for this driver');

        $driver->detail('mobile', '09120000000')->amount(1000)->purchase();
    }

    public function testPurchaseFailsWithTheMessageOfTheGateway(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['successful' => false, 'errorData' => ['message' => 'the amount is too low']]),
        ]);

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('the amount is too low');

        $driver
            ->detail(['mobile' => '09120000000', 'cartList' => [['totalAmount' => 1000, 'cartItems' => []]]])
            ->amount(1000)
            ->purchase();
    }

    public function testPayRedirectsToThePaymentPageOfThePurchase(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse([
                'successful' => true,
                'response' => [
                    'paymentToken' => 'payment-token-1',
                    'paymentPageUrl' => 'https://snapppay.ir/pay?token=payment-token-1',
                ],
            ]),
        ]);

        $driver
            ->detail(['mobile' => '09120000000', 'cartList' => [['totalAmount' => 1000, 'cartItems' => []]]])
            ->amount(1000)
            ->purchase();

        $form = $driver->pay();

        $this->assertSame('https://snapppay.ir/pay?token=payment-token-1', $form->getAction());
        $this->assertSame('GET', $form->getMethod());
        $this->assertSame(['token' => 'payment-token-1'], $form->getInputs());
    }

    public function testPayRedirectsToAPaymentPageWithoutAQueryString(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse([
                'successful' => true,
                'response' => [
                    'paymentToken' => 'payment-token-1',
                    'paymentPageUrl' => 'https://snapppay.ir/pay/payment-token-1',
                ],
            ]),
        ]);

        $driver
            ->detail(['mobile' => '09120000000', 'cartList' => [['totalAmount' => 1000, 'cartItems' => []]]])
            ->amount(1000)
            ->purchase();

        $form = $driver->pay();

        $this->assertSame('https://snapppay.ir/pay/payment-token-1', $form->getAction());
        $this->assertSame('GET', $form->getMethod());
        $this->assertSame([], $form->getInputs());
    }

    public function testVerifyReturnsAReceipt(): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse([
                'successful' => true,
                'response' => ['transactionId' => 'transaction-1', 'amount' => 10000],
            ]),
        ]);

        $receipt = $driver->verify();

        $this->assertSame('snapppay', $receipt->getDriver());
        $this->assertSame('transaction-1', $receipt->getReferenceId());
        $this->assertSame(10000, $receipt->getDetail('amount'));

        $this->assertRequestedUrl($this->settings()['apiPaymentUrl'].'/api/online/payment/v1/verify', 1);
        $this->assertSame('payment-token-1', $this->requestJson(1)['paymentToken']);
    }

    public function testVerifyFailsWithTheMessageOfTheGateway(): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['successful' => false, 'errorData' => ['message' => 'the token is not valid']]),
        ]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('the token is not valid');

        $driver->verify();
    }

    public function testVerifyAsksForTheStatusWhenTheGatewayDoesNotAnswer(): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            new ConnectException('timed out', new Request('POST', 'verify')),
            $this->jsonResponse([
                'successful' => true,
                'response' => ['status' => 'VERIFY', 'transactionId' => 'transaction-1', 'amount' => 10000],
            ]),
        ]);

        $receipt = $driver->verify();

        $this->assertSame('transaction-1', $receipt->getReferenceId());
        $this->assertSame(10000, $receipt->getDetail('amount'));
        $this->assertStringEndsWith('/api/online/payment/v1/status?paymentToken=payment-token-1', $this->requestUrl(2));
    }

    #[DataProvider('timeoutExceptions')]
    public function testVerifyTimesOutWhenThePaymentWasNotVerified(string $exception): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            new ConnectException('timed out', new Request('POST', 'verify')),
            $this->jsonResponse(['successful' => true, 'response' => ['status' => 'PENDING']]),
        ]);

        $this->expectException($exception);

        $driver->verify();
    }

    public static function timeoutExceptions(): array
    {
        return [
            'its own exception' => [TimeoutException::class],
            'an invalid payment, which the documented handler catches' => [InvalidPaymentException::class],
        ];
    }

    public function testVerifyTimesOutWhenTheStatusOfThePaymentCannotBeAsked(): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            new ConnectException('timed out', new Request('POST', 'verify')),
            $this->jsonResponse(['successful' => false, 'errorData' => ['message' => 'unavailable']], 500),
        ]);

        $this->expectException(TimeoutException::class);

        $driver->verify();
    }

    public function testAnOperationFailsWhenTheGatewayCannotBeReached(): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            new ConnectException('timed out', new Request('GET', 'status')),
        ]);

        try {
            $driver->inquiry();
            $this->fail('The inquiry did not fail.');
        } catch (InvalidPaymentException $exception) {
            $this->assertInstanceOf(ConnectException::class, $exception->getPrevious());
        }
    }

    public function testCheckEligibilityTellsWhetherTheAmountCanBePaidInInstallments(): void
    {
        $driver = $this->driver([], (new Invoice)->amount(1000));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse([
                'successful' => true,
                'response' => ['eligible' => true, 'title_message' => 'in 4 parts', 'description' => 'no interest'],
            ]),
        ]);

        $eligibility = $driver->checkEligibility();

        $this->assertSame('snapppay', $eligibility->getDriver());
        $this->assertTrue($eligibility->isEligible());
        $this->assertSame('in 4 parts', $eligibility->getTitle());
        $this->assertSame('no interest', $eligibility->getDescription());
        $this->assertSame('in 4 parts', $eligibility->getDetail('title_message'));

        $this->assertSame('GET', $this->request(1)->getMethod());
        $this->assertRequestedUrl($this->settings()['apiPaymentUrl'].'/api/online/offer/v1/eligible?amount=10000', 1);
        $this->assertSame('Bearer oauth-token', $this->request(1)->getHeaderLine('Authorization'));
    }

    public function testCheckEligibilityReadsTheTitleOfTheCurrentApi(): void
    {
        $driver = $this->driver([], (new Invoice)->amount(1000));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse([
                'successful' => true,
                'response' => ['eligible' => false, 'titleMessage' => 'not now'],
            ]),
        ]);

        $eligibility = $driver->checkEligibility();

        $this->assertFalse($eligibility->isEligible());
        $this->assertSame('not now', $eligibility->getTitle());
        $this->assertNull($eligibility->getDescription());
    }

    public function testCheckEligibilityFailsWithTheMessageOfTheGateway(): void
    {
        $driver = $this->driver([], (new Invoice)->amount(1000));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['successful' => false, 'errorData' => ['message' => 'amount is too low']]),
        ]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('amount is too low');

        $driver->checkEligibility();
    }

    #[DataProvider('operations')]
    public function testAnOperationSendsThePaymentTokenToTheGateway(string $operation, string $uri): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-1']]),
        ]);

        $receipt = $driver->{$operation}();

        $this->assertSame('snapppay', $receipt->getDriver());
        $this->assertSame('transaction-1', $receipt->getReferenceId());
        $this->assertSame(['transactionId' => 'transaction-1'], $receipt->getDetails());

        $this->assertSame('POST', $this->request(1)->getMethod());
        $this->assertRequestedUrl($this->settings()['apiPaymentUrl'].$uri, 1);
        $this->assertSame(['paymentToken' => 'payment-token-1'], $this->requestJson(1));
        $this->assertSame('Bearer oauth-token', $this->request(1)->getHeaderLine('Authorization'));
    }

    #[DataProvider('operationFailures')]
    public function testAnOperationFailsWithTheMessageOfTheGateway(string $operation, string $exception): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['successful' => false, 'errorData' => ['message' => 'not allowed']], 400),
        ]);

        $this->expectException($exception);
        $this->expectExceptionMessage('not allowed');
        $this->expectExceptionCode(400);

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
        ];
    }

    /**
     * The operations that send the payment token, with the exception each of them fails with without it.
     */
    public static function operationsNeedingThePaymentToken(): array
    {
        return [
            ...self::operationFailures(),
            'inquiry' => ['inquiry', InvalidPaymentException::class],
            'update' => ['update', InvalidPaymentException::class],
        ];
    }

    public function testAnOperationFallsBackToThePaymentTokenAsTheReference(): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['successful' => true, 'response' => []]),
        ]);

        $receipt = $driver->settle();

        $this->assertSame('payment-token-1', $receipt->getReferenceId());
    }

    #[DataProvider('statuses')]
    public function testInquiryNormalizesTheStatusOfThePayment(string $status, PaymentStatus $expected): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse([
                'successful' => true,
                'response' => ['status' => $status, 'transactionId' => 'transaction-1', 'amount' => 10000],
            ]),
        ]);

        $inquiry = $driver->inquiry();

        $this->assertSame('snapppay', $inquiry->getDriver());
        $this->assertSame($expected, $inquiry->getStatus());
        $this->assertSame('transaction-1', $inquiry->getDetail('transactionId'));

        $this->assertSame('GET', $this->request(1)->getMethod());
        $this->assertRequestedUrl(
            $this->settings()['apiPaymentUrl'].'/api/online/payment/v1/status?paymentToken=payment-token-1',
            1
        );
    }

    public static function statuses(): array
    {
        return [
            'pending' => ['PENDING', PaymentStatus::PENDING],
            'verified' => ['VERIFY', PaymentStatus::VERIFIED],
            'settled' => ['SETTLE', PaymentStatus::SETTLED],
            'reverted' => ['REVERT', PaymentStatus::REFUNDED],
            'canceled' => ['CANCEL', PaymentStatus::CANCELED],
            'unknown' => ['SOMETHING-NEW', PaymentStatus::UNKNOWN],
        ];
    }

    public function testUpdateSendsTheChangedCartOfTheInvoice(): void
    {
        $invoice = (new Invoice)
            ->transactionId('payment-token-1')
            ->amount(800)
            ->detail([
                'discountAmount' => 100,
                'cartList' => [['totalAmount' => 800, 'shippingAmount' => 50, 'cartItems' => []]],
            ]);

        $driver = $this->driver([], $invoice);
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-1']]),
        ]);

        $receipt = $driver->update();

        $this->assertSame('transaction-1', $receipt->getReferenceId());

        $body = $this->requestJson(1);

        $this->assertRequestedUrl($this->settings()['apiPaymentUrl'].'/api/online/payment/v1/update', 1);
        $this->assertSame('payment-token-1', $body['paymentToken']);
        $this->assertSame(8000, $body['amount']);
        $this->assertSame(1000, $body['discountAmount']);
        $this->assertSame('INSTALLMENT', $body['paymentMethodTypeDto']);
        $this->assertSame(8000, $body['cartList'][0]['totalAmount']);
    }

    public function testUpdateNeedsTheCartOfTheInvoice(): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1')->amount(800));
        $this->fakeHttp($driver, []);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('"cartList" is required for this driver');

        $driver->update();
    }

    /**
     * The answer of the gateway to a successful authentication.
     */
    private function authenticationResponse(): Response
    {
        return $this->jsonResponse(['access_token' => 'oauth-token']);
    }

    /**
     * An invoice with everything that any stage of the driver needs.
     */
    private function invoiceForAnyStage(): Invoice
    {
        return new Invoice()
            ->amount(1000)
            ->transactionId('payment-token-1')
            ->detail(['mobile' => '09120000000', 'cartList' => [['totalAmount' => 1000, 'cartItems' => []]]]);
    }
}
