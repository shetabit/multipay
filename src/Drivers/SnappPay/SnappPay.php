<?php


namespace Shetabit\Multipay\Drivers\SnappPay;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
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
use Shetabit\Multipay\Exceptions\TimeoutException;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\InvalidRefundException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Inquiry;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Traits\HasIranCurrency;

class SnappPay extends Driver implements
    Inquirable,
    EligibilityCheckable,
    Settleable,
    Cancelable,
    Refundable,
    Updatable
{
    use HasIranCurrency;

    const VERSION = '1.8';
    const RELEASE_DATE = '2023-01-08';

    const OAUTH_URL = '/api/online/v1/oauth/token';
    const ELIGIBLE_URL = '/api/online/offer/v1/eligible';
    const TOKEN_URL = '/api/online/payment/v1/token';
    const VERIFY_URL = '/api/online/payment/v1/verify';
    const SETTLE_URL = '/api/online/payment/v1/settle';
    const REVERT_URL = '/api/online/payment/v1/revert';
    const STATUS_URL = '/api/online/payment/v1/status';
    const CANCEL_URL = '/api/online/payment/v1/cancel';
    const UPDATE_URL = '/api/online/payment/v1/update';

    /**
     * SnappPay Client.
     */
    protected Client $client;

    /**
     * SnappPay Oauth Data
     */
    protected string|null $oauthToken = null;

    /**
     * SnappPay payment url
     */
    protected string|null $paymentUrl = null;

    /**
     * SnappPay constructor.
     * Construct the class with the relevant settings.
     */
    public function __construct(Invoice $invoice, array|object $settings)
    {
        $this->invoice($invoice);
        $this->settings = (object) $settings;
        $this->client = new Client();
    }

    /**
     * @throws PurchaseFailedException
     */
    public function purchase(): string
    {
        $phone = $this->invoice->getDetail('phone')
            ?? $this->invoice->getDetail('cellphone')
            ?? $this->invoice->getDetail('mobile');

        // convert to format +98 901 XXX XXXX
        $phone = preg_replace('/^0/', '+98', $phone);

        $orderId = $this->invoice->getDetail('order_id') ?? $this->invoice->getUuid();

        $data = [
            'amount' => $this->convertAmountToRial($this->invoice->getAmount()),
            'mobile' => $phone,
            'paymentMethodTypeDto' => 'INSTALLMENT',
            'transactionId' => (string) $orderId,
            'returnURL' => $this->settings->callbackUrl,
        ];

        if (!is_null($discountAmount = $this->invoice->getDetail('discountAmount'))) {
            $data['discountAmount'] = $this->convertAmountToRial($discountAmount);
        }

        if (!is_null($externalSourceAmount = $this->invoice->getDetail('externalSourceAmount'))) {
            $data['externalSourceAmount'] = $this->convertAmountToRial($externalSourceAmount) ;
        }

        if (is_null($this->invoice->getDetail('cartList'))) {
            throw new PurchaseFailedException('"cartList" is required for this driver');
        }

        $data['cartList'] = $this->invoice->getDetail('cartList');

        $this->normalizerCartList($data);

        $response = $this
            ->client
            ->post(
                $this->settings->apiPaymentUrl.self::TOKEN_URL,
                [
                    RequestOptions::BODY => json_encode($data),
                    RequestOptions::HEADERS => [
                        'Content-Type' => 'application/json',
                        'Authorization' => 'Bearer '.$this->oauthToken(PurchaseFailedException::class),
                    ],
                    RequestOptions::HTTP_ERRORS => false,
                ]
            );

        $body = json_decode($response->getBody()->getContents(), true);

        if ($response->getStatusCode() !== 200 || $body['successful'] === false) {
            // error has happened
            $message = $body['errorData']['message'] ?? 'خطا در هنگام درخواست برای پرداخت رخ داده است.';
            throw new PurchaseFailedException($message);
        }

        $this->invoice->transactionId($body['response']['paymentToken']);
        $this->setPaymentUrl($body['response']['paymentPageUrl']);

        // return the transaction's id
        return $this->invoice->getTransactionId();
    }

    public function pay(): RedirectionForm
    {
        parse_str(parse_url($this->paymentUrl, PHP_URL_QUERY) ?? '', $formData);

        return $this->redirectWithForm($this->paymentUrl, $formData, 'GET');
    }

    /**
     * @throws TimeoutException
     * @throws InvalidPaymentException
     */
    public function verify(): ReceiptInterface
    {
        $data = [
            'paymentToken' => $this->invoice->getTransactionId(),
        ];

        // logs in first, so a failed login is not taken for a timeout of the verification
        $token = $this->oauthToken(InvalidPaymentException::class);

        try {
            $response = $this
                ->client
                ->post(
                    $this->settings->apiPaymentUrl.self::VERIFY_URL,
                    [
                        RequestOptions::TIMEOUT => 60, // 1 minute
                        RequestOptions::BODY => json_encode($data),
                        RequestOptions::HEADERS => [
                            'Content-Type' => 'application/json',
                            'Authorization' => 'Bearer '.$token,
                        ],
                        RequestOptions::HTTP_ERRORS => false,
                    ]
                );

            $body = json_decode($response->getBody()->getContents(), true);

            if ($response->getStatusCode() !== 200 || $body['successful'] === false) {
                // error has happened
                $message = $body['errorData']['message'] ?? 'خطا در هنگام تایید تراکنش';
                throw new InvalidPaymentException($message);
            }

            return new Receipt('snapppay', $body['response']['transactionId'])->detail($body['response']);
        } catch (ConnectException $exception) {
            // only an inquiry tells whether the gateway verified the payment
            try {
                $inquiry = $this->inquiry();
            } catch (InvalidPaymentException $inquiryException) {
                throw new TimeoutException('پاسخی از درگاه دریافت نشد.', 0, $inquiryException);
            }

            if ($inquiry->getStatus() !== PaymentStatus::VERIFIED) {
                throw new TimeoutException('پاسخی از درگاه دریافت نشد.', 0, $exception);
            }

            return new Receipt('snapppay', $inquiry->getDetail('transactionId'))->detail($inquiry->getDetails());
        }
    }

    /**
     * @param class-string<PurchaseFailedException|InvalidPaymentException> $exception thrown when the login fails
     *
     * @throws PurchaseFailedException|InvalidPaymentException
     */
    protected function oauth(string $exception) : string
    {
        try {
            $response = $this
                ->client
                ->post(
                    $this->settings->apiPaymentUrl.self::OAUTH_URL,
                    [
                        RequestOptions::HEADERS => [
                            'Authorization' => 'Basic '.base64_encode("{$this->settings->client_id}:{$this->settings->client_secret}"),
                        ],
                        RequestOptions::FORM_PARAMS => [
                            'grant_type' => 'password',
                            'scope' => 'online-merchant',
                            'username' => $this->settings->username,
                            'password' => $this->settings->password,
                        ],
                        RequestOptions::HTTP_ERRORS => false,
                        RequestOptions::TIMEOUT => 10, // 10 seconds
                    ]
                );
        } catch (GuzzleException $guzzleException) {
            throw new $exception('خطا در هنگام احراز هویت.', 0, $guzzleException);
        }

        if ($response->getStatusCode() !== 200) {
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
        return $this->oauthToken ??= $this->oauth($exception);
    }

    /**
     * @throws InvalidPaymentException
     */
    public function checkEligibility(): Eligibility
    {
        $offer = $this->call('GET', self::ELIGIBLE_URL, [
            RequestOptions::QUERY => ['amount' => $this->convertAmountToRial($this->invoice->getAmount())],
            RequestOptions::TIMEOUT => 10, // 10 seconds
        ], 'خطا در هنگام درخواست برای پرداخت رخ داده است.');

        return new Eligibility(
            'snapppay',
            ($offer['eligible'] ?? false) === true,
            $offer['titleMessage'] ?? $offer['title_message'] ?? $offer['title'] ?? null,
            $offer['description'] ?? null,
        )->detail($offer);
    }

    private function normalizerCartList(array &$data): void
    {
        if (isset($data['cartList']['shippingAmount'])) {
            $data['cartList'] = [$data['cartList']];
        }

        foreach ($data['cartList'] as &$item) {
            if (isset($item['shippingAmount'])) {
                $item['shippingAmount'] = $this->convertAmountToRial($item['shippingAmount']);
            }

            if (isset($item['taxAmount'])) {
                $item['taxAmount'] = $this->convertAmountToRial($item['taxAmount']);
            }

            if (isset($item['totalAmount'])) {
                $item['totalAmount'] = $this->convertAmountToRial($item['totalAmount']);
            }

            foreach ($item['cartItems'] as &$cartItem) {
                $cartItem['amount'] = $this->convertAmountToRial($cartItem['amount']);
            }
        }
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
        ], 'خطا در Settle تراکنش'));
    }

    /**
     * Give the whole payment back, with a revert of SnappPay.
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
        ], 'خطا در Revert تراکنش', InvalidRefundException::class));
    }

    /**
     * SnappPay only reverts a payment as a whole; update() lowers the amount of a settled one.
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
        ], 'خطا در status تراکنش');

        $status = match ($transaction['status'] ?? null) {
            'PENDING' => PaymentStatus::PENDING,
            'VERIFY' => PaymentStatus::VERIFIED,
            'SETTLE' => PaymentStatus::SETTLED,
            'REVERT' => PaymentStatus::REFUNDED,
            'CANCEL' => PaymentStatus::CANCELED,
            default => PaymentStatus::UNKNOWN,
        };

        return new Inquiry('snapppay', $status)->detail($transaction);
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

        return $this->receipt($paymentToken, $this->call('POST', self::CANCEL_URL, [
            RequestOptions::JSON => ['paymentToken' => $paymentToken],
        ], 'خطا در Cancel تراکنش'));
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

        $data = [
            'amount' => $this->convertAmountToRial($this->invoice->getAmount()),
            'paymentMethodTypeDto' => 'INSTALLMENT',
            'paymentToken' => $paymentToken,
        ];

        if (!is_null($discountAmount = $this->invoice->getDetail('discountAmount'))) {
            $data['discountAmount'] = $this->convertAmountToRial($discountAmount);
        }

        if (!is_null($externalSourceAmount = $this->invoice->getDetail('externalSourceAmount'))) {
            $data['externalSourceAmount'] = $this->convertAmountToRial($externalSourceAmount);
        }

        if (is_null($this->invoice->getDetail('cartList'))) {
            throw new InvalidPaymentException('"cartList" is required for this driver');
        }

        $data['cartList'] = $this->invoice->getDetail('cartList');

        $this->normalizerCartList($data);

        return $this->receipt($paymentToken, $this->call('POST', self::UPDATE_URL, [
            RequestOptions::JSON => $data,
        ], 'خطا در بروزرسانی تراکنش رخ داده است.'));
    }

    /**
     * Send a request about the payment to the gateway, and retrieve its answer.
     *
     * @param class-string<InvalidPaymentException> $exception thrown when the request fails
     *
     * @throws InvalidPaymentException
     */
    private function call(
        string $method,
        string $path,
        array $options,
        string $failureMessage,
        string $exception = InvalidPaymentException::class
    ): array {
        try {
            $response = $this->client->request($method, $this->settings->apiPaymentUrl.$path, $options + [
                RequestOptions::HEADERS => [
                    'Accept' => 'application/json',
                    'Authorization' => 'Bearer '.$this->oauthToken($exception),
                ],
                RequestOptions::HTTP_ERRORS => false,
            ]);
        } catch (GuzzleException $guzzleException) {
            throw new $exception($failureMessage, 0, $guzzleException);
        }

        $body = json_decode($response->getBody()->getContents(), true);

        if ($response->getStatusCode() !== 200 || ($body['successful'] ?? false) !== true) {
            $message = $body['errorData']['message'] ?? $failureMessage;
            throw new $exception($message, $response->getStatusCode());
        }

        return is_array($body['response'] ?? null) ? $body['response'] : [];
    }

    /**
     * Generate the receipt of an operation on the payment.
     */
    private function receipt(string|int $paymentToken, array $answer): Receipt
    {
        return new Receipt('snapppay', $answer['transactionId'] ?? $paymentToken)->detail($answer);
    }

    private function setPaymentUrl(string $paymentUrl): void
    {
        $this->paymentUrl = $paymentUrl;
    }
}
