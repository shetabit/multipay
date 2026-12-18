<?php

namespace Shetabit\Multipay\Drivers\TorobPay;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Constants\PaymentStatus;
use Shetabit\Multipay\Contracts\Cancelable;
use Shetabit\Multipay\Contracts\Inquirable;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Contracts\Reversible;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Inquiry;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Request;
use Shetabit\Multipay\Traits\HasIranCurrency;

class TorobPay extends Driver implements Inquirable, Reversible, Cancelable
{
    use HasIranCurrency;

    private const string OAUTH_URL = '/api/online/v1/oauth/token';
    const PURCHASE_URL = '/api/online/payment/v1/token';
    const VERIFY_URL = '/api/online/payment/v1/verify';
    const REVERT_URL = '/api/online/payment/v1/revert';
    const STATUS_URL = '/api/online/payment/v1/status';
    const CANCEL = '/api/online/payment/v1/cancel';

    /**
     * Digipay Client.
     */
    protected Client $client;
    /**
     * Torobpay payment url
     */
    protected string|null $apiUrl = null;

    /**
     * Torobpay Oauth Token
     */
    protected string|null $oauthToken = null;

    /**
     * Torobpay payment url
     */
    protected string|null $paymentUrl = null;


    public function __construct(Invoice $invoice, array|object $settings)
    {
        $this->invoice($invoice);
        $this->settings = (object)$settings;
        $this->client = new Client();
    }

    /**
     * @throws PurchaseFailedException
     */
    public function purchase(): string|int|null
    {
        $phone = $this->invoice->getDetail('phone')
            ?? $this->invoice->getDetail('cellphone')
            ?? $this->invoice->getDetail('mobile');


        $amount = $this->convertAmountToRial($this->invoice->getAmount());
        $transactionId = $this->invoice->getUuid();
        $returnUrl = $this->settings->callbackUrl;


        $cartList = $this->generateCartList();

        $payload = [
            'amount' => $amount,
            'paymentMethodTypeDto' => 'ONLINE_CREDIT',
            'returnURL' => $returnUrl,
            'transactionId' => $transactionId,
            'cartList' => $cartList,
        ];

        if ($phone) {
            $payload['mobile'] = $phone;
        }

        $response = $this->client->request(
            'POST',
            $this->settings->api_url . self::PURCHASE_URL,
            [
                RequestOptions::BODY => json_encode($payload),
                RequestOptions::HEADERS => [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $this->oauthToken(PurchaseFailedException::class),
                ],
                RequestOptions::HTTP_ERRORS => false,
            ]
        );

        $body = json_decode($response->getBody()->getContents(), true);
        if ($response->getStatusCode() !== 200) {
            // error has happened
            $message = $body['result']['message'] ?? 'خطا در هنگام درخواست برای پرداخت رخ داده است.';
            throw new PurchaseFailedException($message);
        }


        $this->invoice->transactionId($body['response']['paymentToken']);
        $this->setPaymentUrl($body['response']['paymentPageUrl']);

        // return the transaction's id
        return $this->invoice->getTransactionId();
    }


    public function pay(): RedirectionForm
    {
        return $this->redirectWithForm($this->paymentUrl, ['payment_token' => $this->invoice->getTransactionId()], 'GET');
    }

    /**
     * @throws InvalidPaymentException
     */
    public function verify(): ReceiptInterface
    {
        $tracingId = $this->invoice->getTransactionId() ?? Request::input('transactionId');
        $response = $this->client->request(
            'POST',
            $this->settings->api_url . self::VERIFY_URL,
            [
                RequestOptions::HEADERS => [
                    'Accept' => 'application/json',
                    'Authorization' => 'Bearer ' . $this->oauthToken(InvalidPaymentException::class),
                ],
                RequestOptions::JSON => [
                    'paymentToken' => $tracingId,
                ],
                RequestOptions::HTTP_ERRORS => false,
            ]
        );

        $body = json_decode($response->getBody()->getContents(), true);

        if ($response->getStatusCode() !== 200 || !($body['successful'] ?? false)) {
            $message = $body['error']['message'] ?? 'تراکنش تایید نشد';
            throw new InvalidPaymentException($message, $response->getStatusCode());
        }


        return new Receipt('torobpay', $body['response']['transactionId'])
            ->detail($body);
    }

    /**
     * @throws InvalidPaymentException
     */
    public function reverse(): ReceiptInterface
    {
        return $this->receipt($this->call('POST', self::REVERT_URL, [
            RequestOptions::JSON => ['paymentToken' => $this->requireTransactionId()],
        ], 'خطا در برگشت تراکنش'));
    }

    /**
     * @throws InvalidPaymentException
     */
    public function inquiry(): Inquiry
    {
        $transaction = $this->call('GET', self::STATUS_URL, [
            RequestOptions::QUERY => ['paymentToken' => $this->requireTransactionId()],
        ], 'خطا در استعلام تراکنش');

        $status = match ($transaction['status'] ?? null) {
            'PENDING' => PaymentStatus::PENDING,
            'VERIFY' => PaymentStatus::VERIFIED,
            'SETTLE' => PaymentStatus::SETTLED,
            'REVERT' => PaymentStatus::REVERSED,
            'CANCEL' => PaymentStatus::CANCELED,
            default => PaymentStatus::UNKNOWN,
        };

        return new Inquiry('torobpay', $status)->detail($transaction);
    }

    /**
     * @throws InvalidPaymentException
     */
    public function cancel(): ReceiptInterface
    {
        return $this->receipt($this->call('POST', self::CANCEL, [
            RequestOptions::JSON => ['paymentToken' => $this->requireTransactionId()],
        ], 'خطا در لغو تراکنش'));
    }

    /**
     * Send a request about the payment to the gateway, and retrieve its answer.
     *
     * @throws InvalidPaymentException
     */
    private function call(string $method, string $path, array $options, string $failureMessage): array
    {
        try {
            $response = $this->client->request($method, $this->settings->api_url . $path, $options + [
                RequestOptions::HEADERS => [
                    'Accept' => 'application/json',
                    'Authorization' => 'Bearer ' . $this->oauthToken(InvalidPaymentException::class),
                ],
                RequestOptions::HTTP_ERRORS => false,
            ]);
        } catch (GuzzleException $exception) {
            throw new InvalidPaymentException($failureMessage, 0, $exception);
        }

        $body = json_decode($response->getBody()->getContents(), true);

        if ($response->getStatusCode() !== 200 || ($body['successful'] ?? false) !== true) {
            throw new InvalidPaymentException($body['error']['message'] ?? $failureMessage, $response->getStatusCode());
        }

        return is_array($body['response'] ?? null) ? $body['response'] : [];
    }

    /**
     * Generate the receipt of an operation on the payment.
     *
     * @throws InvalidPaymentException
     */
    private function receipt(array $answer): Receipt
    {
        return new Receipt('torobpay', $answer['transactionId'] ?? $this->requireTransactionId())->detail($answer);
    }

    /**
     * @param class-string<PurchaseFailedException|InvalidPaymentException> $exception thrown when the login fails
     *
     * @throws PurchaseFailedException|InvalidPaymentException
     */
    protected function getJwtToken(string $exception) : string
    {
        try {
            $response = $this->client->request(
                'POST',
                $this->settings->api_url . self::OAUTH_URL,
                [
                    RequestOptions::HEADERS => [
                        'Authorization' => 'Basic ' . base64_encode("{$this->settings->client_id}:{$this->settings->client_secret}"),
                    ],
                    RequestOptions::MULTIPART => [
                        [
                            'name' => 'username',
                            'contents' => $this->settings->username,
                        ],
                        [
                            'name' => 'password',
                            'contents' => $this->settings->password,
                        ],
                        [
                            'name' => 'grant_type',
                            'contents' => 'password',
                        ],
                    ],
                    RequestOptions::HTTP_ERRORS => false,
                ]
            );
        } catch (GuzzleException $guzzleException) {
            throw new $exception('خطا در هنگام احراز هویت.', 0, $guzzleException);
        }

        if ($response->getStatusCode() !== 200) {
            if ($response->getStatusCode() === 401) {
                throw new $exception('خطا نام کاربری یا رمز عبور شما اشتباه می‌باشد.');
            }
            throw new $exception('خطا در هنگام احراز هویت.');
        }

        $body = json_decode($response->getBody()->getContents(), true);

        return $body['access_token'];
    }

    /**
     * The access token of the merchant, which logs in on the first request.
     *
     * @param class-string<PurchaseFailedException|InvalidPaymentException> $exception thrown when the login fails
     *
     * @throws PurchaseFailedException|InvalidPaymentException
     */
    protected function oauthToken(string $exception): string
    {
        return $this->oauthToken ??= $this->getJwtToken($exception);
    }

    protected function generateCartList(): array
    {
        $items = $this->invoice->getDetails()['cartItems'] ?? [];


        return [
            [
                'cartId' => $this->invoice->getUuid(),
                'totalAmount' => $this->invoice->getAmount(),
                'tax_amount' => $this->invoice->getDetail('tax_amount') ?? 0,
                'shipping_amount' => $this->invoice->getDetail('shipping_amount') ?? 0,
                'is_tax_included' => $this->invoice->getDetail('is_tax_included') ?? false,
                'is_shipment_included' => $this->invoice->getDetail('is_shipment_included') ?? false,
                'cartItems' => array_map(function (array $item): array {
                    $cartItem = [
                        'id' => (string)$item['id'],
                        'name' => $item['name'] ?? $item['title'],
                        'count' => $item['count'] ?? $item['quantity'],
                        'amount' => $item['amount'] ?? $item['price'],
                        'category' => $item['category'],
                    ];

                    if (isset($item['comission_type']) && $item['comission_type'] !== '') {
                        $cartItem['comission_type'] = (int)$item['comission_type'];
                    }

                    return $cartItem;
                }, $items),
            ]
        ];
    }


    private function setPaymentUrl(string $paymentUrl): void
    {
        $this->paymentUrl = $paymentUrl;
    }
}
