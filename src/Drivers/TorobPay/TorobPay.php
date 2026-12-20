<?php

namespace Shetabit\Multipay\Drivers\TorobPay;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Constants\PaymentStatus;
use Shetabit\Multipay\Contracts\Cancelable;
use Shetabit\Multipay\Contracts\EligibilityCheckable;
use Shetabit\Multipay\Contracts\Inquirable;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Contracts\Refundable;
use Shetabit\Multipay\Contracts\Settleable;
use Shetabit\Multipay\Contracts\Updatable;
use Shetabit\Multipay\Eligibility;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\InvalidRefundException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Inquiry;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Request;
use Shetabit\Multipay\Traits\HasIranCurrency;

class TorobPay extends Driver implements
    Inquirable,
    EligibilityCheckable,
    Settleable,
    Cancelable,
    Refundable,
    Updatable
{
    use HasIranCurrency;

    private const string OAUTH_URL = '/api/online/v1/oauth/token';
    const ELIGIBLE_URL = '/api/online/offer/v1/eligible';
    const PURCHASE_URL = '/api/online/payment/v1/token';
    const VERIFY_URL = '/api/online/payment/v1/verify';
    const SETTLE_URL = '/api/online/payment/v1/settle';
    const REVERT_URL = '/api/online/payment/v1/revert';
    const STATUS_URL = '/api/online/payment/v1/status';
    const CANCEL = '/api/online/payment/v1/cancel';
    const UPDATE_URL = '/api/online/payment/v1/update';

    private const string PAYMENT_METHOD_TYPE = 'ONLINE_CREDIT';
    private const string CALLBACK_SUCCESS_STATE = 'OK';
    private const int TIMEOUT = 10;

    /**
     * Optional cart fields, with the old name of their detail: amounts go out in rial, the others as bool.
     *
     * @var array<string, array{string, bool}> field => [old name, is an amount]
     */
    private const array OPTIONAL_CART_FIELDS = [
        'taxAmount' => ['tax_amount', true],
        'shippingAmount' => ['shipping_amount', true],
        'isTaxIncluded' => ['is_tax_included', false],
        'isShipmentIncluded' => ['is_shipment_included', false],
    ];

    /**
     * The fields of the optionalField detail that the gateway takes.
     */
    private const array OPTIONAL_FIELDS = [
        'discountAmount',
        'externalSourceAmount',
        // required by the purchase, optional for the update
        'address',
        'postalCode',
        'customer_full_name',
        'city',
        'province',
        'registration_phone_number',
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

        $answer = $this->call('POST', self::PURCHASE_URL, [
            RequestOptions::JSON => [
                'amount' => $this->invoiceAmount(),
                'paymentMethodTypeDto' => self::PAYMENT_METHOD_TYPE,
                'returnURL' => $this->settings->callbackUrl,
                'transactionId' => (string) $this->invoice->getUuid(),
                'cartList' => $this->generateCartList(),
                ...($phone !== null ? ['mobile' => $phone] : []),
                ...$this->optionalFields(),
            ],
        ], 'خطا در هنگام درخواست برای پرداخت رخ داده است.', PurchaseFailedException::class)['response'];

        $this->invoice->transactionId($answer['paymentToken']);
        $this->paymentUrl = $answer['paymentPageUrl'];

        // return the transaction's id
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

        $paymentToken = $this->invoice->getTransactionId();

        if ($paymentToken === null || $paymentToken === '') {
            throw new InvalidPaymentException('The transaction id of the payment is missing.');
        }

        $body = $this->call('POST', self::VERIFY_URL, [
            RequestOptions::JSON => ['paymentToken' => $paymentToken],
        ], 'تراکنش تایید نشد');

        return new Receipt('torobpay', $body['response']['transactionId'] ?? $paymentToken)->detail($body);
    }

    /**
     * @throws InvalidPaymentException
     */
    public function checkEligibility(): Eligibility
    {
        $offer = $this->call('GET', self::ELIGIBLE_URL, [
            RequestOptions::QUERY => ['amount' => $this->invoiceAmount()],
            RequestOptions::TIMEOUT => self::TIMEOUT,
        ], 'خطا در هنگام بررسی صلاحیت درگاه رخ داده است.')['response'];

        return new Eligibility(
            'torobpay',
            ($offer['eligible'] ?? false) === true,
            $offer['title_message'] ?? null,
            $offer['description'] ?? null,
        )->detail($offer);
    }

    /**
     * @throws InvalidPaymentException
     */
    public function settle(): ReceiptInterface
    {
        $paymentToken = $this->invoice->getTransactionId();

        if ($paymentToken === null || $paymentToken === '') {
            throw new InvalidPaymentException('The transaction id of the payment is missing.');
        }

        return $this->receipt($paymentToken, $this->call('POST', self::SETTLE_URL, [
            RequestOptions::JSON => ['paymentToken' => $paymentToken],
        ], 'خطا در تایید نهایی تراکنش رخ داده است.'));
    }

    /**
     * Give the whole payment back, with a revert of TorobPay.
     *
     * @throws InvalidRefundException
     */
    public function refund(int|float|null $amount = null): ReceiptInterface
    {
        $this->requireWholeRefund($amount);

        $paymentToken = $this->invoice->getTransactionId();

        if ($paymentToken === null || $paymentToken === '') {
            throw new InvalidRefundException('The transaction id of the payment is missing.');
        }

        return $this->receipt($paymentToken, $this->call('POST', self::REVERT_URL, [
            RequestOptions::JSON => ['paymentToken' => $paymentToken],
        ], 'خطا در برگشت تراکنش', InvalidRefundException::class));
    }

    /**
     * TorobPay only reverts a payment as a whole; update() lowers the amount of a settled one.
     */
    public static function supportsPartialRefunds(): bool
    {
        return false;
    }

    /**
     * @throws InvalidPaymentException
     */
    public function inquiry(): Inquiry
    {
        $paymentToken = $this->invoice->getTransactionId();

        if ($paymentToken === null || $paymentToken === '') {
            throw new InvalidPaymentException('The transaction id of the payment is missing.');
        }

        $transaction = $this->call('GET', self::STATUS_URL, [
            RequestOptions::QUERY => ['paymentToken' => $paymentToken],
        ], 'خطا در استعلام تراکنش')['response'];

        $status = match ($transaction['status'] ?? null) {
            // a new order and a paid one that waits for its verification alike
            'PENDING' => PaymentStatus::PENDING,
            'VERIFY' => PaymentStatus::VERIFIED,
            'SETTLE' => PaymentStatus::SETTLED,
            // a failed, a reverted and a canceled order alike
            'REVERT' => PaymentStatus::FAILED,
            default => PaymentStatus::UNKNOWN,
        };

        return new Inquiry('torobpay', $status)->detail($transaction);
    }

    /**
     * @throws InvalidPaymentException
     */
    public function cancel(): ReceiptInterface
    {
        $paymentToken = $this->invoice->getTransactionId();

        if ($paymentToken === null || $paymentToken === '') {
            throw new InvalidPaymentException('The transaction id of the payment is missing.');
        }

        return $this->receipt($paymentToken, $this->call('POST', self::CANCEL, [
            RequestOptions::JSON => ['paymentToken' => $paymentToken],
        ], 'خطا در لغو تراکنش'));
    }

    /**
     * @throws InvalidPaymentException
     */
    public function update(): ReceiptInterface
    {
        $paymentToken = $this->invoice->getTransactionId();

        if ($paymentToken === null || $paymentToken === '') {
            throw new InvalidPaymentException('The transaction id of the payment is missing.');
        }

        return $this->receipt($paymentToken, $this->call('POST', self::UPDATE_URL, [
            RequestOptions::JSON => [
                'paymentToken' => $paymentToken,
                'amount' => $this->invoiceAmount(),
                'paymentMethodTypeDto' => self::PAYMENT_METHOD_TYPE,
                'cartList' => $this->generateCartList(),
                ...$this->optionalFields(),
            ],
        ], 'خطا در بروزرسانی تراکنش رخ داده است.'));
    }

    /**
     * Send a request about the payment to the gateway, and retrieve its whole answer.
     *
     * @param class-string<PurchaseFailedException|InvalidPaymentException> $exception thrown when the request fails
     *
     * @return array{successful: true, response: array}
     *
     * @throws PurchaseFailedException|InvalidPaymentException
     */
    private function call(
        string $method,
        string $path,
        array $options,
        string $failureMessage,
        string $exception = InvalidPaymentException::class
    ): array {
        $token = $this->oauthToken($exception);

        try {
            $response = $this->client->request($method, $this->settings->api_url . $path, $options + [
                RequestOptions::HEADERS => [
                    'Accept' => 'application/json',
                    'Authorization' => 'Bearer ' . $token,
                ],
                RequestOptions::HTTP_ERRORS => false,
            ]);
        } catch (GuzzleException $guzzleException) {
            throw new $exception($failureMessage, 0, $guzzleException);
        }

        $body = json_decode($response->getBody()->getContents(), true);
        $successful = $response->getStatusCode() === 200
            && ($body['successful'] ?? false) === true
            && is_array($body['response'] ?? null);

        if (!$successful) {
            throw new $exception($this->errorMessage($body, $failureMessage), $response->getStatusCode());
        }

        return $body;
    }

    /**
     * The message of an error answer: the documentation wraps it in error, the gateway in errorData.
     */
    private function errorMessage(mixed $body, string $default): string
    {
        foreach ([$body['error']['message'] ?? null, $body['errorData']['message'] ?? null] as $message) {
            if (is_string($message) && $message !== '') {
                return $message;
            }
        }

        return $default;
    }

    /**
     * Generate the receipt of an operation on the payment.
     */
    private function receipt(string|int $paymentToken, array $body): Receipt
    {
        $answer = $body['response'];

        return new Receipt('torobpay', $answer['transactionId'] ?? $paymentToken)->detail($answer);
    }

    /**
     * @param class-string<PurchaseFailedException|InvalidPaymentException> $exception thrown when the login fails
     *
     * @throws PurchaseFailedException|InvalidPaymentException
     */
    protected function getJwtToken(string $exception) : string
    {
        $credentials = base64_encode("{$this->settings->client_id}:{$this->settings->client_secret}");

        try {
            $response = $this->client->request(
                'POST',
                $this->settings->api_url . self::OAUTH_URL,
                [
                    RequestOptions::HEADERS => [
                        'Accept' => 'application/json',
                        'Authorization' => 'Basic ' . $credentials,
                    ],
                    // the form of TorobPay's WooCommerce plugin 4.9.3 (class-torobpay-api.php), not the doc's JSON
                    RequestOptions::FORM_PARAMS => [
                        'grant_type' => 'password',
                        'scope' => 'online-merchant',
                        'username' => $this->settings->username,
                        'password' => $this->settings->password,
                    ],
                    RequestOptions::HTTP_ERRORS => false,
                    RequestOptions::TIMEOUT => self::TIMEOUT,
                ]
            );
        } catch (GuzzleException $guzzleException) {
            throw new $exception('خطا در هنگام احراز هویت.', 0, $guzzleException);
        }

        if ($response->getStatusCode() === 401) {
            throw new $exception('خطا نام کاربری یا رمز عبور شما اشتباه می‌باشد.');
        }

        $body = json_decode($response->getBody()->getContents(), true);
        $token = $body['access_token'] ?? null;

        if ($response->getStatusCode() !== 200 || !is_string($token) || $token === '') {
            throw new $exception($this->errorMessage($body, 'خطا در هنگام احراز هویت.'));
        }

        return $token;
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
        $optionalCartFields = [];

        foreach (self::OPTIONAL_CART_FIELDS as $field => [$oldName, $isAmount]) {
            $value = $this->invoice->getDetail($field) ?? $this->invoice->getDetail($oldName);

            if ($value !== null) {
                $optionalCartFields[$field] = $isAmount ? $this->toRial($value) : (bool) $value;
            }
        }

        return [
            [
                'cartId' => (string) $this->invoice->getUuid(),
                'totalAmount' => $this->invoiceAmount(),
                ...$optionalCartFields,
                'cartItems' => array_map($this->cartItem(...), $this->invoice->getDetail('cartItems') ?? []),
            ],
        ];
    }

    /**
     * An item of the cart, read from its documented keys or from the old ones.
     */
    private function cartItem(array $item): array
    {
        $commissionType = $item['commissionType'] ?? $item['comission_type'] ?? '';

        return [
            'id' => (string) $item['id'],
            'name' => $item['name'] ?? $item['title'],
            'count' => (int) ($item['count'] ?? $item['quantity']),
            'amount' => $this->toRial($item['amount'] ?? $item['price']),
            'category' => $item['category'],
            ...($commissionType !== '' ? ['commissionType' => (int) $commissionType] : []),
        ];
    }

    /**
     * The documented fields of the optionalField detail, with the amounts in rial.
     */
    protected function optionalFields(): array
    {
        $optionalField = $this->invoice->getDetail('optionalField');

        if (!is_array($optionalField)) {
            return [];
        }

        $fields = array_intersect_key($optionalField, array_flip(self::OPTIONAL_FIELDS));

        foreach (['discountAmount', 'externalSourceAmount'] as $amount) {
            if (isset($fields[$amount])) {
                $fields[$amount] = $this->toRial($fields[$amount]);
            }
        }

        return $fields;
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
