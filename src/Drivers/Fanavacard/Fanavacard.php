<?php

namespace Shetabit\Multipay\Drivers\Fanavacard;

use GuzzleHttp\Client;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Traits\HasIranCurrency;
use const CURLOPT_SSL_CIPHER_LIST;

class Fanavacard extends Driver
{
    use HasIranCurrency;

    /**
     * client
     */
    protected Client $client;

    /**
     * Etebarino constructor.
     * Construct the class with the relevant settings.
     *
     * @param $settings
     */
    public function __construct(Invoice $invoice, array|object $settings)
    {
        $this->invoice($invoice);
        $this->settings = (object)$settings;
        $this->httpClientInit();
    }

    /**
     * Purchase Invoice
     *
     * @return string
     *
     * @throws PurchaseFailedException
     */
    public function purchase(): string|int|null
    {
        $token  = $this->getToken();
        $this->invoice->transactionId($token['Token']);

        return $this->invoice->getTransactionId();
    }

    /**
     * Pay the Invoice
     */
    public function pay(): RedirectionForm
    {
        $url = rtrim($this->settings->baseUri, '/')."/{$this->settings->apiPaymentUrl}";

        return $this->redirectWithForm($url, [
            'token' => $this->invoice->getTransactionId(),
            'language' => 'fa'
        ], 'POST');
    }

    /**
     * Verify payment
     *
     *
     * @throws PurchaseFailedException
     * @throws InvalidPaymentException
     */
    public function verify(): ReceiptInterface
    {
        $transaction_amount = $this->getRequest()->input('transactionAmount');
        $amount = $this->convertAmountToRial($this->invoice->getAmount());

        // a callback without the amount of the invoice is not a payment of the invoice: it must not
        // pass as one without asking the gateway (a forged callback, or a verification without one)
        if ($transaction_amount === null || $transaction_amount === '' || $amount != $transaction_amount) {
            throw new InvalidPaymentException('مبلغ تراکنش با مبلغ فاکتور مطابقت ندارد');
        }

        $param = ['Token'=>$this->getRequest()->input('token'), 'RefNum'=>$this->getRequest()->input('RefNum')];
        $response = $this->client->post($this->settings->apiVerificationUrl, [
            'json'=> array_merge(
                ['WSContext'=> $this->getWsContext()],
                $param
            )]);

        $response_data = json_decode($response->getBody()->getContents());
        if ($response_data->Result != 'erSucceed') {
            throw new InvalidPaymentException($response_data->Result);
        }
        if ($amount != $response_data->Amount) {
            $this->client->post(
                $this->settings->apiReverseAmountUrl,
                [
                    'json'=> array_merge(
                        ['WSContext'=> $this->getWsContext()],
                        $param
                    )
                ]
            );
            throw new InvalidPaymentException('مبلغ تراکنش برگشت داده شد');
        }

        return $this->createReceipt($this->getRequest()->input('ResNum'));
    }


    /**
     * Generate the payment's receipt
     *
     * @param $referenceId
     */
    protected function createReceipt(string|int $referenceId): Receipt
    {
        $receipt = new Receipt('fanavacard', $referenceId);
        $receipt->detail([
                             'ResNum'=>$this->getRequest()->input('ResNum'),
                             'RefNum'=>$this->getRequest()->input('RefNum'),
                             'token'=>$this->getRequest()->input('token'),
                             'CustomerRefNum'=>$this->getRequest()->input('CustomerRefNum'),
                             'CardMaskPan'=>$this->getRequest()->input('CardMaskPan'),
                             'transactionAmount'=>$this->getRequest()->input('transactionAmount'),
                             'emailAddress'=>$this->getRequest()->input('emailAddress'),
                             'mobileNo'=>$this->getRequest()->input('mobileNo'),
                         ]);
        return $receipt;
    }

    /**
     * call create token request
     *
     * @throws PurchaseFailedException
     */
    protected function getToken(): array
    {
        $response = $this->client->request('POST', $this->settings->apiPurchaseUrl, [
            'json'=>[
                'WSContext'=> $this->getWsContext(),
                'TransType'=>'EN_GOODS',
                'ReserveNum'=>$this->invoice->getDetail('invoice_number') ?? $this->numericUuid(),
                'Amount'=> $this->convertAmountToRial($this->invoice->getAmount()),
                'RedirectUrl'=>$this->settings->callbackUrl,
            ]]);

        if ($response->getStatusCode() !== 200) {
            throw new PurchaseFailedException(
                "cant get token |  {$response->getBody()->getContents()}",
                $response->getStatusCode()
            );
        }

        $response_data = json_decode($response->getBody()->getContents());
        if ($response_data->Result != 'erSucceed') {
            throw new PurchaseFailedException(
                "cant get token |  {$response->getBody()->getContents()}",
                $response->getStatusCode()
            );
        }

        return (array) $response_data;
    }

    private function httpClientInit(): void
    {
        $this->client = new Client([
                                       'curl'=>[CURLOPT_SSL_CIPHER_LIST=>'DEFAULT@SECLEVEL=1',],
                                       'verify' => false,
                                       'base_uri' => $this->settings->baseUri,
                                       'headers' => ['Content-Type' => 'application/json',],
                                   ]);
    }

    private function getWsContext(): array
    {
        return ['UserId' => $this->settings->username, 'Password' => $this->settings->password];
    }
}
