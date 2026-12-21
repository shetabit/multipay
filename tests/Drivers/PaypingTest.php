<?php

namespace Shetabit\Multipay\Tests\Drivers;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Shetabit\Multipay\Drivers\Payping\Payping;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PreviouslyVerifiedException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Exceptions\TimeoutException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Constants\IranCurrency;

class PaypingTest extends DriverTestCase
{
    protected function driverName() : string
    {
        return 'payping';
    }

    protected function driverClass() : string
    {
        return Payping::class;
    }

    public function testPurchaseSendsTheInvoiceToTheGateway(): void
    {
        $driver = $this->driver(['merchantId' => 'payping-token']);
        $this->fakeHttp($driver, [$this->jsonResponse(['paymentCode' => 'payment-1'])]);

        $driver->detail([
            'name' => 'john doe',
            'mobile' => '09120000000',
            'description' => 'a description',
        ])->amount(1000);

        $driver->purchase();

        $this->assertRequestedUrl($this->settings()['normalBaseUrl'].Payping::PURCHASE_URL);
        $this->assertSame('bearer payping-token', $this->request()->getHeaderLine('Authorization'));

        $body = $this->requestJson();

        $this->assertSame(1000, $body['amount']);
        $this->assertSame($this->settings()['callbackUrl'], $body['returnUrl']);
        $this->assertSame('09120000000', $body['payerIdentity']);
        $this->assertSame('john doe', $body['payerName']);
        $this->assertSame('a description', $body['description']);
        $this->assertSame($driver->getInvoice()->getUuid(), $body['clientRefId']);
    }

    public function testPurchaseSendsTheAmountInToman(): void
    {
        $driver = $this->driver(['currency' => IranCurrency::RIAL]);
        $this->fakeHttp($driver, [$this->jsonResponse(['paymentCode' => 'payment-1'])]);

        $driver->amount(10000)->purchase();

        $this->assertSame(1000, $this->requestJson()['amount']);
    }

    public function testPurchaseFallsBackToTheEmailAsPayerIdentity(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [$this->jsonResponse(['paymentCode' => 'payment-1'])]);

        $driver->detail('email', 'john@example.com')->amount(1000)->purchase();

        $this->assertSame('john@example.com', $this->requestJson()['payerIdentity']);
    }

    public function testPurchaseReturnsThePaymentCodeOfTheGateway(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [$this->jsonResponse(['paymentCode' => 'payment-1'])]);

        $this->assertSame('payment-1', $driver->amount(1000)->purchase());
        $this->assertSame('payment-1', $driver->getInvoice()->getTransactionId());
    }

    /**
     * The gateway is not consistent about the case of its response keys.
     */
    public function testPurchaseReadsThePaymentCodeCaseInsensitively(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [$this->jsonResponse(['paymentcode' => 'payment-1'])]);

        $this->assertSame('payment-1', $driver->amount(1000)->purchase());
    }

    public function testPurchaseFailsWhenTheGatewayReturnsNoPaymentCode(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [$this->jsonResponse([])]);

        $this->expectException(PurchaseFailedException::class);

        $driver->amount(1000)->purchase();
    }

    #[DataProvider('failedPurchases')]
    public function testPurchaseFailsWithTheMessageOfTheGateway(
        int $status,
        array|string $body,
        string $message,
        int $code
    ): void {
        $driver = $this->driver();
        $response = is_array($body) ? $this->jsonResponse($body, $status) : $this->response($body, $status);
        $this->fakeHttp($driver, [$response]);

        try {
            $driver->amount(1000)->purchase();
            $this->fail('The purchase did not fail.');
        } catch (PurchaseFailedException $exception) {
            $this->assertSame($message, $exception->getMessage());
            $this->assertSame($code, $exception->getCode());
            $this->assertNull($driver->getInvoice()->getTransactionId());
        }
    }

    public static function failedPurchases(): array
    {
        return [
            'the errors of the gateway' => [400, [
                'type' => 'https://datatracker.ietf.org/doc/html/rfc7231#section-6.5.1',
                'title' => 'ValidationException',
                'status' => 400,
                'instance' => '/v3/pay',
                'paypingTraceId' => '0HN50ATIAS006:00000002',
                'metaData' => ['code' => 101, 'errors' => [
                    ['message' => 'the return url is required'],
                    ['message' => 'the client reference id is required'],
                ]],
            ], 'the return url is required | the client reference id is required', 101],
            'the detail of the gateway' => [500, [
                'title' => 'ServerException',
                'status' => 500,
                'detail' => 'the gateway is not available',
            ], 'the gateway is not available', 500],
            'a translated status code' => [503, '', 'سرور درگاه پرداخت در حال حاضر قادر به پاسخگویی نمی باشد', 503],
        ];
    }

    public function testPurchaseFailsWhenTheGatewayCanNotBeReached(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [new ConnectException('timed out', new Request('POST', 'pay'))]);

        try {
            $driver->amount(1000)->purchase();
            $this->fail('The purchase did not fail.');
        } catch (PurchaseFailedException $exception) {
            $this->assertSame('ارتباط با درگاه پرداخت برقرار نشد.', $exception->getMessage());
            $this->assertInstanceOf(ConnectException::class, $exception->getPrevious());
        }
    }

    public function testPayRedirectsToTheGatewayWithThePaymentCode(): void
    {
        $invoice = (new Invoice)->transactionId('payment-1');
        $form = $this->driver([], $invoice)->pay();

        $this->assertSame($this->settings()['normalBaseUrl'].Payping::PAYMENT_URL.'payment-1', $form->getAction());
        $this->assertSame('GET', $form->getMethod());
    }

    public function testVerifyReturnsAReceiptWithTheReferenceIdOfTheCallback(): void
    {
        $this->fakeRequest(['status' => '1', 'errorCode' => '', 'data' => $this->callbackData()]);

        $driver = $this->driver(['merchantId' => 'payping-token'], $this->paidInvoice());
        $this->fakeHttp($driver, [$this->jsonResponse([
            'amount' => 1000,
            'cardNumber' => '6037****1234',
            'clientRefId' => 'invoice-1',
            'paymentRefId' => 1111004003,
            'code' => 'payment-1',
        ])]);

        $receipt = $driver->verify();

        $this->assertSame('payping', $receipt->getDriver());
        $this->assertSame('1111004003', $receipt->getReferenceId());
        $this->assertSame('6037****1234', $receipt->getDetail('cardNumber'));
        $this->assertRequestedUrl($this->settings()['normalBaseUrl'].Payping::VERIFICATION_URL);
        $this->assertSame('bearer payping-token', $this->request()->getHeaderLine('Authorization'));
        $this->assertSame(
            ['paymentRefId' => 1111004003, 'paymentCode' => 'payment-1', 'amount' => 1000],
            $this->requestJson()
        );
    }

    public function testVerifySendsTheAmountInToman(): void
    {
        $this->fakeRequest(['data' => $this->callbackData()]);

        $driver = $this->driver(['currency' => IranCurrency::RIAL], $this->paidInvoice(10000));
        $this->fakeHttp($driver, [$this->jsonResponse([])]);

        $driver->verify();

        $this->assertSame(1000, $this->requestJson()['amount']);
    }

    #[DataProvider('callbacks')]
    public function testVerifyReadsTheReferenceIdOfTheCallback(array $callback, string|int $referenceId): void
    {
        $this->fakeRequest($callback);

        $driver = $this->driver([], $this->paidInvoice());
        $this->fakeHttp($driver, [$this->jsonResponse([])]);

        $this->assertSame((string) $referenceId, $driver->verify()->getReferenceId());
        $this->assertSame($referenceId, $this->requestJson()['paymentRefId']);
    }

    public static function callbacks(): array
    {
        return [
            'the data of the callback' => [['data' => json_encode(['paymentRefId' => 1111004003])], 1111004003],
            'data in another case' => [['data' => json_encode(['PaymentRefId' => 1111004003])], 1111004003],
            'the refid of an older callback' => [['refid' => 'reference-1'], 'reference-1'],
        ];
    }

    #[DataProvider('callbacksWithoutAReferenceId')]
    public function testVerifyFailsWithoutAReferenceIdInTheCallback(array $callback): void
    {
        $this->fakeRequest($callback);

        $driver = $this->driver([], $this->paidInvoice());
        $this->fakeHttp($driver, [$this->jsonResponse([])]);

        try {
            $driver->verify();
            $this->fail('The verification did not fail.');
        } catch (InvalidPaymentException $exception) {
            $this->assertSame('پارامترهای بازگشتی از درگاه معتبر نیست', $exception->getMessage());
            $this->assertSame(0, $this->requestCount());
        }
    }

    public static function callbacksWithoutAReferenceId(): array
    {
        return [
            'no callback data' => [[]],
            'a canceled payment' => [['status' => '0', 'data' => json_encode(['paymentCode' => 'payment-1'])]],
            'data that is no json' => [['data' => 'not json']],
            'data that is no string' => [['data' => ['paymentRefId' => 1111004003]]],
        ];
    }

    public function testVerifyFailsWithoutTheTransactionIdOfThePayment(): void
    {
        $this->fakeRequest(['data' => $this->callbackData()]);

        $driver = $this->driver([], new Invoice()->amount(1000));
        $this->fakeHttp($driver, [$this->jsonResponse([])]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('The transaction id of the payment is missing.');

        $driver->verify();
    }

    #[DataProvider('alreadyVerifiedExceptions')]
    public function testVerifyReportsAnAlreadyVerifiedTransaction(string $exception): void
    {
        $this->fakeRequest(['data' => $this->callbackData()]);

        $driver = $this->driver([], $this->paidInvoice());
        $this->fakeHttp($driver, [$this->jsonResponse([
            'title' => 'ConflictException',
            'status' => 409,
            'metaData' => ['code' => 110, 'message' => ['PaymentRefId' => 1111004003, 'Code' => 'payment-1']],
        ], 409)]);

        $this->expectException($exception);
        $this->expectExceptionMessage('تراکنش قبلاً وریفای شده است');
        $this->expectExceptionCode(110);

        $driver->verify();
    }

    public static function alreadyVerifiedExceptions(): array
    {
        return [
            'its own exception' => [PreviouslyVerifiedException::class],
            'an invalid payment, which the documented handler catches' => [InvalidPaymentException::class],
        ];
    }

    #[DataProvider('failedVerifications')]
    public function testVerifyFailsWithTheMessageOfTheGateway(
        int $status,
        array|string $body,
        string $message,
        int $code
    ): void {
        $this->fakeRequest(['data' => $this->callbackData()]);

        $driver = $this->driver([], $this->paidInvoice());
        $response = is_array($body) ? $this->jsonResponse($body, $status) : $this->response($body, $status);
        $this->fakeHttp($driver, [$response]);

        try {
            $driver->verify();
            $this->fail('The verification did not fail.');
        } catch (InvalidPaymentException $exception) {
            $this->assertNotInstanceOf(PreviouslyVerifiedException::class, $exception);
            $this->assertSame($message, $exception->getMessage());
            $this->assertSame($code, $exception->getCode());
        }
    }

    public static function failedVerifications(): array
    {
        return [
            'the errors of the gateway' => [400, [
                'title' => 'ValidationException',
                'status' => 400,
                'paypingTraceId' => '0HN50ATIAS006:00000002',
                'metaData' => ['code' => 101, 'errors' => [
                    ['message' => 'the amount is required'],
                    ['message' => 'the payment code is required'],
                ]],
            ], 'the amount is required | the payment code is required', 101],
            'the detail of the gateway' => [409, [
                'title' => 'ConflictException',
                'status' => 409,
                'detail' => 'the payment is not paid',
                'metaData' => ['code' => 121],
            ], 'the payment is not paid', 121],
            'a translated status code' => [503, '', 'سرور درگاه پرداخت در حال حاضر قادر به پاسخگویی نمی باشد', 503],
        ];
    }

    #[DataProvider('verificationsInProgress')]
    public function testVerifyReportsAVerificationThatIsStillInProgress(int $status): void
    {
        $this->fakeRequest(['data' => $this->callbackData()]);

        $driver = $this->driver([], $this->paidInvoice());
        $this->fakeHttp($driver, [$this->response('', $status)]);

        try {
            $driver->verify();
            $this->fail('The verification did not fail.');
        } catch (TimeoutException $exception) {
            $this->assertSame(
                'عملیات تایید تراکنش در حال پردازش است. لطفا مجددا تلاش نمایید.',
                $exception->getMessage()
            );
            $this->assertSame($status, $exception->getCode());
        }
    }

    public static function verificationsInProgress(): array
    {
        return [
            'accepted' => [202],
            'bad gateway' => [502],
        ];
    }

    public function testVerifyFailsWhenTheGatewayCanNotBeReached(): void
    {
        $this->fakeRequest(['data' => $this->callbackData()]);

        $driver = $this->driver([], $this->paidInvoice());
        $this->fakeHttp($driver, [new ConnectException('timed out', new Request('POST', 'verify'))]);

        try {
            $driver->verify();
            $this->fail('The verification did not fail.');
        } catch (InvalidPaymentException $exception) {
            $this->assertSame('ارتباط با درگاه پرداخت برقرار نشد.', $exception->getMessage());
            $this->assertInstanceOf(ConnectException::class, $exception->getPrevious());
        }
    }

    /**
     * The `data` the gateway posts to the callback url after a successful payment.
     */
    private function callbackData() : string
    {
        return json_encode([
            'clientRefId' => 'invoice-1',
            'paymentCode' => 'payment-1',
            'paymentRefId' => 1111004003,
            'amount' => 1000,
            'gatewayAmount' => 1010,
            'cardNumber' => '6037****1234',
        ]);
    }

    /**
     * An invoice the gateway gave the payment code `payment-1`.
     */
    private function paidInvoice(int $amount = 1000) : Invoice
    {
        return new Invoice()->amount($amount)->transactionId('payment-1');
    }
}
