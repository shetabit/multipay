<?php
namespace Shetabit\Multipay\Drivers\Atipay;

use GuzzleHttp\Client;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Traits\HasIranCurrency;

require_once __DIR__ . '/Core/fn.atipay.php';

class Atipay extends Driver
{
    use HasIranCurrency;

    public const string TOKEN_URL = '/v1/get-token';
    public const string PAYMENT_URL = '/v1/redirect-to-gateway';
    public const string VERIFICATION_URL = '/v1/verify-payment';

    /**
     * Atipay Client.
     */
    protected Client $client;

    public string|int|null $tokenId = null;

    /**
     * Atipay constructor.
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
     * Retrieve data from details using its name.
     *
     * @return string
     */
    private function extractDetails(string $name) : mixed
    {
        return empty($this->invoice->getDetails()[$name]) ? null : $this->invoice->getDetails()[$name];
    }

    /**
     * Purchase Invoice.
     *
     * @return string
     *
     * @throws PurchaseFailedException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function purchase(): string|int|null
    {
        $amount = $this->convertAmountToRial($this->invoice->getAmount());

        $order_id = $this->invoice->getUuid();
        $mobile = $this->extractDetails('mobile');
        $this->extractDetails('description');
        $apikey = $this->settings->apikey;
        $redirectUrl = $this->settings->callbackUrl;

        $token_params = ['apiKey'=>$apikey,
            'redirectUrl'=>$redirectUrl,
            'invoiceNumber'=>$order_id,
            'amount'=>$amount,
            'cellNumber'=>$mobile,
        ];

        $r = fn_atipay_get_token($token_params);
        if ($r['success'] == 1) {
            $token = $r['token'];
            $this->tokenId = $token;
            $this->invoice->transactionId($order_id);
            return $this->invoice->getTransactionId();
        }
        $error_message = $r['errorMessage'];
        throw new PurchaseFailedException($error_message);
    }

    /**
     * Pay the Invoice
     */
    public function pay(): RedirectionForm
    {
        //$token = $this->invoice->getTransactionId();
        $token = $this->tokenId;
        $payUrl = $this->buildUrl(self::PAYMENT_URL);
        return $this->redirectWithForm($payUrl, ['token'=>$token], 'POST');
    }

    /**
     * Verify payment
     *
     *
     * @throws InvalidPaymentException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function verify(): ReceiptInterface
    {
        $params = $this->getRequest()->postData();
        $result = fn_check_callback_data($params);
        if ($result['success'] == 1) { //will verify here
            $apiKey = $this->settings->apikey;
            $amount = $this->convertAmountToRial($this->invoice->getAmount());
            $verify_params = ['apiKey' => $apiKey,
                'referenceNumber' => $params['referenceNumber']
            ];

            $r = fn_atipay_verify_payment($verify_params, $amount);
            if ($r['success'] == 0) { //veriy failed
                $error_message = $r['errorMessage'];
                throw new InvalidPaymentException($error_message);
            }
            //success
            $receipt =  $this->createReceipt($params['referenceNumber']);
            $receipt->detail([
                'referenceNo' => $params['referenceNumber'],
                'rrn' => $this->getRequest()->input('rrn'),
                'pan' => $params['maskedPan']
            ]);
            return $receipt;
        }
        $error_message = $result['error'];
        throw new InvalidPaymentException($error_message, (int)$result['success']);
    }

    /**
     * Combine the configured base url with a relative endpoint path.
     */
    protected function buildUrl(string $path): string
    {
        return rtrim($this->settings->normalBaseUrl, '/') . $path;
    }

    /**
     * Generate the payment's receipt
     *
     * @param $referenceId
     */
    protected function createReceipt(string|int $referenceId): Receipt
    {
        return new Receipt('Atipay', $referenceId);
    }
}
