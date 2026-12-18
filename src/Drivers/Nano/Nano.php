<?php

namespace Shetabit\Multipay\Drivers\Nano;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use InvalidArgumentException;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Drivers\Nano\Core\Address;
use Shetabit\Multipay\Drivers\Nano\Core\Amount;
use Shetabit\Multipay\Drivers\Nano\Core\Binding;
use Shetabit\Multipay\Drivers\Nano\Core\ClaimsFile;
use Shetabit\Multipay\Drivers\Nano\Core\Verifier;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PreviouslyVerifiedException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Request;

/**
 * Nano (XNO): the payer sends the exact amount to the merchant's account, and verify() reads the send from a node.
 *
 * @see https://docs.nano.org/commands/rpc-protocol/#block_info
 */
class Nano extends Driver
{
    protected Client $client;

    /**
     * Nano driver constructor.
     */
    public function __construct(Invoice $invoice, array|object $settings)
    {
        $this->invoice($invoice);
        $this->settings = (object) $settings;
        $this->client = new Client();
    }

    /**
     * Derive the amount in raw and the representative the send has to carry, without a request.
     *
     * @throws PurchaseFailedException
     */
    public function purchase(): string|int|null
    {
        $payTo = $this->payTo(PurchaseFailedException::class);
        $orderId = (string) ($this->invoice->getDetail('orderId') ?? $this->invoice->getUuid());
        $amountRaw = $this->amountRaw(PurchaseFailedException::class);

        $this->invoice->transactionId($orderId);
        $this->invoice->detail([
            'nanoPayTo' => $payTo,
            'nanoAmountRaw' => $amountRaw,
            'nanoRepresentative' => Binding::representativeAccount($orderId, $payTo, $amountRaw),
        ]);

        // return the transaction's id
        return $this->invoice->getTransactionId();
    }

    /**
     * Send the payer to the payment page of the merchant with the terms of the send.
     *
     * @throws InvalidPaymentException
     */
    public function pay(): RedirectionForm
    {
        if (empty($this->settings->paymentPageUrl)) {
            throw new InvalidPaymentException('The Nano driver has no payment page configured.');
        }

        $terms = $this->paymentTerms();

        return $this->redirectWithForm($this->settings->paymentPageUrl, [
            'account' => $terms['payTo'],
            'amount' => $terms['amount'],
            'representative' => $terms['extra']['representative'],
            'order' => $terms['extra']['orderId'],
            'callback' => (string) ($this->settings->callbackUrl ?? ''),
        ], 'GET');
    }

    /**
     * The terms of the purchased invoice as an x402 `exact` payment requirement on the `nano:mainnet` network, for
     * clients (agents among them) that pay without a payment page.
     *
     * @return array<string, mixed> scheme, network, asset, amount (raw), payTo and extra (binding, orderId,
     *                              representative)
     *
     * @throws InvalidPaymentException
     */
    public function paymentTerms(): array
    {
        $representative = $this->invoice->getDetail('nanoRepresentative');

        if (empty($this->invoice->getTransactionId()) || !is_string($representative)) {
            throw new InvalidPaymentException('The invoice has no Nano payment terms yet, purchase it first.');
        }

        return [
            'scheme' => 'exact',
            'network' => 'nano:mainnet',
            'asset' => 'XNO',
            'amount' => (string) $this->invoice->getDetail('nanoAmountRaw'),
            'payTo' => (string) $this->invoice->getDetail('nanoPayTo'),
            'extra' => [
                'binding' => 'xno-binding/v1/rep',
                'orderId' => (string) $this->invoice->getTransactionId(),
                'representative' => $representative,
            ],
        ];
    }

    /**
     * Accept the send block named by the callback when it pays this invoice and no other invoice before.
     *
     * @throws InvalidPaymentException
     * @throws PreviouslyVerifiedException
     */
    public function verify(): ReceiptInterface
    {
        $orderId = (string) $this->invoice->getTransactionId();

        if ($orderId === '') {
            throw new InvalidPaymentException('The invoice has no transaction id to verify.');
        }

        $hash = strtoupper(trim((string) (Request::input('hash') ?? $this->invoice->getDetail('nanoBlockHash'))));

        if (preg_match('/^[0-9A-F]{64}$/', $hash) !== 1) {
            throw new InvalidPaymentException('The payment has no valid Nano block hash.');
        }

        if (empty($this->settings->claimsFile)) {
            throw new InvalidPaymentException('The Nano driver has no claims file configured.');
        }

        $payTo = $this->payTo(InvalidPaymentException::class);
        $amountRaw = $this->amountRaw(InvalidPaymentException::class);
        $representative = Binding::representativeAccount($orderId, $payTo, $amountRaw);

        $block = $this->blockInfo($hash);
        $result = Verifier::verify(
            $block,
            $payTo,
            $amountRaw,
            $representative,
            (int) ($this->settings->maxAge ?? 86400),
            time()
        );

        if (!$result['ok']) {
            throw new InvalidPaymentException($result['error']);
        }

        $claims = new ClaimsFile($this->settings->claimsFile);

        if (!$claims->claim($hash, $orderId)) {
            throw new PreviouslyVerifiedException('This Nano block was already verified for this invoice.');
        }

        return new Receipt('nano', $hash)->detail([
            'orderId' => $orderId,
            'amountRaw' => $result['amount'],
            'payer' => $result['payer'],
        ]);
    }

    /**
     * The configured account the payments go to, with a valid checksum.
     *
     * @param class-string<PurchaseFailedException|InvalidPaymentException> $exception
     *
     * @throws PurchaseFailedException|InvalidPaymentException
     */
    protected function payTo(string $exception): string
    {
        $payTo = trim((string) ($this->settings->payTo ?? ''));

        if (!Address::isValid($payTo)) {
            throw new $exception('The Nano driver has no valid payTo account configured.');
        }

        return $payTo;
    }

    /**
     * The amount of the invoice, in XNO, as raw; a float is rounded to 8 decimals first.
     *
     * @param class-string<PurchaseFailedException|InvalidPaymentException> $exception
     *
     * @throws PurchaseFailedException|InvalidPaymentException
     */
    protected function amountRaw(string $exception): string
    {
        $amount = $this->invoice->getAmount();

        if (is_float($amount)) {
            $amount = rtrim(rtrim(number_format($amount, 8, '.', ''), '0'), '.');
        }

        try {
            $raw = Amount::xnoToRaw((string) $amount);
        } catch (InvalidArgumentException $e) {
            throw new $exception($e->getMessage());
        }

        if ($raw === '0') {
            throw new $exception('The amount of a Nano invoice must be more than zero.');
        }

        return $raw;
    }

    /**
     * Read a block from the configured node.
     *
     * @throws InvalidPaymentException
     */
    protected function blockInfo(string $hash): array
    {
        if (empty($this->settings->nodeUrl)) {
            throw new InvalidPaymentException('The Nano driver has no node configured.');
        }

        try {
            $response = $this->client->request('POST', $this->settings->nodeUrl, [
                RequestOptions::JSON => ['action' => 'block_info', 'json_block' => 'true', 'hash' => $hash],
                RequestOptions::HEADERS => ['Accept' => 'application/json'],
                RequestOptions::HTTP_ERRORS => false,
                // The node is the merchant's own choice: a redirect is never followed to another host.
                RequestOptions::ALLOW_REDIRECTS => false,
            ]);
        } catch (GuzzleException $e) {
            throw new InvalidPaymentException('The Nano node could not be reached.', 0, $e);
        }

        $answer = json_decode((string) $response->getBody(), true);

        if ($response->getStatusCode() !== 200 || !is_array($answer) || isset($answer['error'])) {
            $error = is_array($answer) && is_string($answer['error'] ?? null) ? $answer['error'] : 'no block';

            throw new InvalidPaymentException(sprintf('The Nano node did not return the block: %s.', $error));
        }

        return $answer;
    }
}
