<?php

namespace Shetabit\Multipay\Drivers\Pna;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Traits\HasIranCurrency;

class Pna extends Driver
{
    use HasIranCurrency;

    public const string PURCHASE_URL = '/mhipg/api/Payment/NormalSale';
    public const string PAYMENT_URL = '/mhui/home/index/';
    public const string CONFIRMATION_URL = '/mhipg/api/Payment/confirm';

    /**
     * Pna Client.
     */
    protected Client $client;

    /**
     * payment token
     */
    protected string|int|null $token = null;

    public function __construct(Invoice $invoice, array|object $settings)
    {
        $this->invoice($invoice);
        $this->settings = (object)$settings;
        $this->client = new Client();
    }

    /**
     *
     * @return string
     *
     * @throws PurchaseFailedException
     * @throws GuzzleException
     */
    public function purchase(): string|int|null
    {
        $amount = $this->convertAmountToRial($this->invoice->getAmount());
        if (!empty($this->invoice->getDetails()['description'])) {
            $description = $this->invoice->getDetails()['description'];
        } else {
            $description = $this->settings->description;
        }
        $data = [
            'CorporationPin' => $this->settings->CorporationPin,
            'Amount' => $amount,
            'OrderId' => (string) $this->numericUuid(),
            'CallBackUrl' => $this->settings->callbackUrl,
            'AdditionalData' => $description,
        ];
        if (!empty($this->invoice->getDetails()['mobile'])) {
            $data['Originator'] = $this->invoice->getDetails()['mobile'];
        }
        $response = $this->client->request(
            'POST',
            $this->buildUrl(self::PURCHASE_URL),
            [
                'json' => $data,
                'headers' => [
                    'Content-Type' => 'application/json',
                ],
                'http_errors' => false,
            ]
        );
        $result = json_decode($response->getBody()->getContents(), true);
        if (isset($result['errors'])) {
            throw new PurchaseFailedException($result['title'] ?? 'اطلاعات وارد شده اشتباه می باشد.', $result['status'] ?? 400);
        }
        if (!isset($result['status']) || (string)$result['status'] !== '0') {
            throw new PurchaseFailedException($result['message'] ?? 'خطای ناشناخته رخ داده است. در صورت کسر مبلغ از حساب حداکثر پس از 72 ساعت به حسابتان برمیگردد', $result['status'] ?? 400);
        }
        $this->invoice->transactionId($result['token']);

        return $this->invoice->getTransactionId();
    }

    /**
     * Pay the Invoice
     */
    public function pay(): RedirectionForm
    {
        $transactionId = $this->invoice->getTransactionId();
        $payUrl = $this->buildUrl(self::PAYMENT_URL) . $transactionId;

        return $this->redirectWithForm($payUrl, [], 'GET');
    }

    /**
     * Verify payment
     *
     * @throws InvalidPaymentException|GuzzleException
     */
    public function verify(): ReceiptInterface
    {
        $transactionId = $this->invoice->getTransactionId()
            ?? $this->getRequest()->input('Token')
            ?? $this->getRequest()->input('token');
        $data = [
            'CorporationPin' => $this->settings->CorporationPin,
            'Token' => $transactionId
        ];
        $response = $this->client->request(
            'POST',
            $this->buildUrl(self::CONFIRMATION_URL),
            [
                'json' => $data,
                'headers' => [
                    'Content-Type' => 'application/json',
                ],
                'http_errors' => false,
            ]
        );
        $result = json_decode($response->getBody()->getContents(), true);
        if (!isset($result['status'])
            || ((string)$result['status'] !== '0'
                && (string)$result['status'] !== '2')
            || (string)$result['rrn'] === '0') {
            throw new InvalidPaymentException('خطای ناشناخته رخ داده است. در صورت کسر مبلغ از حساب حداکثر پس از 72 ساعت به حسابتان برمیگردد', $result['status'] ?? 400);
        }
        $refId = $result['rrn'];
        $receipt = new Receipt('pna', $refId);
        $receipt->detail([
            'cardNumberMasked' => $result['cardNumberMasked'],
            'token' => $result['token'],
        ]);
        return $receipt;
    }

    /**
     * Combine the configured base url with a relative endpoint path.
     */
    protected function buildUrl(string $path): string
    {
        return rtrim($this->settings->normalBaseUrl, '/') . $path;
    }
}
