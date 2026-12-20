<?php


namespace Shetabit\Multipay\Drivers\Digipay;

use DateTime;
use DateTimeInterface;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Contracts\Refundable;
use Shetabit\Multipay\Contracts\Settleable;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\InvalidRefundException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Traits\HasIranCurrency;

class Digipay extends Driver implements Settleable, Refundable
{
    use HasIranCurrency;

    const VERSION = '2022-02-02';
    const OAUTH_URL = '/digipay/api/oauth/token';
    const PURCHASE_URL = '/digipay/api/tickets/business';
    const VERIFY_URL = '/digipay/api/purchases/verify';
    const REVERSE_URL = '/digipay/api/reverse';
    const DELIVER_URL = '/digipay/api/purchases/deliver';
    const REFUNDS_CONFIG = '/digipay/api/refunds/config';
    const REFUNDS_REQUEST = '/digipay/api/refunds';

    /**
     * Digipay Client.
     */
    protected Client $client;

    /**
     * Digipay Oauth Token
     */
    protected string|null $oauthToken = null;

    /**
     * Digipay payment url
     */
    protected string|null $paymentUrl = null;

    /**
     * Digipay constructor.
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

        if (empty($phone)) {
            throw new PurchaseFailedException('شماره موبایل الزامی است.');
        }

        /**
         * @see https://docs.mydigipay.com/upg.html#_request_fields_2
         */
        $data = [
            'amount' => $this->convertAmountToRial($this->invoice->getAmount()),
            'cellNumber' => $phone,
            'providerId' => $this->invoice->getDetail('providerId') ?? $this->invoice->getUuid(),
            'callbackUrl' => $this->settings->callbackUrl,
        ];

        if (!is_null($basketDetailsDto = $this->invoice->getDetail('basketDetailsDto'))) {
            $data['basketDetailsDto'] = $basketDetailsDto;
        }

        if (!is_null($preferredGateway = $this->invoice->getDetail('preferredGateway'))) {
            $data['preferredGateway'] = $preferredGateway;
        }

        if (!is_null($splitDetailsList = $this->invoice->getDetail('splitDetailsList'))) {
            $data['splitDetailsList'] = $splitDetailsList;
        }

        /**
         * @see https://docs.mydigipay.com/upg.html#_query_parameters_2
         */
        $digipayType = $this->invoice->getDetail('digipayType') ?? 11;

        try {
            $response = $this
                ->client
                ->request(
                    'POST',
                    $this->settings->apiPaymentUrl.self::PURCHASE_URL,
                    [
                        RequestOptions::BODY => json_encode($data),
                        RequestOptions::QUERY => ['type' => $digipayType],
                        RequestOptions::HEADERS => [
                            'Agent' => $this->invoice->getDetail('agent') ?? 'WEB',
                            'Content-Type' => 'application/json',
                            'Authorization' => 'Bearer '.$this->oauthToken(PurchaseFailedException::class),
                            'Digipay-Version' => self::VERSION,
                        ],
                        RequestOptions::HTTP_ERRORS => false,
                    ]
                );
        } catch (GuzzleException $exception) {
            throw new PurchaseFailedException('خطا در هنگام درخواست برای پرداخت رخ داده است.', 0, $exception);
        }

        $body = json_decode($response->getBody()->getContents(), true);

        if ($response->getStatusCode() !== 200) {
            // error has happened
            $message = $body['result']['message'] ?? 'خطا در هنگام درخواست برای پرداخت رخ داده است.';
            throw new PurchaseFailedException($message);
        }

        $this->invoice->transactionId($body['ticket']);
        $this->setPaymentUrl($body['redirectUrl']);

        // return the transaction's id
        return $this->invoice->getTransactionId();
    }

    public function pay(): RedirectionForm
    {
        return $this->redirectWithForm($this->paymentUrl, [], 'GET');
    }

    /**
     * @see https://www.mydigipay.com/developers/docs/upg/#verify
     *
     * @throws InvalidPaymentException
     */
    public function verify(): ReceiptInterface
    {
        /**
         * @see https://docs.mydigipay.com/upg.html#ticket_type
         */
        $digipayTicketType = $this->getRequest()->input('type');
        $tracingId = $this->getRequest()->input('trackingCode');
        $providerId = $this->invoice->getDetail('providerId') ?? $this->getRequest()->input('providerId');
        $amount = $this->convertAmountToRial($this->invoice->getAmount());
        $callbackAmount = $this->getRequest()->input('amount');

        // a payment of another amount stays unverified, and Digipay reverses it after 3 minutes
        if ($callbackAmount !== null && $callbackAmount !== '' && !$this->isAmount($callbackAmount, $amount)) {
            throw new InvalidPaymentException('مبلغ تراکنش با مبلغ فاکتور مطابقت ندارد');
        }

        try {
            $response = $this->client->request(
                'POST',
                $this->settings->apiPaymentUrl.self::VERIFY_URL,
                [
                    RequestOptions::QUERY => ['type' => $digipayTicketType],
                    RequestOptions::HEADERS => [
                        'Accept' => 'application/json',
                        'Content-Type' => 'application/json; charset=UTF-8',
                        'Authorization' => 'Bearer '.$this->oauthToken(InvalidPaymentException::class),
                    ],
                    RequestOptions::BODY => json_encode([
                        'trackingCode' => $tracingId,
                        'providerId' => $providerId,
                    ]),
                    RequestOptions::HTTP_ERRORS => false,
                ]
            );
        } catch (GuzzleException $exception) {
            throw new InvalidPaymentException('تراکنش تایید نشد', 0, $exception);
        }

        $body = json_decode($response->getBody()->getContents(), true);

        if ($response->getStatusCode() !== 200 || ($body['result']['status'] ?? 0) != 0) {
            $message = $body['result']['message'] ?? 'تراکنش تایید نشد';
            throw new InvalidPaymentException($message, (int) $response->getStatusCode());
        }

        // the verified payment has to be of the amount of the invoice
        if (!$this->isAmount($body['amount'] ?? null, $amount)) {
            throw new InvalidPaymentException('مبلغ تراکنش تاییدشده با مبلغ فاکتور مطابقت ندارد');
        }

        return new Receipt('digipay', $body['trackingCode'])->detail($body);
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
                ->request(
                    'POST',
                    $this->settings->apiPaymentUrl.self::OAUTH_URL,
                    [
                        RequestOptions::HEADERS => [
                            'Authorization' => 'Basic '.base64_encode("{$this->settings->client_id}:{$this->settings->client_secret}"),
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
        return $this->oauthToken ??= $this->oauth($exception);
    }

    /**
     * Settle the payment, which Digipay calls the delivery of its goods.
     *
     * @see https://docs.mydigipay.com/upg.html#_purchase_delivery
     *
     * @throws InvalidPaymentException
     */
    public function settle(): ReceiptInterface
    {
        if (!in_array($this->ticketType(), [5, 13])) {
            throw new InvalidPaymentException('This method is not supported for this type.');
        }

        if (empty($invoiceNumber = $this->invoice->getDetail('invoiceNumber'))) {
            throw new InvalidPaymentException('"invoiceNumber" is required for this method.');
        }

        if (empty($deliveryDate = $this->invoice->getDetail('deliveryDate'))) {
            throw new InvalidPaymentException('"deliveryDate" is required for this method.');
        }

        if (is_string($deliveryDate)) {
            // a date without a time takes the time of the request
            $deliveryDate = DateTime::createFromFormat('Y-m-d', $deliveryDate);
        }

        if (!$deliveryDate instanceof DateTimeInterface) {
            throw new InvalidPaymentException('"deliveryDate" must be a DateTimeInterface or a Y-m-d date.');
        }

        if (empty($products = $this->invoice->getDetail('products'))) {
            throw new InvalidPaymentException('"products" is required for this method.');
        }

        if (!is_array($products)) {
            throw new InvalidPaymentException('"products" must be an array.');
        }

        $trackingCode = $this->requireReferenceId();

        $answer = $this->call(self::DELIVER_URL, [
            'invoiceNumber' => $invoiceNumber,
            // epoch milliseconds, as Digipay takes it
            'deliveryDate' => (int) $deliveryDate->format('Uv'),
            'trackingCode' => $trackingCode,
            'products' => $products,
        ], 'خطا در هنگام درخواست برای تحویل کالا رخ داده است.');

        return new Receipt('digipay', $trackingCode)->detail($answer);
    }

    /**
     * Give the whole payment back with a reverse of the purchase, or the given amount with a refund request.
     *
     * @throws InvalidRefundException
     */
    public function refund(int|float|null $amount = null): ReceiptInterface
    {
        if ($amount === null) {
            return $this->reversePurchase();
        }

        if ($amount <= 0) {
            throw new InvalidRefundException('The amount to refund must be greater than zero.');
        }

        $saleTrackingCode = $this->requireReferenceId(InvalidRefundException::class);

        $answer = $this->call(self::REFUNDS_REQUEST, [
            'providerId' => $this->invoice->getDetail('providerId')
                ?? throw new InvalidRefundException('"providerId" is required for this method.'),
            'amount' => $this->convertAmountToRial($amount),
            'saleTrackingCode' => $saleTrackingCode,
        ], 'خطا در هنگام درخواست مرجوعی تراکنش رخ داده است.', InvalidRefundException::class);

        return new Receipt('digipay', $saleTrackingCode)->detail($answer);
    }

    /**
     * Digipay refunds any amount of a payment with a refund request.
     */
    public static function supportsPartialRefunds(): bool
    {
        return true;
    }

    /**
     * Give the whole payment back, with a reverse of the purchase.
     *
     * @see https://docs.mydigipay.com/upg.html#_purchase_reverse
     *
     * @throws InvalidRefundException
     */
    protected function reversePurchase(): ReceiptInterface
    {
        $trackingCode = $this->requireReferenceId(InvalidRefundException::class);

        $answer = $this->call(self::REVERSE_URL, [
            'trackingCode' => $trackingCode,
            'providerId' => $this->invoice->getDetail('providerId')
                ?? $this->invoice->getTransactionId()
                ?? throw new InvalidRefundException('"providerId" is required for this method.'),
        ], 'خطا در هنگام درخواست برای برگشت وجه رخ داده است.', InvalidRefundException::class);

        return new Receipt('digipay', $trackingCode)->detail($answer);
    }

    /**
     * Retrieve whether the gateway needs a certificate file for refunds.
     *
     * @throws InvalidRefundException
     */
    protected function getRefundConfig() : mixed
    {
        $response = $this->client->request(
            'POST',
            $this->settings->apiPaymentUrl.self::REFUNDS_CONFIG,
            [
                RequestOptions::HEADERS => [
                    'Accept' => 'application/json',
                    'Authorization' => 'Bearer '.$this->oauthToken(InvalidRefundException::class),
                ],
                RequestOptions::HTTP_ERRORS => false,
            ]
        );

        $body = json_decode($response->getBody()->getContents(), true);

        if ($response->getStatusCode() !== 200 || ($body['result']['status'] ?? 0) != 0) {
            $message = $body['result']['message'] ?? 'خطا در هنگام درخواست برای دریافت تنظیمات مرجوعی رخ داده است.';
            throw new InvalidRefundException($message, $response->getStatusCode());
        }

        return $body['certFile'] ?? null;
    }

    /**
     * Send a request about the payment to the gateway, and retrieve its answer.
     *
     * @param class-string<InvalidPaymentException> $exception thrown when the request fails
     *
     * @throws InvalidPaymentException
     */
    private function call(
        string $path,
        array $data,
        string $failureMessage,
        string $exception = InvalidPaymentException::class
    ): array {
        $type = $this->ticketType($exception);

        try {
            $response = $this->client->request('POST', $this->settings->apiPaymentUrl.$path, [
                RequestOptions::JSON => $data,
                RequestOptions::QUERY => ['type' => $type],
                RequestOptions::HEADERS => [
                    'Content-Type' => 'application/json;charset=UTF-8',
                    'Authorization' => 'Bearer '.$this->oauthToken($exception),
                ],
                RequestOptions::HTTP_ERRORS => false,
            ]);
        } catch (GuzzleException $guzzleException) {
            throw new $exception($failureMessage, 0, $guzzleException);
        }

        $body = json_decode($response->getBody()->getContents(), true);

        if ($response->getStatusCode() !== 200 || ($body['result']['status'] ?? 0) != 0) {
            $message = $body['result']['message'] ?? $failureMessage;
            throw new $exception($message, $response->getStatusCode());
        }

        return is_array($body) ? $body : [];
    }

    /**
     * The type of the ticket the payment was made with.
     *
     * @see https://docs.mydigipay.com/upg.html#ticket_type
     *
     * @param class-string<InvalidPaymentException> $exception thrown when the invoice has no ticket type
     *
     * @throws InvalidPaymentException
     */
    private function ticketType(string $exception = InvalidPaymentException::class): int|string
    {
        return $this->invoice->getDetail('type')
            ?? throw new $exception('"type" is required for this method.');
    }

    /**
     * Whether an amount the gateway reports, in rial, is the given amount.
     */
    private function isAmount(mixed $reported, int|float $amount): bool
    {
        return is_numeric($reported) && $reported == $amount;
    }


    private function setPaymentUrl(string $paymentUrl): void
    {
        $this->paymentUrl = $paymentUrl;
    }
}
