<?php

namespace Shetabit\Multipay\Abstracts;

use Shetabit\Multipay\Constants\IranCurrency;
use Shetabit\Multipay\Contracts\DriverInterface;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\InvalidRefundException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Request;

abstract class Driver implements DriverInterface
{
    /**
     * The invoice the driver is working on.
     */
    protected Invoice $invoice;

    /**
     * The settings of the driver, as configured in `config/payment.php`.
     *
     * The drivers receive them as an array and keep them as an object.
     */
    protected object $settings;

    /**
     * The request the gateway sent the payer back with, or null to read it from the super globals.
     */
    protected Request|null $request = null;

    /**
     * Driver constructor.
     */
    abstract public function __construct(Invoice $invoice, array|object $settings);

    /**
     * Set payment amount.
     *
     * @throws \Exception
     */
    public function amount(mixed $amount) : static
    {
        $this->invoice->amount($amount);

        return $this;
    }

    /**
     * Set a piece of data to the details.
     *
     * @param array|string $key   a single detail's name, or a set of details
     * @param mixed        $value the value of a single detail
     */
    public function detail(array|string $key, mixed $value = null) : static
    {
        $this->invoice->detail($key, $value);

        return $this;
    }

    /**
     * Set invoice.
     */
    public function invoice(Invoice $invoice) : static
    {
        $this->invoice = $invoice;

        return $this;
    }

    /**
     * Retrieve invoice.
     */
    public function getInvoice() : Invoice
    {
        return $this->invoice;
    }

    /**
     * Set the request the gateway sent the payer back with.
     */
    public function request(Request $request) : static
    {
        $this->request = $request;

        return $this;
    }

    /**
     * Retrieve the request the gateway sent the payer back with.
     *
     * Without one, it is read from the super globals every time, which is right only
     * where PHP starts afresh for every request, like PHP-FPM.
     */
    public function getRequest() : Request
    {
        return $this->request ?? Request::fromGlobals();
    }

    /**
     * Create payment redirection form.
     */
    public function redirectWithForm(string $action, array $inputs = [], string $method = 'POST') : RedirectionForm
    {
        return new RedirectionForm($action, $inputs, $method);
    }

    /**
     * Retrieve the reference id the gateway gave the payment when it was verified.
     *
     * @param class-string<InvalidPaymentException> $exception thrown when the invoice has no reference id
     *
     * @throws InvalidPaymentException
     */
    protected function requireReferenceId(string $exception = InvalidPaymentException::class) : string|int
    {
        $id = $this->invoice->getReferenceId();

        if ($id === null || $id === '') {
            throw new $exception('The reference id of the payment is missing.');
        }

        return $id;
    }

    /**
     * Refuse to refund a part of the payment, for the drivers that do not support partial refunds.
     *
     * @param int|float|null $amount in the currency of the invoice; the whole amount when null
     *
     * @throws InvalidRefundException
     */
    protected function requireWholeRefund(int|float|null $amount) : void
    {
        if ($amount !== null && (float) $amount !== (float) $this->invoice->getAmount()) {
            throw new InvalidRefundException('The gateway can only refund the whole amount of the payment.');
        }
    }

    /**
     * The uuid of the invoice as a number, for the gateways that take nothing else as an order id.
     *
     * A uuid that is a whole number of at most 18 digits is sent as it is. Any other uuid becomes a
     * 15 digit number derived from its SHA-256 hash: always the same number, and practically never
     * the number of another uuid.
     */
    protected function numericUuid(string|int|null $uuid = null) : int
    {
        $uuid = (string) ($uuid ?? $this->invoice->getUuid());

        if (preg_match('/^[1-9]\d{0,17}$/', $uuid) === 1) {
            return (int) $uuid;
        }

        return 10 ** 14 + (int) hexdec(substr(hash('sha256', $uuid), 0, 15)) % (9 * 10 ** 14);
    }

    /**
     * Purchase the invoice
     *
     * @return string|int the transaction's id
     */
    abstract public function purchase() : string|int|null;

    /**
     * Pay the invoice
     */
    abstract public function pay() : RedirectionForm;

    /**
     * Verify the payment
     */
    abstract public function verify() : ReceiptInterface;
}
