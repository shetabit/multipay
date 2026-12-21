<?php

namespace Shetabit\Multipay\Drivers\Gooyapay;

use GuzzleHttp\Client;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Traits\HasIranCurrency;

class Gooyapay extends Driver
{
    use HasIranCurrency;

    public const string PURCHASE_URL = '/webservice/rest/PaymentRequest';
    public const string PAYMENT_URL = '/startPay/';
    public const string VERIFICATION_URL = '/webservice/rest/PaymentVerification';

    /**
     * Gooyapay Client.
     */
    protected Client $client;

    /**
     * Gooyapay constructor.
     * Construct the class with the relevant settings.
     *
     * @param $settings
     */
    public function __construct(Invoice $invoice, array|object $settings)
    {
        $this->invoice($invoice);
        $this->settings = (object) $settings;
        $this->client = new Client();
    }

    /**
     * Purchase Invoice.
     *
     * @return string
     *
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function purchase(): string|int|null
    {
        $details = $this->invoice->getDetails();

        $name = '';
        if (!empty($details['name'])) {
            $name = $details['name'];
        }

        $mobile = '';
        if (!empty($details['mobile'])) {
            $mobile = $details['mobile'];
        } elseif (!empty($details['phone'])) {
            $mobile = $details['phone'];
        }

        $email = '';
        if (!empty($details['mail'])) {
            $email = $details['mail'];
        } elseif (!empty($details['email'])) {
            $email = $details['email'];
        }

        $desc = '';
        if (!empty($details['desc'])) {
            $desc = $details['desc'];
        } elseif (!empty($details['description'])) {
            $desc = $details['description'];
        }

        $amount = intval(ceil($this->convertAmountToToman($this->invoice->getAmount())));


        $orderId = $this->numericUuid();
        if (!empty($details['orderId'])) {
            $orderId = $details['orderId'];
        } elseif (!empty($details['order_id'])) {
            $orderId = $details['order_id'];
        }

        $data = [
            'MerchantID'    => $this->settings->merchantId,
            'Amount'        => $amount,
            'InvoiceID'     => $orderId,
            'Description'   => $desc,
            'FullName'      => $name,
            'Email'         => $email,
            'Mobile'        => $mobile,
            'CallbackURL'   => $this->settings->callbackUrl,
        ];

        $response = $this->client->request(
            'POST',
            $this->buildUrl(self::PURCHASE_URL),
            ['json' => $data, 'http_errors' => false]
        );

        $body = json_decode($response->getBody()->getContents(), false);

        if ($body->Status != 100) {
            // some error has happened
            throw new PurchaseFailedException($body->Message);
        }

        $this->invoice->transactionId($body->Authority);

        // return the transaction's id
        return $this->invoice->getTransactionId();
    }

    /**
     * Pay the Invoice
     */
    public function pay() : RedirectionForm
    {
        $payUrl = $this->buildUrl(self::PAYMENT_URL) . $this->invoice->getTransactionId();

        return $this->redirectWithForm($payUrl, [], 'GET');
    }

    /**
     * Verify payment
     *
     *
     * @throws InvalidPaymentException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function verify() : ReceiptInterface
    {
        $PaymentStatus = $this->getRequest()->input('PaymentStatus');
        if ($PaymentStatus != 'OK') {
            throw new InvalidPaymentException('تراکنش از سوی کاربر لغو شد');
        }

        $Authority = $this->getRequest()->input('Authority');
        $InvoiceID = $this->getRequest()->input('InvoiceID');

        if ($Authority != $this->invoice->getTransactionId()) {
            throw new InvalidPaymentException('اطلاعات تراکنش دریافتی با صورتحساب همخوانی ندارد');
        }

        $amount = intval(ceil($this->convertAmountToToman($this->invoice->getAmount())));


        //start verfication
        $data = [
            'MerchantID'    => $this->settings->merchantId,
            'Authority'     => $Authority,
            'Amount'        => $amount,
        ];

        $response = $this->client->request(
            'POST',
            $this->buildUrl(self::VERIFICATION_URL),
            ['json' => $data, 'http_errors' => false]
        );

        $body = json_decode($response->getBody()->getContents(), false);

        if ($body->Status != 100) {
            throw new InvalidPaymentException($body->Message, $body->Status);
        }

        $receipt = new Receipt('gooyapay', $body->RefID);

        $receipt->detail([
            'Authority'     => $data['Authority'],
            'InvoiceID1'    => $InvoiceID,
            'InvoiceID2'    => $body->InvoiceID,
            'Amount1'       => $data['Amount'],
            'Amount2'       => $body->Amount,
            'CardNumber'    => $body->MaskCardNumber,
            'PaymentTime'   => $body->PaymentTime,
            'PaymenterIP'   => $body->BuyerIP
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
