<?php

namespace Shetabit\Multipay\Drivers\Bajet;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Constants\PaymentStatus;
use Shetabit\Multipay\Contracts\Inquirable;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PreviouslyVerifiedException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Inquiry;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use UnitEnum;

/**
 * Bajet credit payments, following the provider's WooCommerce API flow.
 */
class Bajet extends Driver implements Inquirable
{
    /**
     * The statuses of a payment the gateway has settled, compared in lower case.
     */
    private const SUCCESS_STATUSES = ['success', 'successful', 'completed'];

    protected Client $client;

    public function __construct(Invoice $invoice, mixed $settings)
    {
        $this->invoice($invoice);
        $this->settings = (object) $settings;
        $this->client = new Client();
    }

    public function purchase(): string
    {
        try {
            $amount = $this->apiAmount();
            $orderId = $this->text($this->invoice->getDetail('orderId') ?? (string) $this->invoice->getUuid());
            $payload = [
                'orderId' => $orderId,
                'amount' => $amount,
            ];
            if (!empty($this->settings->callbackUrl)) {
                $payload['returnUrl'] = $this->text($this->settings->callbackUrl);
            }
            foreach (['mobile', 'nationalId', 'basketItems'] as $key) {
                $value = $this->invoice->getDetail($key);
                if ($value !== null) {
                    $payload[$key] = $key === 'basketItems' ? $this->basket($value) : $this->text($value);
                }
            }

            $result = $this->authedRequest('order', $payload);
            $referenceId = $this->text($result['referenceId'] ?? null);
            $referUrl = $this->httpsUrl($result['referUrl'] ?? null);
            $this->invoice->transactionId($referenceId);
            $this->invoice->detail(['orderId' => $orderId, 'bajetReferUrl' => $referUrl]);

            return $referenceId;
        } catch (RuntimeException $exception) {
            throw new PurchaseFailedException($exception->getMessage(), $exception->getCode());
        }
    }

    public function pay(): RedirectionForm
    {
        try {
            $this->text($this->invoice->getTransactionId());
            $url = $this->httpsUrl($this->invoice->getDetail('bajetReferUrl'));
            $inputs = [];
            parse_str((string) parse_url($url, PHP_URL_QUERY), $inputs);
            foreach ($inputs as $value) {
                if (!is_string($value)) {
                    throw new RuntimeException('Bajet returned an invalid payment URL.');
                }
            }

            // GET forms replace the action query. Preserve the gateway query as inputs.
            return $this->redirectWithForm($url, $inputs, 'GET');
        } catch (RuntimeException $exception) {
            throw new PurchaseFailedException($exception->getMessage(), $exception->getCode());
        }
    }

    public function verify(): ReceiptInterface
    {
        try {
            $amount = $this->apiAmount();
            $referenceId = $this->text($this->invoice->getTransactionId());
            $result = $this->authedRequest('verify', ['referenceId' => $referenceId]);
            $this->checkIdentity($result, $referenceId);
            $status = $result['status'] ?? $result['finalStatus'] ?? null;
            if (!is_string($status)) {
                throw new RuntimeException('Bajet returned an invalid payment status.');
            }
            $status = strtolower($status);
            if ($status === 'verified') {
                throw new PreviouslyVerifiedException('Bajet transaction was already verified.');
            }
            if (!in_array($status, self::SUCCESS_STATUSES, true)) {
                throw new RuntimeException('Bajet transaction was not successfully verified.');
            }
            $hasAmount = array_key_exists('amount', $result);
            $hasSplit = array_key_exists('creditAmount', $result) || array_key_exists('cashAmount', $result);
            if (!$hasAmount && !$hasSplit) {
                throw new RuntimeException('Bajet verification did not confirm the paid amount.');
            }
            if ($hasAmount && $this->integer($result['amount']) !== $amount) {
                throw new RuntimeException('Bajet transaction amount does not match the invoice.');
            }
            if ($hasSplit) {
                $credit = $this->integer(array_key_exists('creditAmount', $result) ? $result['creditAmount'] : 0);
                $cash = $this->integer(array_key_exists('cashAmount', $result) ? $result['cashAmount'] : 0);
                if ($credit > $amount || $cash !== $amount - $credit) {
                    throw new RuntimeException('Bajet paid amount does not match the invoice.');
                }
            }

            $details = array_intersect_key($result, array_flip([
                'orderId', 'status', 'finalStatus', 'amount', 'creditAmount', 'cashAmount',
            ]));
            $details['apiCurrency'] = $this->settings->apiCurrency;

            return new Receipt('bajet', $referenceId)->detail($details);
        } catch (RuntimeException $exception) {
            throw new InvalidPaymentException($exception->getMessage(), $exception->getCode());
        }
    }

    /**
     * Read the gateway status using the stored reference, without settling a payment.
     */
    public function inquiry(): Inquiry
    {
        try {
            $referenceId = $this->text($this->invoice->getTransactionId());
            $result = $this->authedRequest('inquiry', ['referenceId' => $referenceId]);
            $this->checkIdentity($result, $referenceId);

            $status = match ($result['finalStatus'] ?? null) {
                'INIT', 'PEND' => PaymentStatus::PENDING,
                'SUCCESS' => PaymentStatus::PAID,
                'VERIFIED' => PaymentStatus::SETTLED,
                'REVERSE' => PaymentStatus::REVERSED,
                'REFUND' => PaymentStatus::REFUNDED,
                'FAILED' => PaymentStatus::FAILED,
                default => PaymentStatus::UNKNOWN,
            };

            return new Inquiry('bajet', $status)->detail($result);
        } catch (RuntimeException $exception) {
            throw new InvalidPaymentException($exception->getMessage(), $exception->getCode());
        }
    }

    private function checkIdentity(array $result, string $referenceId): void
    {
        if (($result['referenceId'] ?? null) !== $referenceId) {
            throw new RuntimeException('Bajet transaction reference does not match the invoice.');
        }
        $expectedOrder = $this->invoice->getDetail('orderId');
        if ($expectedOrder !== null && ($result['orderId'] ?? null) !== $this->text($expectedOrder)) {
            throw new RuntimeException('Bajet order does not match the invoice.');
        }
    }

    /**
     * Log in with the credentials of the terminal, without creating an order.
     */
    protected function checkAuthentication(): void
    {
        try {
            $this->token();
        } catch (RuntimeException $exception) {
            throw new PurchaseFailedException($exception->getMessage(), $exception->getCode());
        }
    }

    private function token(): string
    {
        $result = $this->result('token', $this->send('token', [
            'username' => $this->text($this->settings->username ?? null),
            'password' => $this->text($this->settings->password ?? null),
            'terminalId' => $this->text($this->settings->terminalId ?? null),
        ]));

        return $this->text($result['token'] ?? null);
    }

    /**
     * Send an operation with a token of its own, and once more with a new one if the gateway did not accept it.
     *
     * Only a 401 is retried: the gateway refused the token there, not the operation, so even an operation that
     * moves money is safe to send again.
     */
    private function authedRequest(string $operation, array $payload): array
    {
        $response = $this->send($operation, $payload, $this->token());
        if ($response->getStatusCode() === 401) {
            $response = $this->send($operation, $payload, $this->token());
        }

        return $this->result($operation, $response);
    }

    private function send(string $operation, array $payload, string|null $token = null): ResponseInterface
    {
        $baseUrl = $this->httpsUrl($this->settings->apiUrl ?? null);
        if (parse_url($baseUrl, PHP_URL_QUERY) !== null || parse_url($baseUrl, PHP_URL_FRAGMENT) !== null) {
            throw new RuntimeException('Bajet apiUrl must not contain a query or fragment.');
        }
        $headers = ['Accept' => 'application/json'];
        if ($token !== null) {
            $headers['Authorization'] = 'Bearer '.$token;
        }
        try {
            return $this->client->request('POST', rtrim($baseUrl, '/').'/api/v1/jetpay/'.$operation, [
                RequestOptions::JSON => $payload,
                RequestOptions::HEADERS => $headers,
                RequestOptions::HTTP_ERRORS => false,
                RequestOptions::ALLOW_REDIRECTS => false,
                RequestOptions::CONNECT_TIMEOUT => 10,
                RequestOptions::TIMEOUT => 80,
            ]);
        } catch (GuzzleException) {
            // Do not expose credentials, tokens, or request bodies in exception messages.
            throw new RuntimeException('Unable to contact Bajet. Check transaction status before retrying.');
        }
    }

    private function result(string $operation, ResponseInterface $response): array
    {
        $body = json_decode((string) $response->getBody(), true);
        if (!is_array($body)) {
            throw new RuntimeException('Bajet returned an invalid JSON response.', $response->getStatusCode());
        }
        if (!$this->isSuccessful($response, $body)) {
            $code = $body['result']['error']['code'] ?? $response->getStatusCode();
            throw new RuntimeException('Bajet '.$operation.' request failed.', is_int($code) ? $code : 0);
        }
        if (!isset($body['result']) || !is_array($body['result'])) {
            throw new RuntimeException('Bajet returned an invalid result.');
        }

        return $body['result'];
    }

    private function isSuccessful(ResponseInterface $response, array $body): bool
    {
        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            return false;
        }
        if (isset($body['status']) && is_numeric($body['status']) && (int) $body['status'] >= 400) {
            return false;
        }

        return ($body['success'] ?? null) === true;
    }

    private function apiAmount(): int
    {
        $amount = $this->integer($this->invoice->getAmount());
        $source = $this->currencyRatio($this->settings->currency ?? null);
        $target = $this->currencyRatio($this->settings->apiCurrency ?? null);
        if ($amount === 0 || $amount > intdiv(PHP_INT_MAX, $source)) {
            throw new RuntimeException('Bajet requires a positive, supported invoice amount.');
        }
        $rial = $amount * $source;
        if ($rial % $target !== 0) {
            throw new RuntimeException('Bajet amount conversion must not discard fractional units.');
        }

        return intdiv($rial, $target);
    }

    private function currencyRatio(mixed $currency): int
    {
        $value = $currency instanceof UnitEnum ? $currency->name : $currency;

        return match ($value) {
            'RIAL', 'R' => 1,
            'TOMAN', 'T' => 10,
            default => throw new RuntimeException('Configure Bajet currency and apiCurrency explicitly (R or T).'),
        };
    }

    private function integer(mixed $value): int
    {
        if (!is_int($value) && !is_float($value) && !is_string($value)) {
            throw new RuntimeException('Bajet returned or received an invalid amount.');
        }
        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($number === false) {
            throw new RuntimeException('Bajet requires non-negative integer amounts.');
        }

        return $number;
    }

    private function text(mixed $value): string
    {
        if (!is_string($value) || trim($value) === '') {
            throw new RuntimeException('A required Bajet field is missing or invalid.');
        }

        return $value;
    }

    private function httpsUrl(mixed $value): string
    {
        $url = $this->text($value);
        if (!filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https'
            || parse_url($url, PHP_URL_USER) !== null || parse_url($url, PHP_URL_PASS) !== null) {
            throw new RuntimeException('Bajet requires a valid HTTPS URL without credentials.');
        }

        return $url;
    }

    private function basket(mixed $items): array
    {
        if (!is_array($items) || !array_is_list($items)) {
            throw new RuntimeException('Bajet basketItems must be a list.');
        }
        $basket = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                throw new RuntimeException('Invalid Bajet basket item.');
            }
            $count = $this->integer($item['count'] ?? null);
            if ($count === 0) {
                throw new RuntimeException('Bajet basket item count must be positive.');
            }
            $basket[] = [
                'brand' => $this->text($item['brand'] ?? null),
                'productType' => $this->integer($item['productType'] ?? null),
                'count' => $count,
            ];
        }

        return $basket;
    }
}
