<?php

namespace Shetabit\Multipay\Tests\Drivers;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Shetabit\Multipay\Constants\IranCurrency;
use Shetabit\Multipay\Drivers\Vibe\Vibe;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;

class VibeTest extends DriverTestCase
{
    private const ORDER = 'merchant-order-123';
    private const PAY_KEY = 'secret-vibe-key';
    private const CART_AMOUNT = 101000;

    protected function driverName() : string
    {
        return 'vibe';
    }

    protected function driverClass() : string
    {
        return Vibe::class;
    }

    public function testPurchaseCreatesTheOrderAndKeepsThePaymentUrl(): void
    {
        $invoice = new Invoice();
        $uuid = $invoice->getUuid();
        $driver = $this->driver([], $invoice);
        $this->fakeHttp($driver, [$this->jsonResponse(['payment_url' => 'https://pay.vibe.ir/checkout?token=abc'])]);

        $transactionId = $driver->detail(['order_id' => self::ORDER, 'data' => $this->cart()])
            ->amount(self::CART_AMOUNT)
            ->purchase();

        $this->assertSame($uuid, $invoice->getUuid());
        $this->assertSame($uuid, $transactionId);
        $this->assertSame($transactionId, $invoice->getTransactionId());
        $this->assertSame('https://pay.vibe.ir/checkout?token=abc', $invoice->getDetail('vibePaymentUrl'));
        $this->assertRequestedUrl('https://credit.vibe.ir/merchants/api/v1/orders/');
        $this->assertSame('POST', $this->request()->getMethod());
        $this->assertSame(self::PAY_KEY, $this->request()->getHeaderLine('X-API-Key'));
        $this->assertSame('application/json', $this->request()->getHeaderLine('Accept'));
        $this->assertSame([
            'order_id' => self::ORDER,
            'cart_amount' => 101000,
            'callback_url' => 'https://merchant.example/vibe/callback',
            'data' => [
                'goods_amount' => 100000,
                'tax' => 1000,
                'items' => [
                    [
                        'id' => 'item-1',
                        'name' => 'Sample item',
                        'price' => 100000,
                        'quantity' => 1,
                        'discount' => 0,
                        'category' => 12,
                    ],
                ],
            ],
        ], $this->requestJson());
    }

    public function testPurchaseSendsTheOptionalDetails(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [$this->jsonResponse(['payment_url' => 'https://pay.vibe.ir/checkout'])]);

        $driver->detail([
            'order_id' => self::ORDER,
            'data' => $this->cart(),
            'cart_amount_installment' => '5000',
            'installments' => 2,
            'storeCode' => 'shop-1',
        ])->purchase();

        $payload = $this->requestJson();
        $this->assertSame(5000, $payload['cart_amount_installment']);
        $this->assertSame(2, $payload['installments']);
        $this->assertSame('shop-1', $payload['store_code']);
    }

    public function testPurchaseSendsTheAmountsInRial(): void
    {
        $driver = $this->driver(['currency' => IranCurrency::TOMAN]);
        $this->fakeHttp($driver, [$this->jsonResponse(['payment_url' => 'https://pay.vibe.ir/checkout'])]);

        $cart = $this->cart();
        $cart['items'][0]['discount'] = 500;

        $driver->detail([
            'order_id' => self::ORDER,
            'data' => $cart,
            'cart_amount_installment' => 120000,
            'installments' => 2,
        ])->purchase();

        $payload = $this->requestJson();
        $this->assertSame(1010000, $payload['cart_amount']);
        $this->assertSame(1200000, $payload['cart_amount_installment']);
        $this->assertSame(2, $payload['installments']);
        $this->assertSame(1000000, $payload['data']['goods_amount']);
        $this->assertSame(10000, $payload['data']['tax']);
        $this->assertSame([
            'id' => 'item-1',
            'name' => 'Sample item',
            'price' => 1000000,
            'quantity' => 1,
            'discount' => 5000,
            'category' => 12,
        ], $payload['data']['items'][0]);
    }

    #[DataProvider('amountsOfTheCart')]
    public function testPurchaseAcceptsTheAmountInAnyNumericForm(int|float|string $amount): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [$this->jsonResponse(['payment_url' => 'https://pay.vibe.ir/checkout'])]);

        $driver->amount($amount)->detail(['order_id' => self::ORDER, 'data' => $this->cart()])->purchase();

        $this->assertSame(self::CART_AMOUNT, $this->requestJson()['cart_amount']);
    }

    public static function amountsOfTheCart(): array
    {
        return [
            'an integer' => [101000],
            'a float' => [101000.0],
            'a string' => ['101000'],
            'a decimal string' => ['101000.00'],
        ];
    }

    #[DataProvider('amountsOtherThanTheCart')]
    public function testPurchaseRefusesACartThatIsNotTheAmountOfTheInvoice(int|float $amount): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, []);

        try {
            $driver->amount($amount)->detail(['order_id' => self::ORDER, 'data' => $this->cart()])->purchase();
            $this->fail('A cart that is not the amount of the invoice was accepted.');
        } catch (PurchaseFailedException $exception) {
            $this->assertStringContainsString('مبلغ فاکتور', $exception->getMessage());
            $this->assertSame(0, $this->requestCount());
        }
    }

    public static function amountsOtherThanTheCart(): array
    {
        return [
            'less than the cart' => [50000],
            'the cart without its tax' => [100000],
            'more than the cart' => [200000],
            'a fraction more than the cart' => [101000.5],
            'no amount' => [0],
        ];
    }

    public function testPurchaseNeedsAnOrderId(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, []);

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('order_id');

        $driver->detail(['data' => $this->cart()])->purchase();
    }

    public function testPurchaseNeedsTheCart(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, []);

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('data');

        $driver->detail(['order_id' => self::ORDER])->purchase();
    }

    public function testPurchaseRefusesAnEmptyItemList(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, []);

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('data.items');

        $driver->detail([
            'order_id' => self::ORDER,
            'data' => ['items' => []] + $this->cart(),
        ])->purchase();
    }

    public function testPurchaseRefusesAnItemWithZeroQuantity(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, []);

        $cart = $this->cart();
        $cart['items'][0]['quantity'] = 0;

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('quantity');

        $driver->detail(['order_id' => self::ORDER, 'data' => $cart])->purchase();
    }

    public function testPurchaseRefusesANegativePrice(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, []);

        $cart = $this->cart();
        $cart['items'][0]['price'] = -1;

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('price');

        $driver->detail(['order_id' => self::ORDER, 'data' => $cart])->purchase();
    }

    public function testPurchaseUsesTheConfiguredApiKeyHeader(): void
    {
        $driver = $this->driver(['apiKeyHeader' => 'Authorization']);
        $this->fakeHttp($driver, [$this->jsonResponse(['payment_url' => 'https://pay.vibe.ir/checkout'])]);

        $driver->detail(['order_id' => self::ORDER, 'data' => $this->cart()])->purchase();

        $this->assertSame(self::PAY_KEY, $this->request()->getHeaderLine('Authorization'));
        $this->assertSame('', $this->request()->getHeaderLine('X-API-Key'));
    }

    public function testPurchaseFailsWithTheGatewayMessageWithoutLeakingTheKey(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [$this->jsonResponse(['detail' => 'Invalid cart'], 400)]);

        try {
            $driver->detail(['order_id' => self::ORDER, 'data' => $this->cart()])->purchase();
            $this->fail('A failed order was accepted.');
        } catch (PurchaseFailedException $exception) {
            $this->assertStringContainsString('Invalid cart', $exception->getMessage());
            $this->assertStringNotContainsString(self::PAY_KEY, $exception->getMessage());
        }
    }

    public function testPurchaseFailsWhenTheGatewayIsUnreachable(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [new ConnectException('connection refused', new Request('POST', 'orders'))]);

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('وایب');

        $driver->detail(['order_id' => self::ORDER, 'data' => $this->cart()])->purchase();
    }

    public function testPayRedirectsWithTheQueryOfThePaymentUrl(): void
    {
        $driver = $this->driver();
        $url = 'https://pay.vibe.ir/checkout?token=abc&lang=fa';
        $this->fakeHttp($driver, [$this->jsonResponse(['payment_url' => $url])]);
        $driver->detail(['order_id' => self::ORDER, 'data' => $this->cart()])->purchase();

        $form = $driver->pay();

        $this->assertSame($url, $form->getAction());
        $this->assertSame('GET', $form->getMethod());
        $this->assertSame(['token' => 'abc', 'lang' => 'fa'], $form->getInputs());
    }

    public function testPayUsesThePaymentUrlStoredOnTheInvoice(): void
    {
        $invoice = (new Invoice())->detail('vibePaymentUrl', 'https://pay.vibe.ir/checkout?token=abc');
        $driver = $this->driver([], $invoice);
        $this->fakeHttp($driver, []);

        $form = $driver->pay();

        $this->assertSame('https://pay.vibe.ir/checkout?token=abc', $form->getAction());
        $this->assertSame(['token' => 'abc'], $form->getInputs());
    }

    public function testPayFailsWithoutAPaymentUrl(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, []);

        $this->expectException(PurchaseFailedException::class);

        $driver->pay();
    }

    public function testVerifyReturnsAReceiptForThePaidOrder(): void
    {
        $invoice = (new Invoice())->transactionId('invoice-uuid')->detail('order_id', self::ORDER);
        $driver = $this->driver([], $invoice);
        $this->fakeHttp($driver, [$this->jsonResponse([
            'status' => 'OK',
            'order_id' => self::ORDER,
            'ref_id' => 'gateway-ref',
            'amount' => 101000,
        ])]);
        $this->fakeRequest(['result' => 'OK', 'ref_id' => 'callback-ref']);

        $receipt = $driver->verify();

        $this->assertSame('vibe', $receipt->getDriver());
        $this->assertSame('gateway-ref', $receipt->getReferenceId());
        $this->assertSame('gateway-ref', $receipt->getDetail('ref_id'));
        $this->assertSame(101000, $receipt->getDetail('amount'));
        $this->assertRequestedUrl('https://credit.vibe.ir/merchants/api/v1/orders/verify');
        $this->assertSame(['order_id' => self::ORDER, 'ref_id' => 'callback-ref'], $this->requestJson());
    }

    public function testVerifyPrefersTheConfiguredReference(): void
    {
        $invoice = (new Invoice())->transactionId('invoice-uuid')->detail([
            'order_id' => self::ORDER,
            'ref_id' => 'configured-ref',
        ]);
        $driver = $this->driver([], $invoice);
        $this->fakeHttp($driver, [$this->jsonResponse(['status' => 'OK', 'order_id' => self::ORDER])]);
        $this->fakeRequest(['ref_id' => 'callback-ref']);

        $driver->verify();

        $this->assertSame(['order_id' => self::ORDER, 'ref_id' => 'configured-ref'], $this->requestJson());
    }

    public function testVerifyKeepsTheReferenceOfTheCallbackOffTheReceipt(): void
    {
        $driver = $this->driver([], (new Invoice())->detail('order_id', self::ORDER));
        $this->fakeHttp($driver, [$this->jsonResponse(['status' => 'OK', 'order_id' => self::ORDER])]);
        $this->fakeRequest(['ref_id' => 'callback-ref']);

        $receipt = $driver->verify();

        $this->assertSame(self::ORDER, $receipt->getReferenceId());
        $this->assertNull($receipt->getDetail('ref_id'));
    }

    #[DataProvider('callbacksWithoutAReference')]
    public function testVerifyFallsBackToTheOrderIdAsReference(array $callback): void
    {
        $invoice = (new Invoice())->transactionId('invoice-uuid')->detail('order_id', self::ORDER);
        $driver = $this->driver([], $invoice);
        $this->fakeHttp($driver, [$this->jsonResponse(['status' => true, 'order_id' => self::ORDER])]);
        $this->fakeRequest($callback);

        $receipt = $driver->verify();

        $this->assertSame(['order_id' => self::ORDER, 'ref_id' => self::ORDER], $this->requestJson());
        $this->assertSame(self::ORDER, $receipt->getReferenceId());
    }

    public static function callbacksWithoutAReference(): array
    {
        return [
            'no ref_id' => [[]],
            'an empty ref_id' => [['ref_id' => '']],
        ];
    }

    public function testVerifyRefusesAFailedCallbackBeforeCallingTheGateway(): void
    {
        $invoice = (new Invoice())->transactionId('invoice-uuid')->detail('order_id', self::ORDER);
        $driver = $this->driver([], $invoice);
        $this->fakeHttp($driver, []);
        $this->fakeRequest(['result' => 'NOK']);

        try {
            $driver->verify();
            $this->fail('A failed callback was accepted.');
        } catch (InvalidPaymentException) {
            $this->assertSame(0, $this->requestCount());
        }
    }

    public function testVerifyRefusesAFailedGatewayStatus(): void
    {
        $invoice = (new Invoice())->transactionId('invoice-uuid')->detail('order_id', self::ORDER);
        $driver = $this->driver([], $invoice);
        $this->fakeHttp($driver, [$this->jsonResponse(['status' => false, 'message' => 'Not paid'])]);
        $this->fakeRequest([]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('Not paid');

        $driver->verify();
    }

    #[DataProvider('answersThatDoNotNameTheOrder')]
    public function testVerifyRefusesAnAnswerThatDoesNotNameTheOrder(array $answer, array $callback): void
    {
        $invoice = (new Invoice())->transactionId('invoice-uuid')->detail('order_id', self::ORDER);
        $driver = $this->driver([], $invoice);
        $this->fakeHttp($driver, [$this->jsonResponse(['status' => 'OK'] + $answer)]);
        $this->fakeRequest($callback);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('مطابقت ندارد');

        $driver->verify();
    }

    public static function answersThatDoNotNameTheOrder(): array
    {
        return [
            'another order' => [['order_id' => 'another-order'], []],
            'the paid order of the callback' => [['order_id' => 'another-order'], ['ref_id' => 'another-order']],
            'only the reference of the callback' => [['ref_id' => 'another-order'], ['ref_id' => 'another-order']],
            'no order at all' => [[], []],
            'an empty order id' => [['order_id' => ''], []],
        ];
    }

    public function testVerifyAcceptsANumericOrderId(): void
    {
        $driver = $this->driver([], (new Invoice())->detail('order_id', 123));
        $this->fakeHttp($driver, [$this->jsonResponse(['status' => 'OK', 'order_id' => 123])]);
        $this->fakeRequest([]);

        $this->assertSame(123, $driver->verify()->getDetail('order_id'));
    }

    public function testVerifyFailsWhenTheGatewayIsUnreachable(): void
    {
        $invoice = (new Invoice())->transactionId('invoice-uuid')->detail('order_id', self::ORDER);
        $driver = $this->driver([], $invoice);
        $this->fakeHttp($driver, [new ConnectException('connection refused', new Request('POST', 'verify'))]);
        $this->fakeRequest([]);

        $this->expectException(InvalidPaymentException::class);

        $driver->verify();
    }

    private function cart(): array
    {
        return [
            'goods_amount' => 100000,
            'tax' => 1000,
            'items' => [
                [
                    'id' => 'item-1',
                    'name' => 'Sample item',
                    'price' => 100000,
                    'quantity' => 1,
                    'discount' => 0,
                    'category' => 12,
                ],
            ],
        ];
    }

    protected function driver(array $settings = [], Invoice|null $invoice = null) : Vibe
    {
        return parent::driver(array_merge([
            'normalBaseUrl' => 'https://credit.vibe.ir/merchants',
            'apiKey' => self::PAY_KEY,
            'callbackUrl' => 'https://merchant.example/vibe/callback',
        ], $settings), $invoice ?? (new Invoice())->amount(self::CART_AMOUNT));
    }
}
