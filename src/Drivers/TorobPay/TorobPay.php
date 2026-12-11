<?php

namespace Shetabit\Multipay\Drivers\TorobPay;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\RequestOptions;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Request;
use Shetabit\Multipay\Traits\HasIranCurrency;

class TorobPay extends Driver
{
    use HasIranCurrency;

    private const string OAUTH_URL = '/api/online/v1/oauth/token';
    public const string ELIGIBLE_URL = '/api/online/offer/v1/eligible';
    public const string PURCHASE_URL = '/api/online/payment/v1/token';
    public const string VERIFY_URL = '/api/online/payment/v1/verify';
    public const string SETTLE_URL = '/api/online/payment/v1/settle';
    public const string REVERT_URL = '/api/online/payment/v1/revert';
    public const string STATUS_URL = '/api/online/payment/v1/status';
    public const string CANCEL_URL = '/api/online/payment/v1/cancel';
    public const string UPDATE_URL = '/api/online/payment/v1/update';

    private const string PAYMENT_METHOD_TYPE = 'ONLINE_CREDIT';
    private const string CALLBACK_SUCCESS_STATE = 'OK';
    private const string UNKNOWN_STATUS = 'UNKNOWN';
    private const int TIMEOUT = 10;

    /**
     * Invoice details the gateway requires on purchase.
     */
    private const array REQUIRED_FIELDS = [
        'address',
        'postalCode',
        'customer_full_name',
        'city',
        'province',
        'registration_phone_number',
    ];

    /**
     * Optional cart fields: amounts are converted to rial, the others are cast to bool.
     *
     * @var array<string, bool> field => is an amount
     */
    private const array OPTIONAL_CART_FIELDS = [
        'taxAmount' => true,
        'shippingAmount' => true,
        'isTaxIncluded' => false,
        'isShipmentIncluded' => false,
    ];

    /**
     * TorobPay Client.
     */
    protected Client $client;

    /**
     * Torobpay Oauth Token
     */
    protected string|null $oauthToken = null;

    /**
     * Torobpay payment url
     */
    protected string|null $paymentUrl = null;

    /**
     * @throws PurchaseFailedException
     */
    public function __construct(Invoice $invoice, array|object $settings)
    {
        $this->invoice($invoice);
        $this->settings = (object) $settings;
        $this->client = new Client();
        $this->oauthToken = $this->getJwtToken();
    }

    /**
     * @throws PurchaseFailedException
     */
    public function purchase(): string|int|null
    {
        $phone = $this->invoice->getDetail('phone')
            ?? $this->invoice->getDetail('cellphone')
            ?? $this->invoice->getDetail('mobile');

        $result = $this->requestOrFail(
            'POST',
            self::PURCHASE_URL,
            [
                RequestOptions::JSON => [
                    'amount' => $this->invoiceAmount(),
                    'paymentMethodTypeDto' => self::PAYMENT_METHOD_TYPE,
                    'returnURL' => $this->settings->callbackUrl,
                    'transactionId' => (string) $this->invoice->getUuid(),
                    'cartList' => $this->generateCartList(),
                    ...$this->requiredFields(),
                    ...($phone !== null ? ['mobile' => $phone] : []),
                    ...$this->optionalFields(),
                ],
            ],
            'خطا در هنگام درخواست برای پرداخت رخ داده است.'
        );

        $this->invoice->transactionId($result['paymentToken']);
        $this->paymentUrl = $result['paymentPageUrl'];

        return $this->invoice->getTransactionId();
    }

    public function pay(): RedirectionForm
    {
        return $this->redirectWithForm(
            $this->paymentUrl,
            ['payment_token' => $this->invoice->getTransactionId()],
            'GET'
        );
    }

    /**
     * @throws InvalidPaymentException
     */
    public function verify(): ReceiptInterface
    {
        $state = Request::input('state');

        if ($state !== null && $state !== self::CALLBACK_SUCCESS_STATE) {
            throw new InvalidPaymentException('پرداخت توسط کاربر انجام نشد یا ناموفق بود.');
        }

        $paymentToken = $this->invoice->getTransactionId() ?? Request::input('transactionId');

        [$status, $body] = $this->request('POST', self::VERIFY_URL, $this->paymentTokenBody($paymentToken));

        $this->ensureSuccessful($status, $body, 'تراکنش تایید نشد', InvalidPaymentException::class);

        return new Receipt('torobpay', $body['response']['transactionId'])
            ->detail($body);
    }

    /**
     * @throws InvalidPaymentException
     */
    public function eligible(): array
    {
        return $this->requestOrFail(
            'GET',
            self::ELIGIBLE_URL,
            [
                RequestOptions::QUERY => ['amount' => $this->invoiceAmount()],
                RequestOptions::TIMEOUT => self::TIMEOUT,
            ],
            'خطا در هنگام بررسی صلاحیت درگاه رخ داده است.',
            InvalidPaymentException::class
        );
    }

    /**
     * @throws PurchaseFailedException
     */
    public function settle(string|null $paymentToken = null): array
    {
        return $this->requestOrFail(
            'POST',
            self::SETTLE_URL,
            $this->paymentTokenBody($this->resolvePaymentToken($paymentToken)),
            'خطا در تایید نهایی تراکنش رخ داده است.'
        );
    }

    public function revert(string|null $paymentToken = null): bool
    {
        return $this->isSuccessful(
            ...$this->request('POST', self::REVERT_URL, $this->paymentTokenBody($this->resolvePaymentToken($paymentToken)))
        );
    }

    public function cancel(string|null $paymentToken = null): bool
    {
        return $this->isSuccessful(
            ...$this->request('POST', self::CANCEL_URL, $this->paymentTokenBody($this->resolvePaymentToken($paymentToken)))
        );
    }

    public function status(string|null $paymentToken = null): string
    {
        [$status, $body] = $this->request('GET', self::STATUS_URL, [
            RequestOptions::QUERY => ['paymentToken' => $this->resolvePaymentToken($paymentToken)],
        ]);

        if (!$this->isSuccessful($status, $body)) {
            return self::UNKNOWN_STATUS;
        }

        return $body['response']['status'] ?? self::UNKNOWN_STATUS;
    }

    /**
     * @throws PurchaseFailedException
     */
    public function update(string|null $paymentToken = null): array
    {
        return $this->requestOrFail(
            'POST',
            self::UPDATE_URL,
            [
                RequestOptions::JSON => [
                    'paymentToken' => $this->resolvePaymentToken($paymentToken),
                    'amount' => $this->invoiceAmount(),
                    'paymentMethodTypeDto' => self::PAYMENT_METHOD_TYPE,
                    'cartList' => $this->generateCartList(),
                    ...$this->optionalFields(),
                ],
            ],
            'خطا در بروزرسانی تراکنش رخ داده است.'
        );
    }

    /**
     * @throws PurchaseFailedException
     */
    protected function getJwtToken(): string
    {
        [$status, $body] = $this->send('POST', self::OAUTH_URL, [
            RequestOptions::HEADERS => [
                'Authorization' => 'Basic '.base64_encode(
                    "{$this->settings->client_id}:{$this->settings->client_secret}"
                ),
            ],
            RequestOptions::JSON => [
                'username' => $this->settings->username,
                'password' => $this->settings->password,
            ],
            RequestOptions::TIMEOUT => self::TIMEOUT,
        ]);

        if ($status !== 200 || empty($body['access_token'])) {
            throw new PurchaseFailedException(match ($status) {
                401 => 'خطا نام کاربری یا رمز عبور شما اشتباه می‌باشد.',
                default => $body['error']['message'] ?? 'خطا در هنگام احراز هویت.',
            });
        }

        return $body['access_token'];
    }

    protected function generateCartList(): array
    {
        $optionalCartFields = [];

        foreach (self::OPTIONAL_CART_FIELDS as $field => $isAmount) {
            $value = $this->invoice->getDetail($field);

            if ($value !== null) {
                $optionalCartFields[$field] = $isAmount ? $this->toRial($value) : (bool) $value;
            }
        }

        return [
            [
                'cartId' => (string) $this->invoice->getUuid(),
                'totalAmount' => $this->invoiceAmount(),
                ...$optionalCartFields,
                'cartItems' => array_map(
                    fn (array $item): array => [
                        'id' => (string) $item['id'],
                        'name' => $item['name'],
                        'count' => (int) $item['count'],
                        'amount' => $this->toRial($item['amount']),
                        'category' => $item['category'],
                        ...(isset($item['commissionType']) && $item['commissionType'] !== ''
                            ? ['commissionType' => (int) $item['commissionType']]
                            : []),
                    ],
                    $this->invoice->getDetail('cartItems') ?? []
                ),
            ],
        ];
    }

    /**
     * Extract required buyer and shipping fields for purchase.
     *
     * @throws PurchaseFailedException
     */
    protected function requiredFields(): array
    {
        $required = [];

        foreach (self::REQUIRED_FIELDS as $field) {
            $value = $this->invoice->getDetail($field);

            if ($value === null) {
                throw new PurchaseFailedException('"'.$field.'" is required for this driver');
            }

            $required[$field] = $value;
        }

        return $required;
    }

    /**
     * can pass optionalField in the invoice's details,
     * and it will be merged with the data
     *
     * supported optionalFields:
     * - discountAmount
     * - externalSourceAmount
     * - address (update only)
     * - postalCode (update only)
     * - customer_full_name (update only)
     * - city (update only)
     * - province (update only)
     * - registration_phone_number (update only)
     */
    protected function optionalFields(): array
    {
        $optionalField = $this->invoice->getDetail('optionalField');

        return is_array($optionalField) ? $optionalField : [];
    }

    /**
     * Send an authenticated request and return the `response` payload of a successful answer.
     *
     * @param class-string<Exception> $exception
     *
     * @throws InvalidPaymentException
     * @throws PurchaseFailedException
     */
    private function requestOrFail(
        string $method,
        string $path,
        array $options,
        string $fallbackError,
        string $exception = PurchaseFailedException::class
    ): array {
        [$status, $body] = $this->request($method, $path, $options);

        $this->ensureSuccessful($status, $body, $fallbackError, $exception);

        return $body['response'];
    }

    /**
     * Send a request authenticated with the jwt token.
     *
     * @return array{0: int, 1: array} [http status, decoded body]
     */
    private function request(string $method, string $path, array $options = []): array
    {
        return $this->send($method, $path, [
            ...$options,
            RequestOptions::HEADERS => ['Authorization' => 'Bearer '.$this->oauthToken],
        ]);
    }

    /**
     * @return array{0: int, 1: array} [http status, decoded body]
     */
    private function send(string $method, string $path, array $options): array
    {
        $response = $this->client->request($method, $this->settings->api_url.$path, [
            ...$options,
            RequestOptions::HEADERS => [
                'Accept' => 'application/json',
                ...($options[RequestOptions::HEADERS] ?? []),
            ],
            RequestOptions::HTTP_ERRORS => false,
        ]);

        $body = json_decode((string) $response->getBody(), true);

        return [$response->getStatusCode(), is_array($body) ? $body : []];
    }

    private function isSuccessful(int $status, array $body): bool
    {
        return $status === 200
            && ($body['successful'] ?? false) === true
            && is_array($body['response'] ?? null);
    }

    /**
     * @param class-string<Exception> $exception
     */
    private function ensureSuccessful(int $status, array $body, string $fallbackError, string $exception): void
    {
        if (!$this->isSuccessful($status, $body)) {
            throw new $exception($body['error']['message'] ?? $fallbackError, $status);
        }
    }

    private function paymentTokenBody(string|null $paymentToken): array
    {
        return [RequestOptions::JSON => ['paymentToken' => $paymentToken]];
    }

    private function resolvePaymentToken(string|null $paymentToken): string|null
    {
        return $paymentToken ?? $this->invoice->getTransactionId();
    }

    private function invoiceAmount(): int
    {
        return $this->toRial($this->invoice->getAmount());
    }

    /**
     * The gateway only accepts integer amounts in rial.
     */
    private function toRial(int|float $amount): int
    {
        return (int) round($this->convertAmountToRial($amount));
    }
}
