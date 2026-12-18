<?php

namespace Shetabit\Multipay\Drivers\Toman;

use GuzzleHttp\Client;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Request;

class Toman extends Driver
{
    protected Client $client;

    protected string $base_url;

    protected string $shop_slug;

    protected string $auth_code;

    protected string $code;

    protected string $auth_token;

    public function __construct(Invoice $invoice, array|object $settings)
    {
        $this->invoice($invoice); // Set the invoice.
        $this->settings = (object) $settings; // Set settings.
        $this->base_url = $this->settings->base_url;
        $this->shop_slug = $this->settings->shop_slug;
        $this->auth_code = $this->settings->auth_code;
        $this->code = $this->shop_slug . ':' . $this->auth_code;
        $this->auth_token  = base64_encode($this->code);
        $this->client = new Client();
    }

    // Purchase the invoice, save its transactionId and finaly return it.
    public function purchase(): string|int|null
    {
        $url = $this->base_url . '/users/me/shops/' . $this->shop_slug . '/deals';
        $data = $this->settings->data;

        $response = $this->client
            ->request(
                'POST',
                $url,
                [
                    'json' => $data,
                    'headers' => [
                        'Authorization' => "Basic {$this->auth_token}",
                        'Content-Type' => 'application/json'
                    ]
                ]
            );

        $result = json_decode($response->getBody()->getContents(), true);

        if (isset($result['trace_number'])) {
            $this->invoice->transactionId($result['trace_number']);
            return $this->invoice->getTransactionId();
        }
        throw new PurchaseFailedException('پرداخت با مشکل مواجه شد، لطفا با ما در ارتباط باشید');
    }

    // Redirect into bank using transactionId, to complete the payment.
    public function pay(): RedirectionForm
    {
        $transactionId = $this->invoice->getTransactionId();
        $redirect_url = $this->base_url . '/deals/' . $transactionId . '/redirect';

        return $this->redirectWithForm($redirect_url, [], 'GET');
    }

    // Verify the payment (we must verify to ensure that user has paid the invoice).
    public function verify(): ReceiptInterface
    {
        $state = Request::input('state');

        $transactionId = $this->invoice->getTransactionId();
        $verifyUrl = $this->base_url . '/users/me/shops/' . $this->shop_slug . '/deals/' . $transactionId . '/verify';

        if ($state != 'funded') {
            throw new InvalidPaymentException('پرداخت انجام نشد');
        }

        $this->client
            ->request(
                'PATCH',
                $verifyUrl,
                [
                    'headers' => [
                        'Authorization' => "Basic {$this->auth_token}",
                        'Content-Type' => 'application/json'
                    ]
                ]
            );

        return $this->createReceipt($transactionId);
    }

    /**
     * Generate the payment's receipt
     *
     * @param $referenceId
     */
    protected function createReceipt(string|int $referenceId): Receipt
    {
        return new Receipt('toman', $referenceId);
    }
}
