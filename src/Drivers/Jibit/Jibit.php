<?php
namespace Shetabit\Multipay\Drivers\Jibit;

use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\Traits\HasIranCurrency;

class Jibit extends Driver
{
    use HasIranCurrency;
    /**
     * Jibit client
     */
    protected JibitClient $jibit;

    /**
     * Payment URL
     */
    protected string|null $paymentUrl = null;

    public function __construct(Invoice $invoice, array|object $settings)
    {
        $this->invoice($invoice);
        $this->settings = (object) $settings;
        $this->jibit = new JibitClient(
            $this->settings->apiKey,
            $this->settings->apiSecret,
            $this->settings->apiPaymentUrl,
            $this->settings->tokenStoragePath
        );
    }

    /**
     * Purchase invoice
     *
     * @throws PurchaseFailedException
     */
    public function purchase() : string|int|null
    {
        $amount = $this->convertAmountToRial($this->invoice->getAmount());
        $mobile = $this->invoice->getDetail('payerMobileNumber') ?? $this->invoice->getDetail('mobile');
        $wage = $this->invoice->getDetail('wage');
        $additionalData = $this->invoice->getDetail('additionalData');

        $requestResult = $this->jibit->paymentRequest(
            $amount,
            $this->invoice->getUuid(),
            $this->invoice->getDetail('userIdentifier') ?? $mobile,
            $this->settings->callbackUrl,
            'IRR',
            $this->invoice->getDetail('description') ?? $this->settings->description ?? null,
            // Jibit takes a JSON object, also when the array is empty or a list
            is_array($additionalData) ? (object) $additionalData : $additionalData,
            [
                'wage' => $wage === null ? null : $this->convertAmountToRial($wage),
                'payerMobileNumber' => $mobile,
                'checkPayerMobileNumber' => $this->invoice->getDetail('checkPayerMobileNumber'),
                'payerCardNumber' => $this->invoice->getDetail('payerCardNumber'),
                'payerCardNumbers' => $this->invoice->getDetail('payerCardNumbers'),
                'payerNationalCode' => $this->invoice->getDetail('payerNationalCode'),
                'switching' => $this->invoice->getDetail('switching'),
            ]
        );

        if (! empty($requestResult['pspSwitchingUrl'])) {
            $this->paymentUrl = $requestResult['pspSwitchingUrl'];
        }

        if (! empty($requestResult['errors'])) {
            $errMsgs = array_map(fn (array $err) => $err['code'], $requestResult['errors']);
            throw new PurchaseFailedException(implode("\n", $errMsgs));
        }

        $purchaseId = $requestResult['purchaseId'];
        $referenceNumber = $requestResult['clientReferenceNumber'];

        $this->invoice->detail('referenceNumber', $referenceNumber);
        $this->invoice->transactionId($purchaseId);

        return $purchaseId;
    }

    /**
     * Pay invoice
     */
    public function pay() : RedirectionForm
    {
        $url = $this->paymentUrl;

        return $this->redirectWithForm($url, [], 'GET');
    }

    /**
     * Verify payment
     *
     * @throws InvalidPaymentException
     */
    public function verify(): ReceiptInterface
    {
        $purchaseId = $this->invoice->getTransactionId();

        try {
            $requestResult = $this->jibit->paymentVerify($purchaseId);

            if (! empty($requestResult['status']) && $requestResult['status'] === 'SUCCESSFUL') {
                $order = $this->jibit->getOrderById($purchaseId);

                $receipt = new Receipt('jibit', $purchaseId);
                return $receipt->detail('payerCard', $this->payerCard($order, (string) $purchaseId));
            }
        } catch (PurchaseFailedException $exception) {
            // the client fails every request with a PurchaseFailedException, also during the verification
            throw new InvalidPaymentException($exception->getMessage(), $exception->getCode(), $exception);
        }

        throw new InvalidPaymentException('Payment encountered an issue.');
    }

    /**
     * The masked number of the card that paid the purchase, out of the purchases the order lookup lists.
     */
    private function payerCard(mixed $order, string $purchaseId): string
    {
        $purchases = is_array($order) && is_array($order['elements'] ?? null) ? $order['elements'] : [];
        $purchase = array_find(
            $purchases,
            static fn (mixed $purchase): bool => is_array($purchase)
                && is_scalar($purchase['purchaseId'] ?? null)
                && (string) $purchase['purchaseId'] === $purchaseId
        );
        $card = $purchase['pspMaskedCardNumber'] ?? null;

        return is_string($card) ? $card : '';
    }
}
