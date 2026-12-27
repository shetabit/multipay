<?php

namespace Shetabit\Multipay\Drivers\Vibe;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use RuntimeException;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Traits\HasIranCurrency;

/**
 * Vibe credit payment gateway (Merchants API v1).
 *
 * Settings: normalBaseUrl, apiKey, callbackUrl, currency and the optional apiKeyHeader.
 * Invoice details: order_id (or orderId), data (goods_amount, tax, items),
 * and the optional cart_amount_installment, installments and store_code.
 * For verification, ref_id may be supplied as an invoice detail.
 */
class Vibe extends Driver
{
    use HasIranCurrency;

    public const PURCHASE_PATH = '/api/v1/orders/';
    public const VERIFY_PATH = '/api/v1/orders/verify';

    /**
     * Values Vibe may use to report success. Compared strictly so that
     * truthy-looking failures (e.g. 2 or "false") never pass.
     */
    private const SUCCESS_STATUSES = [true, 1, '1', 'true', 'OK'];

    /**
     * Request field => accepted invoice detail names, in order of preference.
     */
    private const OPTIONAL_FIELDS = [
        'cart_amount_installment' => ['cart_amount_installment', 'cartAmountInstallment'],
        'installments' => ['installments'],
        'store_code' => ['store_code', 'storeCode'],
    ];

    protected Client $client;

    protected ?string $paymentUrl = null;

    public function __construct(Invoice $invoice, array|object $settings)
    {
        $this->invoice($invoice);
        $this->settings = (object) $settings;
        $this->client = new Client();
    }

    /**
     * @throws PurchaseFailedException
     */
    public function purchase(): string|int|null
    {
        try {
            $orderId = $this->orderId();
            $cart = $this->cart();

            $payload = array_merge([
                'order_id' => $orderId,
                'cart_amount' => $cart['amount'],
                'callback_url' => $this->url($this->settings->callbackUrl ?? null, 'callbackUrl'),
                'data' => $cart['data'],
            ], $this->optionalFields());

            $result = $this->post(self::PURCHASE_PATH, $payload);

            // A fresh uuid is the transaction id; order_id belongs to Vibe and
            // is never used as the payment record's identifier.
            $transactionId = $this->invoice->getUuid();

            $this->paymentUrl = $this->url($result['payment_url'] ?? null, 'payment_url');
            $this->invoice->transactionId($transactionId);
            $this->invoice->detail('vibePaymentUrl', $this->paymentUrl);

            return $transactionId;
        } catch (RuntimeException $exception) {
            throw new PurchaseFailedException($exception->getMessage(), $exception->getCode());
        }
    }

    /**
     * @throws PurchaseFailedException
     */
    public function pay(): RedirectionForm
    {
        try {
            $url = $this->paymentUrl
                ?? $this->url($this->invoice->getDetail('vibePaymentUrl'), 'لینک پرداخت');

            $inputs = [];
            parse_str((string) parse_url($url, PHP_URL_QUERY), $inputs);

            foreach ($inputs as $value) {
                if (! is_string($value)) {
                    throw new RuntimeException('پارامترهای کوئری لینک پرداخت وایب نامعتبر است.');
                }
            }

            // A GET form replaces the query of its action with the submitted inputs.
            return $this->redirectWithForm($url, $inputs, 'GET');
        } catch (RuntimeException $exception) {
            throw new PurchaseFailedException($exception->getMessage(), $exception->getCode());
        }
    }

    /**
     * @throws InvalidPaymentException
     */
    public function verify(): ReceiptInterface
    {
        try {
            $this->assertCallbackSucceeded();

            $orderId = $this->orderId();

            // Both ids are sent because Vibe may key the order by its own reference.
            $result = $this->post(self::VERIFY_PATH, [
                'order_id' => $orderId,
                'ref_id' => $this->verifyRefId($orderId),
            ]);

            if (! in_array($result['status'] ?? null, self::SUCCESS_STATUSES, true)) {
                $message = $result['message'] ?? null;

                throw new RuntimeException(
                    is_string($message) && $message !== '' ? $message : 'تأیید پرداخت وایب ناموفق بود.'
                );
            }

            if ($this->optionalId($result['order_id'] ?? null) !== $orderId) {
                throw new RuntimeException('پاسخ تأیید وایب با فاکتور مطابقت ندارد.');
            }

            $referenceId = $this->optionalId($result['ref_id'] ?? null) ?? $orderId;

            return (new Receipt('vibe', $referenceId))->detail($result);
        } catch (RuntimeException $exception) {
            throw new InvalidPaymentException($exception->getMessage(), $exception->getCode());
        }
    }

    /**
     * The merchant order id supplied by the host application.
     */
    private function orderId(): string
    {
        return $this->optionalId($this->invoice->getDetail('order_id'))
            ?? $this->optionalId($this->invoice->getDetail('orderId'))
            ?? throw new RuntimeException('ارسال فیلد "order_id" برای وایب الزامی است.');
    }

    private function assertCallbackSucceeded(): void
    {
        $result = $this->getRequest()->input('result');

        if (is_string($result) && strtoupper($result) === 'NOK') {
            throw new RuntimeException('پرداخت وایب موفقیت‌آمیز نبود.');
        }
    }

    /**
     * The reference sent to the verify endpoint: an explicitly configured
     * gateway reference wins, then the callback reference, then the order id.
     *
     * Vibe sometimes returns its own reference as ref_id instead of echoing
     * the order id. The payer can change it, so it only tells Vibe what to look
     * up: the answer has to name the order of the invoice.
     */
    private function verifyRefId(string $orderId): string
    {
        return $this->optionalId($this->invoice->getDetail('ref_id'))
            ?? $this->optionalId($this->getRequest()->input('ref_id'))
            ?? $orderId;
    }

    /**
     * An id as a string, or null when it is missing or empty.
     */
    private function optionalId(mixed $value): ?string
    {
        return is_int($value) || (is_string($value) && $value !== '') ? (string) $value : null;
    }

    /**
     * Build the cart in rial, keeping cart_amount equal to goods_amount + tax
     * and to the amount of the invoice.
     */
    private function cart(): array
    {
        $data = $this->invoice->getDetail('data');
        if (! is_array($data)) {
            throw new RuntimeException('ارسال فیلد "data" به صورت آرایه برای وایب الزامی است.');
        }

        $goodsAmount = $this->rial($data['goods_amount'] ?? null, 'data.goods_amount');
        $tax = $this->rial($data['tax'] ?? null, 'data.tax');
        $items = $data['items'] ?? null;

        if (! is_array($items) || ! array_is_list($items) || $items === []) {
            throw new RuntimeException('ارسال حداقل یک آیتم در فیلد "data.items" برای وایب الزامی است.');
        }

        if ((float) $this->convertAmountToRial($this->invoice->getAmount()) !== (float) ($goodsAmount + $tax)) {
            throw new RuntimeException('مبلغ فاکتور باید با مجموع "data.goods_amount" و "data.tax" برابر باشد.');
        }

        $basket = [];
        foreach ($items as $index => $item) {
            $basket[] = $this->cartItem($item, 'data.items['.$index.'].');
        }

        return [
            'amount' => $goodsAmount + $tax,
            'data' => [
                'goods_amount' => $goodsAmount,
                'tax' => $tax,
                'items' => $basket,
            ],
        ];
    }

    private function cartItem(mixed $item, string $prefix): array
    {
        if (! is_array($item)) {
            throw new RuntimeException('ارسال فیلد "'.$prefix.'" به صورت یک ساختار معتبر برای وایب الزامی است.');
        }

        $quantity = $this->integer($item['quantity'] ?? null, $prefix.'quantity');
        if ($quantity === 0) {
            throw new RuntimeException('مقدار فیلد "'.$prefix.'quantity" باید بزرگتر از صفر باشد.');
        }

        $entry = [
            'id' => $this->identifier($item['id'] ?? null, $prefix.'id'),
            'name' => $this->text($item['name'] ?? null, $prefix.'name'),
            'price' => $this->rial($item['price'] ?? null, $prefix.'price'),
            'quantity' => $quantity,
            'discount' => $this->rial($item['discount'] ?? null, $prefix.'discount'),
        ];

        if (array_key_exists('category', $item) && $item['category'] !== null) {
            $entry['category'] = $this->integer($item['category'], $prefix.'category');
        }

        return $entry;
    }

    private function optionalFields(): array
    {
        $fields = [];

        foreach (self::OPTIONAL_FIELDS as $field => $details) {
            foreach ($details as $detail) {
                $value = $this->invoice->getDetail($detail);
                if ($value === null) {
                    continue;
                }

                $fields[$field] = match ($field) {
                    'cart_amount_installment' => $this->rial($value, $field),
                    'installments' => $this->integer($value, $field),
                    'store_code' => $this->text($value, $field),
                };
                break;
            }
        }

        return $fields;
    }

    private function post(string $path, array $payload): array
    {
        $baseUrl = $this->url($this->settings->normalBaseUrl ?? null, 'normalBaseUrl');
        if (parse_url($baseUrl, PHP_URL_QUERY) !== null || parse_url($baseUrl, PHP_URL_FRAGMENT) !== null) {
            throw new RuntimeException('آدرس normalBaseUrl در تنظیمات وایب نباید دارای کوئری یا بخش # باشد.');
        }

        $headers = [
            'Accept' => 'application/json',
            $this->text($this->settings->apiKeyHeader ?? 'X-API-Key', 'apiKeyHeader')
                => $this->text($this->settings->apiKey ?? null, 'apiKey'),
        ];

        try {
            $response = $this->client->request('POST', rtrim($baseUrl, '/').$path, [
                RequestOptions::JSON => $payload,
                RequestOptions::HEADERS => $headers,
                RequestOptions::HTTP_ERRORS => false,
                RequestOptions::ALLOW_REDIRECTS => false,
                RequestOptions::CONNECT_TIMEOUT => 10,
                RequestOptions::TIMEOUT => 30,
            ]);
        } catch (GuzzleException) {
            // Never expose credentials, keys or request bodies in exception messages.
            throw new RuntimeException('امکان ارتباط با وایب وجود ندارد. قبل از تلاش مجدد، وضعیت تراکنش را بررسی کنید.');
        }

        $body = json_decode((string) $response->getBody(), true);
        if (! is_array($body)) {
            throw new RuntimeException('پاسخ نامعتبری از وایب دریافت شد (JSON نامعتبر).');
        }

        if ($response->getStatusCode() !== 200) {
            $code = $this->integer($body['code'] ?? $response->getStatusCode(), 'کد خطا');
            $message = $this->errorDetail($body['detail'] ?? $body['message'] ?? null);

            throw new RuntimeException(
                'درخواست Vibe '.trim($path, '/').' ناموفق بود ('.$response->getStatusCode().', '.$code.'): '.$message,
                $code
            );
        }

        return $body;
    }

    /**
     * Keep validation errors readable; never include credentials or payloads.
     */
    private function errorDetail(mixed $detail): string
    {
        if (is_string($detail) && $detail !== '') {
            return mb_substr($detail, 0, 300);
        }

        $parts = [];
        foreach (is_array($detail) ? $detail : [] as $item) {
            if (is_array($item)) {
                $location = implode('.', array_map('strval', (array) ($item['loc'] ?? [])));
                $message = is_string($item['msg'] ?? null) ? $item['msg'] : 'نامعتبر';
                $parts[] = ($location !== '' ? $location.': ' : '').$message;
            } elseif (is_scalar($item)) {
                $parts[] = (string) $item;
            }
        }

        return $parts === []
            ? 'درخواست وایب ناموفق بود.'
            : mb_substr(implode('; ', $parts), 0, 300);
    }

    private function identifier(mixed $value, string $field): string|int
    {
        if (is_int($value) || (is_string($value) && trim($value) !== '')) {
            return $value;
        }

        throw new RuntimeException('ارسال فیلد "'.$field.'" برای وایب الزامی است.');
    }

    private function text(mixed $value, string $field): string
    {
        if (! is_string($value) || trim($value) === '') {
            throw new RuntimeException('ارسال فیلد "'.$field.'" برای وایب الزامی است.');
        }

        return $value;
    }

    /**
     * An amount in the configured currency, as the rial that Vibe takes.
     */
    private function rial(mixed $value, string $field): int|float
    {
        return $this->convertAmountToRial($this->integer($value, $field));
    }

    private function integer(mixed $value, string $field): int
    {
        $number = is_int($value) || is_float($value) || is_string($value)
            ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]])
            : false;

        if ($number === false) {
            throw new RuntimeException($value === null
                ? 'ارسال فیلد "'.$field.'" برای وایب الزامی است.'
                : 'فیلد "'.$field.'" باید عدد صحیح غیرمنفی باشد.');
        }

        return $number;
    }

    private function url(mixed $value, string $field): string
    {
        $url = $this->text($value, $field);

        if (! filter_var($url, FILTER_VALIDATE_URL)
            || ! in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)
            || parse_url($url, PHP_URL_USER) !== null
            || parse_url($url, PHP_URL_PASS) !== null) {
            throw new RuntimeException('فیلد '.$field.' در وایب باید یک آدرس معتبر بدون نام کاربری و رمز عبور باشد.');
        }

        return $url;
    }
}
